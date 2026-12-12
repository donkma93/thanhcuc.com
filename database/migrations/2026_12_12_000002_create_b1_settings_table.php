<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cài đặt của mô-đun Thi thử tiếng Đức B1, sửa trong trang quản trị
return new class extends Migration
{
    public function up()
    {
        Schema::create('b1_settings', function (Blueprint $t) {
            $t->string('key', 40)->primary();
            $t->mediumText('value');
        });
    }

    public function down()
    {
        Schema::dropIfExists('b1_settings');
    }
};
