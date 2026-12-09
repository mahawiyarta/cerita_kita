<?php

namespace App\Http\Controllers;

use App\Models\CatatanMood;
use App\Models\LabelEmosi;
use App\Models\SkalaMood;
use App\Models\StreakHarian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MoodController extends Controller
{
    /**
     * UC-1.2 dan UC-1.3: menampilkan Home beserta pilihan mood,
     * label emosi, dan streak harian pengguna.
     */
    public function index(): View
    {
        $akunId = Auth::id();

        $sudahCheckIn = $akunId !== null
            && CatatanMood::where('akun_id', $akunId)
                ->whereDate('tanggal', Carbon::today())
                ->exists();

        return view('home', [
            'namaPengguna' => Auth::user()->nama ?? 'Teman',
            'skalaMood' => SkalaMood::orderBy('nilai')->get(),
            'labelUtama' => LabelEmosi::where('is_utama', true)
                ->orderBy('urutan')
                ->get(),
            'labelLainnya' => LabelEmosi::where('is_utama', false)
                ->orderBy('urutan')
                ->get(),
            'sudahCheckIn' => $sudahCheckIn,
            'streak' => $akunId === null
                ? 0
                : (int) (StreakHarian::where('akun_id', $akunId)
                    ->value('jumlah_hari') ?? 0),
        ]);
    }

    /**
     * FR-1.2-01 sampai FR-1.2-04: menyimpan catatan mood,
     * membatasi check-in satu kali per hari, dan memperbarui streak.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validate($request);
        $akunId = Auth::id();
        $hariIni = Carbon::today();

        $sudahCheckIn = CatatanMood::where('akun_id', $akunId)
            ->whereDate('tanggal', $hariIni)
            ->exists();

        if ($sudahCheckIn) {
            return response()->json([
                'tersimpan' => false,
                'pesan' => 'Kamu sudah melakukan check-in hari ini.',
            ], 409);
        }

        $jumlahHari = DB::transaction(function () use ($data, $akunId, $hariIni) {
            $catatan = CatatanMood::create([
                'akun_id' => $akunId,
                'tanggal' => $hariIni,
                'skala_id' => $data['skala_id'],
            ]);

            // Satu catatan mood dapat memiliki lebih dari satu label emosi
            // melalui tabel catatan_mood_label_emosi.
            $catatan->labelEmosi()->sync($data['label_emosi_id']);

            $streak = StreakHarian::firstOrNew(['akun_id' => $akunId]);
            $berurutan = $streak->tanggal_terakhir !== null
                && $streak->tanggal_terakhir->isSameDay($hariIni->copy()->subDay());

            $streak->jumlah_hari = $berurutan
                ? ((int) $streak->jumlah_hari) + 1
                : 1;
            $streak->tanggal_terakhir = $hariIni;
            $streak->save();

            return $streak->jumlah_hari;
        });

        return response()->json([
            'tersimpan' => true,
            'pesan' => 'Check in selesai.',
            'streak' => $jumlahHari,
        ], 201);
    }

    /**
     * UC-1.3: grafik rata-rata mood minggu berjalan beserta
     * perbandingannya dengan minggu sebelumnya.
     */
    public function weeklyTrend(): JsonResponse
    {
        return response()->json(
            $this->grafikTanpaBanding() + $this->bandingkanMingguLalu()
        );
    }

    private function validate(Request $request): array
    {
        return $request->validate([
            'skala_id' => ['required', 'integer', 'exists:skala_mood,id'],
            'label_emosi_id' => ['required', 'array', 'min:1'],
            'label_emosi_id.*' => [
                'integer', 'distinct', 'exists:label_emosi,id',
            ],
        ], [
            'skala_id.required' => 'Silakan pilih skala moodmu terlebih dahulu.',
            'label_emosi_id.required' => 'Silakan pilih minimal satu label emosi.',
        ]);
    }

    /**
     * FR-1.3-01 dan FR-1.3-03: tujuh hari minggu berjalan, bernilai
     * null pada hari yang belum punya catatan mood.
     */
    private function grafikTanpaBanding(): array
    {
        $awalMinggu = Carbon::now()->startOfWeek();

        $rataRata = $this->hitungRataRata(
            $this->ambilCatatan($awalMinggu)
        );

        $hurufHari = ['S', 'S', 'R', 'K', 'J', 'S', 'M'];

        $harian = [];
        foreach (range(0, 6) as $selisih) {
            $tanggal = $awalMinggu->copy()->addDays($selisih);
            $kunci = $tanggal->toDateString();

            $harian[] = [
                'tanggal' => $kunci,
                'hari' => $hurufHari[$selisih],
                'nilai' => $rataRata[$kunci] ?? null,
            ];
        }

        return [
            'awal_minggu' => $awalMinggu->toDateString(),
            'harian' => $harian,
            'kosong' => $rataRata === [],
        ];
    }

    /**
     * @param  array<int, array{tanggal: string, nilai: int}>  $catatan
     * @return array<string, float>
     */
    private function hitungRataRata(array $catatan): array
    {
        $perHari = [];
        foreach ($catatan as $baris) {
            $perHari[$baris['tanggal']][] = $baris['nilai'];
        }

        return array_map(
            static fn (array $nilai): float => round(array_sum($nilai) / count($nilai), 2),
            $perHari
        );
    }

    /**
     * FR-1.3-02: ringkasan perbandingan tren emosi dengan minggu lalu.
     */
    private function bandingkanMingguLalu(): array
    {
        $awalMinggu = Carbon::now()->startOfWeek();
        $awalMingguLalu = $awalMinggu->copy()->subWeek();

        $mingguIni = $this->hitungRataRata($this->ambilCatatan($awalMinggu));
        $mingguLalu = $this->hitungRataRata($this->ambilCatatan($awalMingguLalu));

        $rataIni = $mingguIni === []
            ? null
            : round(array_sum($mingguIni) / count($mingguIni), 2);
        $rataLalu = $mingguLalu === []
            ? null
            : round(array_sum($mingguLalu) / count($mingguLalu), 2);

        if ($rataIni === null) {
            $ringkasan = 'Catatan mood minggu ini belum cukup untuk menampilkan tren.';
        } elseif ($rataLalu === null) {
            $ringkasan = 'Belum ada catatan minggu lalu untuk dibandingkan.';
        } elseif ($rataIni > $rataLalu) {
            $ringkasan = 'Kamu merasa lebih stabil dibanding minggu lalu.';
        } elseif ($rataIni < $rataLalu) {
            $ringkasan = 'Moodmu sedikit menurun dibanding minggu lalu.';
        } else {
            $ringkasan = 'Moodmu kurang lebih sama dengan minggu lalu.';
        }

        return [
            'rata_rata_minggu_ini' => $rataIni,
            'rata_rata_minggu_lalu' => $rataLalu,
            'ringkasan' => $ringkasan,
        ];
    }

    /**
     * @return array<int, array{tanggal: string, nilai: int}>
     */
    private function ambilCatatan(Carbon $awalMinggu): array
    {
        return CatatanMood::query()
            ->join('skala_mood', 'skala_mood.id', '=', 'catatan_mood.skala_id')
            ->where('catatan_mood.akun_id', Auth::id())
            ->whereBetween('catatan_mood.tanggal', [
                $awalMinggu->toDateString(),
                $awalMinggu->copy()->endOfWeek()->toDateString(),
            ])
            ->get(['catatan_mood.tanggal', 'skala_mood.nilai'])
            ->map(static fn ($baris): array => [
                'tanggal' => Carbon::parse($baris->tanggal)->toDateString(),
                'nilai' => (int) $baris->nilai,
            ])
            ->all();
    }
}
