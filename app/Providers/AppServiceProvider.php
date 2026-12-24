<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Thi thử tiếng Đức: ngoài phòng thi (menu web, trang quản trị) đường dẫn mặc định là B1
        URL::defaults(['capdo' => 'b1']);
    }
}
