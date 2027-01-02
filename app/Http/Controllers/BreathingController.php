<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\MusikRelaksasi;
use App\Models\PanduanDurasiPernapasan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BreathingController extends Controller
{
    private const SESSION_KEY = 'breathing_session_id';

    public function showBreathingSpace(Request $request): View
    {
        $guides = PanduanDurasiPernapasan::query()
            ->orderBy('id')
            ->get();
        $selectedGuide = $guides->firstWhere(
            'id',
            (int) $request->query('guide'),
        ) ?? $guides->first();
        $musicId = $request->query('music');
        $music = is_string($musicId) || is_int($musicId)
            ? MusikRelaksasi::query()->find($musicId)
            : null;
        $disk = Storage::disk('public');
        $musicAudioUrl = $music !== null
            && MusikRelaksasi::isSafeAudioPath($music->audio_path)
            && $disk->exists($music->audio_path)
                ? $disk->url($music->audio_path)
                : null;

        return view('breathing-space', [
            'guides' => $guides,
            'guidePhases' => $guides
                ->map(fn (PanduanDurasiPernapasan $guide): array => [
                    'id' => $guide->id,
                    'tarik' => $guide->tarik_detik,
                    'tahan' => $guide->tahan_detik,
                    'hembus' => $guide->hembus_detik,
                ])
                ->values(),
            'selectedGuide' => $selectedGuide,
            'musics' => MusikRelaksasi::availableForPlayback(),
            'music' => $musicAudioUrl === null ? null : $music,
            'musicAudioUrl' => $musicAudioUrl,
        ]);
    }

    public function nextStep(Request $request): JsonResponse|Response
    {
        $validated = $request->validate([
            'guide_id' => ['sometimes', 'integer', 'exists:panduan_durasi_pernapasan,id'],
        ]);
        $guide = isset($validated['guide_id'])
            ? PanduanDurasiPernapasan::query()->find($validated['guide_id'])
            : PanduanDurasiPernapasan::query()->orderBy('id')->first();

        if ($guide === null) {
            return response()->json([
                'message' => 'Panduan pernapasan belum tersedia.',
            ], 503);
        }

        $account = Auth::user();
        $sessionId = DB::table('sesi_pernapasan')->insertGetId([
            'akun_id' => $account instanceof AkunPengguna ? $account->getKey() : null,
            'panduan_id' => $guide->id,
            'mulai_at' => now(),
            'selesai_at' => null,
            'durasi_detik' => 0,
            'status' => 'berlangsung',
        ]);

        $request->session()->put(self::SESSION_KEY, $sessionId);

        return response()->json([
            'message' => 'Latihan pernapasan dimulai.',
        ], 201);
    }

    public function finishExercise(Request $request): JsonResponse|Response
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'in:selesai,dihentikan'],
        ]);
        $status = $validated['status'] ?? 'selesai';
        $sessionId = $request->session()->get(self::SESSION_KEY);

        if ($sessionId === null) {
            return response()->json([
                'message' => 'Tidak ada sesi pernapasan yang sedang berlangsung.',
            ], 409);
        }

        $breathingSession = DB::table('sesi_pernapasan')
            ->where('id', $sessionId)
            ->first();

        if ($breathingSession === null) {
            $request->session()->forget(self::SESSION_KEY);

            return response()->json([
                'message' => 'Sesi pernapasan tidak ditemukan.',
            ], 409);
        }

        $finishedAt = now();
        $duration = max(
            0,
            $finishedAt->getTimestamp()
                - Carbon::parse($breathingSession->mulai_at)->getTimestamp(),
        );

        DB::table('sesi_pernapasan')
            ->where('id', $sessionId)
            ->whereNull('selesai_at')
            ->update([
                'selesai_at' => $finishedAt,
                'durasi_detik' => $duration,
                'status' => $status,
            ]);

        $request->session()->put('breathing_last_duration', $duration);
        $request->session()->put('breathing_last_status', $status);
        $request->session()->forget(self::SESSION_KEY);

        return response()->noContent();
    }
}
