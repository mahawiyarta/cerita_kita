<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\CatatanMood;
use App\Models\ModeChat;
use App\Models\PercakapanAi;
use App\Models\Pesan;
use App\Models\SaranBalasanCepat;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChatController extends Controller
{
    private const MAX_CONVERSATION_CHARACTERS = 10_000;

    private const MAX_OUTPUT_TOKENS = 1024;

    private const MODELS_SUPPORTING_MINIMAL_THINKING = [
        'gemini-3.6-flash',
        'gemini-3.5-flash-lite',
        'gemini-3.1-flash-lite',
        'gemini-3.1-flash-lite-image',
        'gemini-3-flash-preview',
        'gemini-robotics-er-2-preview',
    ];

    private const SAFETY_FINISH_REASONS = [
        'SAFETY',
        'BLOCKLIST',
        'PROHIBITED_CONTENT',
        'SPII',
        'IMAGE_SAFETY',
        'IMAGE_PROHIBITED_CONTENT',
        'ESCALATION',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const QUICK_REPLIES = [
        'curhat' => [
            'Aku masih merasa sedih.',
            'Terima kasih sudah mendengarkan.',
            'Aku ingin cerita lebih banyak.',
        ],
        'solusi' => [
            'Aku bingung harus mulai dari mana.',
            'Apa langkah pertama yang bisa aku coba?',
            'Aku ingin membahas pilihan lain.',
        ],
    ];

    public function showModes(): View
    {
        $resumable = PercakapanAi::query()
            ->with('modeChat')
            ->where('akun_id', $this->currentAccount()->getKey())
            ->where('status', 'aktif')
            ->whereHas('pesan')
            ->latest('updated_at')
            ->first();

        return view('chat-option', ['resumable' => $resumable]);
    }

    public function showConversation(Request $request): View|RedirectResponse
    {
        $account = $this->currentAccount();
        $conversationId = $request->query('conversation');
        $conversation = is_numeric($conversationId)
            ? PercakapanAi::query()
                ->with('modeChat')
                ->where('akun_id', $account->getKey())
                ->find((int) $conversationId)
            : null;

        if ($conversation === null) {
            $conversation = PercakapanAi::query()
                ->with('modeChat')
                ->where('akun_id', $account->getKey())
                ->where('status', 'aktif')
                ->latest('updated_at')
                ->first();
        }

        if ($conversation === null) {
            return redirect()->route('chat-option');
        }

        $history = $conversation->pesan()
            ->orderBy('id')
            ->get()
            ->map(fn (Pesan $message): array => [
                'role' => $message->pengirim === 'ai' ? 'model' : 'user',
                'text' => $message->isi,
                'time' => $message->created_at ? Carbon::parse($message->created_at)->format('H:i') : now()->format('H:i'),
            ])
            ->all();

        return view('chat-interface', [
            'conversation' => $conversation,
            'mode' => $conversation->modeChat->kode,
            'history' => $history,
            'historyForJs' => collect($history)
                ->map(fn (array $message): array => [
                    'role' => $message['role'],
                    'text' => $message['text'],
                ])
                ->all(),
        ]);
    }

    public function createConversation(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:curhat,solusi'],
        ]);
        $modeChat = ModeChat::query()
            ->where('kode', $validated['mode'])
            ->first();

        if ($modeChat === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Mode chat belum tersedia.',
                ], 500);
            }

            return back()->withErrors([
                'mode' => 'Mode chat belum tersedia.',
            ]);
        }

        $conversation = PercakapanAi::query()->create([
            'akun_id' => $this->currentAccount()->getKey(),
            'mode_chat_id' => $modeChat->getKey(),
            'status' => 'aktif',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'percakapan' => [
                    'id' => $conversation->getKey(),
                    'mode' => $modeChat->kode,
                    'status' => $conversation->status,
                ],
            ], 201);
        }

        return redirect()->route('chat-interface', [
            'conversation' => $conversation->getKey(),
        ]);
    }

    public function resumeConversation(Request $request): RedirectResponse
    {
        $mode = $request->query('mode') === 'solusi' ? 'solusi' : 'curhat';
        $conversation = PercakapanAi::query()
            ->where('akun_id', $this->currentAccount()->getKey())
            ->where('status', 'aktif')
            ->whereHas('modeChat', fn ($query) => $query->where('kode', $mode))
            ->latest('updated_at')
            ->first();

        if ($conversation === null) {
            return redirect()->route('chat-option');
        }

        return redirect()->route('chat-interface', [
            'conversation' => $conversation->getKey(),
        ]);
    }

    public function greeting(PercakapanAi $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);
        $conversation->loadMissing('modeChat');
        $mode = $conversation->modeChat->kode;
        $lastMessage = $conversation->pesan()->latest('id')->first();
        $mood = CatatanMood::query()
            ->with('skala')
            ->where('akun_id', $conversation->akun_id)
            ->latest('tanggal')
            ->first();

        return response()->json([
            'sapaan' => $this->buildGreeting($mode, $lastMessage, $mood),
            'saran_balasan' => $this->quickRepliesFor($mode),
        ]);
    }

    public function sendMessage(Request $request, PercakapanAi $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        if ($conversation->status !== 'aktif') {
            return response()->json([
                'error' => 'Percakapan ini sudah tidak aktif.',
            ], 409);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'retry' => ['sometimes', 'boolean'],
        ]);
        $conversation->loadMissing('modeChat');
        $mode = $conversation->modeChat->kode;
        $isRetry = (bool) ($validated['retry'] ?? false);
        $existingMessages = $conversation->pesan()
            ->orderBy('id')
            ->get();
        $userMessage = null;
        $suggestions = null;

        if ($isRetry) {
            $lastMessage = $existingMessages->last();

            if (
                $lastMessage instanceof Pesan
                && $lastMessage->pengirim === 'pengguna'
                && $lastMessage->isi === $validated['message']
            ) {
                $userMessage = $lastMessage;
                $suggestions = $lastMessage->saranBalasan()
                    ->orderBy('urutan')
                    ->pluck('teks')
                    ->all();
                $existingMessages = $existingMessages->slice(0, -1)->values();
            }
        }

        $history = $existingMessages
            ->map(fn (Pesan $message): array => [
                'role' => $message->pengirim === 'ai' ? 'model' : 'user',
                'text' => $message->isi,
            ])
            ->all();
        $totalConversationCharacters = mb_strlen($validated['message'])
            + collect($history)
                ->sum(fn (array $message): int => mb_strlen($message['text']));
        if ($totalConversationCharacters > self::MAX_CONVERSATION_CHARACTERS) {
            throw ValidationException::withMessages([
                'message' => 'Total pesan dan konteks percakapan tidak boleh melebihi 10.000 karakter.',
            ]);
        }

        if ($userMessage === null) {
            $userMessage = $conversation->pesan()->create([
                'pengirim' => 'pengguna',
                'isi' => $validated['message'],
            ]);
            $suggestions = $this->saveQuickReplies($userMessage, $mode);
            $conversation->touch();
        } elseif ($suggestions === []) {
            $suggestions = $this->saveQuickReplies($userMessage, $mode);
        }

        $result = $this->requestAI(
            $validated['message'],
            $this->trimHistory($history),
            $mode,
            504,
        );

        if ($result instanceof JsonResponse) {
            if ($result->getStatusCode() === 504) {
                $result->setData(array_merge(
                    $result->getData(true),
                    ['saran_balasan' => $suggestions],
                ));
            }

            return $result;
        }

        $aiMessage = $conversation->pesan()->create([
            'pengirim' => 'ai',
            'isi' => $result['reply'],
        ]);
        $aiSuggestions = $this->saveQuickReplies($aiMessage, $mode);
        $conversation->touch();

        return response()->json([
            'success' => true,
            'reply' => $result['reply'],
            'pesan' => [
                'id' => $aiMessage->getKey(),
                'pengirim' => 'ai',
                'isi' => $result['reply'],
            ],
            'saran_balasan' => $aiSuggestions,
            'finish_reason' => $result['finish_reason'],
        ], 201);
    }

    public function send(Request $request): JsonResponse
    {
        // Endpoint lama tetap tersedia untuk klien dan test yang belum pindah.
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'mode' => ['sometimes', 'string', 'in:curhat,solusi'],
            'history' => ['sometimes', 'array', 'list', 'max:20'],
            'history.*' => ['required', 'array:role,text'],
            'history.*.role' => ['required', 'in:user,model'],
            'history.*.text' => ['required', 'string', 'max:2000'],
        ]);
        $totalConversationCharacters = mb_strlen($validated['message'])
            + collect($validated['history'] ?? [])
                ->sum(fn (array $message): int => mb_strlen($message['text']));
        if ($totalConversationCharacters > self::MAX_CONVERSATION_CHARACTERS) {
            throw ValidationException::withMessages([
                'history' => 'Total pesan dan konteks percakapan tidak boleh melebihi 10.000 karakter.',
            ]);
        }

        $result = $this->requestAI(
            $validated['message'],
            $validated['history'] ?? [],
            $validated['mode'] ?? 'curhat',
        );

        if ($result instanceof JsonResponse) {
            return $result;
        }

        $messages = collect($validated['history'] ?? [])
            ->map(fn (array $message): array => [
                'role' => $message['role'],
                'text' => $message['text'],
                'time' => now()->format('H:i'),
            ])
            ->push([
                'role' => 'user',
                'text' => $validated['message'],
                'time' => now()->format('H:i'),
            ])
            ->push([
                'role' => 'model',
                'text' => $result['reply'],
                'time' => now()->format('H:i'),
            ])
            ->values();

        while (
            $messages->count() > 20
            || $messages->sum(
                fn (array $message): int => mb_strlen($message['text']),
            ) > 8_000
        ) {
            $messages = $messages->slice(2)->values();
        }

        $request->session()->put('chat_conversations.curhat', [
            'mode' => 'curhat',
            'messages' => $messages->all(),
            'updated_at' => now()->timestamp,
        ]);

        return response()->json([
            'success' => true,
            'reply' => $result['reply'],
            'finish_reason' => $result['finish_reason'],
        ]);
    }

    /**
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{reply: string, finish_reason: string|null}|JsonResponse
     */
    private function requestAI(
        string $message,
        array $history,
        string $mode,
        int $timeoutStatus = 503,
    ): array|JsonResponse {
        $apiKey = config('services.gemini.key');
        $model = config(
            'services.gemini.model',
            'gemini-3.5-flash-lite',
        );
        $generationConfig = [
            'maxOutputTokens' => self::MAX_OUTPUT_TOKENS,
        ];
        if (in_array($model, self::MODELS_SUPPORTING_MINIMAL_THINKING, true)) {
            $generationConfig['thinkingConfig'] = [
                'thinkingLevel' => 'MINIMAL',
            ];
        }
        if (empty($apiKey)) {
            return response()->json([
                'error' => 'API key Gemini belum dikonfigurasi.',
            ], 500);
        }
        $modeInstructions = match ($mode) {
            'solusi' => '
                Mode Solusi: Pahami tujuan dan kendala pengguna, lalu tawarkan maksimal tiga langkah praktis yang realistis dan tidak memaksa.
                Sampaikan pilihan sebagai opsi, bukan perintah; bila konteks belum cukup, ajukan satu pertanyaan singkat.
            ',
            default => '
                Mode Curhat: Utamakan mendengarkan dan memvalidasi perasaan pengguna.
                Jangan memberikan saran atau solusi kecuali pengguna memintanya secara jelas.
            ',
        };
        $contents = collect($history)
            ->map(fn (array $item): array => [
                'role' => $item['role'],
                'parts' => [
                    ['text' => $item['text']],
                ],
            ])
            ->push([
                'role' => 'user',
                'parts' => [
                    ['text' => $message],
                ],
            ])
            ->all();
        $systemPrompt = "
            Kamu adalah Anima, asisten AI
            dalam aplikasi CeritaKita.

            Gunakan bahasa Indonesia yang
            hangat, natural, dan mudah dipahami.

            Jangan menghakimi atau meremehkan perasaan.
            {$modeInstructions}

            Kamu bukan psikolog atau tenaga medis.
            Jangan memberikan diagnosis.
            Jangan memberikan instruksi medis atau obat.

            Jika ada indikasi bahaya atau krisis, termasuk bahaya langsung, keinginan menyakiti diri, bunuh diri, kekerasan, atau pengguna tidak dapat menjaga keselamatannya, hentikan pemecahan masalah dan prioritaskan keselamatan.
            Tanggapi dengan empati dan anjurkan pengguna menghubungi orang tepercaya atau layanan darurat setempat.
            Jangan mengarang nomor hotline atau sumber bantuan.

            Berikan respons yang jelas, relevan,
            dan tidak panjang.

            Usahakan menyelesaikan setiap kalimat
            dan jangan mengakhiri jawaban
            di tengah kalimat.
        ";

        try {
            $response = Http::timeout(30)
                ->connectTimeout(10)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                    [
                        'systemInstruction' => [
                            'parts' => [
                                [
                                    'text' => $systemPrompt,
                                ],
                            ],
                        ],
                        'contents' => $contents,
                        'generationConfig' => $generationConfig,
                    ],
                );
            if ($response->failed()) {
                Log::warning('Gemini API gagal', [
                    'status' => $response->status(),
                ]);
                if ($response->status() === 429) {
                    return response()->json([
                        'error' => 'Batas penggunaan Anima tercapai. Coba lagi nanti.',
                    ], 429);
                }
                if ($response->status() === 503) {
                    return response()->json([
                        'error' => 'Anima sedang sibuk. Silakan coba beberapa saat lagi.',
                    ], 503);
                }

                return response()->json([
                    'error' => 'Gemini belum dapat memproses permintaan.',
                    'status' => $response->status(),
                    'detail' => config('app.debug')
                        ? $response->json('error.message')
                        : null,
                ], 502);
            }
            $body = $response->json();
            $promptBlockReason = data_get(
                $body,
                'promptFeedback.blockReason',
            );
            if (is_string($promptBlockReason)
                && $promptBlockReason !== ''
                && $promptBlockReason !== 'BLOCK_REASON_UNSPECIFIED') {
                Log::info('Gemini memblokir prompt.', [
                    'block_reason' => $promptBlockReason,
                ]);

                return $this->safetyFallbackResponse();
            }
            $finishReason = data_get(
                $body,
                'candidates.0.finishReason',
            );
            if (in_array($finishReason, self::SAFETY_FINISH_REASONS, true)) {
                Log::info('Gemini memblokir kandidat.', [
                    'finish_reason' => $finishReason,
                ]);

                return $this->safetyFallbackResponse();
            }
            if ($finishReason === 'MAX_TOKENS') {
                Log::warning('Jawaban Gemini mencapai batas token.', [
                    'finish_reason' => $finishReason,
                ]);

                return response()->json([
                    'error' => 'Anima belum menyelesaikan balasannya. Pesanmu masih tersedia—coba kirim lagi atau ringkas konteksnya.',
                ], 503);
            }
            $parts = data_get(
                $body,
                'candidates.0.content.parts',
                [],
            );
            $reply = collect($parts)
                ->filter(function ($part) {
                    return isset($part['text'])
                        && empty($part['thought']);
                })
                ->pluck('text')
                ->implode('');
            Log::info('Gemini response metadata', [
                'finish_reason' => $finishReason,
                'output_tokens' => data_get(
                    $body,
                    'usageMetadata.candidatesTokenCount',
                ),
                'total_tokens' => data_get(
                    $body,
                    'usageMetadata.totalTokenCount',
                ),
                'response_length' => mb_strlen($reply),
            ]);
            if (trim($reply) === '') {
                return response()->json([
                    'error' => 'Gemini tidak menghasilkan balasan teks.',
                ], 502);
            }

            return [
                'reply' => $reply,
                'finish_reason' => $finishReason,
            ];
        } catch (ConnectionException $e) {
            Log::warning('Koneksi Gemini gagal.');

            return response()->json([
                'error' => $timeoutStatus === 504
                    ? 'Anima tidak merespons dalam 30 detik. Coba lagi.'
                    : 'Koneksi ke Gemini gagal atau terlalu lama.',
            ], $timeoutStatus);
        }
    }

    private function safetyFallbackResponse(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'reply' => 'Maaf, aku belum bisa menanggapi pesan itu. Kamu bisa mencoba menyampaikannya dengan cara lain; aku tetap di sini untuk mendengarkan. Jika kamu sedang berada dalam bahaya langsung, hubungi orang tepercaya di dekatmu atau layanan darurat setempat.',
            'response_type' => 'safety_fallback',
            'include_in_history' => false,
        ]);
    }

    private function buildGreeting(
        string $mode,
        ?Pesan $lastMessage,
        ?CatatanMood $mood,
    ): string {
        if ($mood !== null) {
            $moodLabel = $mood->skala?->deskripsi ?? 'terakhir';

            return $mode === 'solusi'
                ? "Hai, aku Anima. Aku melihat mood terakhirmu: {$moodLabel}. Apa yang ingin kamu selesaikan hari ini?"
                : "Hai, aku Anima. Aku melihat mood terakhirmu: {$moodLabel}. Mau cerita tentang hari ini?";
        }

        if ($lastMessage !== null) {
            return $mode === 'solusi'
                ? 'Hai lagi. Mau lanjut membahas langkah berikutnya?'
                : 'Hai lagi. Kita bisa lanjut dari percakapan terakhirmu.';
        }

        return $this->buildGeneralGreeting($mode);
    }

    private function buildGeneralGreeting(string $mode): string
    {
        return $mode === 'solusi'
            ? 'Hai! Aku Anima. Kita bisa membahas situasimu dan mencari langkah yang terasa cocok untukmu.'
            : 'Hai! Aku Anima, teman ceritamu di CeritaKita. Ada yang ingin kamu ceritakan hari ini?';
    }

    /**
     * @return array<int, string>
     */
    private function quickRepliesFor(string $mode): array
    {
        return self::QUICK_REPLIES[$mode] ?? self::QUICK_REPLIES['curhat'];
    }

    /**
     * @return array<int, string>
     */
    private function saveQuickReplies(Pesan $message, string $mode): array
    {
        $suggestions = $this->quickRepliesFor($mode);

        foreach ($suggestions as $index => $text) {
            SaranBalasanCepat::query()->create([
                'pesan_id' => $message->getKey(),
                'teks' => $text,
                'urutan' => $index,
            ]);
        }

        return $suggestions;
    }

    /**
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array<int, array{role: string, text: string}>
     */
    private function trimHistory(array $history): array
    {
        $history = collect($history)->slice(-20)->values()->all();

        while (
            count($history) > 0
            && collect($history)->sum(
                fn (array $message): int => mb_strlen($message['text']),
            ) > 8_000
        ) {
            array_shift($history);
        }

        return $history;
    }

    private function authorizeConversation(PercakapanAi $conversation): void
    {
        abort_unless(
            $conversation->akun_id === $this->currentAccount()->getKey(),
            403,
            'Akses ke percakapan ditolak.',
        );
    }

    private function currentAccount(): AkunPengguna
    {
        $authenticated = Auth::user();

        if ($authenticated instanceof AkunPengguna) {
            return $authenticated;
        }

        // shortcut: akun demo sampai login terhubung ke seluruh route chat.
        $account = AkunPengguna::query()
            ->where('email', 'demo@ceritakita.local')
            ->first();

        if ($account instanceof AkunPengguna) {
            return $account;
        }

        $account = new AkunPengguna;
        $account->forceFill([
            'nama' => 'Pengguna Demo',
            'email' => 'demo@ceritakita.local',
            'password_hash' => Hash::make(Str::random(40)),
            'peran' => 'mahasiswa',
            'mahasiswa_terverifikasi' => false,
        ])->save();

        return $account;
    }
}
