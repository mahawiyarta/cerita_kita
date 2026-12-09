@extends('layouts.app')

@section('title', 'Rangkuman Refleksi - Cerita Kita')

@section('content')
<section class="container mx-auto max-w-lg p-5">

    <h1 class="mb-5 text-xl font-semibold">
        Rangkuman Refleksi Harian
    </h1>

    <div class="mb-5 rounded-lg bg-green-50 p-4">
        <p class="font-semibold text-green-800">
            Kategori: {{ $rangkasan['kategori'] }}
        </p>

        <p class="mt-1 text-sm text-gray-600">
            Tanggal: {{ $rangkasan['tanggal'] }}
        </p>
    </div>

    @forelse($jawaban as $item)
        <div class="mb-4 rounded-lg border p-4">
            <h2 class="mb-2 font-semibold">
                {{ $item['pertanyaan'] }}
            </h2>

            <p class="whitespace-pre-line text-gray-700">
                {{ $item['jawaban'] }}
            </p>
        </div>
    @empty
        <p>Belum ada jawaban untuk ditampilkan.</p>
    @endforelse

    <a
        href="{{ route('refleksi.form') }}"
        class="mt-5 block rounded-lg bg-green-700 p-3 text-center font-semibold text-white"
    >
        Kembali ke Refleksi
    </a>

</section>
@endsection
