<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();
    }

    protected function authorization(): void
    {
        $this->gate();

        // The staff surface is the failed job API. Horizon stays on the server, not in a browser.
        Horizon::auth(fn () => false);
    }

    protected function gate(): void
    {
        Gate::define('viewHorizon', fn () => false);
    }
}
