<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bảng của khu "Phòng học & thi" A1–B1 (tiền tố kt_). Không đụng bảng b1_* và bảng của web. */
return new class extends Migration
{
    public function up()
    {
        // Mã học viên, để ở bảng riêng nên b1_users không phải đổi
        Schema::create('kt_ma', function (Blueprint $t) {
            $t->unsignedBigInteger('user_id')->primary();
            $t->string('ma', 12)->unique();
        });

        Schema::create('kt_lop', function (Blueprint $t) {
            $t->id();
            $t->string('ten', 80);
            $t->string('hoc_phan', 8);                     // A1.1 … B1.2, ON-B1, ON-B2
            $t->date('bat_dau')->nullable();
            $t->text('lich')->nullable();                  // ngày dự kiến của 4 bài {"1":"2026-12-24"}
            $t->boolean('mo_on_b1')->default(false);       // lớp B1.1 được ôn telc B1 sớm
            $t->boolean('thu')->default(false);            // lớp chạy thử: vào được cả khi khu này còn ẩn
            $t->string('trang_thai', 10)->default('dang'); // dang | xong
            $t->dateTime('tao_luc');
            $t->dateTime('xong_luc')->nullable();
        });

        Schema::create('kt_gv_lop', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lop_id');
            $t->unsignedBigInteger('user_id')->index();
            $t->date('den_ngay')->nullable();              // dạy thay: hết ngày này thì thôi
            $t->unique(['lop_id', 'user_id']);
        });

        Schema::create('kt_ghi_danh', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('lop_id')->index();
            $t->string('hoc_phan', 8);
            $t->string('trang_thai', 10)->default('hoc');  // hoc | bao_luu | xong | nghi
            $t->string('bo_bai', 20)->default('');         // bài "không tính" vì vào muộn, vd. "1,2"
            $t->dateTime('vao_luc');
            $t->dateTime('ra_luc')->nullable();
            // Tổng kết
            $t->string('ket_luan', 10)->nullable();        // len | len_kem | thi_lai | hoc_lai
            $t->text('nhan_xet')->nullable();
            $t->string('tk_trang_thai', 10)->nullable();   // nhap | gui | duyet
            $t->text('tk_so')->nullable();                 // số liệu chốt lúc duyệt
            $t->string('tk_nguoi', 100)->nullable();
            $t->string('tk_duyet', 100)->nullable();
            $t->dateTime('tk_luc')->nullable();
        });

        Schema::create('kt_quyen', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('khu', 4);                          // b1 | b2
            $t->date('den_ngay')->nullable();
            $t->string('ly_do', 20);                       // tam | cap | cho_thi
            $t->unique(['user_id', 'khu']);
        });

        Schema::create('kt_buoi', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lop_id')->index();
            $t->unsignedTinyInteger('bai');                // 1 | 2 | 3 | 4 (Thi cuối)
            $t->string('loai', 6)->default('chinh');       // chinh | lai
            $t->string('ma_phong', 4);
            $t->boolean('nghe_chung')->default(false);
            $t->text('cho_ai')->nullable();                // buổi thi lại / làm bù: danh sách ghi_danh_id
            $t->string('trang_thai', 6)->default('mo')->index(); // mo | dong
            $t->string('nguoi_mo', 100);
            $t->dateTime('mo_luc');
            $t->dateTime('dong_luc')->nullable();
        });

        Schema::create('kt_bai_lam', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('buoi_id');
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('ghi_danh_id')->index();
            $t->string('de', 20);
            $t->unsignedTinyInteger('bai');
            $t->boolean('thi_lai')->default(false);        // đã có bài trước đó (làm bù thì không phải thi lại)
            $t->string('trang_thai', 6)->default('cho')->index(); // cho | lam | nop | xong
            $t->string('may', 40)->nullable();             // mỗi bài chỉ làm trên một máy
            $t->dateTime('bat_dau')->nullable();
            $t->dateTime('het_gio')->nullable();
            $t->dateTime('nop_luc')->nullable();
            $t->mediumText('tra_loi');
            $t->mediumText('viet');
            $t->integer('nghe_giay')->default(0);          // đã phát tới giây thứ mấy, -1 = hết
            $t->unsignedSmallInteger('roi_man')->default(0);
            $t->mediumText('diem')->nullable();
            $t->mediumText('cham_viet')->nullable();       // hai lượt AI và điểm chốt
            $t->decimal('phan_tram', 5, 1)->nullable()->index();
            $t->boolean('cho_gv')->default(false)->index();
            $t->text('ly_do')->nullable();
            $t->dateTime('ai_luc')->nullable();            // khoá để không chấm trùng
            $t->unique(['buoi_id', 'user_id']);
        });

        Schema::create('kt_noi', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('ghi_danh_id')->index();
            $t->decimal('diem', 4, 1);
            $t->unsignedTinyInteger('toi_da');
            $t->string('nguoi', 100);
            $t->dateTime('luc');
        });

        Schema::create('kt_nhat_ky', function (Blueprint $t) {
            $t->id();
            $t->string('nguoi', 100);
            $t->string('viec', 40);
            $t->text('chi_tiet');
            $t->dateTime('luc')->index();
        });
    }

    public function down()
    {
        foreach (['nhat_ky', 'noi', 'bai_lam', 'buoi', 'quyen', 'ghi_danh', 'gv_lop', 'lop', 'ma'] as $t) {
            Schema::dropIfExists('kt_' . $t);
        }
    }
};
