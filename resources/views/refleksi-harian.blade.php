@extends('layouts.app')

@section('title', 'Refleksi Harian - Cerita Kita')

@section('content')
<section class="container mx-auto max-w-lg p-5">

    <h1 class="mb-4 text-xl font-semibold">
        Refleksi Harian
    </h1>

    @if(session('error'))
        <p class="mb-4 rounded bg-red-100 p-3 text-red-700">
            {{ session('error') }}
        </p>
    @endif

    @if($errors->any())
        <p class="mb-4 rounded bg-red-100 p-3 text-red-700">
            {{ $errors->first() }}
        </p>
    @endif

    @if(empty($daftarPertanyaan))
        <p>Belum ada pertanyaan refleksi tersedia.</p>
    @else

        @php
            $kategoriAwal = old(
                'kategori',
                $daftarPertanyaan[0]['kategori']
            );
        @endphp

        <form
            method="POST"
            action="{{ route('refleksi.simpan') }}"
        >
            @csrf

            <label for="kategori" class="mb-2 block font-medium">
                Pilih Kategori Refleksi
            </label>

            <select
                name="kategori"
                id="kategori"
                class="mb-5 w-full rounded-lg border p-3"
                required
            >
                @foreach($daftarPertanyaan as $item)
                    <option
                        value="{{ $item['kategori'] }}"
                        @selected($kategoriAwal === $item['kategori'])
                    >
                        {{ $item['kategori'] }}
                    </option>
                @endforeach
            </select>

            @foreach($daftarPertanyaan as $item)
                <div
                    class="kategori-panel"
                    data-kategori="{{ $item['kategori'] }}"
                    @if($kategoriAwal !== $item['kategori'])
                        hidden
                    @endif
                >
                    @foreach($item['pertanyaan'] as $pertanyaan)
                        <div class="mb-5">
                            <label class="mb-2 block font-medium">
                                {{ $pertanyaan['teks'] }}
                            </label>

                            <textarea
                                name="jawaban[{{ $pertanyaan['id'] }}]"
                                rows="4"
                                maxlength="5000"
                                class="w-full rounded-lg border p-3"
                                placeholder="Tuliskan refleksimu..."
                                @if($kategoriAwal !== $item['kategori'])
                                    disabled
                                @endif
                            >{{ old('jawaban.' . $pertanyaan['id']) }}</textarea>
                        </div>
                    @endforeach
                </div>
            @endforeach

            <button
                type="submit"
                class="w-full rounded-lg bg-green-700 p-3 font-semibold text-white"
            >
                Simpan Refleksi
            </button>
        </form>

    @endif
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const kategori = document.getElementById('kategori');
    const panels = document.querySelectorAll('.kategori-panel');

    function updateKategori() {
        panels.forEach(function (panel) {
            const aktif =
                panel.dataset.kategori === kategori.value;

            panel.hidden = !aktif;

            panel.querySelectorAll('textarea').forEach(function (input) {
                input.disabled = !aktif;
            });
        });
    }

    kategori.addEventListener('change', updateKategori);
    updateKategori();
});
</script>
@endsection
