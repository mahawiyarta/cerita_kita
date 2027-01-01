<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Dikerjakan oleh: Asha
class SesiDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Seeder ini hanya untuk database lokal atau pengujian.');
        }

        DB::transaction(function () {
            $account = DB::table('akun_pengguna')->where('email', 'asha@example.test')
                ->where('peran', 'mahasiswa')->lockForUpdate()->first();
            if (! $account) {
                throw new \RuntimeException('Akun demo asha@example.test belum tersedia.');
            }

            $session = DB::table('sesi_konsultasi')->where('pengguna_id', $account->id)
                ->orderByDesc('id')->first();
            if (! $session) {
                throw new \RuntimeException('Akun demo harus sudah memiliki satu sesi sebagai acuan.');
            }

            $schedule = DB::table('jadwal_praktik')->where('psikolog_id', $session->psikolog_id)
                ->where('hari', 'Kamis')->where('durasi_sesi_menit', 60)->lockForUpdate()->first();
            if (! $schedule) {
                throw new \RuntimeException('Jadwal praktik Kamis 60 menit untuk psikolog demo belum tersedia.');
            }

            $today = CarbonImmutable::today('Asia/Jakarta');
            $date = $today->addDays(2)->next('Thursday');
            $starts = $date->setTimeFromTimeString($schedule->jam_mulai);
            $slots = [];
            foreach ([0, 1, 2] as $offset) {
                $start = $starts->addHours($offset);
                $end = $start->addHour();
                if ($end->format('H:i:s') > $schedule->jam_selesai) {
                    throw new \RuntimeException('Jadwal demo memerlukan tiga slot berurutan.');
                }
                $attributes = [
                    'jadwal_praktik_id' => $schedule->id,
                    'tanggal' => $date->toDateString(),
                    'jam_mulai' => $start->format('H:i:s'),
                ];
                $existing = DB::table('slot_waktu')->where($attributes)->first();
                if ($existing) {
                    $this->command->info('Slot pada tanggal demo sudah ada. Data lama dipertahankan.');

                    return;
                }
                $slots[] = $attributes + ['jam_selesai' => $end->format('H:i:s')];
            }

            foreach ($slots as $i => $slot) {
                $id = DB::table('slot_waktu')->insertGetId($slot + ['status' => $i === 0 ? 'terpesan' : 'tersedia']);
                if ($i === 0) {
                    $sessionId = DB::table('sesi_konsultasi')->insertGetId([
                        'pengguna_id' => $account->id,
                        'psikolog_id' => $session->psikolog_id,
                        'slot_waktu_id' => $id,
                        'tarif_sesi_id' => $session->tarif_sesi_id,
                        'jenis_sesi' => $session->jenis_sesi,
                        'status' => 'Terkonfirmasi',
                        'waktu_mulai' => $starts,
                        'waktu_selesai' => $starts->addHour(),
                        'batas_pembayaran' => $starts->subHour(),
                    ]);
                    DB::table('catatan_sesi')->insert(['sesi_id' => $sessionId, 'isi' => 'Sesi demo untuk pengujian.']);
                }
            }
            $this->command->info('Sesi demo dan dua slot alternatif tersedia pada '.$date->toDateString().'.');
        });
    }
}
