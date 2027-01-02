@extends('layouts.app')

@section('title', 'Pilih Mode Cerita - Cerita Kita')

@push('styles')
    @vite('resources/css/pages/chat-option.css')
@endpush

@section('content')

<section class="chat-option-page">
    <div class="chat-option-container">
        <header class="chat-option-header">
            <h1>Pilih Mode Cerita</h1>
        </header>
        <main class="chat-option-content">
            <div class="chat-option-heading">
                <h2 class="chat-option-title">
                    Bagaimana perasaanmu hari ini?
                </h2>
                <p class="chat-option-description">
                    Pilih cara AI CeritaKita menemanimu
                    menyelesaikan apa yang ada di pikiran.
                </p>
            </div>
            @if ($resumable)
                <section
                    id="chat-resume-card"
                    class="chat-resume-card"
                    aria-labelledby="chat-resume-title"
                >
                    <p class="chat-resume-label">
                        Percakapan belum selesai
                    </p>
                    <h3
                        id="chat-resume-title"
                        class="chat-resume-title"
                    >
                        Lanjutkan Percakapan {{ $resumable->modeChat->kode === 'solusi' ? 'Solusi' : 'Curhat' }}?
                    </h3>
                    <p class="chat-resume-text">
                        Kamu punya percakapan yang belum selesai.
                        Lanjutkan atau mulai percakapan baru.
                    </p>
                    <div class="chat-resume-actions">
                        <a
                            href="{{ route('chat-interface', ['conversation' => $resumable->id]) }}"
                            class="chat-resume-continue"
                        >
                            Lanjutkan Percakapan
                        </a>
                        <button
                            type="button"
                            id="chat-start-new"
                            class="chat-resume-new"
                            style="border:0;cursor:pointer;"
                        >
                            Mulai Baru
                        </button>
                    </div>
                </section>
            @endif
            <div id="chat-mode-list" class="chat-mode-list">
                <article class="chat-mode-card vent">
                    <div class="chat-mode-icons">
                        <div class="chat-mode-primary-icon">
                            <img
                                src="{{ asset('icons/love.svg') }}"
                                alt=""
                            >
                        </div>
                        <img
                            src="{{ asset('icons/vent.svg') }}"
                            alt=""
                            class="chat-mode-decoration"
                        >
                    </div>
                    <h3 class="chat-mode-name">
                        Mode Vent (Curhat)
                    </h3>
                    <p class="chat-mode-text">
                        AI hanya akan mendengarkan,
                        menemani, dan memvalidasi emosimu
                        tanpa menghakimi atau menggurui.
                        Cocok saat kamu hanya butuh didengar.
                    </p>
                    <form method="POST" action="{{ route('chat.conversations.store') }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="mode" value="curhat">
                        <button type="submit" class="chat-mode-button" style="border:0;width:100%;cursor:pointer;">
                        <span>Mulai Curhat</span>
                        <img
                            src="{{ asset('icons/arrow_next.svg') }}"
                            alt=""
                        >
                        </button>
                    </form>
                </article>
                <article class="chat-mode-card advice">
                    <div class="chat-mode-icons">
                        <div class="chat-mode-primary-icon">
                            <img
                                src="{{ asset('icons/psikolog2.svg') }}"
                                alt=""
                            >
                        </div>
                        <img
                            src="{{ asset('icons/advice.svg') }}"
                            alt=""
                            class="chat-mode-decoration"
                        >
                    </div>
                    <h3 class="chat-mode-name">
                        Mode Advice (Solusi)
                    </h3>
                    <p class="chat-mode-text">
                        AI akan bertindak sebagai teman
                        diskusi untuk membedah masalahmu
                        dan mencari jalan keluar konkret.
                        Cocok saat kamu butuh perspektif baru.
                    </p>
                    <form method="POST" action="{{ route('chat.conversations.store') }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="mode" value="solusi">
                        <button type="submit" class="chat-mode-button" style="border:0;width:100%;cursor:pointer;">
                        <span>Cari Solusi</span>
                        <img
                            src="{{ asset('icons/arrow_next.svg') }}"
                            alt=""
                        >
                        </button>
                    </form>
                </article>
            </div>
        </main>
        <nav
            class="chat-option-bottom-nav"
            aria-label="Navigasi utama"
        >
            <a
                href="{{ route('home') }}"
                class="chat-option-nav-item"
            >
                <img
                    src="{{ asset('icons/home.svg') }}"
                    alt=""
                >
                <span>Home</span>
            </a>
            <a
                href="{{ route('psikolog') }}"
                class="chat-option-nav-item"
            >
                <img
                    src="{{ asset('icons/psikolog.svg') }}"
                    alt=""
                >
                <span>Psikolog</span>
            </a>
            <a
                href="{{ route('chat-option') }}"
                class="chat-option-nav-item active"
                aria-current="page"
            >
                <img
                    src="{{ asset('icons/chat.svg') }}"
                    alt=""
                >
                <span>Chat</span>
            </a>
            <a
                href="{{ route('journal') }}"
                class="chat-option-nav-item"
            >
                <img
                    src="{{ asset('icons/journal.svg') }}"
                    alt=""
                >
                <span>Journal</span>
            </a>
            <a
                href="{{ route('profile') }}"
                class="chat-option-nav-item"
            >
                <img
                    src="{{ asset('icons/profile.svg') }}"
                    alt=""
                >
                <span>Profile</span>
            </a>
        </nav>
    </div>
</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const startNewButton = document.getElementById('chat-start-new');
    const resumeCard = document.getElementById('chat-resume-card');
    const modeList = document.getElementById('chat-mode-list');
    if (!startNewButton || !resumeCard || !modeList) {
        return;
    }
    startNewButton.addEventListener('click', function () {
        resumeCard.hidden = true;
        modeList.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const firstModeButton = modeList.querySelector('button[type="submit"]');
        if (firstModeButton) {
            firstModeButton.focus();
        }
    });
});
</script>
@endpush
