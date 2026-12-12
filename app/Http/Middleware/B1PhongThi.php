<?php

namespace App\Http\Middleware;

use App\ThiThuB1\CaiDat;
use App\ThiThuB1\TaiKhoan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** Chỉ cho người đã đăng nhập phòng thi. Thêm ":gv" thì chỉ giáo viên. ":qt" = trang quản trị của web (đã qua admin.auth). */
class B1PhongThi
{
    public function handle(Request $r, Closure $next, ?string $vaiTro = null)
    {
        if ($vaiTro === 'qt') {
            if (!CaiDat::coBang()) {
                return redirect()->route('admin.thi-thu-b1.cai-dat');
            }
            // Quản trị có quyền như giáo viên, không cần tài khoản phòng thi (id 0: không trùng ai)
            $u = (object) ['id' => 0, 'name' => session('admin_user')['name'] ?? 'Quản trị', 'class_name' => '', 'role' => 'teacher', 'exam_date' => null];
            $r->attributes->set('b1', $u);
            View::share('toi', $u);

            return $next($r);
        }
        $u = TaiKhoan::hienTai($r);
        if (!$u) {
            return $r->expectsJson()
                ? response()->json(['error' => 'Bạn đã bị đăng xuất. Đăng nhập lại ở thẻ khác rồi quay lại đây.', 'dangNhap' => true], 401)
                : redirect()->route('thi-thu-b1.dang-nhap');
        }
        if ($vaiTro === 'gv' && $u->role !== 'teacher') {
            return redirect()->route('thi-thu-b1.phong');
        }
        $r->attributes->set('b1', $u);
        View::share('toi', $u);

        return $next($r);
    }
}
