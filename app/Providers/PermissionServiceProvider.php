<?php

namespace App\Providers;

use Orchid\Platform\ItemPermission;
use Orchid\Platform\OrchidServiceProvider;

class PermissionServiceProvider extends OrchidServiceProvider
{
    /**
     * Register permissions for the application.
     *
     * @return ItemPermission[]
     */
    public function permissions(): array
    {
        return [
            ItemPermission::group('Cash Flow')
                ->addPermission('app.cash-register.create', 'Full access to cash register')
        ];
    }
}
