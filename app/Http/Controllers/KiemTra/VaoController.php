<?php

namespace App\Http\Controllers\KiemTra;

use App\Http\Controllers\Controller;
use App\Http\Middleware\KtPhong;
use App\KiemTra\HocVien;
use App\KiemTra\Kt;
use App\ThiThuB1\TaiKhoan;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;

/** Một lối vào cho mọi học viên và giáo viên. */
class VaoController extends Controller
{
    public function vao(Request $r)
    {
        $u = Kt::coBang() ? TaiKhoan::hienTai($r) : null;
        if ($u && KtPhong::duocVao($u)) {
            $r->session()->reflash();

            return redirect()->route($u->role === 'teacher' ? 'kt.gv.index' : 'kt.trang');
        }

        return view('phong-hoc.vao', ['u' => $u, 'co' => Kt::coBang(), 'mo' => Kt::coBang() && Kt::daMo()]);
    }

    public function dangNhap(Request $r)
    {
        abort_unless(Kt::coBang(), 404);
        $ten = TaiKhoan::gonTen(is_string($r->input('name')) ? $r->input('name') : '');
        $pin = is_string($r->input('pin')) ? $r->input('pin') : '';
        $loi = fn ($s) => redirect()->route('kt.vao')->withInput(['name' => $ten])->with('kt_loi', $s);
        if ($ten === '' || $pin === '') {
            return $loi('Nhập mã học viên hoặc họ tên, và mã PIN.');
        }
        try {
            return TaiKhoan::lanLuot($ten, fn () => $this->thu($r, $ten, $pin, $loi));
        } catch (LockTimeoutException $e) {
            return $loi('Đang có nhiều người thử đăng nhập tên này. Thử lại sau ít phút.');
        }
    }

    private function thu(Request $r, string $ten, string $pin, \Closure $loi)
    {
        $khoa = [TaiKhoan::khoaSai($ten)];
        // Cả lớp dùng chung mạng: trong giờ kiểm tra chỉ giới hạn theo từng tên, không khoá cả phòng học
        if (!Kt::b('buoi')->where('trang_thai', 'mo')->exists()) {
            $khoa[] = 'ip:' . $r->ip();
        }
        $cho = fn ($p) => "Nhập sai quá nhiều lần. Thử lại sau $p phút, hoặc nhờ giáo viên cấp lại mã PIN.";
        if ($p = TaiKhoan::phaiCho($khoa)) {
            return $loi($cho($p));
        }
        $ds = HocVien::tim($ten)->take(6);
        $u = $ds->first(fn ($x) => TaiKhoan::dungPin($x, $pin));
        if (!$u) {
            $ds->isEmpty() && TaiKhoan::dungPin(null, $pin);
            TaiKhoan::ghiSai($khoa);
            $p = TaiKhoan::phaiCho($khoa);

            return $loi($p ? $cho($p) : ($ds->count() > 1 ? 'Có nhiều người trùng họ tên này. Hãy nhập mã học viên trên phiếu.' : 'Mã học viên, họ tên hoặc mã PIN chưa đúng.'));
        }
        if (!$u->active) {
            return $loi('Tài khoản này đã bị khoá. Liên hệ trung tâm.');
        }
        TaiKhoan::xoaSai($ten);
        TaiKhoan::vao($u, $r);

        return redirect()->route('kt.vao');
    }

    public function dangXuat()
    {
        TaiKhoan::ra();

        return redirect()->route('kt.vao');
    }
}
