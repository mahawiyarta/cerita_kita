{{-- Dikerjakan oleh: fachry2005 --}}
@extends('layouts.app')

@section('title', 'Refleksi Hari Ini - CeritaKita')

@push('styles')
    @vite('resources/css/pages/journal.css')
@endpush

@section('content')

<section class="journal-page">
    <div class="journal-container">
        <header class="journal-header">
            <h1>Refleksi Hari Ini</h1>
        </header>
        <div class="journal-prompt-wrapper">
            <div class="journal-prompt">
                <span class="journal-prompt-icon">
                    <img
                        src="{{ asset('icons/journal_prompt.svg') }}"
                        alt=""
                    >
                </span>
                <div class="journal-prompt-content">
                    <h2 class="journal-prompt-title">
                        Prompt Hari Ini
                    </h2>
                    <p class="journal-prompt-text">
                        {{ $promptText }}
                    </p>
                </div>
            </div>
        </div>
        <div
            class="journal-toolbar"
            role="toolbar"
            aria-label="Format teks jurnal"
        >
            <div class="journal-toolbar-actions">
                <button
                    type="button"
                    class="journal-format-button"
                    data-command="bold"
                    aria-label="Bold"
                    title="Tebalkan teks"
                >
                    <img
                        src="{{ asset('icons/bold.svg') }}"
                        alt=""
                    >
                </button>
                <button
                    type="button"
                    class="journal-format-button"
                    data-command="italic"
                    aria-label="Italic"
                    title="Miringkan teks"
                >
                    <img
                        src="{{ asset('icons/italic.svg') }}"
                        alt=""
                    >
                </button>
                <button
                    type="button"
                    class="journal-format-button"
                    data-command="insertUnorderedList"
                    aria-label="List"
                    title="Buat daftar"
                >
                    <img
                        src="{{ asset('icons/list.svg') }}"
                        alt=""
                    >
                </button>
            </div>
            <span
                id="journal-word-count"
                class="journal-word-count"
                aria-live="polite"
            >
                0 Kata
            </span>
        </div>
        <div class="journal-editor-wrapper">
            <div
                id="journal-editor"
                class="journal-editor"
                contenteditable="true"
                role="textbox"
                aria-label="Isi refleksi hari ini"
                aria-multiline="true"
                data-empty="true"
                data-placeholder="Tumpahkan seluruh isi pikiranmu di sini tanpa batas..."
            >{!! $draft !!}</div>
        </div>
        <div class="journal-bottom">
            <div class="journal-tools-row">
                <div class="journal-extra-tools">
                    <button
                        type="button"
                        id="journal-emoji-button"
                        class="journal-extra-button"
                        aria-label="Tambahkan emoji"
                        aria-expanded="false"
                        aria-controls="journal-emoji-picker"
                    >
                        <img
                            src="{{ asset('icons/smile.svg') }}"
                            alt=""
                        >
                    </button>
                    <button
                        type="button"
                        id="journal-attachment-button"
                        class="journal-extra-button"
                        aria-label="Pilih gambar"
                        title="Lampiran masih dalam tahap testing"
                    >
                        <img
                            src="{{ asset('icons/add_files2.svg') }}"
                            alt=""
                        >
                    </button>
                    <input
                        type="file"
                        id="journal-file-input"
                        accept="image/png,image/jpeg,image/webp"
                        hidden
                    >
                </div>
                <p
                    id="journal-draft-status"
                    class="journal-draft-status"
                    role="status"
                >
                    Draft tersimpan otomatis
                </p>
            </div>
            <div
                id="journal-emoji-picker"
                class="journal-emoji-picker"
                aria-label="Pilihan emoji"
                hidden
            >
                <button type="button" data-emoji="😊">😊</button>
                <button type="button" data-emoji="😢">😢</button>
                <button type="button" data-emoji="🥰">🥰</button>
                <button type="button" data-emoji="😔">😔</button>
                <button type="button" data-emoji="😌">😌</button>
                <button type="button" data-emoji="❤️">❤️</button>
            </div>
            <p
                id="journal-attachment-status"
                class="journal-attachment-status"
                role="status"
            ></p>
            <div class="journal-notice">
                <img
                    src="{{ asset('icons/warning.svg') }}"
                    alt=""
                >
                <p>
                    Catatan: Ringkasan pola emosi baru
                    akan aktif secara akurat setelah
                    kamu mengisi minimal 5 entri jurnal.
                </p>
            </div>
            <a
                href="{{ route('journal-summary') }}"
                id="journal-save-button"
                class="journal-save-button"
                role="button"
            >
                <span>Simpan Refleksi</span>
                <img
                    src="{{ asset('icons/arrow_next.svg') }}"
                    alt=""
                >
            </a> 
            <p
                id="journal-save-feedback"
                class="journal-save-feedback"
                role="status"
                aria-live="polite"
            ></p>
        </div>
        <nav
            class="journal-bottom-nav"
            aria-label="Navigasi utama"
        >
            <a
                href="{{ route('home') }}"
                class="journal-nav-item"
            >
                <img
                    src="{{ asset('icons/home.svg') }}"
                    alt=""
                >
                <span>Home</span>
            </a>
            <a
                href="{{ route('psikolog') }}"
                class="journal-nav-item"
            >
                <img
                    src="{{ asset('icons/psikolog.svg') }}"
                    alt=""
                >
                <span>Psikolog</span>
            </a>
            <a
                href="{{ route('chat-option') }}"
                class="journal-nav-item"
            >
                <img
                    src="{{ asset('icons/chat.svg') }}"
                    alt=""
                >
                <span>Chat</span>
            </a>
            <a
                href="{{ route('journal') }}"
                class="journal-nav-item active"
                aria-current="page"
            >
                <img
                    src="{{ asset('icons/journal.svg') }}"
                    alt=""
                >
                <span>Journal</span>
            </a>
            <a
                href="{{ route('profile') }}"
                class="journal-nav-item"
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
    const editor =
        document.getElementById('journal-editor');
    const wordCount =
        document.getElementById('journal-word-count');
    const draftStatus =
        document.getElementById('journal-draft-status');
    const saveButton =
        document.getElementById('journal-save-button');
    const saveFeedback =
        document.getElementById('journal-save-feedback');
    const emojiButton =
        document.getElementById('journal-emoji-button');
    const emojiPicker =
        document.getElementById('journal-emoji-picker');
    const attachmentButton =
        document.getElementById('journal-attachment-button');
    const fileInput =
        document.getElementById('journal-file-input');
    const attachmentStatus =
        document.getElementById('journal-attachment-status');
    const DRAFT_URL = "{{ route('journal.draft') }}";
    const STORE_URL = "{{ route('journal.store') }}";
    const CSRF_TOKEN = document
        .querySelector('meta[name="csrf-token"]')
        .getAttribute('content');
    let draftTimer = null;
    let isSaving = false;
    let latestDraftRequest = 0;
    function postJSON(url, payload, keepalive) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            keepalive: Boolean(keepalive),
            body: JSON.stringify(payload)
        });
    }
    function sanitizeHTML(html) {
        const template = document.createElement('template');
        template.innerHTML = html;
        const allowed = new Set([
            'B', 'STRONG', 'I', 'EM',
            'UL', 'OL', 'LI', 'BR',
            'DIV', 'P'
        ]);
        const blocked = new Set([
            'SCRIPT', 'STYLE', 'IFRAME',
            'OBJECT', 'SVG', 'IMG',
            'FORM', 'INPUT'
        ]);
        function cleanNode(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                return document.createTextNode(
                    node.textContent
                );
            }
            if (node.nodeType !== Node.ELEMENT_NODE) {
                return document.createDocumentFragment();
            }
            if (blocked.has(node.tagName)) {
                return document.createDocumentFragment();
            }
            const cleanElement = allowed.has(node.tagName)
                ? document.createElement(
                    node.tagName.toLowerCase()
                  )
                : document.createDocumentFragment();
            Array.from(node.childNodes).forEach(function(child) {
                cleanElement.appendChild(cleanNode(child));
            });
            return cleanElement;
        }
        const result = document.createElement('div');
        Array.from(template.content.childNodes)
            .forEach(function(node) {
                result.appendChild(cleanNode(node));
            });
        return result.innerHTML;
    }
    function getJournalText() {
        return editor.innerText
            .replace(/\u00a0/g, ' ')
            .trim();
    }
    function getWordCount() {
        const text = getJournalText();
        if (!text) {
            return 0;
        }
        return text.split(/\s+/u).filter(Boolean).length;
    }
    function updateEditor() {
        wordCount.textContent = getWordCount() + ' Kata';
        editor.dataset.empty =
            getJournalText() === '' ? 'true' : 'false';
    }
    function saveDraft(keepalive) {
        const requestId = ++latestDraftRequest;
        const konten = getJournalText() === ''
            ? ''
            : sanitizeHTML(editor.innerHTML);
        return postJSON(DRAFT_URL, { konten: konten }, keepalive)
            .then(function (response) {
                if (requestId !== latestDraftRequest) {
                    return;
                }
                draftStatus.textContent = response.ok
                    ? 'Draft tersimpan otomatis'
                    : 'Draft gagal disimpan';
            })
            .catch(function () {
                if (requestId === latestDraftRequest) {
                    draftStatus.textContent =
                        'Draft gagal disimpan';
                }
            });
    }
    function queueDraftSave() {
        clearTimeout(draftTimer);
        draftStatus.textContent = 'Menyimpan draft...';
        draftTimer = setTimeout(function () {
            draftTimer = null;
            saveDraft(false);
        }, 700);
    }
    if (getJournalText() !== '') {
        draftStatus.textContent = 'Draft dipulihkan';
    }
    updateEditor();
    editor.addEventListener('input', function () {
        updateEditor();
        queueDraftSave();
        saveFeedback.textContent = '';
    });
    editor.addEventListener('paste', function (event) {
        event.preventDefault();
        const text = event.clipboardData
            .getData('text/plain');
        document.execCommand('insertText', false, text);
        updateEditor();
        queueDraftSave();
    });
    const formatButtons =
        document.querySelectorAll('.journal-format-button');
    formatButtons.forEach(function (button) {
        button.addEventListener('mousedown', function (event) {
            event.preventDefault();
        });
        button.addEventListener('click', function () {
            const command = button.dataset.command;
            editor.focus();
            document.execCommand(command, false, null);
            updateEditor();
            queueDraftSave();
        });
    });
    emojiButton.addEventListener('click', function () {
        const willOpen = emojiPicker.hidden;
        emojiPicker.hidden = !willOpen;
        emojiButton.setAttribute(
            'aria-expanded',
            String(willOpen)
        );
    });
    document.querySelectorAll('[data-emoji]')
        .forEach(function (button) {
            button.addEventListener('click', function () {
                editor.focus();
                document.execCommand(
                    'insertText',
                    false,
                    button.dataset.emoji
                );
                emojiPicker.hidden = true;
                emojiButton.setAttribute(
                    'aria-expanded',
                    'false'
                );
                updateEditor();
                queueDraftSave();
            });
        });
    attachmentButton.addEventListener('click', function () {
        fileInput.click();
    });
    fileInput.addEventListener('change', function () {
        const file = fileInput.files[0];
        if (!file) return;
        attachmentStatus.textContent =
            'Gambar dipilih: ' + file.name +
            ' (belum diunggah atau disimpan)';
    });
    saveButton.addEventListener('click', function (event) {
        event.preventDefault();
        if (isSaving) {
            return;
        }
        if (!getJournalText()) {
            saveFeedback.textContent =
                'Tulis refleksimu terlebih dahulu.';
            editor.focus();
            return;
        }
        isSaving = true;
        clearTimeout(draftTimer);
        latestDraftRequest++;
        saveButton.setAttribute('aria-disabled', 'true');
        saveFeedback.textContent = 'Menyimpan refleksi...';
        postJSON(STORE_URL, {
            konten: sanitizeHTML(editor.innerHTML)
        })
            .then(function (response) {
                return response.json()
                    .catch(function () { return {}; })
                    .then(function (body) {
                        return { response: response, body: body };
                    });
            })
            .then(function (result) {
                if (result.response.ok) {
                    saveFeedback.textContent =
                        'Refleksi berhasil disimpan.';
                    draftStatus.textContent =
                        'Draft tersimpan otomatis';
                    window.location.assign(
                        result.body.redirect || saveButton.href
                    );
                    return;
                }
                const errors = result.body.errors || {};
                saveFeedback.textContent =
                    (errors.konten && errors.konten[0]) ||
                    (result.response.status === 401
                        ? 'Sesi berakhir. Silakan login kembali.'
                        : 'Gagal menyimpan refleksi. Coba lagi.');
                isSaving = false;
                saveButton.removeAttribute('aria-disabled');
            })
            .catch(function () {
                saveFeedback.textContent =
                    'Gagal menyimpan refleksi. Coba lagi.';
                isSaving = false;
                saveButton.removeAttribute('aria-disabled');
            });
    });
    window.addEventListener('pagehide', function () {
        if (isSaving || draftTimer === null) {
            return;
        }
        clearTimeout(draftTimer);
        draftTimer = null;
        saveDraft(true);
    });
});
</script>

@endpush