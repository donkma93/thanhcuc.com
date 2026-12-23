<?php

namespace App\Http\Middleware;

use App\KiemTra\HocVien;
use App\KiemTra\Kt;
use App\ThiThuB1\CaiDat;
use App\ThiThuB1\TaiKhoan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** Khu Phòng học & thi. ":hv" học viên, ":gv" giáo viên, ":ql" trang quản trị của web (đã qua admin.auth). */
class KtPhong
{
    public function handle(Request $r, Closure $next, string $vaiTro)
    {
        if ($vaiTro === 'ql') {
            if ((!CaiDat::coBang() || !Kt::coBang()) && !$r->routeIs('admin.kt.cai-dat')) {
                return redirect()->route('admin.kt.cai-dat');
            }
            $u = (object) ['id' => 0, 'name' => session('admin_user')['name'] ?? 'Quản trị', 'class_name' => '', 'role' => 'teacher'];
        } else {
            $u = Kt::coBang() ? TaiKhoan::hienTai($r) : null;
            if (!$u) {
                return $r->expectsJson()
                    ? response()->json(['error' => 'Bạn đã bị đăng xuất. Đăng nhập lại ở thẻ khác rồi quay lại đây.', 'dangNhap' => true], 401)
                    : redirect()->route('kt.vao');
            }
            if (($vaiTro === 'gv') !== ($u->role === 'teacher')) {
                return redirect()->route('kt.vao');
            }
            if ($vaiTro === 'hv' && !self::duocVao($u)) {
                return $r->expectsJson() ? abort(403) : redirect()->route('kt.vao');
            }
        }
        $r->attributes->set('b1', $u);
        View::share('toi', $u);

        return $next($r);
    }

    /** Khu này còn ẩn thì chỉ giáo viên và học viên của lớp chạy thử vào được */
    public static function duocVao(object $u): bool
    {
        return $u->role === 'teacher' || Kt::daMo() || HocVien::dangHoc((int) $u->id)->contains(fn ($g) => (bool) $g->thu);
    }
}
