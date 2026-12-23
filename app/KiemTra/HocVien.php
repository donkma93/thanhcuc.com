<?php

namespace App\KiemTra;

use App\ThiThuB1\Db;
use App\ThiThuB1\TaiKhoan;
use Illuminate\Database\QueryException;

/** Mã học viên và ghi danh vào lớp. */
class HocVien
{
    /** Mã của một tài khoản, chưa có thì cấp: TC0001, TC0002… */
    public static function ma(int $userId): string
    {
        for ($lan = 0; ; $lan++) {
            if ($ma = Kt::b('ma')->where('user_id', $userId)->value('ma')) {
                return $ma;
            }
            $cuoi = (int) substr((string) Kt::b('ma')->orderByRaw('LENGTH(ma) DESC')->orderByDesc('ma')->value('ma'), 2);
            $ma = 'TC' . str_pad((string) ($cuoi + 1), 4, '0', STR_PAD_LEFT);
            try {
                Kt::b('ma')->insert(['user_id' => $userId, 'ma' => $ma]);

                return $ma;
            } catch (QueryException $e) { // hai người cùng tạo một lúc: lấy số sau
                if ($lan >= 20) {
                    throw $e;
                }
            }
        }
    }

    /** Người có đúng họ tên này (phân biệt dấu). Có thể nhiều hơn một. */
    public static function trungTen(string $ten)
    {
        $k = TaiKhoan::khoaTen($ten);

        return Db::b('users')->where('name', TaiKhoan::gonTen($ten))->orWhere('name_key', $k)->get()
            ->filter(fn ($u) => TaiKhoan::khoaTen($u->name) === $k)->values();
    }

    /** Tạo tài khoản. Trùng tên vẫn tạo được: người sau đăng nhập bằng mã học viên. */
    public static function tao(string $ten): array
    {
        $ten = mb_substr(TaiKhoan::gonTen($ten), 0, 80);
        $trung = TaiKhoan::trungTen($ten);
        $pin = TaiKhoan::pinMoi();
        $id = Db::b('users')->insertGetId(['name' => $ten, 'name_key' => $trung ? sha1('ma:' . bin2hex(random_bytes(12))) : TaiKhoan::khoaTen($ten),
            'class_name' => '', 'role' => 'student', 'pin' => TaiKhoan::maHoa($pin), 'created_at' => Db::luc()]);

        return ['id' => $id, 'name' => $ten, 'ma' => self::ma($id), 'pin' => $pin, 'trung' => $trung];
    }

    /** Tìm tài khoản lúc đăng nhập: theo mã trước, rồi theo họ tên. */
    public static function tim(string $s)
    {
        $s = TaiKhoan::gonTen($s);
        if (preg_match('/^tc\s*(\d{1,8})$/iu', $s, $m)) {
            $id = Kt::b('ma')->where('ma', 'TC' . str_pad($m[1], 4, '0', STR_PAD_LEFT))->value('user_id');

            return Db::b('users')->where('id', (int) $id)->get();
        }

        return self::trungTen($s);
    }

    public static function dangHoc(int $userId)
    {
        return Kt::b('ghi_danh')->join('kt_lop', 'kt_lop.id', '=', 'kt_ghi_danh.lop_id')->where('kt_ghi_danh.user_id', $userId)
            ->where('kt_ghi_danh.trang_thai', 'hoc')->where('kt_lop.trang_thai', 'dang')->orderBy('kt_ghi_danh.id')
            ->get(['kt_ghi_danh.*', 'kt_lop.ten as lop_ten', 'kt_lop.mo_on_b1', 'kt_lop.thu', 'kt_lop.lich', 'kt_lop.bat_dau']);
    }

    /**
     * Thêm vào lớp. Đang học đúng học phần đó ở lớp khác thì chuyển lớp, kết quả đi theo;
     * đang bảo lưu học phần đó thì học tiếp. Còn lại là lượt học mới.
     */
    public static function vaoLop(int $userId, object $lop): int
    {
        $cu = Kt::b('ghi_danh')->where('user_id', $userId)->where('hoc_phan', $lop->hoc_phan)->whereIn('trang_thai', ['hoc', 'bao_luu'])->orderByDesc('id')->first();
        if ($cu) {
            Kt::b('ghi_danh')->where('id', $cu->id)->update(['lop_id' => $lop->id, 'trang_thai' => 'hoc', 'ra_luc' => null]);

            return $cu->id;
        }
        // Vào muộn: bài lớp đã làm xong thì ghi "không tính"
        $bo = HocPhan::coBai($lop->hoc_phan)
            ? Kt::b('buoi')->where('lop_id', $lop->id)->where('loai', 'chinh')->where('trang_thai', 'dong')->where('bai', '<', HocPhan::CUOI)->distinct()->orderBy('bai')->pluck('bai')->implode(',') : '';

        return Kt::b('ghi_danh')->insertGetId(['user_id' => $userId, 'lop_id' => $lop->id, 'hoc_phan' => $lop->hoc_phan, 'bo_bai' => $bo, 'vao_luc' => Db::luc()]);
    }

    /** Học viên đang học của một lớp, kèm tên và mã */
    public static function cuaLop(int $lopId, array $trangThai = ['hoc'])
    {
        return Kt::b('ghi_danh')->join('b1_users', 'b1_users.id', '=', 'kt_ghi_danh.user_id')->leftJoin('kt_ma', 'kt_ma.user_id', '=', 'kt_ghi_danh.user_id')
            ->where('lop_id', $lopId)->whereIn('trang_thai', $trangThai)->orderBy('kt_ghi_danh.id')->get(['kt_ghi_danh.*', 'b1_users.name', 'b1_users.active', 'kt_ma.ma']);
    }
}
