<?php

namespace App\ThiThuB1;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB as LaravelDb;

class Db
{
    private const GIO = 'Asia/Ho_Chi_Minh'; // web để giờ UTC, phòng thi ghi giờ Việt Nam

    /** Bảng có cột exam_id: chỉ thấy bài làm của trình độ đang mở (đề B2 mang mã "b2-…") */
    private const THEO_DE = ['attempts', 'practice', 'review', 'diagnostic', 'reports'];

    /** Bảng của mô-đun, vd. b('users') = b1_users. Bảng bài làm tự lọc theo trình độ B1/B2 đang mở. */
    public static function b(string $bang)
    {
        $q = LaravelDb::table('b1_' . $bang);
        if (in_array($bang, self::THEO_DE, true)) {
            $q->where("b1_$bang.exam_id", Cap::b2() ? 'like' : 'not like', Cap::TIEN_TO_B2 . '%');
        }

        return $q;
    }

    /** Như b() nhưng gồm cả hai trình độ, vd. khi xoá học viên */
    public static function caHai(string $bang)
    {
        return LaravelDb::table('b1_' . $bang);
    }

    public static function bayGio(): Carbon
    {
        return Carbon::now(self::GIO);
    }

    public static function luc(): string
    {
        return self::bayGio()->format('Y-m-d H:i:s');
    }

    public static function ngay(string $s): Carbon
    {
        return Carbon::parse($s, self::GIO);
    }

    /** JSON giữ {} cho đối tượng rỗng */
    public static function json($v): string
    {
        return json_encode($v === [] ? new \stdClass() : $v, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
