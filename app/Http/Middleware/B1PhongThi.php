<?php

namespace App\Http\Middleware;

use App\ThiThuB1\TaiKhoan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** Chỉ cho người đã đăng nhập phòng thi. Thêm ":gv" thì chỉ giáo viên. Không liên quan đăng nhập quản trị của web. */
class B1PhongThi
{
    public function handle(Request $r, Closure $next, ?string $vaiTro = null)
    {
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
