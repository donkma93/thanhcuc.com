<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Mọi trang: luôn dùng https, không cho web khác nhúng trang, không để lộ phiên bản PHP. */
class BaoMat
{
    private const DAU = ['X-Frame-Options' => 'SAMEORIGIN', 'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'strict-origin-when-cross-origin'];

    public function handle(Request $r, Closure $next)
    {
        $res = !$r->secure() && $r->isMethodSafe() && !self::mayRieng($r->getHost())
            ? redirect()->to('https://' . $r->getHost() . $r->getRequestUri(), 301)
            : $next($r);
        foreach (self::DAU as $k => $v) {
            $res->headers->has($k) || $res->headers->set($k, $v);
        }
        headers_sent() || header_remove('X-Powered-By');

        return $res;
    }

    /** Bản chạy thử trên máy riêng không có https */
    private static function mayRieng(string $host): bool
    {
        return $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.test') || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false;
    }
}
