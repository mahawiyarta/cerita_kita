<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('email', 254)->unique();
            $table->string('password_hash', 255);
            $table->string('peran', 20);
            $table->boolean('mahasiswa_terverifikasi')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('sesi_login', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained('akun_pengguna')->nullOnDelete();
            $table->boolean('is_anonymous')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('payload');
            $table->integer('last_activity');
            $table->index('user_id');
            $table->index('last_activity');
        });

        Schema::create('skala_mood', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('nilai')->unique();
            $table->string('deskripsi', 50);
        });

        Schema::create('label_emosi', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50);
            $table->boolean('is_utama')->default(false);
            $table->smallInteger('urutan')->default(0);
        });

        Schema::create('catatan_mood', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun_pengguna');
            $table->date('tanggal');
            $table->foreignId('skala_id')->constrained('skala_mood');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
            $table->unique(['akun_id', 'tanggal']);
        });

        Schema::create('catatan_mood_label_emosi', function (Blueprint $table) {
            $table->foreignId('catatan_mood_id')->constrained('catatan_mood')->cascadeOnDelete();
            $table->foreignId('label_emosi_id')->constrained('label_emosi');
            $table->primary(['catatan_mood_id', 'label_emosi_id']);
            $table->index('label_emosi_id');
        });

        Schema::create('streak_harian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->unique()->constrained('akun_pengguna');
            $table->integer('jumlah_hari');
            $table->date('tanggal_terakhir');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('panduan_durasi_pernapasan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->integer('tarik_detik');
            $table->integer('tahan_detik')->default(0);
            $table->integer('hembus_detik');
            $table->integer('durasi_latihan_detik')->nullable();
        });

        Schema::create('sesi_pernapasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->nullable()->constrained('akun_pengguna');
            $table->foreignId('panduan_id')->constrained('panduan_durasi_pernapasan');
            $table->timestamp('mulai_at');
            $table->timestamp('selesai_at')->nullable();
            $table->integer('durasi_detik');
            $table->string('status', 20);
        });

        Schema::create('musik_relaksasi', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 100);
            $table->string('deskripsi', 255);
            $table->string('audio_path', 255);
            $table->integer('durasi_detik');
        });

        Schema::create('status_pemutaran_musik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_pernapasan_id')->constrained('sesi_pernapasan');
            $table->foreignId('musik_id')->constrained('musik_relaksasi');
            $table->integer('posisi_detik');
            $table->string('status', 20);
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('mode_chat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50);
            $table->string('kode', 20);
            $table->text('deskripsi');
        });

        Schema::create('percakapan_ai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun_pengguna');
            $table->foreignId('mode_chat_id')->constrained('mode_chat');
            $table->string('status', 20);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_id')->constrained('percakapan_ai');
            $table->string('pengirim', 20);
            $table->text('isi');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('saran_balasan_cepat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesan_id')->constrained('pesan');
            $table->string('teks', 255);
            $table->smallInteger('urutan');
        });

        Schema::create('prompt_jurnal', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->text('teks');
        });

        Schema::create('draft_jurnal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun_pengguna');
            $table->date('tanggal');
            $table->string('judul', 150)->nullable();
            $table->text('konten')->nullable();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('entri_jurnal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun_pengguna');
            $table->foreignId('prompt_id')->nullable()->constrained('prompt_jurnal');
            $table->date('tanggal');
            $table->string('judul', 150);
            $table->text('konten');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('ringkasan_refleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_id')->unique()->constrained('entri_jurnal');
            $table->date('tanggal');
            $table->text('ringkasan');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('kategori_keputusan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->text('deskripsi')->nullable();
        });

        Schema::create('sesi_decision_support', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun_pengguna');
            $table->foreignId('kategori_id')->nullable()->constrained('kategori_keputusan');
            $table->string('status', 20);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('opsi_pertimbangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_decision_id')->constrained('sesi_decision_support');
            $table->string('nama', 150);
            $table->text('kelebihan');
            $table->text('kekurangan');
            $table->smallInteger('urutan');
        });

        Schema::create('rekomendasi_langkah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_decision_id')->constrained('sesi_decision_support');
            $table->text('isi');
            $table->smallInteger('urutan');
        });

        Schema::create('psikolog', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->unique()->constrained('akun_pengguna');
            $table->string('nama', 100);
            $table->integer('pengalaman_tahun');
            $table->text('bio');
            $table->string('lokasi_praktik', 255);
        });

        Schema::create('profil_praktik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psikolog_id')->unique()->constrained('psikolog');
            $table->text('pengalaman');
            $table->text('metode_terapi');
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('spesialisasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psikolog_id')->constrained('psikolog');
            $table->string('nama', 100);
        });

        Schema::create('tarif_sesi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psikolog_id')->constrained('psikolog');
            $table->string('jenis_sesi', 20);
            $table->integer('durasi_menit');
            $table->decimal('tarif_normal', 12, 2);
        });

        Schema::create('diskon_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('jenis_diskon', 20);
            $table->decimal('nilai', 12, 2);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('jadwal_praktik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psikolog_id')->constrained('psikolog');
            $table->string('hari', 10);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->integer('durasi_sesi_menit');
        });

        Schema::create('slot_waktu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_praktik_id')->constrained('jadwal_praktik');
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('status', 20);
            $table->foreignId('ditahan_oleh')->nullable()->constrained('akun_pengguna');
            $table->timestamp('ditahan_sampai')->nullable();
        });

        Schema::create('sesi_konsultasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('akun_pengguna');
            $table->foreignId('psikolog_id')->constrained('psikolog');
            $table->foreignId('slot_waktu_id')->constrained('slot_waktu');
            $table->foreignId('tarif_sesi_id')->constrained('tarif_sesi');
            $table->string('jenis_sesi', 20);
            $table->string('status', 30);
            $table->timestamp('waktu_mulai');
            $table->timestamp('waktu_selesai');
            $table->timestamp('dibuat_at')->useCurrent();
            $table->timestamp('batas_pembayaran');
            $table->timestamp('batas_konfirmasi')->nullable();
        });

        Schema::create('catatan_sesi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->unique()->constrained('sesi_konsultasi');
            $table->string('isi', 500);
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun_pengguna');
            $table->foreignId('sesi_id')->nullable()->constrained('sesi_konsultasi');
            $table->text('isi');
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('panduan_persiapan_sesi', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 100);
            $table->text('isi');
            $table->integer('urutan');
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('sesi_konsultasi');
            $table->foreignId('diskon_id')->nullable()->constrained('diskon_mahasiswa');
            $table->string('metode', 30);
            $table->decimal('tarif_awal', 12, 2);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('status', 20);
            $table->string('gateway_ref', 100)->nullable()->unique();
            $table->timestamp('kedaluwarsa_at');
            $table->timestamp('lunas_at')->nullable();
        });

        Schema::create('pengembalian_dana', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->unique()->constrained('pembayaran');
            $table->decimal('jumlah', 12, 2);
            $table->text('alasan');
            $table->string('status', 20);
            $table->string('gateway_ref', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('ulasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->unique()->constrained('sesi_konsultasi');
            $table->foreignId('psikolog_id')->constrained('psikolog');
            $table->foreignId('pengguna_id')->constrained('akun_pengguna');
            $table->smallInteger('rating');
            $table->text('komentar')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('catatan_hasil_sesi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->unique()->constrained('sesi_konsultasi');
            $table->text('ringkasan');
            $table->text('rekomendasi');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('profil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->unique()->constrained('akun_pengguna');
            $table->string('foto_path', 255)->nullable();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('pengaturan_privasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->unique()->constrained('akun_pengguna');
            $table->boolean('mode_anonim')->default(false);
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('kunci_enkripsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun_pengguna');
            $table->string('key_reference', 255);
            $table->string('algoritma', 50);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('file_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun_pengguna');
            $table->string('nama_file', 255);
            $table->string('format_file', 10);
            $table->string('file_path', 255);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach ([
            'file_data',
            'kunci_enkripsi',
            'pengaturan_privasi',
            'profil',
            'catatan_hasil_sesi',
            'ulasan',
            'pengembalian_dana',
            'pembayaran',
            'panduan_persiapan_sesi',
            'notifikasi',
            'catatan_sesi',
            'sesi_konsultasi',
            'slot_waktu',
            'jadwal_praktik',
            'diskon_mahasiswa',
            'tarif_sesi',
            'spesialisasi',
            'profil_praktik',
            'psikolog',
            'rekomendasi_langkah',
            'opsi_pertimbangan',
            'sesi_decision_support',
            'kategori_keputusan',
            'ringkasan_refleksi',
            'entri_jurnal',
            'draft_jurnal',
            'prompt_jurnal',
            'saran_balasan_cepat',
            'pesan',
            'percakapan_ai',
            'mode_chat',
            'status_pemutaran_musik',
            'musik_relaksasi',
            'sesi_pernapasan',
            'panduan_durasi_pernapasan',
            'streak_harian',
            'catatan_mood_label_emosi',
            'catatan_mood',
            'label_emosi',
            'skala_mood',
            'sesi_login',
            'akun_pengguna',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
