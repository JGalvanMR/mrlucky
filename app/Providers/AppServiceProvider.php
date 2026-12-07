<?php

namespace App\Providers;

use App\Mail\Transport\GraphTransport;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrap();

        // Driver de correo vía Microsoft Graph (MAIL_MAILER=graph)
        Mail::extend("graph", fn () => new GraphTransport(config("services.graph")));
    }
}
