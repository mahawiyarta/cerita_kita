<?php

// Dikerjakan oleh: Fachry Fariska Ilham

namespace App\Http\Controllers;

use App\Models\DraftJurnal;
use App\Models\EntriJurnal;
use App\Models\PromptJurnal;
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

    private const EMPTY_MESSAGE =
        'Tulis refleksimu terlebih dahulu.';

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
     * Sequence Diagram: index()
     */
    public function index(): View
    {
        $akunId = $this->akunId();
        $tanggal = $this->today();

        // Mengambil data jurnal eksisting.
        $entri = EntriJurnal::ambilDataEksisting(
            $akunId,
            $tanggal
        );

        // Mengambil draft yang pernah disimpan.
        $draft = $this->draftPadaTanggal(
            $akunId,
            $tanggal
        );

        if ($entri !== null) {
            $dataJurnal = [
                'judul' => $entri->judul,
                'konten' => $entri->konten,
            ];
        } else {
            // Percabangan: data jurnal baru.
            $dataJurnal = $this->siapkanDataJurnalBaru(
                $tanggal
            );
        }

        // Draft terbaru diprioritaskan.
        if ($draft !== null) {
            if (trim((string) $draft->judul) !== '') {
                $dataJurnal['judul'] = $draft->judul;
            }

            if ($draft->konten !== null) {
                $dataJurnal['konten'] = $draft->konten;
            }
        }

        $prompt = $this->promptFor($tanggal);

        return $this->tampilkanHalamanJurnal(
            $prompt?->teks ?? self::DEFAULT_PROMPT,
            $dataJurnal,
            $tanggal
        );
    }

    /**
     * Menyiapkan data jurnal baru.
     * Sequence Diagram: siapkanDataJurnalBaru()
     */
    private function siapkanDataJurnalBaru(
        string $tanggal
    ): array {
        return [
            'judul' => $this->judul($tanggal),
            'konten' => '',
        ];
    }

    /**
     * Menampilkan View halaman jurnal.
     * Sequence Diagram: tampilkanHalamanJurnal()
     */
    private function tampilkanHalamanJurnal(
        string $promptText,
        array $dataJurnal,
        string $tanggal
    ): View {
        return view('journal', [
            'promptText' => $promptText,
            'draft' => $this->sanitizeHtml(
                (string) $dataJurnal['konten']
            ),
            'judulJurnal' => $dataJurnal['judul'],
            'tanggalJurnal' => $tanggal,
        ]);
    }

    /**
     * Mengambil draft jurnal berdasarkan akun dan tanggal.
     */
    private function draftPadaTanggal(
        int $akunId,
        string $tanggal
    ): ?DraftJurnal {
        return DraftJurnal::query()
            ->where('akun_id', $akunId)
            ->whereDate('tanggal', $tanggal)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Menyimpan draft jurnal.
     * Sequence Diagram: simpanDraft(judul, konten, tanggal)
     */
    public function simpanDraft(
        Request $request
    ): JsonResponse {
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

        $judulInput = trim(
            (string) ($data['judul'] ?? '')
        );

        $konten = $this->sanitizeHtml(
            $data['konten'] ?? ''
        );

        // Hapus draft apabila tidak ada judul maupun konten.
        if (
            $judulInput === ''
            && $this->plainText($konten) === ''
        ) {
            DraftJurnal::query()
                ->where('akun_id', $akunId)
                ->whereDate('tanggal', $tanggal)
                ->delete();

            return response()->json([
                'status' => 'kosong',
            ]);
        }

        $judul = $judulInput !== ''
            ? $judulInput
            : $this->judul($tanggal);

        DB::transaction(function () use (
            $akunId,
            $judul,
            $konten,
            $tanggal
        ) {
            // Operasi penyimpanan melalui Model DraftJurnal.
            DraftJurnal::simpanDraft(
                $akunId,
                $judul,
                $konten,
                $tanggal
            );
        });

        return response()->json([
            'status' => 'tersimpan',
            'message' => 'Draft berhasil disimpan.',
        ]);
    }

    /**
     * Menyimpan jurnal.
     * Sequence Diagram: simpanJurnal(judul, konten, tanggal)
     */
    public function simpanJurnal(
        Request $request
    ): JsonResponse {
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

        $judulInput = trim(
            (string) ($data['judul'] ?? '')
        );

        $judul = $judulInput !== ''
            ? $judulInput
            : $this->judul($tanggal);

        $prompt = $this->promptFor($tanggal);

        DB::transaction(function () use (
            $akunId,
            $judul,
            $konten,
            $tanggal,
            $prompt
        ) {
            // Operasi penyimpanan melalui Model EntriJurnal.
            EntriJurnal::simpanData(
                $akunId,
                $judul,
                $konten,
                $tanggal,
                $prompt?->id
            );

            // Menghapus draft setelah jurnal berhasil disimpan.
            DraftJurnal::query()
                ->where('akun_id', $akunId)
                ->whereDate('tanggal', $tanggal)
                ->delete();
        });

        return response()->json([
            'status' => 'tersimpan',
            'redirect' => route('journal-summary'),
        ], 201);
    }

    /**
     * Mengambil prompt jurnal berdasarkan tanggal.
     */
    private function promptFor(
        string $tanggal
    ): ?PromptJurnal {
        return PromptJurnal::query()
            ->whereDate('tanggal', $tanggal)
            ->first(['id', 'teks']);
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
            preg_replace(
                '/[\s\x{00A0}]+/u',
                ' ',
                $text
            ) ?? ''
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
