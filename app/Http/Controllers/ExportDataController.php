<?php

namespace App\Http\Controllers;

use App\Models\CatatanMood;
use App\Models\EntriJurnal;
use App\Models\FileData;
use App\Models\PengaturanPrivasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Dikerjakan oleh: Asha
class ExportDataController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($this->anonymous($request)) {
            return redirect()->route('profile')->withErrors(['ekspor' => 'Ekspor tidak tersedia dalam Mode Anonim.']);
        }

        return view('ekspor-data', ['selecting' => $request->query('step') === 'pilih']);
    }

    public function prosesEkspor(Request $request): View|RedirectResponse
    {
        if ($this->anonymous($request)) {
            return redirect()->route('profile')->withErrors(['ekspor' => 'Ekspor tidak tersedia dalam Mode Anonim.']);
        }

        $data = $request->validate([
            'jenis' => ['required', 'in:semua,mood,jurnal'],
            'format' => ['required', 'in:json,csv'],
        ]);
        $accountId = $request->user()->getAuthIdentifier();
        $payload = [];
        if ($data['jenis'] !== 'jurnal') {
            $payload['mood'] = CatatanMood::query()->where('akun_id', $accountId)
                ->orderBy('tanggal')->get(['tanggal', 'skala_id', 'label_emosi_id'])->toArray();
        }
        if ($data['jenis'] !== 'mood') {
            $payload['jurnal'] = EntriJurnal::query()->where('akun_id', $accountId)
                ->orderBy('tanggal')->get(['tanggal', 'judul', 'konten'])->toArray();
        }

        $contents = $data['format'] === 'csv'
            ? $this->csv($payload)
            : json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $fileName = 'ceritakita-' . Str::uuid() . '.' . $data['format'];
        $path = 'exports/' . $fileName;
        $disk = Storage::disk('local');
        if (! $disk->put($path, $contents)) {
            return back()->withErrors(['ekspor' => 'Berkas ekspor tidak dapat disimpan.']);
        }

        try {
            $file = new FileData;
            $file->forceFill([
                'akun_id' => $accountId, 'nama_file' => $fileName,
                'format_file' => $data['format'], 'file_path' => $path,
            ])->save();
        } catch (\Throwable $error) {
            $disk->delete($path);
            throw $error;
        }

        return view('ekspor-data', ['file' => $file, 'size' => strlen($contents)]);
    }

    public function downloadFile(Request $request): StreamedResponse|RedirectResponse
    {
        if ($this->anonymous($request)) {
            return redirect()->route('profile')->withErrors(['ekspor' => 'Ekspor tidak tersedia dalam Mode Anonim.']);
        }

        $data = $request->validate(['id' => ['required', 'integer']]);
        $file = FileData::query()->where('akun_id', $request->user()->getAuthIdentifier())->findOrFail($data['id']);
        abort_unless(Storage::disk('local')->exists($file->file_path), 404);

        return Storage::disk('local')->download($file->file_path, $file->nama_file, ['Cache-Control' => 'private, no-store']);
    }

    private function anonymous(Request $request): bool
    {
        return $request->session()->get('is_anonymous', false) ||
            PengaturanPrivasi::query()->where('akun_id', $request->user()->getAuthIdentifier())
                ->where('mode_anonim', true)->exists();
    }

    private function csv(array $payload): string
    {
        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, ['jenis', 'tanggal', 'judul', 'konten', 'skala_id', 'label_emosi_id'], escape: '');
        foreach ($payload as $type => $entries) {
            foreach ($entries as $entry) {
                $row = [$type, $entry['tanggal'], $entry['judul'] ?? '', $entry['konten'] ?? '',
                    $entry['skala_id'] ?? '', $entry['label_emosi_id'] ?? ''];
                fputcsv($stream, array_map(static function ($value) {
                    return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u', (string) $value) ? "'" . $value : $value;
                }, $row), escape: '');
            }
        }
        rewind($stream);
        $result = stream_get_contents($stream);
        fclose($stream);

        return $result;
    }
}
