@extends('layouts.app')

@section('title', 'Chat Anima - CeritaKita')

@push('styles')
    @vite('resources/css/pages/chat-interface.css')
@endpush

@section('content')

<section class="anima-page">
    <div class="anima-container">
        <header class="anima-header">
            <a
                href="{{ route('chat-option') }}"
                class="anima-back"
                aria-label="Kembali ke pilihan mode cerita"
            >
                <img
                    src="{{ asset('icons/arrow_back.svg') }}"
                    alt=""
                >
            </a>
            <div class="anima-header-info">
                <h1 class="anima-name">
                    Anima
                    <span class="anima-mode">
                        Mode {{ $mode === 'solusi' ? 'Solusi' : 'Curhat' }}
                    </span>
                </h1>
                <span class="anima-online">
                    <img
                        src="{{ asset('icons/online.svg') }}"
                        alt=""
                    >
                    ONLINE
                </span>
            </div>
        </header>
        <div
            class="anima-messages"
            id="anima-messages"
            role="log"
            aria-label="Riwayat percakapan Anima"
        >
            @if (count($historyForJs) === 0)
                <div class="anima-message assistant">
                    <span class="anima-avatar">
                        <img
                            src="{{ asset('icons/robot.svg') }}"
                            alt=""
                        >
                    </span>
                    <div class="anima-bubble">
                        <p class="anima-bubble-text">
                            @if ($mode === 'solusi')
                                Kita bisa membahas situasimu dan mencari langkah yang terasa cocok untukmu.
                            @else
                                Hai! Aku Anima, teman ceritamu di CeritaKita. Ada yang ingin kamu ceritakan hari ini?
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        </div>
        <div
            id="anima-quick-replies"
            class="anima-quick-replies"
            aria-label="Saran balasan cepat"
            hidden
        ></div>
        <div class="anima-composer">
            <p
                id="anima-data-disclosure"
                class="anima-disclosure"
            >
                Pesan dan konteks percakapan dari sesi ini dikirim ke Google Gemini untuk membalas.
                Riwayat chat tersimpan agar kamu bisa melanjutkan percakapan.
                Hindari mengirim informasi pribadi yang sensitif.
            </p>
            <form
                id="anima-chat-form"
                class="anima-chat-form"
            >
                @csrf
                <button
                    type="button"
                    class="anima-attach"
                    disabled
                    title="Fitur lampiran belum tersedia"
                    aria-label="Lampiran belum tersedia"
                >
                    <img
                        src="{{ asset('icons/add_files.svg') }}"
                        alt=""
                    >
                </button>
                <div class="anima-input-wrapper">
                    <input
                        type="text"
                        id="anima-input"
                        class="anima-input"
                        placeholder="{{ $mode === 'solusi' ? 'Apa yang ingin kamu cari solusinya?' : 'Ketik pesanmu di sini...' }}"
                        aria-label="{{ $mode === 'solusi' ? 'Tulis pesan untuk Mode Solusi' : 'Tulis pesan untuk Mode Curhat' }}"
                        maxlength="2000"
                        autocomplete="off"
                        required
                    >
                    <button
                        type="submit"
                        id="anima-send-button"
                        class="anima-send"
                        aria-label="Kirim pesan"
                    >
                        <img
                            src="{{ asset('icons/send_chat.svg') }}"
                            alt=""
                        >
                    </button>
                </div>
            </form>
        </div>
        <p
            id="anima-feedback"
            class="anima-feedback"
            role="status"
            aria-live="polite"
        ></p>
        <button
            type="button"
            id="anima-retry"
            class="anima-retry"
            hidden
        >
            Coba Lagi
        </button>
        <nav
            class="anima-bottom-nav"
            aria-label="Navigasi utama"
        >
            <a
                href="{{ route('home') }}"
                class="anima-nav-item"
            >
                <img
                    src="{{ asset('icons/home.svg') }}"
                    alt=""
                >
                <span>Home</span>
            </a>
            <a
                href="{{ route('psikolog') }}"
                class="anima-nav-item"
            >
                <img
                    src="{{ asset('icons/psikolog.svg') }}"
                    alt=""
                >
                <span>Psikolog</span>
            </a>
            <a
                href="{{ route('chat-option') }}"
                class="anima-nav-item active"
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
                class="anima-nav-item"
            >
                <img
                    src="{{ asset('icons/journal.svg') }}"
                    alt=""
                >
                <span>Journal</span>
            </a>
            <a
                href="{{ route('profile') }}"
                class="anima-nav-item"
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
    const chatForm =
        document.getElementById('anima-chat-form');
    const chatInput =
        document.getElementById('anima-input');
    const messagesContainer =
        document.getElementById('anima-messages');
    const sendButton =
        document.getElementById('anima-send-button');
    const feedback =
        document.getElementById('anima-feedback');
    const retryButton =
        document.getElementById('anima-retry');
    const quickRepliesContainer =
        document.getElementById('anima-quick-replies');
    const robotIcon =
        "{{ asset('icons/robot.svg') }}";
    const chatEndpoint =
        "{{ route('chat.conversations.messages', $conversation) }}";
    const greetingEndpoint =
        "{{ route('chat.conversations.greeting', $conversation) }}";
    const chatMode = @json($mode);
    const initialHistory = @json($historyForJs);
    const replyTimeoutMs = 30000;
    const quickReplies = {
        curhat: [
            'Aku masih merasa sedih.',
            'Terima kasih sudah mendengarkan.',
            'Aku ingin cerita lebih banyak.'
        ],
        solusi: [
            'Aku bingung harus mulai dari mana.',
            'Apa langkah pertama yang bisa aku coba?',
            'Aku ingin membahas pilihan lain.'
        ]
    };
    let isSending = false;
    let lastFailedMessage = '';
    function getCurrentTime() {
        return new Intl.DateTimeFormat('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        }).format(new Date());
    }
    function scrollToBottom() {
        messagesContainer.scrollTop =
            messagesContainer.scrollHeight;
    }
    function appendMessage(text, sender, typing = false, time = null) {
        const messageWrapper =
            document.createElement('div');
        messageWrapper.className =
            'anima-message ' + sender;
        if (typing) {
            messageWrapper.classList.add('is-typing');
        }
        if (sender === 'assistant') {
            const avatar =
                document.createElement('span');
            avatar.className = 'anima-avatar';
            const avatarImage =
                document.createElement('img');
            avatarImage.src = robotIcon;
            avatarImage.alt = '';
            avatar.appendChild(avatarImage);
            messageWrapper.appendChild(avatar);
        }
        const bubble =
            document.createElement('div');
        bubble.className = 'anima-bubble';
        const paragraph =
            document.createElement('p');
        paragraph.className = 'anima-bubble-text';
        paragraph.textContent = text;
        bubble.appendChild(paragraph);
        if (!typing) {
            const timeElement =
                document.createElement('time');
            timeElement.className = 'anima-message-time';
            timeElement.textContent = time || getCurrentTime();
            bubble.appendChild(timeElement);
        }
        messageWrapper.appendChild(bubble);
        messagesContainer.appendChild(messageWrapper);
        scrollToBottom();
        return messageWrapper;
    }
    function hideQuickReplies() {
        quickRepliesContainer.hidden = true;
        quickRepliesContainer.replaceChildren();
    }
    function renderQuickReplies(serverSuggestions = null) {
        const suggestions = Array.isArray(serverSuggestions) && serverSuggestions.length > 0
            ? serverSuggestions
            : (quickReplies[chatMode] || quickReplies.curhat);
        quickRepliesContainer.replaceChildren();
        suggestions.forEach(function (text) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'anima-quick-reply';
            button.textContent = text;
            button.addEventListener('click', function () {
                sendMessage(text);
            });
            quickRepliesContainer.appendChild(button);
        });
        quickRepliesContainer.hidden = false;
    }
    async function loadGreeting() {
        try {
            const response = await fetch(greetingEndpoint, {
                headers: {
                    'Accept': 'application/json'
                }
            });
            if (!response.ok) {
                renderQuickReplies();
                return;
            }
            const data = await response.json();
            const greetingText = messagesContainer.querySelector('.anima-message.assistant .anima-bubble-text');
            if (greetingText && data.sapaan) {
                greetingText.textContent = data.sapaan;
            }
            renderQuickReplies(data.saran_balasan);
        } catch {
            renderQuickReplies();
        }
    }
    async function sendMessage(message, isRetry = false) {
        if (!message || isSending) {
            return;
        }
        isSending = true;
        sendButton.disabled = true;
        chatInput.disabled = true;
        chatInput.value = '';
        feedback.textContent = '';
        retryButton.hidden = true;
        hideQuickReplies();
        const userBubble =
            appendMessage(message, 'user');
        const typingBubble =
            appendMessage(
                'Anima sedang mengetik...',
                'assistant',
                true
            );
        const controller = new AbortController();
        const timeoutId = setTimeout(function () {
            controller.abort();
        }, replyTimeoutMs);
        let allowRetry = true;
        try {
            const payload = isRetry
                ? { message: message, retry: true }
                : { message: message };
            const response = await fetch(chatEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN':
                        chatForm.querySelector(
                            'input[name="_token"]'
                        ).value
                },
                body: JSON.stringify(payload),
                signal: controller.signal
            });
            const data = await response.json();
            if (!response.ok || !data.reply) {
                if (response.status === 403 || response.status === 409) {
                    allowRetry = false;
                }
                throw new Error(
                    data.error ||
                    data.message ||
                    'Gagal mendapatkan balasan Anima.'
                );
            }
            typingBubble.remove();
            appendMessage(data.reply, 'assistant');
            lastFailedMessage = '';
            renderQuickReplies(data.saran_balasan);
        } catch (error) {
            typingBubble.remove();
            userBubble.remove();
            chatInput.value = message;
            lastFailedMessage = allowRetry ? message : '';
            retryButton.hidden = !allowRetry;
            feedback.textContent =
                error.name === 'AbortError'
                    ? 'Anima tidak merespons dalam 30 detik. Coba lagi.'
                    : (
                        error.message ||
                        'Terjadi kesalahan saat menghubungi Anima.'
                    );
        } finally {
            clearTimeout(timeoutId);
            isSending = false;
            sendButton.disabled = false;
            chatInput.disabled = false;
            chatInput.focus();
            scrollToBottom();
        }
    }
    chatForm.addEventListener('submit', function (event) {
        event.preventDefault();
        sendMessage(chatInput.value.trim(), false);
    });
    retryButton.addEventListener('click', function () {
        sendMessage(lastFailedMessage, true);
    });
    initialHistory.forEach(function (message) {
        appendMessage(
            message.text,
            message.role === 'model' ? 'assistant' : 'user',
            false,
            message.time
        );
    });
    if (initialHistory.length > 0) {
        renderQuickReplies();
    } else {
        loadGreeting();
    }
});
</script>

@endpush
