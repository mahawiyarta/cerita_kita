<?php

namespace App\Http\Controllers;

use App\Models\Psikolog;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PsychologistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'jenis_sesi' => ['nullable', 'in:online,offline,hybrid'],
        ]);
        $query = Psikolog::with(['profilPraktik', 'spesialisasi', 'tarifSesi'])
            ->whereHas('profilPraktik')
            ->whereHas('tarifSesi');
        $keyword = trim($filters['search'] ?? '');
        if ($keyword !== '') {
            $pattern = '%' . $keyword . '%';
            $query->where(function ($q) use ($pattern) {
                $q->where('nama', 'ilike', $pattern)
                    ->orWhereHas('spesialisasi', function ($q) use ($pattern) {
                        $q->where('nama', 'ilike', $pattern);
                    })
                    ->orWhereHas('profilPraktik', function ($q) use ($pattern) {
                        $q->where('tag_utama', 'ilike', $pattern);
                    });
            });
        }
        $jenisSesi = $filters['jenis_sesi'] ?? null;
        if ($jenisSesi === 'hybrid') {
            foreach (['online', 'offline'] as $jenis) {
                $query->whereHas('tarifSesi', function ($q) use ($jenis) {
                    $q->whereRaw('LOWER(TRIM(jenis_sesi)) = ?', [$jenis]);
                });
            }
        } elseif ($jenisSesi !== null) {
            $query->whereHas('tarifSesi', function ($q) use ($jenisSesi) {
                $q->whereRaw('LOWER(TRIM(jenis_sesi)) = ?', [$jenisSesi]);
            });
        }
        $daftarPsikolog = $query->orderBy('id')->get();
        $diskon = $this->getDiskonAktif();
        $ratings = DB::table('ulasan')
            ->whereIn('psikolog_id', $daftarPsikolog->pluck('id'))
            ->selectRaw('psikolog_id, AVG(rating) AS rata_rating, COUNT(*) AS jumlah_ulasan')
            ->groupBy('psikolog_id')
            ->get()
            ->keyBy('psikolog_id');
        foreach ($daftarPsikolog as $psikolog) {
            $summary = $ratings->get($psikolog->id);
            $psikolog->setAttribute('rata_rating', $summary?->rata_rating !== null
                ? round((float) $summary->rata_rating, 1) : null);
            $psikolog->setAttribute('jumlah_ulasan', (int) ($summary?->jumlah_ulasan ?? 0));
            $this->getTarifMahasiswa($psikolog, $diskon);
        }
        return response()->json(['daftarPsikolog' => $daftarPsikolog]);
    }
    public function show(int $psikologId): JsonResponse
    {
        try {
            $dataPsikolog = Psikolog::with([
                'profilPraktik',
                'spesialisasi',
                'tarifSesi',
            ])->findOrFail($psikologId);
            $this->getTarifMahasiswa($dataPsikolog, $this->getDiskonAktif());
            $rating = $this->getRatingSummary($psikologId);
            $jumlahSlot = $this->countAvailable($psikologId);
            $jumlahSesi = DB::table('sesi_konsultasi')
                ->where('psikolog_id', $psikologId)
                ->whereRaw('LOWER(TRIM(status)) = ?', ['selesai'])
                ->count();
            $jadwalPenuh = $jumlahSlot === 0;
            return response()->json([
                'dataPsikolog' => $dataPsikolog,
                'rataRating' => $rating['rataRating'],
                'jumlahUlasan' => $rating['jumlahUlasan'],
                'jumlahSesi' => $jumlahSesi,
                'jumlahSlot' => $jumlahSlot,
                'jadwalPenuh' => $jadwalPenuh,
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'errorMessage' => 'Psikolog tidak ditemukan.',
            ], 404);
        } catch (QueryException $e) {
            report($e);
            return response()->json([
                'errorMessage' => 'Data psikolog gagal dimuat. Silakan coba lagi.',
            ], 500);
        }
    }
    public function indexPage(Request $request): View
    {
        $request->merge([
            'jenis_sesi' => $request->input('jenis_sesi') ?? 'online',
        ]);
        return view('psikolog', $this->index($request)->getOriginalContent());
    }
    public function showPage(int $id): View|Response
    {
        $response = $this->show($id);
        if ($response->getStatusCode() !== 200) {
            return response()->view(
                'psikolog-detail',
                array_merge($response->getOriginalContent(), [
                    'psikologId' => $id,
                    'errorStatus' => $response->getStatusCode(),
                ]),
                $response->getStatusCode()
            );
        }
        return view('psikolog-detail', $response->getOriginalContent());
    }
    private function getDiskonAktif(): ?object
    {
        $user = auth()->user();
        if ($user === null || $user->peran !== 'mahasiswa'
            || !filter_var($user->mahasiswa_terverifikasi, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }
        $diskon = DB::table('diskon_mahasiswa')
            ->where('aktif', true)
            ->orderBy('id')
            ->limit(2)
            ->get();
        return $diskon->count() === 1 ? $diskon->first() : null;
    }
    private function getTarifMahasiswa(Psikolog $psikolog, ?object $diskon): void
    {
        foreach ($psikolog->tarifSesi as $tarif) {
            $normal = (float) $tarif->tarif_normal;
            $potongan = 0.0;
            if ($diskon !== null) {
                $nilai = max(0, (float) $diskon->nilai);
                $jenis = strtolower(trim($diskon->jenis_diskon));
                $potongan = match ($jenis) {
                    'persen', 'persentase', 'percentage', 'percent'
                        => $normal * min($nilai, 100) / 100,
                    'nominal', 'fixed' => $nilai,
                    default => 0.0,
                };
            }
            $harga = round(max(0, $normal - $potongan), 2);
            $diterapkan = $harga < $normal;
            $tarif->setAttribute('tarif_mahasiswa', $diterapkan ? $harga : null);
            $tarif->setAttribute('tarif_tampil', $harga);
            $tarif->setAttribute('diskon_diterapkan', $diterapkan);
        }
    }
    private function getRatingSummary(int $psikologId): array
    {
        $summary = DB::table('ulasan')
            ->where('psikolog_id', $psikologId)
            ->selectRaw('AVG(rating) AS rata_rating, COUNT(*) AS jumlah_ulasan')
            ->first();
        return [
            'rataRating' => $summary->rata_rating !== null
                ? round((float) $summary->rata_rating, 1) : null,
            'jumlahUlasan' => (int) $summary->jumlah_ulasan,
        ];
    }
    private function countAvailable(int $psikologId): int
    {
        $sekarang = now('Asia/Jakarta')->toDateTimeString();
        return DB::table('slot_waktu as sw')
            ->join('jadwal_praktik as jp', 'jp.id', '=', 'sw.jadwal_praktik_id')
            ->where('jp.psikolog_id', $psikologId)
            ->whereRaw('LOWER(TRIM(sw.status)) = ?', ['tersedia'])
            ->whereRaw('(sw.tanggal + sw.jam_mulai) > ?', [$sekarang])
            ->whereNull('sw.ditahan_oleh')
            ->whereNull('sw.ditahan_sampai')
            ->count();
    }
}