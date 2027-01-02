<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class GeminiChatController extends Controller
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

    public function send(Request $request): JsonResponse
    {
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
        $apiKey = config('services.gemini.key');
        $model = config(
            'services.gemini.model',
            'gemini-3.5-flash-lite'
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
        $mode = $validated['mode'] ?? 'curhat';
        $modeInstructions = match ($mode) {
            'curhat' => '
                Mode Curhat: Utamakan mendengarkan dan memvalidasi perasaan pengguna.
                Jangan memberikan saran atau solusi kecuali pengguna memintanya secara jelas.
            ',
            'solusi' => '
                Mode Solusi: Pahami tujuan dan kendala pengguna, lalu tawarkan maksimal tiga langkah praktis yang realistis dan tidak memaksa.
                Sampaikan pilihan sebagai opsi, bukan perintah; bila konteks belum cukup, ajukan satu pertanyaan singkat.
            ',
        };
        $contents = collect($validated['history'] ?? [])
            ->map(fn (array $message): array => [
                'role' => $message['role'],
                'parts' => [
                    ['text' => $message['text']],
                ],
            ])
            ->push([
                'role' => 'user',
                'parts' => [
                    ['text' => $validated['message']],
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
                    ]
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
                'promptFeedback.blockReason'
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
                'candidates.0.finishReason'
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
                []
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
                    'usageMetadata.candidatesTokenCount'
                ),
                'total_tokens' => data_get(
                    $body,
                    'usageMetadata.totalTokenCount'
                ),
                'response_length' => mb_strlen($reply),
            ]);
            if (trim($reply) === '') {
                return response()->json([
                    'error' => 'Gemini tidak menghasilkan balasan teks.',
                ], 502);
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
                    'text' => $reply,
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

            $request->session()->put('chat_conversations.'.$mode, [
                'mode' => $mode,
                'messages' => $messages->all(),
                'updated_at' => now()->timestamp,
            ]);

            return response()->json([
                'success' => true,
                'reply' => $reply,
                'finish_reason' => $finishReason,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Koneksi Gemini gagal.');

            return response()->json([
                'error' => 'Koneksi ke Gemini gagal atau terlalu lama.',
            ], 503);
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
}
