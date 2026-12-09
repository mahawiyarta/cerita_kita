<?php
namespace App\Http\Controllers;
use App\Models\AkunPengguna;
use App\Models\DiskonMahasiswa;
use App\Models\Pembayaran;
use App\Models\SesiKonsultasi;
use App\Models\TarifSesi;
use App\Services\ConsultationBookingService;
use App\Services\DummyPaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function __construct(private ConsultationBookingService $booking, private DummyPaymentGateway $gateway) {}

    public function summary($sesiId)
    {
        $sesi = SesiKonsultasi::findOrFail($sesiId);
        $this->booking->assertOwner($sesi);
        $this->booking->expireDue((int) $sesi->slot_waktu_id);
        $sesi->refresh();
        $pembayaran = Pembayaran::where('sesi_id', $sesi->id)->latest('id')->first();
        if ($pembayaran && ($sesi->status !== 'Menunggu Pembayaran' || $pembayaran->status === 'Menunggu')) {
            return $this->instruction($sesi, $pembayaran);
        }
        abort_unless($sesi->status === 'Menunggu Pembayaran', 409, 'Sesi tidak dapat dibayar.');
        return view('detail_pembayaran', ['sesi' => $sesi, 'rincian' => $this->calculate($sesi)]);
    }

    public function pay($sesiId, $metode)
    {
        abort_unless(app()->environment('local', 'testing'), 403, 'Pembayaran dummy hanya untuk pengujian lokal.');
        Validator::make(['metode' => $metode], ['metode' => 'required|in:qris_gpn,e_wallet,virtual_account'])->validate();
        $result = DB::transaction(function () use ($sesiId, $metode) {
            [$sesi, $slot] = $this->booking->lockSession($sesiId);
            $this->booking->assertOwner($sesi);
            if ($this->booking->expireLocked($sesi, $slot)) return null;
            abort_unless($sesi->status === 'Menunggu Pembayaran', 409, 'Sesi tidak dapat dibayar.');
            abort_unless($slot->status === 'ditahan' && (int) $slot->ditahan_oleh === (int) $sesi->pengguna_id, 409, 'Slot tidak lagi ditahan.');
            $existing = Pembayaran::where('sesi_id', $sesi->id)->where('status', 'Menunggu')->first();
            if ($existing) return [$sesi, $existing];
            $rincian = $this->calculate($sesi);
            $pembayaran = Pembayaran::create(array_merge($rincian, [
                'sesi_id' => $sesi->id, 'metode' => $metode, 'status' => 'Menunggu',
                'kedaluwarsa_at' => $sesi->batas_pembayaran,
            ]));
            $pembayaran->update(['gateway_ref' => $this->gateway->createCharge($metode)]);
            return [$sesi, $pembayaran];
        }, 3);
        // Batalkan transaksi bisnis secara normal agar update kedaluwarsa tidak ter-rollback.
        if ($result === null) abort(409, 'Batas pembayaran telah habis.');
        return $this->instruction(...$result);
    }

    public function handleCallback($payload)
    {
        // Simulasi hanya lokal, tetap melalui sesi login dan CSRF web.
        abort_unless(app()->environment('local', 'testing'), 403);
        $data = Validator::make($payload, [
            'gateway_ref' => 'required|string|max:100',
            'status' => 'required|in:Lunas,Gagal,Cek',
        ])->validate();
        $initial = Pembayaran::where('gateway_ref', $data['gateway_ref'])->firstOrFail();
        [$sesi, $pembayaran] = DB::transaction(function () use ($data, $initial) {
            [$sesi, $slot] = $this->booking->lockSession($initial->sesi_id);
            $this->booking->assertOwner($sesi);
            $pembayaran = Pembayaran::lockForUpdate()->findOrFail($initial->id);
            if ($this->booking->expireLocked($sesi, $slot)) return [$sesi, $pembayaran->refresh()];
            // Callback berulang atau callback transaksi lama tidak mengubah hasil akhir.
            if ($pembayaran->status !== 'Menunggu' || $sesi->status !== 'Menunggu Pembayaran' || $data['status'] === 'Cek') {
                return [$sesi, $pembayaran];
            }
            if ($data['status'] === 'Gagal') {
                $pembayaran->update(['status' => 'Gagal']);
                return [$sesi, $pembayaran];
            }
            abort_unless($slot->status === 'ditahan' && (int) $slot->ditahan_oleh === (int) $sesi->pengguna_id, 409, 'Slot tidak lagi ditahan.');
            $pembayaran->update(['status' => 'Lunas', 'lunas_at' => now()]);
            $sesi->update(['status' => 'Menunggu Konfirmasi', 'batas_konfirmasi' => now()->addHours(24)]);
            // Slot tetap ditahan sampai UC-9.3 menerima/menolak; tidak lagi mengikuti timeout pembayaran.
            $slot->update(['ditahan_sampai' => null]);
            $akunPsikolog = DB::table('psikolog')->where('id', $sesi->psikolog_id)->value('akun_id');
            DB::table('notifikasi')->insert(['akun_id' => $akunPsikolog, 'sesi_id' => $sesi->id, 'isi' => 'Pembayaran lunas. Ada permintaan konsultasi baru yang menunggu konfirmasi.']);
            return [$sesi, $pembayaran];
        }, 3);
        return $this->instruction($sesi, $pembayaran);
    }

    private function calculate(SesiKonsultasi $sesi): array
    {
        $tarif = TarifSesi::findOrFail($sesi->tarif_sesi_id);
        $akun = AkunPengguna::findOrFail($sesi->pengguna_id);
        $awal = (float) $tarif->tarif_normal;
        $diskon = $akun->mahasiswa_terverifikasi ? DiskonMahasiswa::where('aktif', true)->orderBy('id')->first() : null;
        $potongan = 0;
        if ($diskon) {
            $jenis = strtolower(trim($diskon->jenis_diskon));
            $potongan = match ($jenis) {
                'persen', 'percentage', 'percent', 'persentase' => $awal * (float) $diskon->nilai / 100,
                'nominal', 'fixed', 'flat' => (float) $diskon->nilai,
                default => throw new \DomainException('Jenis diskon tidak dikenali: ' . $jenis),
            };
        }
        $potongan = round(max(0, min($awal, $potongan)), 2);
        return ['tarif_awal' => $awal, 'diskon_id' => $diskon?->id, 'diskon' => $potongan, 'total' => round($awal - $potongan, 2)];
    }

    private function instruction(SesiKonsultasi $sesi, Pembayaran $pembayaran)
    {
        return view('instruksi_pembayaran', [
            'sesi' => $sesi, 'pembayaran' => $pembayaran,
            'panduan' => $pembayaran->status === 'Lunas' ? $this->booking->preparation() : [],
        ]);
    }
}
