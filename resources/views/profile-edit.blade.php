{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Edit Profil')
@section('content')
    <div class="asha-screen">
        <x-asha-flow-header :back="route('profile')" title="Edit Profil"/>
        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="asha-content profile-edit">
            @csrf
            @method('PUT')
            <label for="foto" class="profile-edit-photo">
                <img id="photo-preview" src="{{ $profilePhoto ? route('profile.photo') : asset('images/uc-asha/profile-avatar.svg') }}" alt="Foto profil">
                <span>Ubah Foto Profil</span>
            </label>
            <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only">
            <p>JPG, PNG, atau WebP. Maksimal 2 MB.</p>
            @error('foto')<p class="asha-errors" role="alert">{{ $message }}</p>@enderror
            <label for="nama">Nama</label>
            <input id="nama" name="nama" value="{{ old('nama', $name) }}" required maxlength="100" autocomplete="name">
            @error('nama')<p class="asha-errors" role="alert">{{ $message }}</p>@enderror
            <div class="asha-footer"><button class="asha-primary">Simpan</button></div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        const photo = document.querySelector('#foto');
        const preview = document.querySelector('#photo-preview');
        let previewUrl;
        photo.addEventListener('change', () => {
            if (!photo.files.length) return;
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(photo.files[0]);
            preview.src = previewUrl;
        });
    </script>
@endpush
