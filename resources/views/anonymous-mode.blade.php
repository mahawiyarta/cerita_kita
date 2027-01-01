{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Mode Anonim')
@section('content')
    <div class="asha-screen asha-anonymous">
    <section class="asha-modal" aria-labelledby="anonymous-title">
        <div class="asha-modal-icon asha-shield-icon"><img src="{{ asset('images/uc-asha/anonymous-shield.svg') }}" alt=""></div>
        <h1 id="anonymous-title">Mode Anonim Terenkripsi</h1>
        @if ($active)
            <p>Mode Anonim aktif. Identitasmu disembunyikan dan ekspor data dinonaktifkan.</p>
            <a href="{{ route('profile') }}" class="asha-primary mt-6">Kembali ke Profil</a>
        @else
            <p>Privasimu adalah prioritas kami. Saat mode ini diaktifkan, salinan jurnal dan mood kamu dienkripsi di browser ini. Salinan akan hilang jika data browser dihapus.</p>
            <button type="button" class="asha-primary mt-6" id="understand-mode">Oke, Paham</button>
            <form id="mode-anonim" data-source="{{ route('anonymous-mode.data') }}" action="{{ route('anonymous-mode.activate') }}" hidden>
                @csrf
                <label for="frasa">Frasa sandi lokal (minimal 12 karakter)</label>
                <input id="frasa" type="password" required minlength="12" autocomplete="new-password">
                <label class="block"><input id="konfirmasi-anonim" type="checkbox" required> Saya memahami cara kerja Mode Anonim.</label>
                <button class="asha-primary mt-3">Aktifkan Mode Anonim</button>
            </form>
            <p id="anonim-status" role="status"></p>
            <a class="underline" href="{{ route('profile') }}">Kembali ke Profil</a>
        @endif
    </section>
    </div>
@endsection
@if (! $active)
@push('scripts')
    <script>
        const anonymousForm = document.querySelector('#mode-anonim');
        document.querySelector('#understand-mode').addEventListener('click', event => {
            event.currentTarget.hidden = true;
            anonymousForm.hidden = false;
            document.querySelector('#frasa').focus();
        });
        const anonymousStatus = document.querySelector('#anonim-status');
        const encodeBytes = bytes => {
            const array = new Uint8Array(bytes);
            let data = '';
            for (let position = 0; position < array.length; position += 8192) {
                data += String.fromCharCode(...array.subarray(position, position + 8192));
            }
            return btoa(data);
        };

        anonymousForm.addEventListener('submit', async event => {
            event.preventDefault();
            const button = anonymousForm.querySelector('button');
            button.disabled = true;
            anonymousStatus.textContent = 'Mengenkripsi data di perangkat…';
            let storageKey;
            let activationSent = false;

            try {
                const response = await fetch(anonymousForm.dataset.source, {
                    cache: 'no-store',
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok || response.redirected) throw new Error('Data tidak dapat diambil.');

                const encoder = new TextEncoder();
                const salt = crypto.getRandomValues(new Uint8Array(16));
                const iv = crypto.getRandomValues(new Uint8Array(12));
                const material = await crypto.subtle.importKey(
                    'raw', encoder.encode(document.querySelector('#frasa').value), 'PBKDF2', false, ['deriveKey']
                );
                const iterations = 600000;
                const key = await crypto.subtle.deriveKey(
                    { name: 'PBKDF2', salt, iterations, hash: 'SHA-256' },
                    material, { name: 'AES-GCM', length: 256 }, false, ['encrypt']
                );
                const encrypted = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, key, await response.arrayBuffer());
                const reference = crypto.randomUUID();
                storageKey = 'ceritakita-encrypted-' + reference;
                localStorage.setItem(storageKey, JSON.stringify({
                    salt: encodeBytes(salt), iv: encodeBytes(iv), iterations, ciphertext: encodeBytes(encrypted),
                }));

                activationSent = true;
                const saved = await fetch(anonymousForm.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': anonymousForm.querySelector('[name="_token"]').value,
                    },
                    body: JSON.stringify({ konfirmasi: true, key_reference: reference }),
                });
                if (!saved.ok || saved.redirected) {
                    activationSent = false;
                    throw new Error('Status tidak dapat disimpan.');
                }

                window.location.assign((await saved.json()).redirect);
            } catch {
                if (storageKey && !activationSent) localStorage.removeItem(storageKey);
                anonymousStatus.textContent = 'Mode Anonim gagal diaktifkan. Coba lagi dari browser yang mendukung enkripsi dan memiliki ruang penyimpanan.';
                button.disabled = false;
            }
        });
    </script>
@endpush

@endif
