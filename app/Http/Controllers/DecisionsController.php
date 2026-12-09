<?php

// Dikerjakan untuk: UC-5.1 Decision & Crisis Support

namespace App\Http\Controllers;

use App\Models\KategoriKeputusan;
use App\Models\OpsiPertimbangan;
use App\Models\RekomendasiLangkah;
use App\Models\SesiDecisionSupport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class DecisionsController extends Controller
{
    private const PESAN_GAGAL =
        'Sesi Decision Support gagal dibuat. Silakan coba lagi.';

    private const PESAN_REKOMENDASI_GAGAL =
        'Rekomendasi langkah gagal dibuat. Silakan coba lagi.';

    /**
     * Membuat sesi Decision Support dan mengembalikan daftar kategori.
     * Sequence Diagram UC-5.1: startSession(Request)
     */
    public function startSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kategori_id' => [
                'nullable',
                'integer',
                'exists:kategori_keputusan,id',
            ],
        ]);

        $akunId = $this->akunId();

        $kategoriId = isset($validated['kategori_id'])
            ? (int) $validated['kategori_id']
            : null;

        try {
            // Operasi pembuatan sesi.
            $sesi = DB::transaction(function () use (
                $akunId,
                $kategoriId
            ) {
                return SesiDecisionSupport::buatSesi(
                    $akunId,
                    $kategoriId
                );
            });

            // Operasi pengambilan kategori.
            $daftarKategori = KategoriKeputusan::findAll();
        } catch (Throwable $e) {
            Log::error('Gagal membuat sesi Decision Support.', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => self::PESAN_GAGAL,
                'message' => self::PESAN_GAGAL,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'sesi' => [
                'id' => $sesi->id,
                'akun_id' => $sesi->akun_id,
                'kategori_id' => $sesi->kategori_id,
                'status' => $sesi->status,
                'created_at' => $sesi->created_at
                    ?->toIso8601String(),
            ],
            'daftarKategori' => $daftarKategori,
        ], 201);
    }

    /**
     * Menampilkan form Timbang Keputusan.
     * Sequence Diagram UC-5.1:
     * tampilkanFormTimbangKeputusan(daftarKategori)
     */
    public function tampilkanFormTimbangKeputusan(
        Request $request
    ): View {
        $akunId = $this->akunId();

        $sesi = $this->sesiDariRequest($request, $akunId);

        if ($sesi === null) {
            $sesi = SesiDecisionSupport::sesiAktifTerakhir($akunId);
        }

        $daftarKategori = KategoriKeputusan::findAll();

        $opsi = $sesi !== null
            ? $sesi->daftarOpsi()
            : collect();

        $mode = ($opsi->isNotEmpty()
            && ! $request->boolean('edit'))
                ? 'ringkasan'
                : 'form';

        return view('decision-summary', [
            'sesi' => $sesi,
            'daftarKategori' => $daftarKategori,
            'opsi' => $opsi,
            'mode' => $mode,
            'nilaiOpsi' => $this->nilaiOpsiAwal($opsi),
        ]);
    }

    /**
     * Menyimpan opsi pertimbangan dan menyusun rekomendasi langkah.
     * Sequence Diagram UC-5.2 Decision 3: saveOptions(request)
     */
    public function saveOptions(
        Request $request,
        int $id
    ): JsonResponse|RedirectResponse {
        $akunId = $this->akunId();

        $validator = Validator::make($request->all(), [
            'kategori_id' => [
                'required',
                'integer',
                'exists:kategori_keputusan,id',
            ],
            'opsi' => ['required', 'array', 'min:2'],
            'opsi.*.nama' => [
                'required',
                'string',
                'max:150',
            ],
            'opsi.*.kelebihan' => [
                'required',
                'string',
                'max:5000',
            ],
            'opsi.*.kekurangan' => [
                'required',
                'string',
                'max:5000',
            ],
        ], [
            'kategori_id.required' => 'Kategori keputusan wajib dipilih.',
            'kategori_id.exists' => 'Kategori keputusan tidak ditemukan.',
            'opsi.required' => 'Minimal dua opsi pertimbangan harus diisi.',
            'opsi.min' => 'Minimal dua opsi pertimbangan harus diisi.',
            'opsi.*.nama.required' => 'Nama pilihan wajib diisi.',
            'opsi.*.nama.max' => 'Nama pilihan terlalu panjang.',
            'opsi.*.kelebihan.required' => 'Kelebihan pilihan wajib diisi.',
            'opsi.*.kekurangan.required' => 'Kekurangan pilihan wajib diisi.',
        ]);

        // Operasi validasi(request).
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kategori dan minimal dua opsi '
                        .'pertimbangan wajib diisi.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()
                ->route('decision-summary', [
                    'sesi' => $id,
                    'edit' => 1,
                ])
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        // Operasi findById(id).
        $sesi = SesiDecisionSupport::findById((int) $id);

        abort_if(
            $sesi === null || (int) $sesi->akun_id !== $akunId,
            404
        );

        // Operasi findById(kategoriId).
        $kategori = KategoriKeputusan::findById(
            (int) $validated['kategori_id']
        );

        abort_if($kategori === null, 404);

        try {
            $rekomendasi = DB::transaction(function () use (
                $sesi,
                $kategori,
                $validated
            ) {
                // Operasi update(sesi, kategori).
                $sesi->kategori_id = $kategori->id;
                $sesi->save();

                // Operasi createMany(sesi, dataOpsi).
                $daftarOpsi = OpsiPertimbangan::createMany(
                    $sesi,
                    $validated['opsi']
                );

                // Operasi generate(sesi, daftarOpsi).
                return RekomendasiLangkah::generate(
                    $sesi,
                    $daftarOpsi
                );
            });
        } catch (Throwable $e) {
            Log::error('Gagal membuat rekomendasi langkah.', [
                'sesi_id' => $sesi->id,
                'message' => $e->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => self::PESAN_REKOMENDASI_GAGAL,
                    'message' => self::PESAN_REKOMENDASI_GAGAL,
                ], 500);
            }

            return redirect()
                ->route('decision-summary', [
                    'sesi' => $sesi->id,
                    'edit' => 1,
                ])
                ->withErrors([
                    'rekomendasi' => self::PESAN_REKOMENDASI_GAGAL,
                ]);
        }

        $redirect = route('decision-summary', [
            'sesi' => $sesi->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'sesi' => [
                    'id' => $sesi->id,
                    'kategori_id' => $sesi->kategori_id,
                    'status' => $sesi->status,
                ],
                'rekomendasiLangkah' => $rekomendasi
                    ->map(fn (RekomendasiLangkah $item): array => [
                        'id' => $item->id,
                        'urutan' => $item->urutan,
                        'isi' => $item->isi,
                    ])
                    ->values(),
                'redirect' => $redirect,
            ], 200);
        }

        return redirect()
            ->to($redirect)
            ->with('status', 'Pertimbangan berhasil disimpan.');
    }

    /**
     * Menampilkan Rencana Tindakan (Decision 4).
     *
     * Sumber navigasi menentukan perilaku:
     * - from=summary: menampilkan rekomendasi dari sesi Decision
     *   Support milik pengguna yang sedang login.
     * - from=decision: mempertahankan alur "Butuh Bantuan Sekarang"
     *   yang sudah ada tanpa memuat rekomendasi sesi.
     */
    public function tampilkanRencanaTindakan(
        Request $request
    ): View|RedirectResponse {
        $dariRingkasan = $request->query('from') === 'summary';

        if (! $dariRingkasan) {
            return view('action-plan', [
                'dariRingkasan' => false,
                'sesi' => null,
                'rekomendasi' => collect(),
            ]);
        }

        $sesiId = $request->query('sesi');

        if (! is_numeric($sesiId)) {
            return redirect()->route('decision-summary');
        }

        $akunId = $this->akunId();

        // Operasi findById(id) dengan validasi kepemilikan sesi.
        $sesi = SesiDecisionSupport::cariMilikAkun(
            $akunId,
            (int) $sesiId
        );

        abort_if($sesi === null, 404);

        return view('action-plan', [
            'dariRingkasan' => true,
            'sesi' => $sesi,
            'rekomendasi' => $sesi->daftarRekomendasi(),
        ]);
    }

    /**
     * Menentukan sesi dari parameter query.
     */
    private function sesiDariRequest(
        Request $request,
        int $akunId
    ): ?SesiDecisionSupport {
        $sesiId = $request->query('sesi');

        if (! is_numeric($sesiId)) {
            return null;
        }

        return SesiDecisionSupport::cariMilikAkun(
            $akunId,
            (int) $sesiId
        );
    }

    /**
     * Menyiapkan nilai awal form dari opsi tersimpan.
     */
    private function nilaiOpsiAwal(
        Collection $opsi
    ): array {
        $nilai = [
            1 => [
                'nama' => '',
                'kelebihan' => '',
                'kekurangan' => '',
            ],
            2 => [
                'nama' => '',
                'kelebihan' => '',
                'kekurangan' => '',
            ],
        ];

        foreach ($opsi as $item) {
            $urutan = (int) $item->urutan;

            if (! isset($nilai[$urutan])) {
                continue;
            }

            $nilai[$urutan] = [
                'nama' => (string) $item->nama,
                'kelebihan' => (string) $item->kelebihan,
                'kekurangan' => (string) $item->kekurangan,
            ];
        }

        return $nilai;
    }

    private function akunId(): int
    {
        abort_unless(Auth::check(), 401);

        return (int) Auth::id();
    }
}
