<?php

namespace App\Http\Controllers;

use App\Models\CatatanMood;
use App\Models\EntriJurnal;
use App\Models\KunciEnkripsi;
use App\Models\PengaturanPrivasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// Dikerjakan oleh: Asha
class AnonymousModeController extends Controller
{
    public function status(Request $request): View
    {
        return view('anonymous-mode', [
            'active' => PengaturanPrivasi::query()->where('akun_id', $request->user()->getAuthIdentifier())
                ->where('mode_anonim', true)->exists(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $id = $request->user()->getAuthIdentifier();

        return response()->json([
            'mood' => CatatanMood::query()->where('akun_id', $id)->get(['tanggal', 'skala_id', 'label_emosi_id']),
            'jurnal' => EntriJurnal::query()->where('akun_id', $id)->get(['tanggal', 'judul', 'konten']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function activate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'konfirmasi' => ['accepted'],
            'key_reference' => ['required', 'uuid'],
        ]);
        $this->enkripsiData($request, $data['key_reference']);

        return response()->json(['redirect' => route('profile')]);
    }

    private function enkripsiData(Request $request, string $reference): void
    {
        // Perangkat mengenkripsi salinan lokal sebelum mengirim referensi ini.
        // Frasa sandi dan kunci enkripsi tetap berada di perangkat.
        $account = $request->user();
        $id = $account->getAuthIdentifier();

        DB::transaction(function () use ($account, $id, $reference) {
            $account->newQuery()->lockForUpdate()->findOrFail($id);
            $key = KunciEnkripsi::query()->firstOrNew(['akun_id' => $id, 'key_reference' => $reference]);
            $key->forceFill(['algoritma' => 'AES-256-GCM'])->save();

            $setting = PengaturanPrivasi::query()->firstOrNew(['akun_id' => $id]);
            $setting->forceFill(['mode_anonim' => true, 'updated_at' => now()])->save();
        });
    }
}
