<?php

namespace Tests\Feature;

use App\Models\AkunPengguna;
use App\Models\ModeChat;
use App\Models\PercakapanAi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChatControllerTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_chat_option_links_each_mode_to_its_own_chat(): void
    {
        $response = $this->get(route('chat-option'));

        $response->assertOk()
            ->assertSee('name="mode" value="curhat"', false)
            ->assertSee('name="mode" value="solusi"', false);
    }

    public function test_chat_option_offers_to_resume_an_unfinished_conversation(): void
    {
        $conversation = $this->createConversation('curhat');
        $conversation->pesan()->create([
            'pengirim' => 'pengguna',
            'isi' => 'Aku bingung.',
        ]);

        $response = $this->get(route('chat-option'));

        $response->assertOk()
            ->assertSee('Lanjutkan Percakapan Curhat?')
            ->assertSee('Lanjutkan Percakapan')
            ->assertSee('Mulai Baru')
            ->assertSee(
                route('chat-interface', ['conversation' => $conversation->getKey()]),
                false,
            );
    }

    public function test_chat_interface_restores_the_saved_conversation_history(): void
    {
        $conversation = $this->createConversation('curhat');
        $conversation->pesan()->create([
            'pengirim' => 'pengguna',
            'isi' => 'Aku sedang cemas.',
        ]);
        $conversation->pesan()->create([
            'pengirim' => 'ai',
            'isi' => 'Aku mendengarkanmu.',
        ]);

        $response = $this->get(route('chat-interface', [
            'conversation' => $conversation->getKey(),
        ]));

        $response->assertOk()
            ->assertSee('Aku sedang cemas.')
            ->assertSee('Aku mendengarkanmu.')
            ->assertSee('const initialHistory =', false)
            ->assertDontSee('Hai! Aku Anima, teman ceritamu di CeritaKita.');
    }

    public function test_chat_interface_discloses_gemini_data_handling_before_the_composer(): void
    {
        $conversation = $this->createConversation('curhat');

        $response = $this->get(route('chat-interface', [
            'conversation' => $conversation->getKey(),
        ]));
        $html = $response->getContent();

        $response->assertOk()
            ->assertSee('Pesan dan konteks percakapan dari sesi ini dikirim ke Google Gemini untuk membalas.')
            ->assertSee('Riwayat chat tersimpan agar kamu bisa melanjutkan percakapan.')
            ->assertSee('Hindari mengirim informasi pribadi yang sensitif.');

        $disclosurePosition = strpos($html, 'id="anima-data-disclosure"');
        $composerPosition = strpos($html, 'id="anima-chat-form"');

        $this->assertIsInt($disclosurePosition);
        $this->assertIsInt($composerPosition);
        $this->assertTrue($disclosurePosition < $composerPosition);
    }

    public function test_create_conversation_stores_the_selected_mode_and_redirects_to_the_chat(): void
    {
        $this->seedModeChats();

        $response = $this->post(route('chat.conversations.store'), [
            'mode' => 'curhat',
        ]);

        $conversation = PercakapanAi::query()->sole();

        $response->assertRedirect(route('chat-interface', [
            'conversation' => $conversation->getKey(),
        ]));
        $this->assertSame('curhat', $conversation->modeChat->kode);
        $this->assertSame('aktif', $conversation->status);
    }

    public function test_create_conversation_returns_created_json_for_api_clients(): void
    {
        $this->seedModeChats();

        $response = $this->postJson(route('chat.conversations.store'), [
            'mode' => 'solusi',
        ]);

        $conversation = PercakapanAi::query()->sole();

        $response->assertCreated()
            ->assertJsonPath('percakapan.id', $conversation->getKey())
            ->assertJsonPath('percakapan.mode', 'solusi')
            ->assertJsonPath('percakapan.status', 'aktif');
    }

    public function test_create_conversation_rejects_an_unknown_mode(): void
    {
        $this->seedModeChats();

        $response = $this->postJson(route('chat.conversations.store'), [
            'mode' => 'unknown',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('mode');
        $this->assertDatabaseCount('percakapan_ai', 0);
    }

    public function test_greeting_uses_the_latest_mood_and_offers_quick_replies(): void
    {
        $conversation = $this->createConversation('curhat');
        $scaleId = DB::table('skala_mood')->insertGetId([
            'nilai' => 4,
            'deskripsi' => 'Senang',
        ]);
        DB::table('catatan_mood')->insert([
            'akun_id' => $conversation->akun_id,
            'tanggal' => now()->toDateString(),
            'skala_id' => $scaleId,
        ]);

        $response = $this->getJson(route('chat.conversations.greeting', $conversation));

        $response->assertOk()
            ->assertJsonPath('sapaan', 'Hai, aku Anima. Aku melihat mood terakhirmu: Senang. Mau cerita tentang hari ini?')
            ->assertJsonCount(3, 'saran_balasan');
    }

    public function test_send_message_persists_both_messages_and_quick_replies(): void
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
                            'parts' => [['text' => 'Aku mendengarkanmu.']],
                        ],
                        'finishReason' => 'STOP',
                    ],
                ],
            ]),
        ]);
        $conversation = $this->createConversation('curhat');

        $response = $this->postJson(
            route('chat.conversations.messages', $conversation),
            ['message' => 'Aku sedang cemas.'],
        );

        $response->assertCreated()
            ->assertJsonPath('reply', 'Aku mendengarkanmu.')
            ->assertJsonCount(3, 'saran_balasan');

        $this->assertDatabaseHas('pesan', [
            'percakapan_id' => $conversation->getKey(),
            'pengirim' => 'pengguna',
            'isi' => 'Aku sedang cemas.',
        ]);
        $aiMessage = $conversation->pesan()
            ->where('pengirim', 'ai')
            ->sole();
        $this->assertSame('Aku mendengarkanmu.', $aiMessage->isi);
        $this->assertDatabaseCount('saran_balasan_cepat', 6);

        Http::assertSent(function (HttpRequest $request): bool {
            return data_get($request->data(), 'contents') === [
                [
                    'role' => 'user',
                    'parts' => [['text' => 'Aku sedang cemas.']],
                ],
            ];
        });
    }

    public function test_send_message_returns_gateway_timeout_and_keeps_the_user_message(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::failedConnection(),
        ]);
        $conversation = $this->createConversation('curhat');

        $response = $this->postJson(
            route('chat.conversations.messages', $conversation),
            ['message' => 'Aku ingin bercerita.'],
        );

        $response->assertStatus(504)
            ->assertJsonPath('error', 'Anima tidak merespons dalam 30 detik. Coba lagi.');

        $this->assertDatabaseHas('pesan', [
            'percakapan_id' => $conversation->getKey(),
            'pengirim' => 'pengguna',
        ]);
        $this->assertDatabaseMissing('pesan', [
            'percakapan_id' => $conversation->getKey(),
            'pengirim' => 'ai',
        ]);
    }

    public function test_send_message_rejects_an_empty_or_oversized_message(): void
    {
        Http::preventStrayRequests();
        $conversation = $this->createConversation('curhat');

        $this->postJson(
            route('chat.conversations.messages', $conversation),
            ['message' => ''],
        )->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->postJson(
            route('chat.conversations.messages', $conversation),
            ['message' => str_repeat('a', 2001)],
        )->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->assertDatabaseCount('pesan', 0);
    }

    public function test_chat_demo_account_uses_mahasiswa_role_for_postgres_check_constraint(): void
    {
        $this->seedModeChats();

        $this->postJson(route('chat.conversations.store'), ['mode' => 'curhat'])
            ->assertCreated();

        $this->assertDatabaseHas('akun_pengguna', [
            'email' => 'demo@ceritakita.local',
            'peran' => 'mahasiswa',
        ]);
    }

    public function test_greeting_and_send_message_forbid_access_to_another_users_conversation(): void
    {
        Http::preventStrayRequests();
        $conversation = $this->createConversation('curhat');
        $otherAccount = $this->createAccount('lain@ceritakita.local', 'Akun Lain');

        $this->actingAs($otherAccount)
            ->getJson(route('chat.conversations.greeting', $conversation))
            ->assertForbidden();

        $this->actingAs($otherAccount)
            ->postJson(route('chat.conversations.messages', $conversation), [
                'message' => 'Halo',
            ])
            ->assertForbidden();
    }

    public function test_send_message_rejects_inactive_conversation_with_conflict(): void
    {
        Http::preventStrayRequests();
        $conversation = $this->createConversation('curhat');
        $conversation->update(['status' => 'selesai']);

        $this->postJson(route('chat.conversations.messages', $conversation), [
            'message' => 'Halo',
        ])->assertStatus(409);

        $this->assertDatabaseCount('pesan', 0);
    }

    public function test_retry_after_timeout_reuses_the_saved_user_message_without_duplicating(): void
    {
        config([
            'services.gemini.key' => 'test-key',
            'services.gemini.model' => 'gemini-2.5-flash-lite',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->pushFailedConnection()
                ->push([
                    'candidates' => [
                        [
                            'content' => [
                                'parts' => [['text' => 'Aku masih di sini.']],
                            ],
                            'finishReason' => 'STOP',
                        ],
                    ],
                ]),
        ]);
        $conversation = $this->createConversation('curhat');

        $this->postJson(route('chat.conversations.messages', $conversation), [
            'message' => 'Aku lelah hari ini.',
        ])->assertStatus(504);

        $this->postJson(route('chat.conversations.messages', $conversation), [
            'message' => 'Aku lelah hari ini.',
            'retry' => true,
        ])->assertCreated()
            ->assertJsonPath('reply', 'Aku masih di sini.');

        $this->assertSame(
            1,
            $conversation->pesan()->where('pengirim', 'pengguna')->count(),
        );
        $this->assertSame(
            1,
            $conversation->pesan()->where('pengirim', 'ai')->count(),
        );
        $this->assertDatabaseCount('saran_balasan_cepat', 6);
    }

    public function test_chat_interface_wires_greeting_endpoint_and_retry_flag(): void
    {
        $conversation = $this->createConversation('curhat');

        $response = $this->get(route('chat-interface', [
            'conversation' => $conversation->getKey(),
        ]));

        $response->assertOk()
            ->assertSee(route('chat.conversations.greeting', $conversation), false)
            ->assertSee('retry: true', false)
            ->assertDontSee('history: conversationHistory.slice(-20)', false);
    }

    private function createConversation(string $mode): PercakapanAi
    {
        $this->seedModeChats();
        $modeChat = ModeChat::query()->where('kode', $mode)->sole();

        return PercakapanAi::query()->create([
            'akun_id' => $this->createAccount('demo@ceritakita.local', 'Pengguna Demo')->getKey(),
            'mode_chat_id' => $modeChat->getKey(),
            'status' => 'aktif',
        ]);
    }

    private function createAccount(string $email, string $name): AkunPengguna
    {
        $existing = AkunPengguna::query()->where('email', $email)->first();

        if ($existing instanceof AkunPengguna) {
            return $existing;
        }

        $account = new AkunPengguna;
        $account->forceFill([
            'nama' => $name,
            'email' => $email,
            'password_hash' => 'secret',
            'peran' => 'mahasiswa',
            'mahasiswa_terverifikasi' => false,
        ])->save();

        return $account;
    }

    private function seedModeChats(): void
    {
        ModeChat::query()->firstOrCreate(
            ['kode' => 'curhat'],
            [
                'nama' => 'Mode Curhat',
                'deskripsi' => 'AI mendengarkan.',
            ],
        );
        ModeChat::query()->firstOrCreate(
            ['kode' => 'solusi'],
            [
                'nama' => 'Mode Solusi',
                'deskripsi' => 'AI menawarkan langkah.',
            ],
        );
    }
}
