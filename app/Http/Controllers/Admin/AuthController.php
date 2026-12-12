<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Traits\HasMessagebox;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    use HasMessagebox;

    // Chống dò mật khẩu: quá số lần sai thì phải chờ
    private const MAX_FAILS_PER_ACCOUNT = 5; // mỗi email, từ cùng một địa chỉ mạng
    private const MAX_FAILS_PER_IP = 20;     // mọi email, từ cùng một địa chỉ mạng
    private const LOCK_SECONDS = 900;

    public function showLoginForm()
    {
        // Nếu đã đăng nhập thì redirect về dashboard
        if (session('admin_user')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:6',
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        if ($validator->fails()) {
            return $this->flashValidationErrors($validator, 'Vui lòng kiểm tra lại thông tin đăng nhập.');
        }

        // Mỗi địa chỉ mạng xử lý lần lượt, để gửi nhiều yêu cầu cùng lúc không vượt số lần được thử
        try {
            return Cache::lock('admin-login-' . sha1((string) $request->ip()), 20)->block(10, fn () => $this->attemptLogin($request));
        } catch (LockTimeoutException $e) {
            return $this->errorAndBack('Có quá nhiều lượt đăng nhập cùng lúc. Vui lòng thử lại sau ít phút.')->withInput($request->only('email'));
        }
    }

    private function attemptLogin(Request $request)
    {
        $accountKey = 'admin-login:' . sha1(mb_strtolower(trim($request->email)) . '|' . $request->ip());
        $ipKey = 'admin-login-ip:' . sha1((string) $request->ip());

        foreach ([[$accountKey, self::MAX_FAILS_PER_ACCOUNT], [$ipKey, self::MAX_FAILS_PER_IP]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

                return $this->errorAndBack("Nhập sai quá nhiều lần. Vui lòng thử lại sau $minutes phút.")->withInput($request->only('email'));
            }
        }

        $adminUser = AdminUser::where('email', $request->email)->first();

        if (!$adminUser || !Hash::check($request->password, $adminUser->password)) {
            RateLimiter::hit($accountKey, self::LOCK_SECONDS);
            RateLimiter::hit($ipKey, self::LOCK_SECONDS);

            return $this->errorAndBack('Email hoặc mật khẩu không chính xác.')->withInput($request->only('email'));
        }

        RateLimiter::clear($accountKey);

        if (!$adminUser->isActive()) {
            return $this->errorAndBack('Tài khoản của bạn đã bị vô hiệu hóa.')->withInput($request->only('email'));
        }

        // Đổi mã phiên khi đăng nhập, để mã phiên cũ (nếu bị người khác biết) không dùng được
        $request->session()->regenerate();

        // Lưu thông tin admin vào session
        session(['admin_user' => [
            'id' => $adminUser->id,
            'name' => $adminUser->name,
            'email' => $adminUser->email,
            'role' => $adminUser->role,
            'is_active' => $adminUser->is_active,
        ]]);

        // Cập nhật last login
        $adminUser->updateLastLogin();

        return $this->successAndRedirect('Đăng nhập thành công!', 'admin.dashboard');
    }

    public function logout()
    {
        session()->forget('admin_user');
        return $this->successAndRedirect('Đăng xuất thành công!', 'admin.login');
    }
}
