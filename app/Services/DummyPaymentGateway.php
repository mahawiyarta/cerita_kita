<?php
namespace App\Services;
use Illuminate\Support\Str;
class DummyPaymentGateway
{
    public function createCharge(string $metode): string
    {
        abort_unless(app()->environment('local', 'testing'), 403, 'Gateway dummy hanya untuk pengujian lokal.');
        return $metode === 'virtual_account'
            ? 'DUMMY-VA-' . random_int(100000000000, 999999999999)
            : 'DUMMY-' . ($metode === 'qris_gpn' ? 'QR-' : 'EW-') . Str::upper(Str::random(24));
    }
}
