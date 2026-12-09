<?php

// Dikerjakan oleh: Fachry Fariska Ilham

namespace App\Http\Controllers;

use App\Models\RefleksiHarian;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RefleksiHarianController extends Controller
{
    // =====================================================
    // UC-4.1 JOURNAL SUMMARY
    // =====================================================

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

    // =====================================================
    // UC-4.2 REFLEKSI HARIAN
    // =====================================================

    /**
     * Menampilkan kategori dan daftar pertanyaan refleksi.
     */
    public function loadKategoriPertanyaan(): View
    {
        $daftarPertanyaan = RefleksiHarian::ambilDaftarPertanyaan();

        return view('refleksi-harian', compact('daftarPertanyaan'));
    }

    /**
     * Menyimpan jawaban refleksi harian.
     */
    public function simpanRefleksi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kategori' => ['required', 'string'],
            'jawaban' => ['required', 'array', 'min:1'],
        ]);

        $daftarPertanyaan = RefleksiHarian::ambilDaftarPertanyaan();

        $kategori = collect($daftarPertanyaan)
            ->firstWhere('kategori', $data['kategori']);

        if (!$kategori) {
            return $this->tampilkanPesanError(
                'Kategori refleksi tidak ditemukan.'
            );
        }

        $idPertanyaanValid = collect($kategori['pertanyaan'] ?? [])
            ->pluck('id')
            ->all();

        $jawaban = array_intersect_key(
            $data['jawaban'],
            array_flip($idPertanyaanValid)
        );

        if (empty($jawaban)) {
            return $this->tampilkanPesanError(
                'Silakan isi minimal satu jawaban refleksi.'
            );
        }

        try {
            RefleksiHarian::simpanDataRefleksi(
                $this->akunId(),
                now()->toDateString(),
                [
                    'kategori' => $data['kategori'],
                    'jawaban' => $jawaban,
                ]
            );

            return redirect()->route('refleksi.konfirmasi');

        } catch (\Throwable $e) {
            report($e);

            return $this->tampilkanPesanError(
                'Gagal menyimpan refleksi. Silakan coba kembali.'
            );
        }
    }

    /**
     * Menampilkan halaman konfirmasi setelah penyimpanan.
     */
    public function tampilkanHalamanKonfirmasi(): View|RedirectResponse
    {
        $refleksi = RefleksiHarian::ambilDataRangkasan(
            $this->akunId(),
            now()->toDateString()
        );

        if (!$refleksi) {
            return $this->tampilkanPesanError(
                'Data refleksi belum tersedia.'
            );
        }

        return view('refleksi-konfirmasi', compact('refleksi'));
    }

    /**
     * Menampilkan pesan error kepada pengguna.
     */
    public function tampilkanPesanError(
        string $pesan = 'Terjadi kesalahan saat memproses refleksi.'
    ): RedirectResponse {
        return redirect()
            ->route('refleksi.form')
            ->withErrors(['refleksi' => $pesan]);
    }

    /**
     * Menampilkan rangkasan jawaban refleksi.
     */
    public function tampilkanHalamanRangkasan(): View|RedirectResponse
    {
        $refleksi = RefleksiHarian::ambilDataRangkasan(
            $this->akunId(),
            now()->toDateString()
        );

        if (!$refleksi) {
            return $this->tampilkanPesanError(
                'Data rangkasan refleksi belum tersedia.'
            );
        }

        $kategori = collect(RefleksiHarian::ambilDaftarPertanyaan())
            ->firstWhere('kategori', $refleksi['kategori']);

        $rangkasan = collect($kategori['pertanyaan'] ?? [])
            ->map(function ($pertanyaan) use ($refleksi) {
                return [
                    'pertanyaan' => $pertanyaan['teks'] ?? $pertanyaan['id'],
                    'jawaban' => $refleksi['jawaban'][$pertanyaan['id']] ?? '-',
                ];
            })
            ->values()
            ->all();

        return view(
            'rangkasan-refleksi',
            compact('refleksi', 'rangkasan')
        );
    }

    // =====================================================
    // HELPER UC-4.1
    // =====================================================

    private function akunId(): int
    {
        abort_unless(Auth::check(), 401);

        return (int) Auth::id();
    }

    private function entriTerbaru(int $akunId): ?object
    {
        return DB::table('entri_jurnal as e')
            ->leftJoin('ringkasan_refleksi as r', 'r.jurnal_id', '=', 'e.id')
            ->where('e.akun_id', $akunId)
            ->orderByDesc('e.tanggal')
            ->orderByDesc('e.created_at')
            ->orderByDesc('e.id')
            ->first(['e.id', 'e.tanggal', 'e.judul', 'r.ringkasan']);
    }

    private function ringkasan(?object $entri): ?string
    {
        $ringkasan = trim((string) ($entri->ringkasan ?? ''));

        return $ringkasan === '' ? null : $ringkasan;
    }

    private function moodPada(int $akunId, string $tanggal): Collection
    {
        return DB::table('catatan_mood as c')
            ->join('skala_mood as s', 's.id', '=', 'c.skala_id')
            ->join('label_emosi as l', 'l.id', '=', 'c.label_emosi_id')
            ->where('c.akun_id', $akunId)
            ->where('c.tanggal', $tanggal)
            ->orderBy('c.created_at')
            ->orderBy('c.id')
            ->get(['l.nama as label', 's.nilai', 's.deskripsi']);
    }

    private function formatTanggal(string $tanggal): string
    {
        return CarbonImmutable::parse($tanggal)
            ->locale('id')
            ->translatedFormat('j F Y');
    }
}