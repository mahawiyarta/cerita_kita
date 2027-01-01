{{-- Dikerjakan oleh: Asha --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #192a20; font-size: 11pt; }
        h1, h2 { color: #355e43; }
        h2 { text-transform: capitalize; border-bottom: 1px solid #d6e4da; }
        p { overflow-wrap: break-word; white-space: pre-wrap; }
    </style>
</head>
<body>
    <h1>Data CeritaKita</h1>
    @foreach ($payload as $type => $entries)
        <h2>{{ $type }}</h2>
        @forelse ($entries as $entry)
            <strong>{{ $entry->tanggal }} · {{ $entry->judul }}</strong>
            @isset($entry->nilai)<span> ({{ $entry->nilai }})</span>@endisset
            <p>{{ $entry->konten }}</p>
        @empty
            <p>Belum ada data.</p>
        @endforelse
    @endforeach
</body>
</html>
