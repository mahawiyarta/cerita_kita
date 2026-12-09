<?php

// Dikerjakan oleh: Fachry Fariska Ilham

namespace App\Http\Controllers;

use App\Models\RefleksiHarian;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RefleksiHarianController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | UC-4.1 Jurnal dan Ringkasan
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $akunId = $this->akunId();
        $entri = $this->entriTerbaru($akunId);

        return view('journal-summary', [
            'entri' => $entri,
            'ringkasan' => $this->ringkasan($entri),
            'tanggalJurnal' => $entri
                ? $this->formatTanggal($entri->tanggal)
                : null,
            'moods' => $entri
                ? $this->moodPada($akunId, $entri->tanggal)
                : collect(),
        ]);
    }

    private function akunId(): int
    {
        abort_unless(Auth::check(), 401);

        return (int) Auth::id();
    }

    private function entriTerbaru(int $akunId): ?object
    {
        return DB::table('entri_jurnal as e')
            ->leftJoin(
                'ringkasan_refleksi as r',
                'r.jurnal_id',
                '=',
                'e.id'
            )
            ->where('e.akun_id', $akunId)
            ->orderByDesc('e.tanggal')
            ->orderByDesc('e.created_at')
            ->orderByDesc('e.id')
            ->first([
                'e.id',
                'e.tanggal',
                'e.judul',
                'r.ringkasan',
            ]);
    }

    private function ringkasan(?object $entri): ?string
    {
        $ringkasan = trim(
            (string) ($entri->ringkasan ?? '')
        );

        return $ringkasan === '' ? null : $ringkasan;
    }

    private function moodPada(
        int $akunId,
        string $tanggal
    ): Collection {
        return DB::table('catatan_mood as c')
            ->join('skala_mood as s', 's.id', '=', 'c.skala_id')
            ->join(
                'label_emosi as l',
                'l.id',
                '=',
                'c.label_emosi_id'
            )
            ->where('c.akun_id', $akunId)
            ->where('c.tanggal', $tanggal)
            ->orderBy('c.created_at')
            ->orderBy('c.id')
            ->get([
                'l.nama as label',
                's.nilai',
                's.deskripsi',
            ]);
    }

    private function formatTanggal(string $tanggal): string
    {
        return CarbonImmutable::parse($tanggal)
            ->locale('id')
            ->translatedFormat('j F Y');
    }

    /*
    |--------------------------------------------------------------------------
    | UC-4.2 Refleksi Harian
    |--------------------------------------------------------------------------
    */

    /**
     * loadKategoriPertanyaan()
     *
     * Memuat kategori dan pertanyaan refleksi.
     */
    public function loadKategoriPertanyaan(): View
    {
        $daftarPertanyaan =
            RefleksiHarian::ambilDaftarPertanyaan();

        return view('refleksi-harian', [
            'daftarPertanyaan' => $daftarPertanyaan,
        ]);
    }

    /**
     * simpanRefleksi($jawaban)
     *
     * Memproses jawaban yang dikirim pengguna.
     */
    public function simpanRefleksi(
        Request $request
    ): RedirectResponse {
        $data = $request->validate([
            'kategori' => [
                'required',
                'string',
                'max:100',
            ],
            'jawaban' => [
                'required',
                'array',
                'min:1',
            ],
            'jawaban.*' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        try {
            $daftarPertanyaan =
                RefleksiHarian::ambilDaftarPertanyaan();

            // Memastikan kategori berasal dari daftar yang tersedia.
            $kategori = collect($daftarPertanyaan)
                ->firstWhere('kategori', $data['kategori']);

            if ($kategori === null) {
                return $this->tampilkanPesanError(
                    'Kategori refleksi tidak ditemukan.'
                );
            }

            // Hanya menerima ID pertanyaan dari kategori terpilih.
            $idPertanyaan = collect(
                $kategori['pertanyaan'] ?? []
            )->pluck('id')->map(fn ($id) => (string) $id)
                ->all();

            $jawaban = collect($data['jawaban'])
                ->only($idPertanyaan)
                ->map(fn ($value) => trim((string) $value))
                ->filter(fn ($value) => $value !== '')
                ->all();

            if (empty($jawaban)) {
                return $this->tampilkanPesanError(
                    'Isi setidaknya satu jawaban refleksi.'
                );
            }

            $akunId = $this->akunId();

            $tanggal = now('Asia/Jakarta')->toDateString();

            // Menyimpan jawaban sementara melalui Model.
            RefleksiHarian::simpanDataRefleksi(
                $akunId,
                $tanggal,
                [
                    'kategori' => $data['kategori'],
                    'jawaban' => $jawaban,
                ]
            );

            return redirect()->route(
                'refleksi.konfirmasi'
            );

        } catch (\Throwable $exception) {
            report($exception);

            return $this->tampilkanPesanError(
                'Refleksi gagal disimpan. Silakan coba kembali.'
            );
        }
    }

    /**
     * tampilkanHalamanKonfirmasi()
     *
     * Menampilkan konfirmasi setelah penyimpanan.
     */
    public function tampilkanHalamanKonfirmasi():
        View|RedirectResponse
    {
        $akunId = $this->akunId();

        $tanggal = now('Asia/Jakarta')->toDateString();

        $rangkasan = RefleksiHarian::ambilDataRangkasan(
            $akunId,
            $tanggal
        );

        if ($rangkasan === null) {
            return $this->tampilkanPesanError(
                'Data refleksi belum tersedia.'
            );
        }

        return view('refleksi-konfirmasi');
    }

    /**
     * tampilkanPesanError()
     *
     * Menampilkan pesan jika proses gagal.
     */
    public function tampilkanPesanError(
        string $pesan = 'Terjadi kesalahan saat memproses refleksi.'
    ): RedirectResponse {
        return redirect()
            ->route('refleksi.form')
            ->with('error', $pesan);
    }

    /**
     * tampilkanHalamanRangkasan()
     *
     * Menampilkan halaman rangkuman refleksi.
     */
    public function tampilkanHalamanRangkasan():
        View|RedirectResponse
    {
        $akunId = $this->akunId();

        $tanggal = now('Asia/Jakarta')->toDateString();

        $dataRefleksi = RefleksiHarian::ambilDataRangkasan(
            $akunId,
            $tanggal
        );

        if ($dataRefleksi === null) {
            return $this->tampilkanPesanError(
                'Data rangkuman refleksi tidak ditemukan.'
            );
        }

        $daftarPertanyaan =
            RefleksiHarian::ambilDaftarPertanyaan();

        $kategori = collect($daftarPertanyaan)
            ->firstWhere(
                'kategori',
                $dataRefleksi['kategori']
            );

        $jawabanUntukTampilan = [];

        foreach ($kategori['pertanyaan'] ?? [] as $pertanyaan) {
            $id = (string) $pertanyaan['id'];

            if (isset($dataRefleksi['jawaban'][$id])) {
                $jawabanUntukTampilan[] = [
                    'pertanyaan' => $pertanyaan['teks'],
                    'jawaban' => $dataRefleksi['jawaban'][$id],
                ];
            }
        }

        return view('rangkasan-refleksi', [
            'rangkasan' => $dataRefleksi,
            'jawaban' => $jawabanUntukTampilan,
        ]);
    }
}
