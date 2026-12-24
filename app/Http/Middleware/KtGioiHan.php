<?php

namespace App\Http\Middleware;

use App\KiemTra\Quyen;
use App\ThiThuB1\Cap;
use Closure;
use Illuminate\Http\Request;

/** Khu ôn telc B1, B2: học viên chỉ vào được khu mà lớp đang học cho phép. Chỉ có tác dụng khi quản trị đã bật giới hạn. */
class KtGioiHan
{
    public function handle(Request $r, Closure $next)
    {
        $u = $r->attributes->get('b1');
        if (!$u || Quyen::vaoKhu($u, Cap::ma())) {
            return $next($r);
        }
        $loi = 'Khu ôn telc ' . Cap::ten() . ' không thuộc lớp bạn đang học. Cần thì liên hệ trung tâm.';

        return $r->expectsJson() ? response()->json(['error' => $loi], 403) : redirect()->route('kt.vao')->with('kt_loi', $loi);
    }
}
