<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class AdminUser extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function setPasswordAttribute($password)
    {
        $this->attributes['password'] = Hash::make($password);
    }

    /** Mật khẩu mặc định cũ (từng nằm trong mã nguồn) và các mật khẩu ai cũng thử đầu tiên */
    public static function deDoan(string $p): bool
    {
        $p = mb_strtolower($p);

        return preg_match('/^(admin|manager|quanly|thanhcuc|password|matkhau|123)[\W\d_]*$/', $p) || preg_match('/^(.)\1+$/u', $p) || str_contains('01234567890123456789', $p);
    }

    public function isActive()
    {
        return $this->is_active;
    }

    public function updateLastLogin()
    {
        $this->update(['last_login_at' => now()]);
    }
}
