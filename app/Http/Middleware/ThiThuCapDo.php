<?php

namespace App\Http\Middleware;

use App\ThiThuB1\Cap;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

/**
 * Đọc trình độ (b1|b2) trong đường dẫn. Mọi route('thi-thu-b1.…') trong lượt này tự mang đúng trình độ,
 * và tham số được bỏ ra trước khi vào bộ điều khiển nên các hàm cũ không phải đổi chữ ký.
 */
class ThiThuCapDo
{
    public function handle(Request $r, Closure $next)
    {
        $route = $r->route();
        $cap = $route ? (string) $route->parameter(Cap::THAM_SO, 'b1') : 'b1';
        Cap::dat($cap);
        URL::defaults([Cap::THAM_SO => Cap::ma()]);
        View::share('cap', Cap::ma());
        $route && $route->forgetParameter(Cap::THAM_SO);

        return $next($r);
    }
}
