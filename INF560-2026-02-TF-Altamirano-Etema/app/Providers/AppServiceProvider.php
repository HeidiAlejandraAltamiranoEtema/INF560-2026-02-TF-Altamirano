<?php

namespace App\Providers;

use App\Models\Consulta;
use App\Models\Mascota;
use App\Policies\ConsultaPolicy;
use App\Policies\MascotaPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Mascota::class, MascotaPolicy::class);
        Gate::policy(Consulta::class, ConsultaPolicy::class);
    }
}