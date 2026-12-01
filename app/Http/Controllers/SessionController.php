<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

// Dikerjakan oleh: Asha E
class SessionController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'selesai' ? 'selesai' : 'mendatang';

        return view('sesi-saya', [
            'tab' => $tab,
            'sessions' => array_filter(
                $this->demoSessions(),
                fn (array $session) => $session['tab'] === $tab
            ),
        ]);
    }

    public function show(int $id): View
    {
        $session = $this->demoSessions()[$id] ?? null;

        abort_if($session === null, 404);

        return view('detail-sesi', ['session' => $session]);
    }

    private function demoSessions(): array
    {
        return [
            1 => [
                'id' => 1,
                'label' => 'Contoh sesi mendatang',
                'psikolog' => 'Rizky Amalia, M.Psi',
                'jadwal' => '10 Desember 2026, 14.00 WIB',
                'jenis' => 'Online',
                'waktu_detail' => '14:00 → 15:00 WIB',
                'lokasi' => ['Daring'],
                'durasi' => '60 Menit',
                'rating' => '4.9',
                'status' => 'Terkonfirmasi',
                'tab' => 'mendatang',
            ],
            2 => [
                'id' => 2,
                'label' => 'Contoh sesi terdahulu',
                'psikolog' => 'Rizky Amalia, M.Psi',
                'jadwal' => '25 November 2026, 10.00 WIB',
                'jenis' => 'Tatap muka',
                'waktu_detail' => '10:00 → 11:00 WIB',
                'lokasi' => ['Klinik Dewasa', 'Jl. Raya Darmo No. 67, Surabaya, Jawa Timur'],
                'durasi' => '60 Menit',
                'rating' => '4.9',
                'status' => 'Selesai',
                'tab' => 'selesai',
            ],
        ];
    }
}
