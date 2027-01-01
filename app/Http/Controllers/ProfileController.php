<?php

namespace App\Http\Controllers;

use App\Models\PengaturanPrivasi;
use App\Models\Profil;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Dikerjakan oleh: Asha
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $account = $request->user();
        if (! $account instanceof Model || $account->getTable() !== 'akun_pengguna') {
            return $this->profilAnonim();
        }

        if ($this->isAnonymous($request)) {
            return $this->profilAnonim();
        }

        $history = $request->query('panel') === 'chat'
            ? DB::table('pesan')->join('percakapan_ai', 'pesan.percakapan_id', '=', 'percakapan_ai.id')
                ->where('percakapan_ai.akun_id', $account->getAuthIdentifier())
                ->orderByDesc('pesan.created_at')->orderByDesc('pesan.id')
                ->get(['pesan.isi', 'pesan.pengirim', 'pesan.created_at'])
            : null;

        return view('profile', [
            'history' => $history,
            'notifications' => DB::table('notifikasi')->where('akun_id', $account->getAuthIdentifier())
                ->orderByDesc('created_at')->limit(20)->get(['isi', 'created_at']),
            'name' => $account->nama,
            'email' => $account->email,
            'profilePhoto' => Profil::query()->where('akun_id', $account->getAuthIdentifier())->value('foto_path'),
            'anonymous' => false,
        ]);
    }

    public function edit(Request $request): View
    {
        abort_if($this->isAnonymous($request), 403);

        return view('profile-edit', [
            'name' => $request->user()->nama,
            'profilePhoto' => Profil::query()->where('akun_id', $request->user()->getAuthIdentifier())->value('foto_path'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_if($this->isAnonymous($request), 403);
        $data = $this->validate($request);
        $account = $request->user();
        $disk = Storage::disk('local');
        $photo = $request->file('foto')?->store('profile-photos', 'local');

        if ($request->hasFile('foto') && ! $photo) {
            return back()->withErrors(['foto' => 'Foto tidak dapat disimpan.'])->withInput();
        }

        try {
            $old = DB::transaction(function () use ($account, $data, $photo) {
                $locked = $account->newQuery()->lockForUpdate()->findOrFail($account->getAuthIdentifier());
                $locked::withoutTimestamps(fn () => $locked->forceFill(['nama' => $data['nama']])->save());
                if (! $photo) {
                    return null;
                }
                $profile = Profil::query()->firstOrNew(['akun_id' => $locked->getKey()]);
                $old = $profile->foto_path;
                $profile->forceFill(['foto_path' => $photo, 'updated_at' => now()])->save();

                return $old;
            });
        } catch (\Throwable $error) {
            if ($photo) {
                $disk->delete($photo);
            }
            throw $error;
        }

        if ($old) {
            $disk->delete($old);
        }

        return redirect()->route('profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function photo(Request $request): StreamedResponse
    {
        abort_if($this->isAnonymous($request), 403);
        $photo = Profil::query()->where('akun_id', $request->user()->getAuthIdentifier())->value('foto_path');
        abort_unless($photo && Storage::disk('local')->exists($photo), 404);

        return Storage::disk('local')->response($photo, headers: ['Cache-Control' => 'private, no-store']);
    }

    private function isAnonymous(Request $request): bool
    {
        return $request->session()->get('is_anonymous') ||
            PengaturanPrivasi::query()->where('akun_id', $request->user()->getAuthIdentifier())
                ->where('mode_anonim', true)->exists();
    }

    private function profilAnonim(): View
    {
        return view('profile', [
            'name' => 'Pengguna Anonim',
            'email' => null,
            'profilePhoto' => null,
            'anonymous' => true,
            'history' => null,
            'notifications' => collect(),
        ]);
    }

    private function validate(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
