<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function open(): Sale
    {
        $now = now();
        DB::insert("INSERT INTO sales (status, total_cents, created_at, updated_at) VALUES ('open', 0, ?, ?) ON CONFLICT (status) WHERE status = 'open' DO NOTHING", [$now, $now]);

        return Sale::query()->where('status', 'open')->firstOrFail();
    }

    public function cancel(Sale $sale): bool
    {
        return Sale::query()->whereKey($sale->id)->where('status', 'open')->update([
            'status' => 'canceled', 'canceled_at' => now(), 'updated_at' => now(),
        ]) === 1;
    }
}
