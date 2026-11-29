<?php

use App\Models\Order;
use App\Models\Rental;
use App\Services\Pos\PosCatalogSync;
use App\Services\Pos\PosClient;
use App\Services\Pos\PosOrderPusher;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pos:sync', function (PosCatalogSync $sync) {
    if (! PosClient::configured()) {
        $this->warn('POS_URL / POS_API_KEY are not set; nothing to sync.');

        return 0;
    }

    $stats = $sync->run();
    $this->info(sprintf(
        'POS sync: %d created, %d updated, %d deactivated, %d photos.',
        $stats['created'], $stats['updated'], $stats['deactivated'], $stats['images'],
    ));

    return 0;
})->purpose('Pull products, stock and rental reservations from the POS');

Artisan::command('pos:push-pending', function (PosOrderPusher $pusher) {
    $sent = 0;
    foreach ([Order::class, Rental::class] as $model) {
        $model::query()->whereNull('pos_pushed_at')->orderBy('id')->limit(50)->get()
            ->each(function ($record) use ($pusher, &$sent): void {
                $sent += $pusher->push($record) ? 1 : 0;
            });
    }
    $this->info("Sent {$sent} order(s) to the POS.");

    return 0;
})->purpose('Retry sending web orders and rental bookings to the POS');

// The POS also pings /api/v1/pos/webhook on every change; this is the safety net.
Schedule::command('pos:sync')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('pos:push-pending')->everyFiveMinutes()->withoutOverlapping();
