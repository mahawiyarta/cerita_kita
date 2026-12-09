@extends('layouts.app')

@section('title', 'Konfirmasi Refleksi - Cerita Kita')

@section('content')
<section class="container mx-auto max-w-lg p-5 text-center">

    <div class="py-12">
        <h1 class="mb-4 text-2xl font-semibold text-green-700">
            Refleksi Berhasil Disimpan!
        </h1>

        <p class="mb-8 text-gray-600">
            Terima kasih telah meluangkan waktu untuk
            melakukan refleksi hari ini.
        </p>

        <a
            href="{{ route('refleksi.rangkasan') }}"
            class="block rounded-lg bg-green-700 p-3 font-semibold text-white"
        >
            Selesai
        </a>
    </div>

</section>
@endsection
