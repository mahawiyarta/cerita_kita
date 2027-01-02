<?php

namespace App\Http\Controllers;

use App\Models\MusikRelaksasi;
use App\Models\SesiPernapasan;
use App\Models\StatusPemutaranMusik;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MusikRelaksasiController extends Controller
{
    public function index(): View
    {
        return view('music', [
            'musics' => MusikRelaksasi::availableForPlayback(),
            'selectedMusicId' => null,
        ]);
    }

    public function show(MusikRelaksasi $music): View
    {
        return view('music', [
            'musics' => MusikRelaksasi::availableForPlayback(),
            'selectedMusicId' => $music->getKey(),
        ]);
    }

    public function playMusic(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'musik_id' => ['required', 'integer', 'exists:musik_relaksasi,id'],
            'posisi_detik' => ['sometimes', 'integer', 'min:0'],
        ]);

        return $this->storeStatus(
            $request,
            (int) $validated['musik_id'],
            'putar',
            (int) ($validated['posisi_detik'] ?? 0),
        );
    }

    public function control(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'musik_id' => ['required', 'integer', 'exists:musik_relaksasi,id'],
            'status' => ['required', 'string', 'in:putar,pause,lanjut,stop,ganti,selesai'],
            'posisi_detik' => ['sometimes', 'integer', 'min:0'],
        ]);

        return $this->storeStatus(
            $request,
            (int) $validated['musik_id'],
            $validated['status'],
            (int) ($validated['posisi_detik'] ?? 0),
        );
    }

    public function finish(Request $request): JsonResponse
    {
        $sessionId = $this->breathingSessionId($request);

        if ($sessionId !== null) {
            StatusPemutaranMusik::query()
                ->where('sesi_pernapasan_id', $sessionId)
                ->where('status', '!=', 'selesai')
                ->update([
                    'status' => 'selesai',
                    'updated_at' => now(),
                ]);
        }

        return response()->json([
            'message' => 'Pemutaran musik dihentikan.',
        ]);
    }

    private function storeStatus(
        Request $request,
        int $musicId,
        string $status,
        int $position,
    ): JsonResponse {
        $sessionId = $this->breathingSessionId($request);

        if ($sessionId === null) {
            return response()->json([
                'message' => 'Tidak ada sesi pernapasan yang sedang berlangsung.',
            ], 409);
        }

        if (! SesiPernapasan::query()->whereKey($sessionId)->exists()) {
            $request->session()->forget('breathing_session_id');

            return response()->json([
                'message' => 'Sesi pernapasan tidak ditemukan.',
            ], 409);
        }

        if (in_array($status, ['putar', 'ganti'], true)) {
            StatusPemutaranMusik::query()
                ->where('sesi_pernapasan_id', $sessionId)
                ->where('musik_id', '!=', $musicId)
                ->where('status', '!=', 'selesai')
                ->update([
                    'status' => 'selesai',
                    'updated_at' => now(),
                ]);
        }

        StatusPemutaranMusik::query()->updateOrCreate(
            [
                'sesi_pernapasan_id' => $sessionId,
                'musik_id' => $musicId,
            ],
            [
                'posisi_detik' => $position,
                'status' => $status,
                'updated_at' => now(),
            ],
        );

        return response()->json([
            'message' => 'Status pemutaran musik disimpan.',
        ], 201);
    }

    private function breathingSessionId(Request $request): ?int
    {
        $sessionId = $request->session()->get('breathing_session_id');

        return is_int($sessionId) ? $sessionId : null;
    }
}
