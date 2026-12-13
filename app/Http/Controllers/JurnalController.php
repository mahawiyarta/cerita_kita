<?php

// Dikerjakan oleh: fachry2005

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JurnalController extends Controller
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const DEFAULT_PROMPT =
        'Apa satu hal kecil yang paling menguras energimu hari ini?';

    private const MAX_LENGTH = 50000;

    private const EMPTY_MESSAGE = 'Tulis refleksimu terlebih dahulu.';

    private const ALLOWED_TAGS = [
        'b', 'strong', 'i', 'em', 'ul', 'ol', 'li', 'br', 'div', 'p',
    ];

    private const DROPPED_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'img', 'form', 'input', 'textarea', 'select', 'button',
        'template', 'noscript', 'head', 'title', 'link', 'meta',
    ];

    /**
     * Menampilkan halaman jurnal harian.
     */
    public function index(): View
    {
        $akunId = $this->akunId();
        $tanggal = $this->today();

        $draft = DB::table('draft_jurnal')
            ->where('akun_id', $akunId)
            ->where('tanggal', $tanggal)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->value('konten');

        return view('journal', [
            'promptText' => $this->promptFor($tanggal)->teks
                ?? self::DEFAULT_PROMPT,
            'draft' => $this->sanitizeHtml((string) $draft),
        ]);
    }

    /**
     * Alias untuk route simpan jurnal.
     * Menghubungkan method simpanJurnal pada route
     * dengan implementasi store().
     */
    public function simpanJurnal(Request $request): JsonResponse
    {
        return $this->store($request);
    }

    /**
     * Alias untuk route simpan draft.
     * Menghubungkan method simpanDraft pada route
     * dengan implementasi saveDraft().
     */
    public function simpanDraft(Request $request): JsonResponse
    {
        return $this->saveDraft($request);
    }

    /**
     * Menyimpan atau menghapus draft jurnal.
     */
    public function saveDraft(Request $request): JsonResponse
    {
        $data = $request->validate([
            'konten' => ['nullable', 'string', 'max:' . self::MAX_LENGTH],
        ], [
            'konten.max' => 'Refleksi terlalu panjang.',
        ]);

        $akunId = $this->akunId();
        $tanggal = $this->today();
        $konten = $this->sanitizeHtml($data['konten'] ?? '');

        $draft = DB::table('draft_jurnal')
            ->where('akun_id', $akunId)
            ->where('tanggal', $tanggal);

        if ($this->plainText($konten) === '') {
            $draft->delete();

            return response()->json([
                'status' => 'kosong',
            ]);
        }

        DB::transaction(function () use (
            $draft,
            $akunId,
            $tanggal,
            $konten
        ) {
            $updated = (clone $draft)->update([
                'konten' => $konten,
                'updated_at' => now(),
            ]);

            if ($updated === 0) {
                DB::table('draft_jurnal')->insert([
                    'akun_id' => $akunId,
                    'tanggal' => $tanggal,
                    'konten' => $konten,
                    'updated_at' => now(),
                ]);
            }
        });

        return response()->json([
            'status' => 'tersimpan',
        ]);
    }

    /**
     * Menyimpan jurnal harian.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'konten' => [
                'required',
                'string',
                'max:' . self::MAX_LENGTH,
            ],
        ], [
            'konten.required' => self::EMPTY_MESSAGE,
            'konten.max' => 'Refleksi terlalu panjang.',
        ]);

        $konten = $this->sanitizeHtml($data['konten']);

        if ($this->plainText($konten) === '') {
            throw ValidationException::withMessages([
                'konten' => self::EMPTY_MESSAGE,
            ]);
        }

        $akunId = $this->akunId();
        $tanggal = $this->today();
        $promptId = $this->promptFor($tanggal)->id ?? null;

        DB::transaction(function () use (
            $akunId,
            $tanggal,
            $promptId,
            $konten
        ) {
            DB::table('entri_jurnal')->insert([
                'akun_id' => $akunId,
                'prompt_id' => $promptId,
                'tanggal' => $tanggal,
                'judul' => $this->judul($tanggal),
                'konten' => $konten,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('draft_jurnal')
                ->where('akun_id', $akunId)
                ->where('tanggal', $tanggal)
                ->delete();
        });

        return response()->json([
            'status' => 'tersimpan',
            'redirect' => route('journal-summary'),
        ], 201);
    }

    /**
     * Mengambil ID akun pengguna yang sedang login.
     */
    private function akunId(): int
    {
        abort_unless(Auth::check(), 401);

        return (int) Auth::id();
    }

    /**
     * Mengambil tanggal hari ini berdasarkan zona waktu Jakarta.
     */
    private function today(): string
    {
        return now(self::TIMEZONE)->toDateString();
    }

    /**
     * Mengambil prompt jurnal berdasarkan tanggal.
     */
    private function promptFor(string $tanggal): ?object
    {
        return DB::table('prompt_jurnal')
            ->where('tanggal', $tanggal)
            ->first(['id', 'teks']);
    }

    /**
     * Membuat judul jurnal berdasarkan tanggal.
     */
    private function judul(string $tanggal): string
    {
        return 'Refleksi ' . CarbonImmutable::parse($tanggal)
            ->locale('id')
            ->translatedFormat('j F Y');
    }

    /**
     * Mengubah HTML menjadi teks biasa.
     */
    private function plainText(string $html): string
    {
        $text = html_entity_decode(
            strip_tags($html),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        return trim(
            preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? ''
        );
    }

    /**
     * Membersihkan HTML sebelum disimpan.
     */
    private function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><body>' . $html . '</body>',
            LIBXML_NOERROR | LIBXML_NOWARNING
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);

        return $body
            ? trim($this->cleanChildren($body))
            : '';
    }

    /**
     * Membersihkan elemen HTML secara rekursif.
     */
    private function cleanChildren(DOMNode $node): string
    {
        $output = '';

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $output .= htmlspecialchars(
                    $child->nodeValue ?? '',
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                );

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROPPED_TAGS, true)) {
                continue;
            }

            if ($tag === 'br') {
                $output .= '<br>';
            } elseif (in_array($tag, self::ALLOWED_TAGS, true)) {
                $output .= "<{$tag}>"
                    . $this->cleanChildren($child)
                    . "</{$tag}>";
            } else {
                $output .= $this->cleanChildren($child);
            }
        }

        return $output;
    }
}
