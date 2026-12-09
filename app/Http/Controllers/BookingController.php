<?php

namespace App\Http\Controllers;

use App\Models\SesiKonsultasi;
use App\Services\ConsultationBookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    // UC-6.3 Memesan Sesi Konsultasi
    public function store(
        Request $request,
        ScheduleController $schedule,
        ConsultationBookingService $booking
    ) {
        $akun = $booking->account();

        $data = $request->validate([
            'slot_waktu_id' => 'required|integer|exists:slot_waktu,id',
            'tarif_sesi_id' => 'required|integer|exists:tarif_sesi,id',
            'catatan' => 'nullable|string|max:500',
        ]);

        $sesi = $schedule->hold($data, $akun);

        $paymentUrl = url(
            '/bookings/' . $sesi->id . '/payment'
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sesi konsultasi berhasil dibuat.',
                'sesi' => $sesi,
                'payment_url' => $paymentUrl
            ], 201);
        }

        return redirect()->to($paymentUrl);
    }

    // Menampilkan hasil booking dan panduan persiapan
    public function success(
        $id,
        ConsultationBookingService $booking
    ) {
        $sesi = SesiKonsultasi::findOrFail($id);

        $booking->assertOwner($sesi);

        abort_unless(
            in_array($sesi->status, [
                'Menunggu Konfirmasi',
                'Terjadwal',
                'Selesai'
            ], true),
            409,
            'Pembayaran belum selesai.'
        );

        return response()->json([
            'message' => 'Booking berhasil.',
            'sesi' => $sesi,
            'panduan' => $booking->preparation()
        ]);
    }
}
