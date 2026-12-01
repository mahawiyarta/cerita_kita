<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

// Dikerjakan oleh: Asha E
class SessionController extends Controller
{
    public function index(): View
    {
        return view('sesi-saya', [
            'sessions' => [
                ['label' => 'Contoh sesi mendatang', 'status' => 'Terkonfirmasi'],
                ['label' => 'Contoh sesi terdahulu', 'status' => 'Selesai'],
            ],
        ]);
    }
}