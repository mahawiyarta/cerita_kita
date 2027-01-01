<?php

namespace App\Http\Controllers;

use App\Models\CatatanMood;
use App\Models\EntriJurnal;
use App\Models\FileData;
use App\Models\PengaturanPrivasi;
use Dompdf\Dompdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        if ($request->has('file')) {
            $data = $request->validate(['file' => ['required', 'integer']]);
            $file = FileData::query()->where('akun_id', $request->user()->getAuthIdentifier())->findOrFail($data['file']);
            $disk = Storage::disk('local');
            abort_unless($disk->exists($file->file_path), 404);

            return view('ekspor-data', ['file' => $file, 'size' => $disk->size($file->file_path)]);
        }

        return view('ekspor-data', ['selecting' => $request->query('step') === 'pilih']);
    }

    public function prosesEkspor(Request $request): RedirectResponse
    {
        if ($this->anonymous($request)) {
            return redirect()->route('profile')->withErrors(['ekspor' => 'Ekspor tidak tersedia dalam Mode Anonim.']);
        }

        $data = $request->validate([
            'jenis' => ['required', 'array', 'min:1', 'max:4'],
            'jenis.*' => ['required', 'distinct', 'in:chat,jurnal,refleksi,mood'],
            'format' => ['required', 'in:pdf,csv'],
        ], ['jenis.required' => 'Pilih minimal satu jenis data.']);
        $accountId = $request->user()->getAuthIdentifier();
        $payload = $this->ambilData($accountId, $data['jenis']);
        $contents = $this->generateFile($payload, $data['format']);
        $fileName = 'CeritaKita_Data_'.now('Asia/Jakarta')->format('Ymd').'.'.$data['format'];
        $path = 'exports/'.Str::uuid().'.'.$data['format'];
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

        return redirect()->route('ekspor-data', ['file' => $file->id]);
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

    private function ambilData(int $accountId, array $types): array
    {
        $payload = [];
        foreach ($types as $type) {
            $payload[$type] = match ($type) {
                'chat' => DB::table('pesan')
                    ->join('percakapan_ai', 'pesan.percakapan_id', '=', 'percakapan_ai.id')
                    ->where('percakapan_ai.akun_id', $accountId)
                    ->orderBy('pesan.created_at')->orderBy('pesan.id')
                    ->get(['pesan.created_at as tanggal', 'pesan.pengirim as judul', 'pesan.isi as konten']),
                'jurnal' => EntriJurnal::query()->where('akun_id', $accountId)
                    ->orderBy('tanggal')->get(['tanggal', 'judul', 'konten']),
                'refleksi' => DB::table('ringkasan_refleksi')
                    ->join('entri_jurnal', 'ringkasan_refleksi.jurnal_id', '=', 'entri_jurnal.id')
                    ->where('entri_jurnal.akun_id', $accountId)
                    ->orderBy('ringkasan_refleksi.tanggal')
                    ->get(['ringkasan_refleksi.tanggal', 'entri_jurnal.judul', 'ringkasan_refleksi.ringkasan as konten']),
                'mood' => CatatanMood::query()
                    ->join('skala_mood', 'catatan_mood.skala_id', '=', 'skala_mood.id')
                    ->join('label_emosi', 'catatan_mood.label_emosi_id', '=', 'label_emosi.id')
                    ->where('catatan_mood.akun_id', $accountId)->orderBy('catatan_mood.tanggal')
                    ->get(['catatan_mood.tanggal', 'label_emosi.nama as judul', 'skala_mood.deskripsi as konten', 'skala_mood.nilai']),
            };
        }

        return $payload;
    }

    private function generateFile(array $payload, string $format): string
    {
        if ($format === 'csv') {
            return $this->csv($payload);
        }

        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false]);
        $pdf->loadHtml(view('exports.pdf', compact('payload'))->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return $pdf->output();
    }

    private function csv(array $payload): string
    {
        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, ['jenis', 'tanggal', 'judul', 'konten', 'nilai_mood'], escape: '');
        foreach ($payload as $type => $entries) {
            foreach ($entries as $entry) {
                $row = [$type, $entry->tanggal, $entry->judul, $entry->konten, $entry->nilai ?? ''];
                fputcsv($stream, array_map(static function ($value) {
                    return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u', (string) $value) ? "'".$value : $value;
                }, $row), escape: '');
            }
        }
        rewind($stream);
        $result = stream_get_contents($stream);
        fclose($stream);

        return $result;
    }
}
