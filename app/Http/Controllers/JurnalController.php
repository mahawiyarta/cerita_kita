<?php

// Dikerjakan oleh: Fachry Fariska Ilham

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
     * Menampilkan halaman jurnal.
     * Langkah 3-4 pada Sequence Diagram.
     */
    public function index(): View
    {
        $akunId = $this->akunId();
        $tanggal = $this->today();

        // Langkah 4a: mengambil data jurnal yang sudah ada.
        $entri = $this->entriPadaTanggal($akunId, $tanggal);

        // Mengambil draft yang mungkin pernah disimpan.
        $draft = $this->draftPadaTanggal($akunId, $tanggal);

        // Draft memiliki prioritas agar perubahan terakhir tidak hilang.
        $konten = $draft?->konten
            ?? $entri?->konten
            ?? '';

        $judul = $draft && trim((string) $draft->judul) !== ''
            ? $draft->judul
            : ($entri?->judul ?? $this->judul($tanggal));

        // Langkah 4b: jika belum ada data, siapkan jurnal baru.
        return view('journal', [
            'promptText' => $this->promptFor($tanggal)?->teks
                ?? self::DEFAULT_PROMPT,
            'draft' => $this->sanitizeHtml((string) $konten),
            'judulJurnal' => $judul,
            'tanggalJurnal' => $tanggal,
        ]);
    }

    /**
     * Mengambil jurnal pengguna pada tanggal tertentu.
     */
    private function entriPadaTanggal(
        int $akunId,
        string $tanggal
    ): ?object {
        return DB::table('entri_jurnal')
            ->where('akun_id', $akunId)
            ->where('tanggal', $tanggal)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first(['id', 'judul', 'konten']);
    }

    /**
     * Mengambil draft pengguna pada tanggal tertentu.
     */
    private function draftPadaTanggal(
        int $akunId,
        string $tanggal
    ): ?object {
        return DB::table('draft_jurnal')
            ->where('akun_id', $akunId)
            ->where('tanggal', $tanggal)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first(['id', 'judul', 'konten']);
    }

    /**
     * Menyimpan draft jurnal.
     * Langkah 6-8 pada Sequence Diagram.
     */
    public function saveDraft(Request $request): JsonResponse
    {
        $data = $request->validate([
            'judul' => ['nullable', 'string', 'max:150'],
            'konten' => [
                'nullable',
                'string',
                'max:' . self::MAX_LENGTH,
            ],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'judul.max' => 'Judul jurnal terlalu panjang.',
            'konten.max' => 'Refleksi terlalu panjang.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
        ]);

        $akunId = $this->akunId();
        $tanggal = $data['tanggal'] ?? $this->today();

        $judul = trim((string) ($data['judul'] ?? ''));
        $judul = $judul !== '' ? $judul : null;

        $konten = $this->sanitizeHtml($data['konten'] ?? '');

        // Hapus draft apabila judul dan konten sama-sama kosong.
        if ($judul === null && $this->plainText($konten) === '') {
            DB::table('draft_jurnal')
                ->where('akun_id', $akunId)
                ->where('tanggal', $tanggal)
                ->delete();

            return response()->json([
                'status' => 'kosong',
            ]);
        }

        DB::transaction(function () use (
            $akunId,
            $tanggal,
            $judul,
            $konten
        ) {
            $draft = $this->draftPadaTanggal($akunId, $tanggal);

            if ($draft) {
                DB::table('draft_jurnal')
                    ->where('id', $draft->id)
                    ->update([
                        'judul' => $judul,
                        'konten' => $konten,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('draft_jurnal')->insert([
                    'akun_id' => $akunId,
                    'tanggal' => $tanggal,
                    'judul' => $judul,
                    'konten' => $konten,
                    'updated_at' => now(),
                ]);
            }
        });

        return response()->json([
            'status' => 'tersimpan',
            'message' => 'Draft berhasil disimpan.',
        ]);
    }

    /**
     * Menyimpan jurnal.
     * Langkah 10-11 pada Sequence Diagram.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'judul' => ['nullable', 'string', 'max:150'],
            'konten' => [
                'required',
                'string',
                'max:' . self::MAX_LENGTH,
            ],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'judul.max' => 'Judul jurnal terlalu panjang.',
            'konten.required' => self::EMPTY_MESSAGE,
            'konten.max' => 'Refleksi terlalu panjang.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
        ]);

        $konten = $this->sanitizeHtml($data['konten']);

        if ($this->plainText($konten) === '') {
            throw ValidationException::withMessages([
                'konten' => self::EMPTY_MESSAGE,
            ]);
        }

        $akunId = $this->akunId();
        $tanggal = $data['tanggal'] ?? $this->today();

        $judul = trim((string) ($data['judul'] ?? ''));
        $judul = $judul !== '' ? $judul : $this->judul($tanggal);

        $promptId = $this->promptFor($tanggal)?->id ?? null;

        DB::transaction(function () use (
            $akunId,
            $tanggal,
            $judul,
            $konten,
            $promptId
        ) {
            // Memeriksa apakah jurnal pada tanggal tersebut sudah ada.
            $entri = DB::table('entri_jurnal')
                ->where('akun_id', $akunId)
                ->where('tanggal', $tanggal)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first(['id']);

            if ($entri) {
                // Perbarui jurnal yang sudah ada.
                DB::table('entri_jurnal')
                    ->where('id', $entri->id)
                    ->update([
                        'prompt_id' => $promptId,
                        'judul' => $judul,
                        'konten' => $konten,
                        'updated_at' => now(),
                    ]);
            } else {
                // Buat jurnal baru.
                DB::table('entri_jurnal')->insert([
                    'akun_id' => $akunId,
                    'prompt_id' => $promptId,
                    'tanggal' => $tanggal,
                    'judul' => $judul,
                    'konten' => $konten,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Hapus draft setelah jurnal berhasil disimpan.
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

    private function akunId(): int
    {
        abort_unless(Auth::check(), 401);

        return (int) Auth::id();
    }

    private function today(): string
    {
        return now(self::TIMEZONE)->toDateString();
    }

    private function promptFor(string $tanggal): ?object
    {
        return DB::table('prompt_jurnal')
            ->where('tanggal', $tanggal)
            ->first(['id', 'teks']);
    }

    private function judul(string $tanggal): string
    {
        return 'Refleksi ' . CarbonImmutable::parse($tanggal)
            ->locale('id')
            ->translatedFormat('j F Y');
    }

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
