<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /** Tạo tài khoản quản trị đầu tiên với mật khẩu ngẫu nhiên. Đã có tài khoản thì không đụng tới. */
    public function run()
    {
        if (AdminUser::query()->exists()) {
            $this->command->info('Đã có tài khoản quản trị, bỏ qua.');

            return;
        }
        $matKhau = Str::random(16);
        AdminUser::create(['name' => 'Admin Thanh Cúc', 'email' => 'admin@thanhcuc.edu.vn', 'password' => $matKhau, 'role' => 'admin', 'is_active' => true]);
        $this->command->info("Tài khoản: admin@thanhcuc.edu.vn | Mật khẩu (chỉ hiện một lần): $matKhau");
    }
}
