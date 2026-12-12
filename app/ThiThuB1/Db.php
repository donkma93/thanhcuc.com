<?php

namespace App\ThiThuB1;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB as LaravelDb;

class Db
{
    private const GIO = 'Asia/Ho_Chi_Minh'; // web để giờ UTC, phòng thi ghi giờ Việt Nam

    /** Bảng của mô-đun, vd. b('users') = b1_users */
    public static function b(string $bang)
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
