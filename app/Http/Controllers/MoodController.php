<?php

namespace App\Http\Controllers;

use App\Models\CatatanMood;
use App\Models\LabelEmosi;
use App\Models\SkalaMood;
use App\Models\StreakHarian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MoodController extends Controller
{
    // Menampilkan Home, yaitu halaman untuk UC-1.2 dan UC-1.3.
    public function index(): View
    {
        $akunId = Auth::id();

        $catatanHariIni = $akunId === null
            ? null
            : CatatanMood::with('labelEmosi')
                ->where('akun_id', $akunId)
                ->whereDate('tanggal', Carbon::today())
                ->first();

        // Streak putus jika check-in terakhir lebih lama dari kemarin.
        $streak = $akunId === null
            ? 0
            : (int) StreakHarian::where('akun_id', $akunId)
                ->whereDate('tanggal_terakhir', '>=', Carbon::yesterday())
                ->value('jumlah_hari');

        $label = LabelEmosi::orderBy('urutan')->get();

        return view('home', [
            'skalaMood' => SkalaMood::orderBy('nilai')->get(),
            'labelUtama' => $label->where('is_utama', true),
            'labelLainnya' => $label->where('is_utama', false),
            'catatanHariIni' => $catatanHariIni,
            'labelHariIni' => $catatanHariIni?->labelEmosi->modelKeys() ?? [],
            'streak' => $streak,
        ]);
    }

    // UC-1.2 Melakukan Mood Check-in. Angka pada komentar mengikuti
    // nomor pesan di sequence diagram.
    public function store(Request $request): JsonResponse
    {
        // 4: validate(request). Jika belum memilih mood, Laravel membalas
        // 422 dan Home menampilkan pengingat (6: showReminder).
        $data = $this->validate($request);
        $akunId = Auth::id();
        $hariIni = Carbon::today();

        $streak = DB::transaction(function () use ($data, $akunId, $hariIni) {
            // 5: findToday(userId)
            $catatan = CatatanMood::where('akun_id', $akunId)
                ->whereDate('tanggal', $hariIni)
                ->first();

            if ($catatan !== null) {
                // 8: updateToday(data) untuk [Sudah check-in hari ini].
                // Tetap satu catatan per hari, jadi streak tidak bertambah.
                $catatan->update(['skala_id' => $data['skala_id']]);
                $catatan->labelEmosi()->sync($data['label_emosi_id']);

                return StreakHarian::where('akun_id', $akunId)->first();
            }

            // 9-11: create(data) beserta skala dan label emosinya
            $catatan = CatatanMood::create([
                'akun_id' => $akunId,
                'tanggal' => $hariIni,
                'skala_id' => $data['skala_id'],
            ]);
            $catatan->labelEmosi()->sync($data['label_emosi_id']);

            // 12: updateStreak(userId)
            $streak = StreakHarian::firstOrNew(['akun_id' => $akunId]);
            $berurutan = $streak->tanggal_terakhir?->isSameDay(Carbon::yesterday()) ?? false;
            $streak->jumlah_hari = $berurutan ? $streak->jumlah_hari + 1 : 1;
            $streak->tanggal_terakhir = $hariIni;
            $streak->save();

            return $streak;
        });

        // 13-14: getStreak(userId) lalu showPopup(streak)
        return response()->json([
            'pesan' => 'Check in selesai.',
            'streak' => $streak->jumlah_hari ?? 0,
        ]);
    }

    // UC-1.3 Melihat Tren Emosi. Angka pada komentar mengikuti
    // nomor pesan di sequence diagram.
    public function weeklyTrend(): JsonResponse
    {
        $mingguIni = Carbon::now()->startOfWeek();
        $mingguLalu = $mingguIni->copy()->subWeek();

        // 1.1.1.1-1.1.1.3: findByWeek(userId), getSkala(), findMingguLalu(userId)
        [$catatanMingguIni, $catatanMingguLalu] = CatatanMood::with('skala')
            ->where('akun_id', Auth::id())
            ->whereDate('tanggal', '>=', $mingguLalu)
            ->whereDate('tanggal', '<=', $mingguIni->copy()->endOfWeek())
            ->get()
            ->partition(fn (CatatanMood $catatan) => $catatan->tanggal->gte($mingguIni));

        // 1.1.1.4: showEmptyState() untuk [Belum ada catatan mood minggu ini]
        if ($catatanMingguIni->isEmpty()) {
            return response()->json([
                'kosong' => true,
                'harian' => $this->hitungRataRata($catatanMingguIni),
                'ringkasan' => 'Belum ada catatan mood minggu ini. Yuk, check-in dulu!',
            ]);
        }

        // 1.1.1.5: grafikTanpaBanding() untuk [Tidak ada data minggu lalu]
        if ($catatanMingguLalu->isEmpty()) {
            return response()->json($this->grafikTanpaBanding($catatanMingguIni));
        }

        // 1.1.1.6: hitungRataRata(catatan). Hasilnya tidak disimpan ke tabel
        // (1.1.1.7: simpanTren) karena CDR bab 3 menetapkan tren dihitung
        // dari catatan mood setiap kali ditampilkan.
        $rataMingguIni = $this->hitungRataRata($catatanMingguIni);
        $rataMingguLalu = $this->hitungRataRata($catatanMingguLalu);

        // 1.1.1.8-1.1.1.9: bandingkanMingguLalu() lalu showGrafik(tren)
        return response()->json([
            'kosong' => false,
            'harian' => $rataMingguIni,
            'ringkasan' => $this->bandingkanMingguLalu($rataMingguIni, $rataMingguLalu),
        ]);
    }

    private function validate(Request $request): array
    {
        return $request->validate([
            'skala_id' => ['required', 'integer', 'exists:skala_mood,id'],
            'label_emosi_id' => ['required', 'array'],
            'label_emosi_id.*' => ['integer', 'distinct', 'exists:label_emosi,id'],
        ], [
            'skala_id.required' => 'Silakan pilih skala moodmu terlebih dahulu.',
            'label_emosi_id.required' => 'Silakan pilih minimal satu label emosi.',
        ]);
    }

    private function grafikTanpaBanding(Collection $catatan): array
    {
        return [
            'kosong' => false,
            'harian' => $this->hitungRataRata($catatan),
            'ringkasan' => 'Belum ada catatan minggu lalu untuk dibandingkan.',
        ];
    }

    // Rata-rata mood per hari, Senin sampai Minggu. Nilai null berarti
    // tidak ada catatan pada hari itu.
    private function hitungRataRata(Collection $catatan): array
    {
        $perHari = $catatan->groupBy(
            fn (CatatanMood $baris) => $baris->tanggal->dayOfWeekIso
        );

        return collect(['S', 'S', 'R', 'K', 'J', 'S', 'M'])
            ->map(fn (string $huruf, int $indeks) => [
                'hari' => $huruf,
                'nilai' => $perHari->get($indeks + 1)?->avg('skala.nilai'),
            ])
            ->all();
    }

    private function bandingkanMingguLalu(array $mingguIni, array $mingguLalu): string
    {
        $selisih = collect($mingguIni)->avg('nilai') <=> collect($mingguLalu)->avg('nilai');

        return match ($selisih) {
            1 => 'Moodmu lebih baik dibanding minggu lalu.',
            -1 => 'Moodmu sedikit menurun dibanding minggu lalu.',
            default => 'Moodmu stabil, sama seperti minggu lalu.',
        };
    }
}
