<?php

namespace App\Http\Controllers;

use App\Models\MusikRelaksasi;
use Illuminate\View\View;

class MusicController extends Controller
{
    public function index(): View
    {
        return view('music', [
            'musics' => MusikRelaksasi::availableForPlayback(),
        ]);
    }
}
