<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\ExamRegistration;
use App\Models\ExamSchedule;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Các form và trang ai cũng mở được, không cần đăng nhập. Chạy trên CSDL trong bộ nhớ. */
class FormCongKhaiTest extends TestCase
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

    private function lichThi(): ExamSchedule
    {
        return ExamSchedule::create([
            'exam_type' => 'telc', 'level' => 'B1', 'exam_period' => 'Kỳ thử', 'exam_date' => now()->addMonths(2)->toDateString(),
            'registration_deadline' => now()->addMonth()->toDateString(), 'location' => 'Hà Nội', 'fee' => 1000000,
            'max_participants' => 20, 'current_participants' => 0,
        ]);
    }

    public function test_dang_ky_thi_khong_tu_dat_duoc_trang_thai_noi_bo()
    {
        $lich = $this->lichThi();
        $qt = AdminUser::create(['name' => 'Quản lý', 'email' => 'ql@thu.test', 'password' => 'mat-khau-thu-1', 'role' => 'admin', 'is_active' => true]);
        $this->postJson('/dang-ky-lich-thi', [
            'exam_schedule_id' => $lich->id, 'full_name' => 'Nguyễn Thị Lan', 'phone' => '0900000001', 'email' => 'lan@thu.test',
            'birth_date' => '2000-01-02', 'id_card' => '001', 'address' => 'Hà Nội', 'notes' => 'Ghi chú',
            'status' => 'confirmed', 'admin_notes' => 'đã thu tiền', 'confirmed_at' => '2026-01-01', 'confirmed_by' => $qt->id,
        ])->assertOk()->assertJson(['success' => true]);

        $dk = ExamRegistration::sole()->fresh();
        $this->assertSame('pending', $dk->status);
        $this->assertNull($dk->admin_notes);
        $this->assertNull($dk->confirmed_at);
        $this->assertNull($dk->confirmed_by);
        // Các trường người đăng ký điền vẫn được lưu đủ
        $this->assertSame(['Nguyễn Thị Lan', '0900000001', 'lan@thu.test', '2000-01-02', '001', 'Hà Nội', 'Ghi chú'],
            [$dk->full_name, $dk->phone, $dk->email, $dk->birth_date->toDateString(), $dk->id_card, $dk->address, $dk->notes]);
        $this->assertEquals(1, $lich->fresh()->current_participants);
    }

    /** CVE-2026-142625: email quá dài phải bị chặn trước khi tới bước kiểm tra định dạng */
    public function test_email_qua_dai_bi_chan_truoc_buoc_kiem_tra_dinh_dang()
    {
        $dai = str_repeat('a', 300); // vừa quá dài vừa sai định dạng: chỉ được báo lỗi độ dài
        foreach (['/dang-ky-lich-thi', '/lien-he', '/hoc-thu-mien-phi', '/kiem-tra-trinh-do-online', '/du-hoc-duc/dang-ky', '/tuyen-dung/ung-tuyen'] as $url) {
            $loi = $this->postJson($url, ['email' => $dai])->assertStatus(422)->json('errors.email');
            $this->assertSame(['Email quá dài (tối đa 254 ký tự).'], $loi, $url);
            $loi = $this->postJson($url, ['email' => 'khong-phai-email'])->assertStatus(422)->json('errors.email');
            $this->assertCount(1, $loi, $url);
            $this->assertArrayNotHasKey('email', $this->postJson($url, ['email' => 'lan@example.com'])->json('errors') ?? [], $url);
        }
        $this->post('/admin/login', ['email' => $dai, 'password' => 'mat-khau-thu-1'])->assertSessionHasErrors(['email' => 'Email quá dài (tối đa 254 ký tự).']);
    }

    public function test_trang_giang_vien_khong_in_so_lieu_tu_nghi_ra()
    {
        Teacher::create(['name' => 'Cô Hương', 'slug' => 'co-huong', 'specialization' => 'Tiếng Đức', 'certification' => 'C1', 'experience_years' => 5, 'is_active' => true]);
        $this->get('/giang-vien/co-huong')->assertOk()->assertSee('5+ năm giảng dạy')->assertDontSee('đánh giá từ học viên')->assertDontSee('học viên đã học');
    }

    public function test_trang_khoa_hoc_va_tuyen_dung_chuyen_huong_thay_vi_bao_loi()
    {
        foreach (['', '/co-ban-a1-a2', '/trung-cap-b1-b2', '/nang-cao-c1-c2', '/giao-tiep', '/thuong-mai', '/luyen-thi-chung-chi', '/kien-thuc-nen', '/thcs-thpt'] as $u) {
            $this->get('/khoa-hoc' . $u)->assertRedirect(route('schedule'));
        }
        foreach (['', '/giang-vien-toeic'] as $u) {
            $this->get('/tuyen-dung' . $u)->assertRedirect(route('contact'));
        }
    }
}
