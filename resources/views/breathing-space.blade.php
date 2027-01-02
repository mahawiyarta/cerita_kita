@extends('layouts.app')

@section('title', 'Breathing Space - Cerita Kita')

@push('styles')
    @vite([
        'resources/css/pages/breathing-space.css',
        'resources/css/pages/music.css',
    ])
@endpush

@section('content')

<section class="breathing-page">
    <div class="breathing-container">
        <div class="breathing-panel">
            <div class="breathing-toolbar">
                <a
                    href="{{ route('home') }}"
                    class="breathing-back"
                    aria-label="Kembali ke Home"
                >
                    <img
                        src="{{ asset('icons/arrow_back.svg') }}"
                        alt=""
                    >
                </a>
                <a
                    href="{{ route('music') }}"
                    id="breathing-music-button"
                    class="breathing-music-link"
                    aria-label="Pilih musik"
                    aria-haspopup="dialog"
                >
                    <img
                        src="{{ asset('icons/music.svg') }}"
                        alt=""
                    >
                </a>
            </div>
            <div class="breathing-heading">
                <h1 class="breathing-title">
                    Ambil napas dalam...
                </h1>
                <p class="breathing-subtitle">
                    Yuk tenangkan pikiranmu.
                </p>
            </div>
            <div class="breathing-guide">
                <label
                    for="breathing-guide"
                    class="breathing-guide-label"
                >
                    Panduan pernapasan
                </label>
                @if ($guides->isEmpty())
                    <p class="breathing-guide-empty" role="status">
                        Panduan pernapasan belum tersedia.
                    </p>
                @else
                    <select
                        id="breathing-guide"
                        class="breathing-guide-select"
                    >
                        @foreach ($guides as $guide)
                            <option
                                value="{{ $guide->id }}"
                                @selected($selectedGuide?->id === $guide->id)
                            >
                                {{ $guide->nama }}
                                ({{ $guide->tarik_detik }}-{{ $guide->tahan_detik }}-{{ $guide->hembus_detik }})
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div
                class="breathing-music-player"
                id="breathing-music-player"
                @if ($music === null || $musicAudioUrl === null) hidden @endif
            >
                <p class="breathing-music-title">
                    Musik relaksasi:
                    <span id="breathing-music-title">{{ $music?->judul }}</span>
                </p>
                <audio
                    id="relaxation-music"
                    src="{{ $musicAudioUrl ?? '' }}"
                    controls
                    preload="none"
                    aria-label="Putar musik relaksasi"
                ></audio>
            </div>
            <div class="breathing-scene">
                <img
                    src="{{ asset('images/breathing_space2.png') }}"
                    alt="Pemandangan pegunungan dan pepohonan"
                    class="breathing-scene-image"
                >
                <button
                    type="button"
                    class="breathing-ring"
                    id="breathing-ring"
                    aria-label="Mulai latihan pernapasan"
                >
                    <span class="breathing-ring-content">
                        <span
                            class="breathing-phase"
                            id="breathing-phase"
                            aria-live="polite"
                        >
                            Tarik napas
                        </span>
                        <strong
                            class="breathing-count"
                            id="breathing-count"
                            role="timer"
                            aria-live="off"
                        >
                            {{ $selectedGuide?->tarik_detik ?? 4 }}
                        </strong>
                        <span class="breathing-seconds">
                            detik
                        </span>
                    </span>
                </button>
            </div>
            <p
                class="breathing-start-hint"
                id="breathing-start-hint"
            >
                Ketuk lingkaran untuk mulai
            </p>
            <div class="breathing-spacer"></div>
            <button
                type="button"
                class="breathing-next"
                id="breathing-next"
            >
                Lanjut
            </button>
            <p
                id="breathing-feedback"
                class="breathing-feedback"
                role="status"
                aria-live="polite"
            ></p>
        </div>
    </div>
</section>

<div
    id="breathing-music-modal"
    class="music-modal-overlay"
    hidden
>
    <div
        class="music-modal-card breathing-music-modal-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="breathing-music-modal-title"
    >
        <button
            type="button"
            id="breathing-music-modal-close"
            class="music-modal-close"
            aria-label="Tutup pilihan musik"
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
            id="breathing-music-modal-title"
            class="music-modal-title"
        >
            Pilih Musik
        </h2>
        <p class="music-modal-description">
            Pilih musik yang membuatmu lebih tenang
            selama latihan pernapasan.
        </p>
        <div
            id="breathing-music-list"
            class="breathing-music-list"
        >
            @forelse ($musics as $track)
                <button
                    type="button"
                    class="music-option"
                    data-music-id="{{ $track['id'] }}"
                    data-music-title="{{ $track['title'] }}"
                    data-music-audio="{{ $track['audio_url'] }}"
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
                            {{ $track['title'] }}
                        </span>
                        <span class="music-detail">
                            {{ $track['description'] }}
                            &middot;
                            {{ $track['duration_label'] }}
                        </span>
                    </span>
                    <span class="music-play">
                        <img
                            src="{{ asset('icons/play_music.svg') }}"
                            alt=""
                        >
                    </span>
                </button>
            @empty
                <p class="music-empty-state" role="status">
                    Musik relaksasi belum tersedia.
                </p>
            @endforelse
        </div>
        <div
            id="breathing-music-confirm"
            class="breathing-music-confirm"
            hidden
        >
            <p
                id="breathing-music-selected"
                class="music-modal-selected"
            ></p>
            <p class="music-modal-description">
                Musik ini akan diputar selama latihan pernapasan.
            </p>
            <div class="music-modal-actions">
                <button
                    type="button"
                    id="breathing-music-confirm-button"
                    class="music-modal-confirm"
                >
                    Gunakan Musik Ini
                </button>
                <button
                    type="button"
                    id="breathing-music-cancel-button"
                    class="music-modal-cancel"
                >
                    Pilih Musik Lain
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken =
        document.querySelector('meta[name="csrf-token"]').content;
    const nextStepUrl =
        "{{ route('breathing-space.next') }}";
    const finishSessionUrl =
        "{{ route('breathing-space.finish') }}";
    const afterBreathingUrl =
        "{{ route('after-breathing') }}";
    const playMusicUrl =
        "{{ route('music-relaksasi.play') }}";
    const controlMusicUrl =
        "{{ route('music-relaksasi.control') }}";
    const finishMusicUrl =
        "{{ route('music-relaksasi.finish') }}";
    const guides = @json($guidePhases);
    const breathingRing =
        document.getElementById('breathing-ring');
    const breathingPhase =
        document.getElementById('breathing-phase');
    const breathingCount =
        document.getElementById('breathing-count');
    const guideSelect =
        document.getElementById('breathing-guide');
    const startHint =
        document.getElementById('breathing-start-hint');
    const nextButton =
        document.getElementById('breathing-next');
    const feedback =
        document.getElementById('breathing-feedback');
    const musicButton =
        document.getElementById('breathing-music-button');
    const musicPlayer =
        document.getElementById('breathing-music-player');
    const musicTitle =
        document.getElementById('breathing-music-title');
    const musicAudio =
        document.getElementById('relaxation-music');
    const musicModal =
        document.getElementById('breathing-music-modal');
    const musicModalTitle =
        document.getElementById('breathing-music-modal-title');
    const musicList =
        document.getElementById('breathing-music-list');
    const musicConfirm =
        document.getElementById('breathing-music-confirm');
    const musicSelected =
        document.getElementById('breathing-music-selected');
    const musicConfirmButton =
        document.getElementById('breathing-music-confirm-button');
    const musicCancelButton =
        document.getElementById('breathing-music-cancel-button');
    const musicCloseButton =
        document.getElementById('breathing-music-modal-close');
    const phases = [
        {
            name: 'Tarik napas',
            duration: 4,
            className: 'is-inhaling'
        },
        {
            name: 'Tahan napas',
            duration: 2,
            className: 'is-holding'
        },
        {
            name: 'Hembuskan',
            duration: 5,
            className: 'is-exhaling'
        }
    ];
    let hasStarted = false;
    let hasFinished = false;
    let isStarting = false;
    let isFinishing = false;
    let currentPhaseIndex = 0;
    let countdownInterval = null;
    let transitionTimeout = null;
    let phaseStartTime = 0;
    let pendingMusic = null;
    let previousFocus = null;
    let currentMusicId = @json($music?->id);
    let hasPlayedCurrentTrack = false;
    let wasPausedByUser = false;
    let isSwitchingMusic = false;
    function sendMusicStatus(url, body, keepalive = false) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(body || {}),
            keepalive: keepalive
        }).catch(function () {
            return undefined;
        });
    }
    function currentMusicPosition() {
        return Math.max(0, Math.floor(musicAudio.currentTime || 0));
    }
    function currentGuide() {
        if (guides.length === 0) {
            return null;
        }
        const selectedId = guideSelect
            ? Number(guideSelect.value)
            : guides[0].id;
        return guides.find(function (guide) {
            return guide.id === selectedId;
        }) || guides[0];
    }
    function applyGuide(guide) {
        if (!guide) {
            return;
        }
        phases[0].duration = guide.tarik;
        phases[1].duration = guide.tahan;
        phases[2].duration = guide.hembus;
        breathingRing.style.setProperty(
            '--inhale-duration',
            guide.tarik + 's'
        );
        breathingRing.style.setProperty(
            '--exhale-duration',
            guide.hembus + 's'
        );
        if (!hasStarted) {
            breathingCount.textContent = guide.tarik;
        }
    }
    function startBreathingPhase(index) {
        clearInterval(countdownInterval);
        clearTimeout(transitionTimeout);
        currentPhaseIndex = index;
        const currentPhase = phases[index];
        phaseStartTime = performance.now();
        breathingPhase.textContent = currentPhase.name;
        breathingCount.textContent = currentPhase.duration;
        breathingRing.classList.remove(
            'is-inhaling',
            'is-holding',
            'is-exhaling'
        );
        breathingRing.classList.add(
            currentPhase.className
        );
        countdownInterval = setInterval(function () {
            const elapsed =
                (performance.now() - phaseStartTime) / 1000;
            const remainingSeconds = Math.max(
                0,
                Math.ceil(currentPhase.duration - elapsed)
            );
            breathingCount.textContent =
                remainingSeconds;
            if (elapsed >= currentPhase.duration) {
                clearInterval(countdownInterval);
                breathingCount.textContent = '0';
                transitionTimeout = setTimeout(function () {
                    const nextPhaseIndex =
                        (currentPhaseIndex + 1) % phases.length;
                    startBreathingPhase(nextPhaseIndex);
                }, 350);
            }
        }, 50);
    }
    async function postSessionRequest(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(body || {})
        });
        if (!response.ok) {
            throw new Error('Sesi pernapasan gagal diproses.');
        }
    }
    function openMusicModal() {
        previousFocus = document.activeElement;
        musicModal.hidden = false;
        document.body.style.overflow = 'hidden';
        showMusicList();
        musicCloseButton.focus();
    }
    function closeMusicModal() {
        musicModal.hidden = true;
        document.body.style.overflow = '';
        pendingMusic = null;
        if (previousFocus) {
            previousFocus.focus();
        }
    }
    function showMusicList() {
        musicList.hidden = false;
        musicConfirm.hidden = true;
        musicModalTitle.textContent = 'Pilih Musik';
    }
    function showMusicConfirm(option) {
        pendingMusic = {
            id: option.dataset.musicId,
            title: option.dataset.musicTitle,
            audio: option.dataset.musicAudio
        };
        musicSelected.textContent = pendingMusic.title;
        musicList.hidden = true;
        musicConfirm.hidden = false;
        musicModalTitle.textContent = 'Gunakan Musik Ini?';
        musicConfirmButton.focus();
    }
    function confirmMusicSelection() {
        if (!pendingMusic) {
            return;
        }
        const selectedId = Number(pendingMusic.id);
        const isTrackChange = currentMusicId !== null && currentMusicId !== selectedId;
        isSwitchingMusic = true;
        currentMusicId = selectedId;
        hasPlayedCurrentTrack = false;
        wasPausedByUser = false;
        musicAudio.src = pendingMusic.audio;
        musicAudio.setAttribute(
            'aria-label',
            'Putar musik relaksasi ' + pendingMusic.title
        );
        musicTitle.textContent = pendingMusic.title;
        musicPlayer.hidden = false;
        musicAudio.load();
        if (hasStarted && isTrackChange) {
            sendMusicStatus(controlMusicUrl, {
                musik_id: currentMusicId,
                status: 'ganti',
                posisi_detik: 0
            });
            hasPlayedCurrentTrack = true;
        }
        musicAudio.play().then(function () {
            if (hasStarted && !hasPlayedCurrentTrack) {
                hasPlayedCurrentTrack = true;
                sendMusicStatus(playMusicUrl, {
                    musik_id: currentMusicId,
                    posisi_detik: currentMusicPosition()
                });
            }
        }).catch(function () {
            return undefined;
        }).finally(function () {
            isSwitchingMusic = false;
        });
        closeMusicModal();
    }
    musicAudio.addEventListener('play', function () {
        if (!hasStarted || currentMusicId === null || isSwitchingMusic) {
            return;
        }
        const url = wasPausedByUser ? controlMusicUrl : playMusicUrl;
        const payload = wasPausedByUser
            ? { musik_id: currentMusicId, status: 'lanjut', posisi_detik: currentMusicPosition() }
            : { musik_id: currentMusicId, posisi_detik: currentMusicPosition() };
        hasPlayedCurrentTrack = true;
        wasPausedByUser = false;
        sendMusicStatus(url, payload);
    });
    musicAudio.addEventListener('pause', function () {
        if (
            !hasStarted ||
            currentMusicId === null ||
            musicAudio.ended ||
            isFinishing ||
            hasFinished ||
            isSwitchingMusic
        ) {
            return;
        }
        wasPausedByUser = true;
        sendMusicStatus(controlMusicUrl, {
            musik_id: currentMusicId,
            status: 'pause',
            posisi_detik: currentMusicPosition()
        });
    });
    musicAudio.addEventListener('ended', function () {
        if (!hasStarted || currentMusicId === null) {
            return;
        }
        hasPlayedCurrentTrack = false;
        wasPausedByUser = false;
        sendMusicStatus(controlMusicUrl, {
            musik_id: currentMusicId,
            status: 'selesai',
            posisi_detik: currentMusicPosition()
        });
    });
    musicButton.addEventListener('click', function (event) {
        event.preventDefault();
        openMusicModal();
    });
    musicList.querySelectorAll('.music-option').forEach(function (option) {
        option.addEventListener('click', function () {
            showMusicConfirm(option);
        });
    });
    musicConfirmButton.addEventListener(
        'click',
        confirmMusicSelection
    );
    musicCancelButton.addEventListener('click', showMusicList);
    musicCloseButton.addEventListener('click', closeMusicModal);
    musicModal.addEventListener('click', function (event) {
        if (event.target === musicModal) {
            closeMusicModal();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (musicModal.hidden) {
            return;
        }
        if (event.key === 'Escape') {
            closeMusicModal();
            return;
        }
        if (event.key === 'Tab') {
            const focusables = Array.from(
                musicModal.querySelectorAll('button:not([disabled])')
            ).filter(function (element) {
                return element.offsetParent !== null;
            });
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    if (guideSelect) {
        guideSelect.addEventListener('change', function () {
            if (!hasStarted) {
                applyGuide(currentGuide());
            }
        });
    }
    applyGuide(currentGuide());
    breathingRing.addEventListener('click', async function () {
        if (hasStarted || isStarting) {
            return;
        }
        const guide = currentGuide();
        if (!guide) {
            feedback.textContent =
                'Panduan pernapasan belum tersedia.';
            return;
        }
        isStarting = true;
        feedback.textContent = '';
        try {
            await postSessionRequest(nextStepUrl, {
                guide_id: guide.id
            });
        } catch {
            feedback.textContent =
                'Latihan gagal dimulai. Coba lagi.';
            isStarting = false;
            return;
        }
        isStarting = false;
        hasStarted = true;
        if (currentMusicId !== null && !musicAudio.paused && !hasPlayedCurrentTrack) {
            hasPlayedCurrentTrack = true;
            sendMusicStatus(playMusicUrl, {
                musik_id: currentMusicId,
                posisi_detik: currentMusicPosition()
            });
        }
        if (guideSelect) {
            guideSelect.disabled = true;
        }
        startHint.hidden = true;
        breathingRing.setAttribute(
            'aria-label',
            'Latihan pernapasan sedang berjalan'
        );
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                startBreathingPhase(0);
            });
        });
    });
    nextButton.addEventListener('click', async function () {
        if (!hasStarted) {
            window.location.href = afterBreathingUrl;
            return;
        }
        if (isFinishing) {
            return;
        }
        isFinishing = true;
        nextButton.disabled = true;
        feedback.textContent = '';
        try {
            if (currentMusicId !== null && hasStarted) {
                await sendMusicStatus(finishMusicUrl, {}, true);
            }
            await postSessionRequest(finishSessionUrl, {
                status: 'selesai'
            });
            hasFinished = true;
            musicAudio.pause();
            window.location.href = afterBreathingUrl;
        } catch {
            feedback.textContent =
                'Sesi belum tersimpan. Coba lagi.';
            nextButton.disabled = false;
            isFinishing = false;
        }
    });
    window.addEventListener('pagehide', function () {
        clearInterval(countdownInterval);
        clearTimeout(transitionTimeout);
        if (hasStarted && !hasFinished) {
            if (currentMusicId !== null) {
                sendMusicStatus(finishMusicUrl, {}, true);
            }
            fetch(finishSessionUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    status: 'dihentikan'
                }),
                keepalive: true
            });
        }
    });
});
</script>

@endpush
