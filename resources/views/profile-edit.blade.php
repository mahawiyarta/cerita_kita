{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Edit Profil')
@section('content')
    <div class="asha-screen">
        <x-asha-flow-header :back="route('profile')" title="Edit Profil"/>
        <section class="asha-content">
        @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @method('PUT')
            <label for="nama">Nama</label>
            <input id="nama" name="nama" value="{{ old('nama', $name) }}" required maxlength="100" class="block w-full border p-2">
            <label for="foto">Foto profil (maks. 2 MB)</label>
            <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="block">
            <button class="asha-primary">Simpan</button>
        </form>
        <a class="underline" href="{{ route('profile') }}">Kembali ke Profil</a>
        </section>
    </div>
@endsection
