<?php

namespace App\ThiThuB1;

use Illuminate\Support\Facades\Schema;

/** Cài đặt sửa được trong trang quản trị (bảng b1_settings). Chưa có bảng thì dùng mặc định. */
class CaiDat
{
    private static ?array $nho = null;

    public static function tat(): array
    {
        if (self::$nho === null) {
            try {
                self::$nho = Db::b('settings')->pluck('value', 'key')->all();
            } catch (\Throwable $e) {
                self::$nho = [];
            }
        }

        return self::$nho;
    }

    public static function ghi(string $key, string $value): void
    {
        Db::b('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
        self::$nho = null;
    }

    public static function coBang(): bool
    {
        try {
            return Schema::hasTable('b1_users') && Schema::hasTable('b1_settings');
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Số bài Luyện Viết AI chấm tối đa mỗi học viên mỗi ngày. */
    public static function vietMoiNgay(): int
    {
        return (int) (self::tat()['viet_moi_ngay'] ?? config('thi_thu_b1.viet_moi_ngay'));
    }

    public static function aiTamDung(): bool
    {
        return (self::tat()['ai_tam_dung'] ?? '') === '1';
    }

    /** Chọn ẩn/hiện đề của quản trị: { mã đề: lý do ẩn } hoặc { mã đề: null } nếu cho hiện. Đè lên de-an.json. */
    public static function deAn(): array
    {
        return json_decode(self::tat()['de_an'] ?? '', true) ?: [];
    }

    public static function datDeAn(string $id, ?string $lyDo): void
    {
        self::ghi('de_an', json_encode([$id => $lyDo] + self::deAn(), JSON_UNESCAPED_UNICODE));
    }
}
