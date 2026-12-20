<?php

declare(strict_types=1);

namespace App\Orchid;

use App\Orchid\Resources\TransactionCategoryResource;
use Orchid\Platform\Dashboard;
use Orchid\Platform\ItemPermission;
use Orchid\Platform\OrchidServiceProvider;
use Orchid\Screen\Actions\Menu;

class PlatformProvider extends OrchidServiceProvider
{
    /**
     * Bootstrap the application services.
     *
     * @param Dashboard $dashboard
     *
     * @return void
     */
    public function boot(Dashboard $dashboard): void
    {
        parent::boot($dashboard);

        // ...
    }

    /**
     * Register the application menu.
     *
     * @return Menu[]
     */
    public function menu(): array
    {
        return [
            Menu::make(__('Dashboard'))
                ->icon('bs.speedometer')
                ->route('platform.main')
                ->divider(),

            Menu::make(__('Cash Register'))
                ->icon('bag')
                ->route('cash.index')
                ->title(__('Cash Flow'))
                ->permission('app.cash-register.create'),

            Menu::make('Cash Settings')
                ->icon('bs.sliders')
                ->list([
                    Menu::make(TransactionCategoryResource::label())
                    ->icon('bs.cash-coin')
                        ->route('platform.resource.list', [TransactionCategoryResource::uriKey()]),
                ]),

            Menu::make(__('Users'))
                ->icon('bs.people')
                ->route('platform.systems.users')
                ->permission('platform.systems.users')
                ->title(__('Access Controls')),

            Menu::make(__('Roles'))
                ->icon('bs.shield')
                ->route('platform.systems.roles')
                ->permission('platform.systems.roles'),

            Menu::make(__('Exp'))
                ->icon('bs.shield')
                ->route('platform.example')
        ];
    }

    /**
     * Register permissions for the application.
     *
     * @return ItemPermission[]
     */
    public function permissions(): array
    {
        return [
            ItemPermission::group(__('System'))
                ->addPermission('platform.systems.roles', __('Roles'))
                ->addPermission('platform.systems.users', __('Users')),
        ];
    }
}
