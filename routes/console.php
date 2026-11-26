<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('stock:rebuild-unit-balances', function () {
    $service = app(\App\Services\StockCalculationService::class);
    $pairs = collect()
        ->merge(DB::table('goods_receipt_allocations as gra')
            ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
            ->join('purchase_request_item_allocations as pria', 'gra.purchase_request_item_allocation_id', '=', 'pria.id')
            ->select('gri.product_id', 'pria.project_unit_id as unit_id')
            ->get())
        ->merge(DB::table('project_dispatch_items as pdi')
            ->join('project_dispatches as pd', 'pdi.project_dispatch_id', '=', 'pd.id')
            ->select('pdi.product_id', 'pd.project_unit_id as unit_id')
            ->get())
        ->merge(DB::table('project_dispatch_return_items')->select('product_id', 'project_unit_id as unit_id')->get())
        ->merge(DB::table('project_unit_transfers')->select('product_id', 'from_project_unit_id as unit_id')->get())
        ->merge(DB::table('project_unit_transfer_items as puti')
            ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
            ->select('put.product_id', 'puti.to_project_unit_id as unit_id')
            ->get())
        ->filter(fn ($row) => $row->product_id && $row->unit_id)
        ->unique(fn ($row) => $row->product_id . '-' . $row->unit_id);

    $service->refreshUnitBalances($pairs->map(fn ($row) => [(int) $row->product_id, (int) $row->unit_id])->values()->all());
    $this->info('تم إعادة بناء ' . $pairs->count() . ' رصيد وحدة من المستندات.');
})->purpose('إعادة حساب أرصدة الوحدات من المستندات');
