<?php

namespace App\Http\Controllers;

use App\Models\JadwalPsikolog;
use App\Models\SesiKonsultasi;
use App\Models\SlotWaktu;
use App\Models\Ulasan;
use App\Services\ConsultationBookingService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Dikerjakan oleh: Asha E
class SessionController extends Controller
{
    public function index(Request $request): View
    {
        if ($id = $request->session()->get('rescheduled_session_id')) {
            $session = $this->ownedSessions($request)->with('psikolog')->find($id);
            if ($session) {
                $rating = Ulasan::query()->where('psikolog_id', $session->psikolog_id)->avg('rating');

                return view('sessions.rescheduled', ['session' => $this->present($session), 'rating' => $rating]);
            }
        }

        if ($id = $request->session()->get('cancelled_session_id')) {
            $session = $this->ownedSessions($request)->with('psikolog')->find($id);
            if ($session) {
                return view('sessions.cancelled', ['session' => $this->present($session)]);
            }
        }

        if ($request->session()->get('review_submitted')) {
            return view('reviews.thanks');
        }

        $tab = $request->query('tab') === 'selesai' ? 'selesai' : 'mendatang';
        $sessions = $this->ownedSessions($request)->with('psikolog')->withExists('ulasan')
            ->orderBy('waktu_mulai')->get()
            ->map(fn (SesiKonsultasi $session) => $this->present($session))
            ->where('tab', $tab);

        return view('sesi-saya', compact('tab', 'sessions'));
    }

    public function show(Request $request, int $id): View|RedirectResponse
    {
        $session = $this->ownedSessions($request)
            ->with(['psikolog' => fn ($query) => $query->withAvg('ulasan', 'rating')])
            ->withExists('ulasan')
            ->find($id);

        if ($session === null) {
            return redirect()->route('sesi-saya')->withErrors(['sesi' => 'Sesi tidak dapat ditampilkan.']);
        }

        return view('detail-sesi', [
            'session' => $this->present($session),
            'rating' => $session->psikolog->ulasan_avg_rating,
            'note' => DB::table('catatan_sesi')->where('sesi_id', $session->id)->value('isi'),
        ]);
    }

    public function editReschedule(Request $request, int $id): View|RedirectResponse
    {
        $session = $this->ownedSessions($request)->findOrFail($id);
        if (! $this->canChange($session)) {
            return redirect()->route('sesi-saya')->withErrors(['sesi' => 'Sesi ini sudah tidak bisa diubah.']);
        }
        // UC 6.4 menangani kedaluwarsa pembayaran setelah layanan pemesanan tersedia.
        if (class_exists(ConsultationBookingService::class)) {
            app(ConsultationBookingService::class)->expireDue();
        }

        $held = $request->session()->get("reschedule_slots.$id");
        $slots = $this->slotsFor($session)
            ->where('tanggal', '>=', now('Asia/Jakarta')->toDateString())
            ->whereNotIn('id', $this->occupiedSlots())
            ->orderBy('tanggal')->orderBy('jam_mulai')->get()
            ->filter(fn (SlotWaktu $slot) => $this->canHold($session, $slot, $held));
        $selected = $held ? $slots->firstWhere('id', $held) : null;

        $query = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $query['date'] ?? $selected?->tanggal ?? $slots->first()?->tanggal ?? now('Asia/Jakarta')->toDateString();
        $day = CarbonImmutable::parse($date, 'Asia/Jakarta');
        $month = $day->startOfMonth();
        $first = $month->startOfWeek(CarbonInterface::MONDAY);
        $last = $month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);
        $days = iterator_to_array(CarbonPeriod::create($first, $last));
        $availableDates = $slots->pluck('tanggal')->unique()->flip();

        return view('sessions.reschedule', [
            'session' => $session, 'slots' => $slots->where('tanggal', $date),
            'selected' => $selected, 'date' => $date, 'month' => $month,
            'days' => $days, 'availableDates' => $availableDates,
        ]);
    }

    public function holdRescheduleSlot(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['slot_id' => ['required', 'integer']]);
        $previous = $request->session()->get("reschedule_slots.$id");

        DB::transaction(function () use ($request, $id, $data, $previous) {
            [$session, $slots] = $this->lockSchedule($request, $id, [$data['slot_id'], $previous]);
            $slot = $slots->get($data['slot_id']);
            if (! $slot || ! $this->canHold($session, $slot, $previous) ||
                $this->occupiedSlots()->where('slot_waktu_id', $slot->id)->exists()) {
                throw ValidationException::withMessages(['slot_id' => 'Jadwal baru tidak tersedia.']);
            }

            $oldHold = $slots->get($previous);
            if ($oldHold && $oldHold->id !== $slot->id && $this->heldBy($oldHold, $session)) {
                $this->releaseSlot($oldHold);
            }
            $slot->forceFill([
                'status' => 'ditahan', 'ditahan_oleh' => $session->pengguna_id,
                'ditahan_sampai' => now('Asia/Jakarta')->addMinutes(15),
            ])->save();
        }, 3);

        $request->session()->put("reschedule_slots.$id", (int) $data['slot_id']);
        if ($request->expectsJson()) {
            return response()->json(['slot_id' => (int) $data['slot_id']]);
        }

        return redirect()->route('sesi-saya.edit-reschedule', $id);
    }

    public function reschedule(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['slot_id' => ['required', 'integer']]);

        DB::transaction(function () use ($request, $id, $data) {
            $account = $request->user();
            $account->newQuery()->lockForUpdate()->findOrFail($account->getAuthIdentifier());
            [$session, $slots] = $this->lockSchedule($request, $id, [$data['slot_id']]);
            $old = $slots->get($session->slot_waktu_id);
            $new = $slots->get($data['slot_id']);

            if (! $old || $old->status !== 'terpesan' || ! $new || $old->id === $new->id ||
                (int) $request->session()->get("reschedule_slots.$id") !== (int) $new->id ||
                ! $this->heldBy($new, $session) || ! $this->canHold($session, $new, $new->id) ||
                $this->occupiedSlots()->where('slot_waktu_id', $new->id)->exists()) {
                throw ValidationException::withMessages(['slot_id' => 'Jadwal baru tidak tersedia.']);
            }

            $start = $this->slotStart($new);
            $end = $this->slotEnd($new);
            if ($this->ownedSessions($request)->whereKeyNot($id)
                ->whereRaw('lower(status) not in (?, ?)', ['dibatalkan', 'selesai'])
                ->where('waktu_mulai', '<', $end)->where('waktu_selesai', '>', $start)->exists()) {
                throw ValidationException::withMessages(['slot_id' => 'Jadwal baru bentrok dengan sesi lain.']);
            }

            $session->forceFill([
                'slot_waktu_id' => $new->id, 'waktu_mulai' => $start, 'waktu_selesai' => $end,
            ])->save();
            $new->forceFill(['status' => 'terpesan', 'ditahan_oleh' => null, 'ditahan_sampai' => null])->save();
            $this->releaseSlot($old);
        }, 3);

        $request->session()->forget("reschedule_slots.$id");

        return redirect()->route('sesi-saya')->with('rescheduled_session_id', $id);
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        $request->validate(['konfirmasi' => ['accepted']]);

        DB::transaction(function () use ($request, $id) {
            $heldId = $request->session()->get("reschedule_slots.$id");
            [$session, $slots] = $this->lockSchedule($request, $id, [$heldId]);
            $slot = $slots->get($session->slot_waktu_id);
            if (! $slot || $slot->status !== 'terpesan') {
                throw ValidationException::withMessages(['sesi' => 'Slot sesi sudah berubah. Muat ulang daftar sesi.']);
            }
            $session->forceFill(['status' => 'Dibatalkan'])->save();
            $this->releaseSlot($slot);
            $held = $slots->get($heldId);
            if ($held && $this->heldBy($held, $session)) {
                $this->releaseSlot($held);
            }
        }, 3);

        $request->session()->forget("reschedule_slots.$id");

        return redirect()->route('sesi-saya', ['tab' => 'selesai'])->with('cancelled_session_id', $id);
    }

    private function validasiPembatalan(SesiKonsultasi $session): void
    {
        if (! $this->canChange($session)) {
            throw ValidationException::withMessages(['sesi' => 'Sesi ini sudah tidak bisa diubah.']);
        }
    }

    private function ownedSessions(Request $request): Builder
    {
        return SesiKonsultasi::query()->where('pengguna_id', $request->user()->getAuthIdentifier());
    }

    private function slotsFor(SesiKonsultasi $session): Builder
    {
        return SlotWaktu::query()->whereIn('jadwal_praktik_id',
            JadwalPsikolog::query()->select('id')->where('psikolog_id', $session->psikolog_id));
    }

    private function occupiedSlots(): Builder
    {
        return SesiKonsultasi::query()->select('slot_waktu_id')
            ->whereRaw('lower(status) not in (?, ?)', ['dibatalkan', 'selesai']);
    }

    private function lockSchedule(Request $request, int $id, array $slotIds): array
    {
        $initial = $this->ownedSessions($request)->findOrFail($id);
        $slotIds[] = $initial->slot_waktu_id;
        // Ikuti urutan kunci UC 6.4 dan periksa ulang sesi setelah slot terkunci.
        $slots = $this->slotsFor($initial)->whereIn('id', array_filter($slotIds))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $session = $this->ownedSessions($request)->lockForUpdate()->findOrFail($id);
        $this->validasiPembatalan($session);
        if ($session->slot_waktu_id !== $initial->slot_waktu_id || $session->psikolog_id !== $initial->psikolog_id) {
            throw ValidationException::withMessages(['sesi' => 'Jadwal berubah. Muat ulang daftar sesi.']);
        }

        return [$session, $slots];
    }

    private function canHold(SesiKonsultasi $session, SlotWaktu $slot, ?int $heldId): bool
    {
        $available = $slot->status === 'tersedia' ||
            ((int) $slot->id === $heldId && $this->heldBy($slot, $session)) ||
            ($slot->status === 'ditahan' && $slot->ditahan_sampai &&
                CarbonImmutable::parse($slot->getRawOriginal('ditahan_sampai'), 'Asia/Jakarta')->lte(now('Asia/Jakarta')));

        return $available && $slot->id !== $session->slot_waktu_id &&
            $this->slotStart($slot)->gt(now('Asia/Jakarta')) &&
            $this->slotEnd($slot)->gt($this->slotStart($slot)) &&
            $this->slotStart($slot)->diffInMinutes($this->slotEnd($slot)) ===
                $session->waktu_mulai->diffInMinutes($session->waktu_selesai);
    }

    private function heldBy(SlotWaktu $slot, SesiKonsultasi $session): bool
    {
        return $slot->status === 'ditahan' && (int) $slot->ditahan_oleh === (int) $session->pengguna_id &&
            $slot->ditahan_sampai && CarbonImmutable::parse($slot->getRawOriginal('ditahan_sampai'), 'Asia/Jakarta')->gt(now('Asia/Jakarta'));
    }

    private function slotStart(SlotWaktu $slot): CarbonImmutable
    {
        return CarbonImmutable::parse($slot->tanggal.' '.$slot->jam_mulai, 'Asia/Jakarta');
    }

    private function slotEnd(SlotWaktu $slot): CarbonImmutable
    {
        return CarbonImmutable::parse($slot->tanggal.' '.$slot->jam_selesai, 'Asia/Jakarta');
    }

    private function canChange(SesiKonsultasi $session): bool
    {
        return $this->isUpcoming($session) &&
            ! in_array(strtolower($session->status), ['menunggu pembayaran', 'menunggu konfirmasi'], true);
    }

    private function isUpcoming(SesiKonsultasi $session): bool
    {
        return ! in_array(strtolower($session->status), ['selesai', 'dibatalkan'], true) &&
            CarbonImmutable::parse($session->getRawOriginal('waktu_mulai'), 'Asia/Jakarta')
                ->gt(now('Asia/Jakarta'));
    }

    private function releaseSlot(SlotWaktu $slot): void
    {
        $slot->forceFill(['status' => 'tersedia', 'ditahan_oleh' => null, 'ditahan_sampai' => null])->save();
    }

    private function present(SesiKonsultasi $session): array
    {
        $active = $this->isUpcoming($session);

        return [
            'id' => $session->id,
            'psikolog' => $session->psikolog->nama,
            'tanggal' => $session->waktu_mulai->locale('id')->translatedFormat('l, j F Y'),
            'jam' => $session->waktu_mulai->format('H:i').' WIB',
            'jenis' => $session->jenis_sesi,
            'waktu_detail' => $session->waktu_mulai->format('H:i').' → '.$session->waktu_selesai->format('H:i').' WIB',
            'lokasi' => [strtolower($session->jenis_sesi) === 'online' ? 'Daring' : $session->psikolog->lokasi_praktik],
            'durasi' => (int) $session->waktu_mulai->diffInMinutes($session->waktu_selesai).' Menit',
            'status' => $session->status,
            'canChange' => $this->canChange($session),
            'tab' => $active ? 'mendatang' : 'selesai',
            'reviewable' => strtolower($session->status) === 'selesai' && ! $session->ulasan_exists,
            'reviewed' => (bool) $session->ulasan_exists,
        ];
    }
}
