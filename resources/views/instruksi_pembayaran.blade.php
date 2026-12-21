<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instruksi pembayaran</title>
<style>body{font:16px system-ui;background:#f4f6f4;color:#20332a;margin:0}main{max-width:460px;margin:35px auto;padding:24px;background:white;border:1px solid #ddd;border-radius:14px}code{display:block;padding:15px;background:#eee;overflow-wrap:anywhere}button{display:block;width:100%;padding:11px;margin:9px 0;border:1px solid #42634e;border-radius:7px;background:#42634e;color:white;font:inherit}a{color:#42634e}</style></head><body><main>
<h1>{{ $pembayaran->status === 'Lunas' ? 'Booking berhasil' : 'Instruksi pembayaran' }}</h1><p>Sesi #{{ $sesi->id }}</p><p>Status pembayaran: <strong>{{ $pembayaran->status }}</strong></p><p>Status sesi: {{ $sesi->status }}</p><p>Total: Rp {{ number_format($pembayaran->total,0,',','.') }}</p>
@if($pembayaran->status === 'Menunggu')
<p>{{ $pembayaran->metode === 'virtual_account' ? 'Nomor VA dummy' : 'Kode pembayaran dummy (bukan QR yang dapat dipindai)' }}</p><code>{{ $pembayaran->gateway_ref }}</code>
<p>Batas bayar: {{ $pembayaran->kedaluwarsa_at->format('d/m/Y H:i:s') }}</p><p>Jangan gunakan kode ini untuk transaksi nyata.</p>
<form method="post" action="{{ route('uc6.payment.callback') }}">@csrf<input type="hidden" name="gateway_ref" value="{{ $pembayaran->gateway_ref }}"><button name="status" value="Lunas">Simulasi bayar berhasil</button><button name="status" value="Gagal">Simulasi bayar gagal</button><button name="status" value="Cek">Cek status / kedaluwarsa</button></form>
@elseif($pembayaran->status === 'Lunas')
<p>Psikolog telah diberi notifikasi. Tunggu konfirmasi sesi.</p><h2>Panduan persiapan sesi</h2>@forelse($panduan as $item)<h3>{{ $item->judul }}</h3><p>{{ $item->isi }}</p>@empty<p>Panduan belum tersedia pada database.</p>@endforelse
@elseif($pembayaran->status === 'Gagal' && $sesi->status === 'Menunggu Pembayaran')
<p>Pembayaran gagal. Kamu dapat mencoba lagi sebelum batas waktu.</p><a href="{{ route('uc6.payment.summary',$sesi->id) }}">Coba bayar lagi</a>
@else<p>Sesi dibatalkan karena batas pembayaran sudah habis. Pilih jadwal baru.</p>@endif
</main></body></html>
