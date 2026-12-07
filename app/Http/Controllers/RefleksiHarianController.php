<?php

// Dikerjakan oleh: Fachry Fariska Ilham 

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RefleksiHarianController extends Controller
{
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
