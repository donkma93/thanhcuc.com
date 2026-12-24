<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;

class AdminAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (!session('admin_user')) {
            return redirect()->route('admin.login')->with('error', 'Vui lòng đăng nhập để truy cập trang quản trị.');
        }

        // Hỏi lại cơ sở dữ liệu: khoá tài khoản hoặc đổi mật khẩu thì mọi máy đang đăng nhập phải vào lại
        $phien = session('admin_user');
        $adminUser = AdminUser::find($phien['id'] ?? 0);
        if (!$adminUser || !$adminUser->isActive() || !hash_equals(self::dau($adminUser), (string) ($phien['dau'] ?? ''))) {
            session()->forget('admin_user');
            $khoa = $adminUser && !$adminUser->isActive();
            return redirect()->route('admin.login')->with('error', $khoa ? 'Tài khoản của bạn đã bị vô hiệu hóa.' : 'Phiên đăng nhập đã hết hiệu lực. Vui lòng đăng nhập lại.');
        }

        return $next($request);
    }

    /** Thông tin lưu trong phiên đăng nhập quản trị */
    public static function phien(AdminUser $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_active' => $u->is_active, 'dau' => self::dau($u)];
    }

    private static function dau(AdminUser $u): string
    {
        return substr(hash('sha256', (string) $u->password), 0, 32);
    }
}
