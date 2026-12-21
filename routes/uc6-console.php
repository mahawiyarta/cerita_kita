<?php
use App\Services\ConsultationBookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
Artisan::command('uc6:expire', function () {
    $jumlah = app(ConsultationBookingService::class)->expireDue();
    $this->info("$jumlah sesi kedaluwarsa dibatalkan.");
});
Schedule::command('uc6:expire')->everyMinute()->withoutOverlapping();
