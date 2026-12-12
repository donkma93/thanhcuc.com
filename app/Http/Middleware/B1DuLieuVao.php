<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Phòng thi không có ô nhập nào dạng mảng: gửi "name[]=…" thì coi như để trống, thay vì làm trang báo lỗi 500. */
class B1DuLieuVao
{
    public function handle(Request $r, Closure $next)
    {
        $bo = fn (array $a) => array_filter($a, fn ($x) => !is_array($x));
        $r->query->replace($bo($r->query->all()));
        if (!$r->isMethod('GET')) {
            $r->replace($bo($r->isJson() ? $r->json()->all() : $r->request->all())); // bài làm (JSON) được đọc thẳng từ thân yêu cầu
        }

        return $next($r);
    }
}
