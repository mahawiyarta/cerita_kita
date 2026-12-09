<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BreathingController extends Controller
{
    private const SESSION_KEY = 'breathing_session_id';

    public function index(): View
    {
        return view('breathing-space');
    }

    public function start(Request $request): JsonResponse|Response
    {
        $guide = DB::table('panduan_durasi_pernapasan')
            ->where('nama', 'Pernapasan Terpandu')
            ->first();

        if ($guide === null) {
            return response()->json([
                'message' => 'Panduan pernapasan belum tersedia.',
            ], 503);
        }

        // shortcut: keep sessions anonymous until login uses akun_pengguna.
        $sessionId = DB::table('sesi_pernapasan')->insertGetId([
            'akun_id' => null,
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

    public function finish(Request $request): JsonResponse|Response
    {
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
                'status' => 'selesai',
            ]);

        $request->session()->forget(self::SESSION_KEY);

        return response()->noContent();
    }
}
