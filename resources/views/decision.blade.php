@extends('layouts.app')

@section('title', 'Decision & Crisis Support - CeritaKita')

@push('styles')
    @vite('resources/css/pages/decision.css')
@endpush

@section('content')

<section class="decision-page">
    <div class="decision-container">
        <header class="decision-header">
            <a
                href="{{ route('journal-summary') }}"
                class="decision-back"
                aria-label="Kembali ke Journal Summary"
            >
                <img
                    src="{{ asset('icons/arrow_back.svg') }}"
                    alt=""
                >
            </a>
            <h1>Pilih Kategori</h1>
        </header>
        <div class="decision-content">
            <div class="decision-illustration">
                <img
                    src="{{ asset('images/decision_image.png') }}"
                    alt="Ilustrasi seseorang yang sedang berpikir dengan tangan di dagu"
                >
            </div>
            <p class="decision-description">
                Butuh bantuan untuk
                memutuskan sesuatu atau
                sedang dalam kondisi sulit?
            </p>
            <div class="decision-options">
                <button
                    type="button"
                    id="start-decision"
                    class="decision-option"
                    data-start-url="{{ route('decisions.start') }}"
                    data-next-url="{{ route('decision-summary') }}"
                >
                    <div class="decision-option-icon">
                        <img
                            src="{{ asset('icons/decision_icon1.svg') }}"
                            alt=""
                        >
                    </div>
                    <div class="decision-option-info">
                        <h2 class="decision-option-title">
                            Timbang &amp; Putuskan
                        </h2>
                        <p class="decision-option-description">
                            Bantu saya mengambil keputusan
                        </p>
                    </div>
                </button>
                <a
                    href="{{ route('action-plan', ['from' => 'decision']) }}"
                    class="decision-option"
                >
                    <div class="decision-option-icon">
                        <img
                            src="{{ asset('icons/decision_icon2.svg') }}"
                            alt=""
                        >
                    </div>
                    <div class="decision-option-info">
                        <h2 class="decision-option-title">
                            Butuh Bantuan Sekarang
                        </h2>
                        <p class="decision-option-description">
                            Saya merasa kewalahan atau
                            dalam kondisi kritis
                        </p>
                    </div>
                </a>
            </div>
            <p
                id="decision-error"
                class="decision-error"
                role="alert"
                hidden
            ></p>
            <p
                id="decision-status"
                class="sr-only"
                role="status"
                aria-live="polite"
            ></p>
        </div>
    </div>
</section>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const startButton = document.getElementById(
                'start-decision'
            );
            const errorBox = document.getElementById(
                'decision-error'
            );
            const statusBox = document.getElementById(
                'decision-status'
            );

            if (!startButton || !errorBox) {
                return;
            }

            const titleElement = startButton.querySelector(
                '.decision-option-title'
            );
            const defaultTitle = titleElement
                ? titleElement.textContent.trim()
                : '';
            const csrfToken = document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute('content') ?? '';
            const startUrl = startButton.dataset.startUrl;
            const nextUrl = startButton.dataset.nextUrl;

            startButton.addEventListener('click', async function () {
                if (startButton.disabled) {
                    return;
                }

                startButton.disabled = true;
                startButton.setAttribute('aria-busy', 'true');
                errorBox.hidden = true;
                errorBox.textContent = '';

                if (titleElement) {
                    titleElement.textContent = 'Memulai…';
                }

                if (statusBox) {
                    statusBox.textContent =
                        'Memulai sesi Decision Support, mohon tunggu.';
                }

                try {
                    const response = await fetch(startUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({}),
                    });

                    const data = await response
                        .json()
                        .catch(() => ({}));

                    if (
                        response.status !== 201
                        || !data.sesi
                        || !data.sesi.id
                    ) {
                        throw new Error(
                            data.error
                            || data.message
                            || 'Sesi Decision Support gagal dibuat.'
                        );
                    }

                    window.location.href = nextUrl
                        + '?sesi='
                        + encodeURIComponent(data.sesi.id);
                } catch (error) {
                    errorBox.textContent = error.message;
                    errorBox.hidden = false;
                    startButton.disabled = false;
                    startButton.removeAttribute('aria-busy');

                    if (titleElement) {
                        titleElement.textContent = defaultTitle;
                    }

                    if (statusBox) {
                        statusBox.textContent =
                            'Sesi Decision Support gagal dimulai.';
                    }
                }
            });

            window.addEventListener('pageshow', function () {
                startButton.disabled = false;
                startButton.removeAttribute('aria-busy');

                if (titleElement) {
                    titleElement.textContent = defaultTitle;
                }
            });
        });
    </script>
@endpush
