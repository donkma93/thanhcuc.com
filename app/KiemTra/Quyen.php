<?php

namespace App\KiemTra;

use App\ThiThuB1\Db;

/** Tài khoản đi theo người, quyền xem đi theo lớp đang học. */
class Quyen
{
    private static array $nho = [];

    public static function quen(): void
    {
        self::$nho = [];
    }

    /** ['b1' => bool, 'b2' => bool, 'han' => ['b1' => '2027-03-31'|null]] : khu ôn được vào */
    public static function cua(int $userId): array
    {
        if (isset(self::$nho[$userId])) {
            return self::$nho[$userId];
        }
        $q = ['b1' => false, 'b2' => false, 'han' => []];
        foreach (HocVien::dangHoc($userId) as $g) {
            $q['b1'] = $q['b1'] || in_array($g->hoc_phan, ['B1.2', 'ON-B1'], true) || ($g->hoc_phan === 'B1.1' && $g->mo_on_b1);
            $q['b2'] = $q['b2'] || $g->hoc_phan === 'ON-B2';
        }
        foreach (Kt::b('quyen')->where('user_id', $userId)->where(fn ($w) => $w->whereNull('den_ngay')->orWhere('den_ngay', '>=', Db::bayGio()->format('Y-m-d')))->get() as $k) {
            if (!$q[$k->khu]) {
                $q[$k->khu] = true;
                $q['han'][$k->khu] = $k->den_ngay;
            }
        }

        return self::$nho[$userId] = $q;
    }

    /** Vào được khu ôn này không. Chưa bật giới hạn thì ai cũng vào được, như trước nay. */
    public static function vaoKhu(object $u, string $khu): bool
    {
        return $u->role !== 'student' || !Kt::gioiHan() || self::cua((int) $u->id)[$khu];
    }

    public static function cap(int $userId, string $khu, ?string $den, string $lyDo): void
    {
        Kt::b('quyen')->updateOrInsert(['user_id' => $userId, 'khu' => $khu], ['den_ngay' => $den, 'ly_do' => $lyDo]);
        self::quen();
    }

    /**
     * Trước khi bật giới hạn: người chưa có lớp được giữ tạm khu đã từng dùng, để không ai mất quyền đột ngột.
     * Chưa làm bài nào thì giữ cả hai khu. Trả về số người.
     */
    public static function xepTam(): int
    {
        $b1 = $b2 = [];
        foreach (['attempts', 'practice'] as $bang) {
            foreach (Db::caHai($bang)->distinct()->get(['user_id', 'exam_id']) as $x) {
                str_starts_with($x->exam_id, 'b2-') ? $b2[$x->user_id] = 1 : $b1[$x->user_id] = 1;
            }
        }
        foreach (Db::caHai('writing_practice')->distinct()->pluck('user_id') as $id) {
            $b1[$id] = 1;
        }
        $co = Kt::b('ghi_danh')->pluck('user_id')->merge(Kt::b('quyen')->pluck('user_id'))->flip();
        $n = 0;
        foreach (Db::b('users')->where('role', 'student')->pluck('id') as $id) {
            if (isset($co[$id])) {
                continue;
            }
            $n++;
            $chua = !isset($b1[$id]) && !isset($b2[$id]);
            if ($chua || isset($b1[$id])) {
                self::cap($id, 'b1', null, 'tam');
            }
            if ($chua || isset($b2[$id])) {
                self::cap($id, 'b2', null, 'tam');
            }
        }

        return $n;
    }

    /** Lớp giáo viên đang dạy (kể cả dạy thay còn hạn). Quản trị: null = mọi lớp. */
    public static function lopCua(object $toi): ?array
    {
        if ((int) $toi->id === 0) {
            return null;
        }

        return Kt::b('gv_lop')->where('user_id', $toi->id)->where(fn ($w) => $w->whereNull('den_ngay')->orWhere('den_ngay', '>=', Db::bayGio()->format('Y-m-d')))->pluck('lop_id')->map(fn ($x) => (int) $x)->all();
    }
}
