<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminAuth;
use App\Models\AdminUser;
use App\ThiThuB1\Db;
use App\ThiThuB1\TaiKhoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaoMatTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        foreach (['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:'] as $k => $v) {
            putenv("$k=$v");
            $_ENV[$k] = $_SERVER[$k] = $v;
        }

        return parent::createApplication();
    }

    private function quanTri(): AdminUser
    {
        return AdminUser::create(['name' => 'Quản lý', 'email' => 'ql@thu.test', 'password' => 'mat-khau-cu-1', 'role' => 'admin', 'is_active' => true])->fresh();
    }

    public function test_http_chuyen_sang_https_va_co_dau_bao_ve()
    {
        $this->get('http://thanhcuc.com/phong-hoc?a=1&b=2')->assertStatus(301)->assertHeader('Location', 'https://thanhcuc.com/phong-hoc?a=1&b=2');
        $this->get('https://thanhcuc.com/admin/login')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy');
        $this->get('http://127.0.0.1:8790/admin/login')->assertOk(); // máy chạy thử
    }

    public function test_doi_mat_khau_hoac_khoa_thi_phien_cu_het_hieu_luc()
    {
        $u = $this->quanTri();
        $cu = AdminAuth::phien($u);
        $this->withSession(['admin_user' => $cu])->get('/admin/profile')->assertOk();
        $this->withSession(['admin_user' => ['name' => 'x', 'is_active' => true]])->get('/admin/profile')->assertRedirect('/admin/login');
        $u->update(['password' => 'mat-khau-moi-2']);
        $this->withSession(['admin_user' => $cu])->get('/admin/profile')->assertRedirect('/admin/login');
        $moi = AdminAuth::phien($u->fresh());
        $u->update(['is_active' => false]);
        $this->withSession(['admin_user' => $moi])->get('/admin/profile')->assertRedirect('/admin/login');
    }

    public function test_doi_mat_khau_can_mat_khau_dang_dung_va_khong_de_doan()
    {
        $u = $this->quanTri();
        $gui = fn ($cu, $moi, $email = 'ql@thu.test') => $this->withSession(['admin_user' => AdminAuth::phien($u->fresh())])
            ->put('/admin/profile', ['name' => 'Quản lý', 'email' => $email, 'current_password' => $cu, 'password' => $moi, 'password_confirmation' => $moi]);
        $gui('sai', 'mat-khau-moi-2')->assertSessionHasErrors('current_password');
        $gui('sai', '', 'khac@thu.test')->assertSessionHasErrors('current_password');
        foreach (['ngan', 'admin12345', 'Password2026', '1234567890', 'aaaaaaaaaaaa'] as $p) {
            $gui('mat-khau-cu-1', $p)->assertSessionHasErrors('password');
        }
        $gui('', '')->assertSessionHasNoErrors(); // chỉ sửa tên
        $gui('mat-khau-cu-1', 'mat-khau-moi-2')->assertSessionHasNoErrors();
        $this->get('/admin/profile')->assertOk(); // máy vừa đổi vẫn đăng nhập
        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'ql@thu.test', 'password' => 'mat-khau-moi-2'])->assertRedirect('/admin/dashboard');
    }

    public function test_gio_kiem_tra_van_co_gioi_han_theo_mang()
    {
        for ($i = 0; $i < 199; $i++) {
            Db::b('login_fail')->insert(['key' => sha1('lop:9.9.9.9'), 'at' => time()]);
        }
        $this->assertSame(0, TaiKhoan::phaiCho(['lop:9.9.9.9']));
        TaiKhoan::ghiSai(['lop:9.9.9.9']);
        $this->assertGreaterThan(0, TaiKhoan::phaiCho(['lop:9.9.9.9']));
    }
}
