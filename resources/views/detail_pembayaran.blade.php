<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Rincian pembayaran</title>
<style>body{font:16px system-ui;background:#f4f6f4;color:#20332a;margin:0}main{max-width:460px;margin:35px auto;padding:24px;background:white;border:1px solid #ddd;border-radius:14px}label{display:block;margin:12px 0}button{padding:12px 18px;background:#42634e;color:white;border:0;border-radius:7px;width:100%;font:inherit}dl{display:grid;grid-template-columns:1fr auto;gap:10px}dd{margin:0}small{color:#555}</style></head>
<body><main><h1>Rincian pembayaran</h1><p>Sesi #{{ $sesi->id }} · {{ $sesi->jenis_sesi }}</p>
<dl><dt>Tarif awal</dt><dd>Rp {{ number_format($rincian['tarif_awal'],0,',','.') }}</dd><dt>Diskon mahasiswa</dt><dd>Rp {{ number_format($rincian['diskon'],0,',','.') }}</dd><dt><strong>Total</strong></dt><dd><strong>Rp {{ number_format($rincian['total'],0,',','.') }}</strong></dd></dl>
<p>Batas pembayaran: {{ $sesi->batas_pembayaran->format('d/m/Y H:i:s') }}</p>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<form method="post" action="{{ route('uc6.payment.pay',$sesi->id) }}">@csrf
<h2>Pilih metode</h2><label><input type="radio" name="metode" value="qris_gpn" required checked> QRIS/GPN</label><label><input type="radio" name="metode" value="e_wallet"> E-wallet</label><label><input type="radio" name="metode" value="virtual_account"> Virtual account</label>
<p><small>Simulasi lokal, tidak ada transaksi uang sungguhan.</small></p><button type="submit">Bayar sekarang</button></form></main></body></html>
