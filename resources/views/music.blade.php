@extends('layouts.app')

@section('title', 'Pilih Musik - Cerita Kita')

@push('styles')
    @vite('resources/css/pages/music.css')
@endpush

@section('content')

<section class="music-page">
    <div class="music-container">
        <div class="music-panel">
            <a
                href="{{ route('breathing-space') }}"
                class="music-back"
                aria-label="Kembali ke Breathing Space"
            >
                <img
                    src="{{ asset('icons/arrow_back.svg') }}"
                    alt=""
                >
            </a>
            <h1 class="music-title">
                Pilih Musik
            </h1>
            <p class="music-description">
                Pilih musik yang membuatmu lebih tenang
                selama latihan pernapasan.
            </p>
            @if ($musics->isEmpty())
                <p class="music-empty-state" role="status">
                    Musik relaksasi belum tersedia.
                </p>
            @else
                <div class="music-list">
                    @foreach ($musics as $music)
                        <button
                            type="button"
                            class="music-option"
                            data-music-id="{{ $music['id'] }}"
                            data-music-title="{{ $music['title'] }}"
                            data-music-audio="{{ $music['audio_url'] }}"
                            aria-pressed="false"
                        >
                            <span class="music-thumbnail">
                                <img
                                    src="{{ asset('icons/music.svg') }}"
                                    alt=""
                                >
                            </span>
                            <span class="music-info">
                                <span class="music-name">
                                    {{ $music['title'] }}
                                </span>
                                <span class="music-detail">
                                    {{ $music['description'] }}
                                </span>
                            </span>
                            <span class="music-play">
                                <img
                                    src="{{ asset('icons/play_music.svg') }}"
                                    alt=""
                                >
                            </span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
<div
    id="music-modal"
    class="music-modal-overlay"
    hidden
>
    <div
        class="music-modal-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="music-modal-title"
        aria-describedby="music-modal-description"
    >
        <button
            type="button"
            id="music-modal-close"
            class="music-modal-close"
            aria-label="Tutup modal"
        >
            &times;
        </button>
        <div class="music-modal-icon">
            <img
                src="{{ asset('icons/music6.svg') }}"
                alt=""
            >
        </div>
        <h2
            id="music-modal-title"
            class="music-modal-title"
        >
            Gunakan Musik Ini?
        </h2>
        <p
            id="music-modal-selected"
            class="music-modal-selected"
        >
            Tenang di Alam
        </p>
        <p
            id="music-modal-description"
            class="music-modal-description"
        >
            Dengarkan pratinjau di sini, lalu putar musik
            secara manual selama latihan pernapasan.
        </p>
        <audio
            id="music-preview"
            class="music-preview"
            controls
            preload="none"
            aria-label="Pratinjau musik"
            hidden
        ></audio>
        <div class="music-modal-actions">
            <button
                type="button"
                id="music-modal-confirm"
                class="music-modal-confirm"
            >
                Gunakan Musik Ini
            </button>
            <button
                type="button"
                id="music-modal-cancel"
                class="music-modal-cancel"
            >
                Pilih Musik Lain
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const musicOptions = Array.from(
        document.querySelectorAll('.music-option')
    );
    const musicModal =
        document.getElementById('music-modal');
    const selectedMusicText =
        document.getElementById('music-modal-selected');
    const confirmButton =
        document.getElementById('music-modal-confirm');
    const cancelButton =
        document.getElementById('music-modal-cancel');
    const closeButton =
        document.getElementById('music-modal-close');
    const musicPreview =
        document.getElementById('music-preview');
    const breathingUrl = new URL(
        "{{ route('breathing-space') }}",
        window.location.origin
    );
    let pendingMusic = null;
    let previousFocus = null;
    function updateSelectedMusic(musicId) {
        musicOptions.forEach(function (option) {
            const isSelected =
                option.dataset.musicId === musicId;
            option.classList.toggle(
                'is-selected',
                isSelected
            );
            option.setAttribute(
                'aria-pressed',
                String(isSelected)
            );
        });
    }
    const initialMusicId = @json(isset($selectedMusicId) && $selectedMusicId !== null ? (string) $selectedMusicId : null);
    const savedMusic =
        initialMusicId || sessionStorage.getItem('ceritakita.music');
    updateSelectedMusic(savedMusic);
    if (musicOptions.some(function (option) {
        return option.dataset.musicId === savedMusic;
    })) {
        breathingUrl.searchParams.set('music', savedMusic);
        document.querySelector('.music-back').href =
            breathingUrl.toString();
    }
    function openMusicModal(option) {
        pendingMusic = {
            id: option.dataset.musicId,
            title: option.dataset.musicTitle,
            audioUrl: option.dataset.musicAudio
        };
        selectedMusicText.textContent =
            pendingMusic.title;
        musicPreview.src = pendingMusic.audioUrl;
        musicPreview.setAttribute(
            'aria-label',
            'Pratinjau musik ' + pendingMusic.title
        );
        musicPreview.hidden = false;
        musicPreview.load();
        previousFocus = document.activeElement;
        musicModal.hidden = false;
        document.body.style.overflow = 'hidden';
        confirmButton.focus();
    }
    musicOptions.forEach(function (option) {
        option.addEventListener('click', function () {
            openMusicModal(option);
        });
    });
    function closeMusicModal() {
        musicModal.hidden = true;
        document.body.style.overflow = '';
        musicPreview.pause();
        musicPreview.removeAttribute('src');
        musicPreview.hidden = true;
        musicPreview.load();
        pendingMusic = null;
        if (previousFocus) {
            previousFocus.focus();
        }
    }
    closeButton.addEventListener(
        'click',
        closeMusicModal
    );
    cancelButton.addEventListener(
        'click',
        closeMusicModal
    );
    musicModal.addEventListener('click', function (event) {
        if (event.target === musicModal) {
            closeMusicModal();
        }
    });
    confirmButton.addEventListener('click', function () {
        if (!pendingMusic) return;
        sessionStorage.setItem(
            'ceritakita.music',
            pendingMusic.id
        );
        updateSelectedMusic(pendingMusic.id);
        musicPreview.pause();
        document.body.style.overflow = '';
        breathingUrl.searchParams.set('music', pendingMusic.id);
        window.location.assign(breathingUrl.toString());
    });
    document.addEventListener('keydown', function (event) {
        if (musicModal.hidden) return;
        if (event.key === 'Escape') {
            closeMusicModal();
            return;
        }
        if (event.key === 'Tab') {
            const focusables = [
                closeButton,
                musicPreview,
                confirmButton,
                cancelButton
            ];
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (
                event.shiftKey &&
                document.activeElement === first
            ) {
                event.preventDefault();
                last.focus();
            } else if (
                !event.shiftKey &&
                document.activeElement === last
            ) {
                event.preventDefault();
                first.focus();
            }
        }
    });
});
</script>

@endpush
