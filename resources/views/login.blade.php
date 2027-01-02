@extends('layouts.app')
@section('title', 'Login - Cerita Kita')

@push('styles')
    @vite('resources/css/pages/login.css')
@endpush

@section('content')

<section class="login-page">
    <div class="login-container">
        <div class="login-brand">
            <div class="login-logo-frame">
                <img
                    src="{{ asset('images/logo.svg') }}"
                    alt="Cerita Kita"
                    class="login-logo"
                >
            </div>
        </div>
        <p class="login-tagline">
            Tempat aman untuk bercerita<br>
            dan tumbuh lebih baik
        </p>
        <form
            id="login-form"
            class="login-form"
            method="POST"
            action="{{ route('login.store') }}"
        >
            @csrf
            <label for="email" class="sr-only">
                Email
            </label>
            <div class="login-input-wrapper">
                <img
                    src="{{ asset('icons/email.svg') }}"
                    alt=""
                    class="login-input-icon"
                >
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="login-input"
                    placeholder="Email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                >
            </div>
            <label for="password" class="sr-only">
                Password
            </label>
            <div class="login-input-wrapper">
                <img
                    src="{{ asset('icons/password.svg') }}"
                    alt=""
                    class="login-input-icon"
                >
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="login-input"
                    placeholder="Password"
                    autocomplete="current-password"
                    required
                >
                <button
                    type="button"
                    id="toggle-password"
                    class="login-eye-button"
                    aria-label="Tampilkan password"
                    aria-pressed="false"
                >
                    <img
                        src="{{ asset('icons/eye.svg') }}"
                        alt=""
                    >
                </button>
            </div>
            @if ($errors->any())
                <div class="login-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif
            <button type="submit" class="login-button">
                Login
            </button>
        </form>
        <div class="login-separator"></div>
        <button
            type="button"
            id="anonymous-login-button"
            class="login-anonymous"
        >
            (Masuk secara anonim)
        </button>
        <p class="login-register">
            Belum punya akun?
            <a href="#" id="register-link">Daftar</a>
        </p>
        <p
            id="login-feedback"
            class="mt-3 text-center text-xs text-gray-500"
            role="status"
            aria-live="polite"
        ></p>
    </div>
</section>
<form
    id="anonymous-login-form"
    method="POST"
    action="{{ route('login.anonymous') }}"
    hidden
>
    @csrf
</form>

@include('components.modal-anonim')
@endsection
@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const passwordInput =
        document.getElementById('password');
    const toggleButton =
        document.getElementById('toggle-password');
    const feedback =
        document.getElementById('login-feedback');
    const anonymousButton =
        document.getElementById('anonymous-login-button');
    const anonymousModal =
        document.getElementById('anonymous-modal');
    const modalCloseButton =
        document.getElementById('anonymous-modal-close');
    const anonymousForm =
        document.getElementById('anonymous-login-form');
    const registerLink =
        document.getElementById('register-link');
    toggleButton.addEventListener('click', function () {
        const isHidden =
            passwordInput.type === 'password';
        passwordInput.type =
            isHidden ? 'text' : 'password';
        toggleButton.setAttribute(
            'aria-label',
            isHidden
                ? 'Sembunyikan password'
                : 'Tampilkan password'
        );
        toggleButton.setAttribute(
            'aria-pressed',
            String(isHidden)
        );
    });
    let previousFocus = null;
    function openAnonymousModal() {
        previousFocus = document.activeElement;
        anonymousModal.hidden = false;
        document.body.style.overflow = 'hidden';
        modalCloseButton.focus();
    }
    function closeAnonymousModal() {
        anonymousModal.hidden = true;
        document.body.style.overflow = '';
        if (previousFocus) {
            previousFocus.focus();
        }
    }
    anonymousButton.addEventListener('click', function () {
        openAnonymousModal();
    });
    modalCloseButton.addEventListener('click', function (event) {
        event.preventDefault();
        anonymousForm.requestSubmit();
    });
    anonymousModal.addEventListener('click', function (event) {
        if (event.target === anonymousModal) {
            closeAnonymousModal();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (anonymousModal.hidden) {
            return;
        }
        if (event.key === 'Escape') {
            closeAnonymousModal();
            return;
        }
        if (event.key === 'Tab') {
            event.preventDefault();
            modalCloseButton.focus();
        }
    });
    registerLink.addEventListener('click', function (event) {
        event.preventDefault();
        feedback.textContent =
            'Halaman pendaftaran belum tersedia.';
    });
});
</script>

@endpush