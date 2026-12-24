<?php

namespace App\ThiThuB1;

use App\KiemTra\Kt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB as LaravelDb;

/** Tài khoản của phòng thi. Tách hẳn với tài khoản quản trị và bảng users của web. */
class TaiKhoan
{
    public const COOKIE = 'b1_phien';
    private const PHUT = 720;      // đăng nhập giữ 12 giờ
    private const KHOA_GIAY = 900; // khoá tạm 15 phút
    private const SAI_TEN = 5;
    private const SAI_IP = 20;
    private const SAI_LOP = 200; // cả lớp chung mạng, đang có buổi kiểm tra

    /* ===== Tên và PIN ===== */

    public static function gonTen(?string $s): string
    {
        $s = (string) $s;
        if (class_exists(\Normalizer::class)) {
            $s = \Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s;
        }

        return trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    }

    public static function khoaTen(string $ten): string
    {
        return sha1(mb_strtolower(self::gonTen($ten)));
    }

    public static function pinMoi(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function trungTen(string $ten): bool
    {
        return Db::b('users')->where('name_key', self::khoaTen($ten))->exists();
    }

    /** Tạo tài khoản, trả về kèm PIN (chỉ lần này; trong CSDL chỉ lưu bản mã hoá). */
    public static function tao(string $ten, string $lop, string $vaiTro, string $pin = ''): array
    {
        $pin = $pin !== '' ? $pin : self::pinMoi();
        $id = Db::b('users')->insertGetId(['name' => $ten, 'name_key' => self::khoaTen($ten), 'class_name' => $lop, 'role' => $vaiTro,
            'pin' => self::maHoa($pin), 'created_at' => Db::luc()]);

        return ['id' => $id, 'name' => $ten, 'class_name' => $lop, 'role' => $vaiTro, 'pin' => $pin];
    }

    public static function maHoa(string $pin): string
    {
        return password_hash($pin, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    public static function xoa(int $id): void
    {
        LaravelDb::transaction(function () use ($id) {
            foreach (['attempts', 'practice', 'review', 'reports', 'vocab', 'diagnostic', 'writing_practice'] as $t) {
                Db::caHai($t)->where('user_id', $id)->delete();
            }
            if (Kt::coBang()) { // khu Phòng học & thi
                Kt::b('noi')->whereIn('ghi_danh_id', Kt::b('ghi_danh')->where('user_id', $id)->pluck('id'))->delete();
                foreach (['bai_lam', 'ghi_danh', 'quyen', 'gv_lop', 'ma'] as $t) {
                    Kt::b($t)->where('user_id', $id)->delete();
                }
            }
            Db::b('users')->where('id', $id)->delete();
        });
    }

    public static function soGiaoVien(int $tru = 0): int
    {
        return Db::b('users')->where('role', 'teacher')->where('active', true)->where('id', '!=', $tru)->count();
    }

    /* ===== Chặn đoán PIN ===== */

    /** So PIN. Tên không có thật cũng tốn chừng ấy thời gian, để không dò được ai có tài khoản. */
    public static function dungPin(?object $u, string $pin): bool
    {
        $dung = password_verify($pin, $u->pin ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');

        return $u && $dung;
    }

    /** Mỗi tên xử lý lần lượt, để gửi nhiều yêu cầu cùng lúc không vượt số lần được thử. */
    public static function lanLuot(string $ten, \Closure $viec)
    {
        return Cache::lock('b1-pin-' . sha1(self::khoaSai($ten)), 20)->block(15, $viec);
    }

    private static function chot(string $khoa): array
    {
        return [sha1($khoa), str_starts_with($khoa, 'lop:') ? self::SAI_LOP : (str_starts_with($khoa, 'ip:') ? self::SAI_IP : self::SAI_TEN)];
    }

    /** Số phút còn phải chờ (0 = không bị chặn). */
    public static function phaiCho(array $khoa): int
    {
        $cho = 0;
        foreach ($khoa as $k) {
            [$h, $max] = self::chot($k);
            $at = Db::b('login_fail')->where('key', $h)->where('at', '>', time() - self::KHOA_GIAY)->orderByDesc('at')->skip($max - 1)->value('at');
            if ($at) {
                $cho = max($cho, (int) ceil(($at + self::KHOA_GIAY - time()) / 60));
            }
        }

        return $cho;
    }

    public static function ghiSai(array $khoa): void
    {
        foreach ($khoa as $k) {
            Db::b('login_fail')->insert(['key' => self::chot($k)[0], 'at' => time()]);
        }
        Db::b('login_fail')->where('at', '<', time() - 86400)->delete();
    }

    public static function khoaSai(string $ten): string
    {
        return 'name:' . mb_strtolower(self::gonTen($ten));
    }

    public static function xoaSai(string $ten): void
    {
        Db::b('login_fail')->where('key', sha1(self::khoaSai($ten)))->delete();
    }

    /* ===== Phiên đăng nhập: cookie riêng, Laravel tự mã hoá ===== */

    /** Đổi PIN thì các phiên cũ hết hiệu lực. */
    private static function dau($u): string
    {
        return substr(sha1($u->pin), 0, 16);
    }

    public static function vao($u, Request $r): void
    {
        Cookie::queue(Cookie::make(self::COOKIE, $u->id . '|' . (time() + self::PHUT * 60) . '|' . self::dau($u), self::PHUT, '/', null, $r->isSecure(), true, false, 'lax'));
    }

    public static function ra(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    public static function hienTai(Request $r): ?object
    {
        $p = explode('|', (string) $r->cookie(self::COOKIE));
        if (count($p) !== 3 || (int) $p[1] < time()) {
            return null;
        }
        $u = Db::b('users')->where('id', (int) $p[0])->where('active', true)->first(); // khoá tài khoản thì ra ngay

        return $u && hash_equals(self::dau($u), $p[2]) ? $u : null;
    }
}
