<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GeminiChatControllerTest extends TestCase
{
    public function test_chat_send_rejects_a_missing_message(): void
    {
        Http::preventStrayRequests();

        $response = $this->postJson(route('chat.send'), []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }

    public function test_chat_send_rejects_a_message_over_two_thousand_characters(): void
    {
        Http::preventStrayRequests();

        $response = $this->postJson(route('chat.send'), [
            'message' => str_repeat('a', 2001),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }

    public function test_chat_send_returns_a_reply_using_the_validated_conversation_context(): void
    {
        config([
            'services.gemini.key' => 'test-key',
            'services.gemini.model' => 'gemini-2.5-flash-lite',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Terima kasih sudah bercerita.'],
                            ],
                        ],
                        'finishReason' => 'STOP',
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku merasa lebih lega.',
            'history' => [
                ['role' => 'user', 'text' => 'Aku sedang cemas.'],
                ['role' => 'model', 'text' => 'Aku mendengarkanmu.'],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('reply', 'Terima kasih sudah bercerita.')
            ->assertSessionHas('chat_conversations.curhat.messages');

        Http::assertSent(function (HttpRequest $request): bool {
            return $request->url()
                === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-lite:generateContent'
                && data_get($request->data(), 'contents') === [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => 'Aku sedang cemas.'],
                        ],
                    ],
                    [
                        'role' => 'model',
                        'parts' => [
                            ['text' => 'Aku mendengarkanmu.'],
                        ],
                    ],
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => 'Aku merasa lebih lega.'],
                        ],
                    ],
                ]
                && data_get($request->data(), 'generationConfig.maxOutputTokens') === 1024
                && ! array_key_exists(
                    'thinkingConfig',
                    data_get($request->data(), 'generationConfig', [])
                )
                && str_contains(
                    data_get($request->data(), 'systemInstruction.parts.0.text', ''),
                    'Jangan memberikan diagnosis.'
                )
                && str_contains(
                    data_get($request->data(), 'systemInstruction.parts.0.text', ''),
                    'Utamakan mendengarkan dan memvalidasi perasaan pengguna.'
                )
                && str_contains(
                    data_get($request->data(), 'systemInstruction.parts.0.text', ''),
                    'Jangan memberikan saran atau solusi kecuali pengguna memintanya secara jelas.'
                )
                && str_contains(
                    data_get($request->data(), 'systemInstruction.parts.0.text', ''),
                    'hentikan pemecahan masalah dan prioritaskan keselamatan'
                )
                && str_contains(
                    data_get($request->data(), 'systemInstruction.parts.0.text', ''),
                    'orang tepercaya atau layanan darurat setempat'
                )
                && str_contains(
                    data_get($request->data(), 'systemInstruction.parts.0.text', ''),
                    'Jangan mengarang nomor hotline'
                );
        });
    }

    /**
     * @return array<string, array{string}>
     */
    public static function geminiModelsSupportingMinimalThinking(): array
    {
        return [
            'default flash lite' => ['gemini-3.5-flash-lite'],
            'other supported model' => ['gemini-3.6-flash'],
            'flash lite' => ['gemini-3.1-flash-lite'],
            'flash preview' => ['gemini-3-flash-preview'],
            'flash lite image' => ['gemini-3.1-flash-lite-image'],
            'robotics preview' => ['gemini-robotics-er-2-preview'],
        ];
    }

    #[DataProvider('geminiModelsSupportingMinimalThinking')]
    public function test_chat_send_uses_minimal_thinking_for_documented_supported_models(
        string $model
    ): void {
        config([
            'services.gemini.key' => 'test-key',
            'services.gemini.model' => $model,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => 'Aku mendengarkanmu.']],
                        ],
                        'finishReason' => 'STOP',
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku ingin bercerita.',
        ]);

        $response->assertOk()
            ->assertJsonPath('reply', 'Aku mendengarkanmu.');

        Http::assertSent(function (HttpRequest $request) use ($model): bool {
            return $request->url()
                === "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent"
                && data_get($request->data(), 'generationConfig.maxOutputTokens') === 1024
                && data_get(
                    $request->data(),
                    'generationConfig.thinkingConfig.thinkingLevel'
                ) === 'MINIMAL';
        });
    }

    public function test_chat_send_uses_solution_instructions_and_keeps_crisis_safety_guidance(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => 'Kita bisa mulai dari satu langkah kecil.']],
                        ],
                        'finishReason' => 'STOP',
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku kewalahan membagi waktu kuliah.',
            'mode' => 'solusi',
            'history' => [
                ['role' => 'user', 'text' => 'Aku sering menunda tugas.'],
                ['role' => 'model', 'text' => 'Apa yang paling terasa berat?'],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('reply', 'Kita bisa mulai dari satu langkah kecil.');

        Http::assertSent(function (HttpRequest $request): bool {
            $prompt = data_get(
                $request->data(),
                'systemInstruction.parts.0.text',
                ''
            );

            return str_contains($prompt, 'Mode Solusi')
                && str_contains($prompt, 'tawarkan maksimal tiga langkah praktis')
                && str_contains($prompt, 'Jangan memberikan diagnosis.')
                && str_contains($prompt, 'hentikan pemecahan masalah dan prioritaskan keselamatan')
                && str_contains($prompt, 'orang tepercaya atau layanan darurat setempat')
                && str_contains($prompt, 'Jangan mengarang nomor hotline');
        });
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function blockedGeminiResponses(): array
    {
        return [
            'curhat prompt safety block' => [
                'curhat',
                ['promptFeedback' => ['blockReason' => 'SAFETY']],
            ],
            'solusi prompt other block' => [
                'solusi',
                ['promptFeedback' => ['blockReason' => 'OTHER']],
            ],
            'curhat candidate safety without text' => [
                'curhat',
                [
                    'candidates' => [
                        [
                            'content' => ['parts' => []],
                            'finishReason' => 'SAFETY',
                        ],
                    ],
                ],
            ],
            'solusi candidate prohibited with partial text' => [
                'solusi',
                [
                    'candidates' => [
                        [
                            'content' => [
                                'parts' => [
                                    ['text' => 'Partial provider content must not be shown.'],
                                ],
                            ],
                            'finishReason' => 'PROHIBITED_CONTENT',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{string, array<int, array<string, mixed>>, string}>
     */
    public static function maxTokenGeminiResponses(): array
    {
        return [
            'curhat thought only' => [
                'curhat',
                [['text' => 'Internal thought.', 'thought' => true]],
                'Mode Curhat',
            ],
            'curhat partial answer' => [
                'curhat',
                [['text' => 'Jawaban yang terpotong']],
                'Mode Curhat',
            ],
            'solusi thought only' => [
                'solusi',
                [['text' => 'Internal thought.', 'thought' => true]],
                'Mode Solusi',
            ],
            'solusi partial answer' => [
                'solusi',
                [['text' => 'Jawaban yang terpotong']],
                'Mode Solusi',
            ],
        ];
    }

    #[DataProvider('maxTokenGeminiResponses')]
    public function test_max_token_finish_reason_returns_a_recoverable_error_without_partial_reply(
        string $mode,
        array $parts,
        string $expectedModeInstruction
    ): void {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => ['parts' => $parts],
                        'finishReason' => 'MAX_TOKENS',
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku merasa kewalahan.',
            'mode' => $mode,
            'history' => [
                ['role' => 'user', 'text' => 'Aku sedang banyak pikiran.'],
                ['role' => 'model', 'text' => 'Aku mendengarkanmu.'],
            ],
        ]);

        $response->assertStatus(503)
            ->assertJsonPath(
                'error',
                'Anima belum menyelesaikan balasannya. Pesanmu masih tersedia—coba kirim lagi atau ringkas konteksnya.'
            )
            ->assertJsonMissingPath('reply');

        Http::assertSentCount(1);
        Http::assertSent(function (HttpRequest $request) use ($expectedModeInstruction): bool {
            $prompt = data_get($request->data(), 'systemInstruction.parts.0.text', '');

            return str_contains($prompt, $expectedModeInstruction)
                && count(data_get($request->data(), 'contents', [])) === 3;
        });
    }

    #[DataProvider('blockedGeminiResponses')]
    public function test_blocked_gemini_responses_return_a_supportive_fallback_without_history(
        string $mode,
        array $providerResponse
    ): void {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response($providerResponse),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku ingin bercerita.',
            'mode' => $mode,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('response_type', 'safety_fallback')
            ->assertJsonPath('include_in_history', false)
            ->assertJsonPath(
                'reply',
                'Maaf, aku belum bisa menanggapi pesan itu. Kamu bisa mencoba menyampaikannya dengan cara lain; aku tetap di sini untuk mendengarkan. Jika kamu sedang berada dalam bahaya langsung, hubungi orang tepercaya di dekatmu atau layanan darurat setempat.'
            );

        Http::assertSentCount(1);
    }

    public function test_chat_send_rejects_an_unknown_mode_with_422(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => 'Balasan']],
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku ingin bercerita.',
            'mode' => 'terapi',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('mode');
    }

    public function test_chat_send_rejects_a_conversation_with_an_invalid_role(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => 'Balasan']],
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku ingin bercerita.',
            'history' => [
                ['role' => 'assistant', 'text' => 'Pesan yang tidak dikenal.'],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('history.0.role');
    }

    public function test_chat_send_rejects_more_than_twenty_history_messages(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => 'Balasan']],
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku ingin bercerita.',
            'history' => array_fill(0, 21, [
                'role' => 'user',
                'text' => 'Pesan sebelumnya.',
            ]),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('history');
    }

    public function test_chat_send_accepts_exactly_ten_thousand_total_conversation_characters(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => 'Balasan singkat.']],
                        ],
                        'finishReason' => 'STOP',
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => str_repeat('c', 2000),
            'history' => [
                ['role' => 'user', 'text' => str_repeat('a', 2000)],
                ['role' => 'model', 'text' => str_repeat('b', 2000)],
                ['role' => 'user', 'text' => str_repeat('c', 2000)],
                ['role' => 'model', 'text' => str_repeat('d', 2000)],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('reply', 'Balasan singkat.');

        Http::assertSent(function (HttpRequest $request): bool {
            return count(data_get($request->data(), 'contents', [])) === 5
                && data_get($request->data(), 'generationConfig.maxOutputTokens') === 1024
                && data_get(
                    $request->data(),
                    'generationConfig.thinkingConfig.thinkingLevel'
                ) === 'MINIMAL';
        });
    }

    public function test_chat_send_rejects_more_than_ten_thousand_total_conversation_characters(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => 'Balasan']],
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => str_repeat('c', 2000),
            'history' => [
                ['role' => 'user', 'text' => str_repeat('a', 2000)],
                ['role' => 'model', 'text' => str_repeat('b', 2000)],
                ['role' => 'user', 'text' => str_repeat('c', 2000)],
                ['role' => 'model', 'text' => str_repeat('d', 2000)],
                ['role' => 'user', 'text' => 'x'],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath(
                'errors.history.0',
                'Total pesan dan konteks percakapan tidak boleh melebihi 10.000 karakter.'
            );

        Http::assertNothingSent();
    }

    public function test_chat_send_returns_too_many_requests_when_gemini_is_rate_limited(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([], 429),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku ingin bercerita.',
        ]);

        $response->assertTooManyRequests()
            ->assertJsonPath(
                'error',
                'Batas penggunaan Anima tercapai. Coba lagi nanti.'
            );
    }

    public function test_chat_send_returns_bad_gateway_when_gemini_has_no_text_reply(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => ['parts' => []],
                        'finishReason' => 'STOP',
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku ingin bercerita.',
        ]);

        $response->assertStatus(502)
            ->assertJsonPath(
                'error',
                'Gemini tidak menghasilkan balasan teks.'
            );
    }

    public function test_chat_send_returns_service_unavailable_when_gemini_cannot_be_reached(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::failedConnection(),
        ]);

        $response = $this->postJson(route('chat.send'), [
            'message' => 'Aku ingin bercerita.',
        ]);

        $response->assertStatus(503)
            ->assertJsonPath(
                'error',
                'Koneksi ke Gemini gagal atau terlalu lama.'
            );
    }
}
