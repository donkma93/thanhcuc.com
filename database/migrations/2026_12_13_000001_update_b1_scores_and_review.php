<?php

use App\ThiThuB1\Cham;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mô-đun Thi thử tiếng Đức B1, chỉ đổi dữ liệu trong các bảng b1_*:
 * 1. Tính lại điểm Viết đã chấm theo thang điểm mới (điểm thưởng không nhân 3, mức D chỉ được 0 điểm ở tiêu chí đó).
 * 2. Đưa các câu đã làm đúng trước đây vào bộ ôn.
 * Chạy lại nhiều lần cũng không sai.
 */
return new class extends Migration
{
    public function up()
    {
        DB::table('b1_attempts')->whereNotNull('writing_grade')->whereNotNull('score')->orderBy('id')->each(function ($a) {
            $g = json_decode($a->writing_grade, true);
            $s = json_decode($a->score, true);
            if (isset($g['c1'], $g['c2'], $g['c3']) && is_array($s) && ($s['writing'] ?? null) !== Cham::viet($g + ['bonus' => 0])) {
                $s['writing'] = Cham::viet($g + ['bonus' => 0]);
                DB::table('b1_attempts')->where('id', $a->id)->update(['score' => json_encode($s, JSON_UNESCAPED_UNICODE)]);
            }
        });
        DB::table('b1_writing_practice')->whereNotNull('grade')->orderBy('id')->each(function ($b) {
            $g = json_decode($b->grade, true);
            if (isset($g['c1'], $g['c2'], $g['c3'])) {
                DB::table('b1_writing_practice')->where('id', $b->id)->update(['points' => Cham::viet($g + ['bonus' => 0])]);
            }
        });

        // Câu nào đã làm mà chưa có trong bộ ôn thì trước đây luôn đúng (câu sai đã được ghi sẵn)
        $them = function (int $user, string $exam, string $part, array $cau, string $luc) {
            foreach ($cau as $n) {
                DB::table('b1_review')->insertOrIgnore(['user_id' => $user, 'exam_id' => $exam, 'part_id' => $part, 'item_n' => (int) $n,
                    'streak' => 1, 'retired' => true, 'wrong_count' => 0, 'updated_at' => $luc]);
            }
        };
        DB::table('b1_attempts')->where('status', '!=', 'doing')->orderBy('id')->each(function ($a) use ($them) {
            foreach (\App\ThiThuB1\Kho::de($a->exam_id)['parts'] ?? [] as $pid => $p) {
                if (!empty($p['key'])) {
                    $them($a->user_id, $a->exam_id, $pid, array_column($p['items'], 'n'), (string) ($a->submitted_at ?: $a->started_at));
                }
            }
        });
        DB::table('b1_practice')->orderBy('id')->each(function ($b) use ($them) {
            $them($b->user_id, $b->exam_id, $b->part_id, array_column(\App\ThiThuB1\Kho::de($b->exam_id)['parts'][$b->part_id]['items'] ?? [], 'n'), (string) $b->created_at);
        });
    }

    public function down()
    {
        DB::table('b1_review')->where('wrong_count', 0)->delete();
    }
};
