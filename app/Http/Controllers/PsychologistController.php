
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PsychologistController extends Controller
{
    private function dataPsikolog()
    {
        return [
            [
                'id' => 1,
                'nama' => 'Rizky Amalia',
                'spesialisasi' => 'Anxiety & Academic Stress',
                'lokasi' => 'Surabaya',
                'jenis_sesi' => ['online', 'offline'],
                'rating' => 4.9,
                'tarif' => 150000
            ],
            [
                'id' => 2,
                'nama' => 'Aris Setiawan',
                'spesialisasi' => 'Trauma & Self-Love',
                'lokasi' => 'Surabaya',
                'jenis_sesi' => ['offline'],
                'rating' => 4.8,
                'tarif' => 200000
            ],
            [
                'id' => 3,
                'nama' => 'Nina Safitri',
                'spesialisasi' => 'Relationship & Burnout',
                'lokasi' => 'Malang',
                'jenis_sesi' => ['online'],
                'rating' => 5.0,
                'tarif' => 175000
            ]
        ];
    }

    // UC-6.1 Mencari Psikolog
    public function index(Request $request)
    {
        $filters = $request->validate([
            'nama' => 'nullable|string|max:100',
            'lokasi' => 'nullable|string|max:100',
            'jenis_sesi' => 'nullable|in:online,offline,hybrid'
        ]);

        $psikolog = collect($this->dataPsikolog());

        if (!empty($filters['nama'])) {
            $psikolog = $psikolog->filter(
                fn ($p) => stripos(
                    $p['nama'],
                    $filters['nama']
                ) !== false
            );
        }

        if (!empty($filters['lokasi'])) {
            $psikolog = $psikolog->filter(
                fn ($p) => stripos(
                    $p['lokasi'],
                    $filters['lokasi']
                ) !== false
            );
        }

        if (!empty($filters['jenis_sesi'])) {
            $psikolog = $psikolog->filter(
                fn ($p) => in_array(
                    $filters['jenis_sesi'],
                    $p['jenis_sesi']
                )
            );
        }

        return response()->json([
            'message' => $psikolog->isEmpty()
                ? 'Psikolog tidak ditemukan'
                : 'Daftar psikolog berhasil ditampilkan',
            'data' => $psikolog->values()
        ]);
    }

    // UC-6.2 Melihat Detail Psikolog
    public function show($id)
    {
        $psikolog = collect($this->dataPsikolog())
            ->firstWhere('id', (int) $id);

        if (!$psikolog) {
            return response()->json([
                'message' => 'Psikolog tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'message' => 'Detail psikolog berhasil ditampilkan',
            'data' => $psikolog
        ]);
    }
}
