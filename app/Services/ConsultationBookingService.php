<?php
namespace App\Services;
use App\Models\AkunPengguna;
use App\Models\Pembayaran;
use App\Models\SesiKonsultasi;
use App\Models\SlotWaktu;
use App\Models\TarifSesi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ConsultationBookingService
{
    public function account(): AkunPengguna
    {
        $user = auth()->user();
        abort_unless($user && $user->getTable() === 'akun_pengguna', 403, 'Login dengan akun pengguna terlebih dahulu.');
        $akun = AkunPengguna::findOrFail($user->getAuthIdentifier());
        abort_unless($akun->peran === 'mahasiswa', 403);
        return $akun;
    }

    // Semua transaksi memakai urutan lock: slot -> sesi -> pembayaran.
    public function lockSession($id): array
    {
        $initial = SesiKonsultasi::findOrFail($id);
        $slot = SlotWaktu::lockForUpdate()->findOrFail($initial->slot_waktu_id);
        $sesi = SesiKonsultasi::lockForUpdate()->findOrFail($id);
        abort_unless((int) $slot->id === (int) $sesi->slot_waktu_id, 409, 'Slot berubah, coba lagi.');
        return [$sesi, $slot];
    }

    public function assertOwner(SesiKonsultasi $sesi): void
    {
        abort_unless((int) $sesi->pengguna_id === (int) $this->account()->id, 403);
    }

    public function expireLocked(SesiKonsultasi $sesi, SlotWaktu $slot): bool
    {
        if ($sesi->status !== 'Menunggu Pembayaran' || now()->lt($sesi->batas_pembayaran)) {
            return false;
        }
        Pembayaran::where('sesi_id', $sesi->id)->where('status', 'Menunggu')->update(['status' => 'Kedaluwarsa']);
        $last = Pembayaran::where('sesi_id', $sesi->id)->latest('id')->first();
        if ($last && $last->status === 'Gagal') {
            $last->update(['status' => 'Kedaluwarsa']);
        }
        $sesi->update(['status' => 'Dibatalkan']);
        if ($slot->status === 'ditahan' && (int) $slot->ditahan_oleh === (int) $sesi->pengguna_id) {
            $slot->update(['status' => 'tersedia', 'ditahan_oleh' => null, 'ditahan_sampai' => null]);
        }
        return true;
    }

    public function expireDue(?int $slotId = null): int
    {
        $query = SesiKonsultasi::where('status', 'Menunggu Pembayaran')->where('batas_pembayaran', '<=', now());
        if ($slotId !== null) $query->where('slot_waktu_id', $slotId);
        $count = 0;
        $query->select('id')->chunkById(100, function ($rows) use (&$count) {
            foreach ($rows as $row) {
                $count += (int) DB::transaction(function () use ($row) {
                    [$sesi, $slot] = $this->lockSession($row->id);
                    return $this->expireLocked($sesi, $slot);
                }, 3);
            }
        });
        return $count;
    }

    public function reserve(array $data, AkunPengguna $akun): SesiKonsultasi
    {
        $this->expireDue((int) $data['slot_waktu_id']);
        return DB::transaction(function () use ($data, $akun) {
            $slot = SlotWaktu::lockForUpdate()->findOrFail($data['slot_waktu_id']);
            $jadwal = DB::table('jadwal_praktik')->where('id', $slot->jadwal_praktik_id)->first();
            $tarif = TarifSesi::findOrFail($data['tarif_sesi_id']);
            abort_unless($jadwal && (int) $jadwal->psikolog_id === (int) $tarif->psikolog_id, 422, 'Tarif dan jadwal harus milik psikolog yang sama.');
            $mulai = Carbon::parse($slot->tanggal . ' ' . $slot->jam_mulai);
            $selesai = Carbon::parse($slot->tanggal . ' ' . $slot->jam_selesai);
            abort_unless($mulai->isFuture() && $selesai->gt($mulai), 422, 'Jadwal tidak valid atau sudah lewat.');
            abort_unless((int) $mulai->diffInMinutes($selesai) === (int) $tarif->durasi_menit, 422, 'Durasi tarif tidak sesuai slot.');
            abort_unless($slot->status === 'tersedia', 409, 'Slot sudah diambil pengguna lain.');
            abort_if(SesiKonsultasi::where('slot_waktu_id', $slot->id)->whereIn('status', ['Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Terjadwal'])->exists(), 409, 'Slot sudah dipesan.');
            $batas = now()->addMinutes(15);
            $slot->update(['status' => 'ditahan', 'ditahan_oleh' => $akun->id, 'ditahan_sampai' => $batas]);
            $sesi = SesiKonsultasi::create([
                'pengguna_id' => $akun->id, 'psikolog_id' => $tarif->psikolog_id,
                'slot_waktu_id' => $slot->id, 'tarif_sesi_id' => $tarif->id,
                'jenis_sesi' => $tarif->jenis_sesi, 'status' => 'Menunggu Pembayaran',
                'waktu_mulai' => $mulai, 'waktu_selesai' => $selesai,
                'batas_pembayaran' => $batas,
            ]);
            if (filled($data['catatan'] ?? null)) {
                DB::table('catatan_sesi')->insert(['sesi_id' => $sesi->id, 'isi' => $data['catatan']]);
            }
            return $sesi;
        }, 3);
    }

    public function preparation(): array
    {
        return DB::table('panduan_persiapan_sesi')->orderBy('urutan')->get()->all();
    }
}
