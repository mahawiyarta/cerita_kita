<?php

namespace App\Http\Controllers;

use App\Models\SesiKonsultasi;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Dikerjakan oleh: Asha
class ReviewController extends Controller
{
    public function create(Request $request, int $id): View|RedirectResponse
    {
        $session = SesiKonsultasi::query()->with('psikolog')->findOrFail($id);
        try {
            $this->authorizeReview($request, $session);
        } catch (ValidationException $error) {
            return redirect()->route('sesi-saya', ['tab' => 'selesai'])->withErrors($error->errors());
        }

        return view('reviews.create', compact('session'));
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $data = $this->validate($request);

        DB::transaction(function () use ($request, $id, $data) {
            $session = SesiKonsultasi::query()->lockForUpdate()->findOrFail($id);
            $this->authorizeReview($request, $session);
            $review = new Ulasan;
            $review->forceFill($data + [
                'sesi_id' => $session->id,
                'psikolog_id' => $session->psikolog_id,
                'pengguna_id' => $session->pengguna_id,
            ])->save();
        });

        return redirect()->route('sesi-saya', ['tab' => 'selesai'])->with('review_submitted', true);
    }

    private function validate(Request $request): array
    {
        return $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:2000'],
        ], ['rating.required' => 'Rating wajib diisi.']);
    }

    private function authorizeReview(Request $request, SesiKonsultasi $session): void
    {
        abort_unless((int) $request->user()->getAuthIdentifier() === (int) $session->pengguna_id, 404);

        if (strtolower($session->status) !== 'selesai' || Ulasan::query()->where('sesi_id', $session->id)->exists()) {
            throw ValidationException::withMessages(['rating' => 'Sesi belum selesai atau sudah diberi ulasan.']);
        }
    }
}
