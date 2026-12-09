<?php
namespace App\Http\Controllers;
use App\Models\AkunPengguna;
use App\Models\SesiKonsultasi;
use App\Models\SlotWaktu;
use App\Models\TarifSesi;
use App\Services\ConsultationBookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    public function index(Request $request, $id, ConsultationBookingService $booking)
    {
        abort_unless(DB::table('psikolog')->where('id', $id)->exists(), 404);
        $data = $request->validate(['tanggal' => 'nullable|date_format:Y-m-d|after_or_equal:today']);
        $booking->expireDue();
        $query = SlotWaktu::query()->join('jadwal_praktik', 'jadwal_praktik.id', '=', 'slot_waktu.jadwal_praktik_id')
            ->where('jadwal_praktik.psikolog_id', $id)->where('slot_waktu.status', 'tersedia')
            ->where(function ($q) {
                $q->where('slot_waktu.tanggal', '>', now()->toDateString())
                    ->orWhere(function ($q) {
                        $q->where('slot_waktu.tanggal', now()->toDateString())->where('slot_waktu.jam_mulai', '>', now()->format('H:i:s'));
                    });
            });
        $kalender = (clone $query)->select('slot_waktu.tanggal')->distinct()->orderBy('slot_waktu.tanggal')->pluck('tanggal');
        if (!empty($data['tanggal'])) $query->where('slot_waktu.tanggal', $data['tanggal']);
        $slots = $query->select('slot_waktu.*')->orderBy('tanggal')->orderBy('jam_mulai')->get();
        return response()->json([
            'message' => $slots->isEmpty() ? 'Tidak ada slot tersedia.' : 'Jadwal tersedia.',
            'kalender' => $kalender, 'slots' => $slots,
            'tarif' => TarifSesi::where('psikolog_id', $id)->get(),
        ]);
    }

    // Dipanggil UC-6.3 agar penahanan slot dan pembuatan sesi satu transaksi.
    public function hold(array $data, AkunPengguna $akun): SesiKonsultasi
    {
        return app(ConsultationBookingService::class)->reserve($data, $akun);
    }
}
