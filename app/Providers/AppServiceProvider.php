<?php

namespace App\Providers;

use App\Models\DaftarBelanja;
use App\Models\StokOpname;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ViewFacade::composer('layouts.partials.sidebar', function (View $view): void {
            /** @var ?User $user */
            $user = Auth::user();

            $navigationSections = [];
            $pendingOrderCount = 0;
            $pendingOpnameDraftCount = 0;

            if ($user !== null) {
                /** @var array<int, array{section: string, items: array<int, array{id: string, route: string, label: string, icon: string, perm: string, desc: string}>}> $sections */
                $sections = config('navigation.sections', []);

                foreach ($sections as $group) {
                    $allowedItems = array_values(array_filter(
                        $group['items'],
                        fn (array $item): bool => ($item['in_sidebar'] ?? false) && $user->hasPermission($item['perm'])
                    ));

                    if ($allowedItems !== []) {
                        $navigationSections[] = [
                            'section' => $group['section'],
                            'items' => $allowedItems,
                        ];
                    }
                }

                try {
                    if (Schema::hasTable('daftar_belanjas')) {
                        $pendingOrderCount = DaftarBelanja::query()
                            ->where('status', 'Perlu Dipesan')
                            ->count();
                    }

                    if ($user->isRole('Apoteker') && Schema::hasTable('stok_opnames')) {
                        $pendingOpnameDraftCount = StokOpname::query()
                            ->where('status', 'Draf')
                            ->count();
                    }
                } catch (Throwable) {
                    $pendingOrderCount = 0;
                    $pendingOpnameDraftCount = 0;
                }
            }

            $view->with([
                'navigationSections' => $navigationSections,
                'pendingOrderCount' => $pendingOrderCount,
                'pendingOpnameDraftCount' => $pendingOpnameDraftCount,
            ]);
        });
    }
}
