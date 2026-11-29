<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Product;
use App\Models\TransferRequest;
use App\Observers\ProductObserver;
use Illuminate\Support\Facades\App;
use App\Models\WarehouseTransfer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Support\Permissions\PermissionRegistry;
use App\Support\Impersonation;

class AppServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Gate::before(function ($user, $ability) {
            if (!$user instanceof User) {
                return null;
            }

            return app(PermissionRegistry::class)->check($user, $ability);
        });

        Product::observe(ProductObserver::class);
        App::setLocale(config('app.locale'));
        Schema::defaultStringLength(191);

        View::composer('*', function ($view) {
            $impersonating = !app()->runningInConsole() && Impersonation::active();
            $view->with('impersonating', $impersonating);
            $view->with('impersonatorName', $impersonating ? Impersonation::actorName() : null);
        });

        View::composer(['layouts.navigation', 'reports.stock_report'], function ($view) {
            $counts = [
                'pendingTransferRequests' => 0,
                'pendingTransfersCount' => 0,
                'inTransitTransfersCount' => 0,
            ];

            $user = Auth::user();
            if (!$user) {
                $view->with($counts);
                return;
            }

            $warehouseIds = $user->warehouses->pluck('id')->all();
            if ($warehouseIds === []) {
                $view->with($counts);
                return;
            }

            $hasRequests = Cache::remember('schema.transfer_requests', 3600, fn () => Schema::hasTable('transfer_requests'));
            $hasTransfers = Cache::remember('schema.warehouse_transfers', 3600, fn () => Schema::hasTable('warehouse_transfers'));

            if ($hasRequests) {
                $counts['pendingTransferRequests'] = TransferRequest::query()
                    ->where('status', 'pending')
                    ->whereIn('to_warehouse_id', $warehouseIds)
                    ->count();
            }

            if ($hasTransfers) {
                $counts['pendingTransfersCount'] = WarehouseTransfer::query()
                    ->whereIn('from_warehouse_id', $warehouseIds)
                    ->where('status', 'pending')
                    ->count();

                $counts['inTransitTransfersCount'] = WarehouseTransfer::query()
                    ->whereIn('to_warehouse_id', $warehouseIds)
                    ->where('status', 'in_transit')
                    ->count();
            }

            $view->with($counts);
        });
    }

    public function register()
    {
        //
    }
}