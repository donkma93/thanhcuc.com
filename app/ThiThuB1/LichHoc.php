<?php

namespace App\ThiThuB1;

/** Lịch học tới ngày thi, tính lại mỗi lần mở trang từ số liệu hiện có. */
class LichHoc
{
    public static function tinh(int $userId, ?string $ngayThi): array
    {
        $nay = Db::bayGio()->setTime(12, 0);
        $exams = array_values(array_filter(Kho::danhSach(), [Kho::class, 'tronDe']));
        $daThi = Db::b('attempts')->where('user_id', $userId)->distinct()->pluck('exam_id')->flip()->all();
        $daLuyen = []; // "đề/phần"
        $daCham = [];  // đề đã luyện ít nhất một phần
        foreach (Db::b('practice')->where('user_id', $userId)->distinct()->get(['exam_id', 'part_id']) as $r) {
            $daLuyen["$r->exam_id/$r->part_id"] = true;
            $daCham[$r->exam_id] = true;
        }
        $lanCuoi = Db::b('attempts')->where('user_id', $userId)->max('started_at');
        $dangDo = Db::b('attempts')->where('user_id', $userId)->where('status', 'doing')->orderBy('id')->value('exam_id');
        $coChanDoan = Db::b('diagnostic')->where('user_id', $userId)->exists();

        $moi = array_values(array_filter($exams, fn ($e) => !isset($daThi[$e['id']]) && !isset($daCham[$e['id']])));
        $conLai = $ngayThi ? (int) round((Db::ngay(substr($ngayThi, 0, 10) . ' 12:00:00')->getTimestamp() - $nay->getTimestamp()) / 86400) : null;

        // Giữ lại 1 đề mới cho tuần cuối nếu còn xa ngày thi
        $giu = $conLai !== null && $conLai > 10 && $moi ? end($moi)['id'] : null;
        $hangDoi = array_values(array_filter($moi, fn ($e) => $e['id'] !== $giu));

        $viec = [];
        $canChanDoan = !$coChanDoan && !$daThi && !Cap::b2(); // bài chẩn đoán chỉ có ở B1
        if ($canChanDoan) {
            $viec[] = ['kind' => 'diag', 'title' => 'Làm bài chẩn đoán', 'detail' => '30 câu, biết ngay kỹ năng nào cần luyện trước', 'href' => route('thi-thu-b1.chan-doan'), 'minutes' => 25];
        }
        if ($dangDo) {
            $viec[] = ['kind' => 'mock', 'title' => 'Làm tiếp đề thi thử đang dở', 'detail' => Kho::ma(Kho::de($dangDo)), 'examId' => $dangDo, 'minutes' => 150];
        }
        $on = ThongKe::nhomOn($userId);
        if ($on) {
            $tong = array_sum(array_map(fn ($g) => count($g['items']), $on));
            $g = $on[0];
            $viec[] = ['kind' => 'review', 'title' => 'Ôn ' . count($g['items']) . ' câu sai · ' . ThongKe::PHAN[$g['part_id']], 'detail' => "Còn $tong câu trong bộ ôn",
                'href' => route('thi-thu-b1.luyen', [$g['exam_id'], $g['part_id']]), 'minutes' => 15];
        } else {
            $cu = $nay->copy()->subDays(3)->format('Y-m-d H:i:s');
            $g = array_values(array_filter(ThongKe::nhomOn($userId, 'dung'), fn ($g) => $g['luc'] < $cu))[0] ?? null;
            if ($g) {
                $viec[] = ['kind' => 'review', 'title' => 'Ôn lại phần đã làm đúng · ' . ThongKe::PHAN[$g['part_id']], 'detail' => 'Đề ' . Kho::ma(Kho::de($g['exam_id'])) . ' · lâu chưa làm lại, kiểm tra xem còn nhớ không',
                    'href' => route('thi-thu-b1.luyen', [$g['exam_id'], $g['part_id']]), 'minutes' => 15];
            }
        }

        $cachLanCuoi = $lanCuoi ? ($nay->getTimestamp() - Db::ngay($lanCuoi)->getTimestamp()) / 86400 : INF;
        $denLuotThi = !$dangDo && !$canChanDoan && $cachLanCuoi >= 6 && ($conLai === null || $conLai >= 1);
        $deToi = $hangDoi[0] ?? ($conLai !== null && $conLai <= 10 ? ($moi[0] ?? null) : null);
        if ($denLuotThi && $deToi) {
            $viec[] = ['kind' => 'mock', 'title' => 'Thi thử đề ' . Kho::ma($deToi), 'detail' => 'Đủ 150 phút, như phòng thi thật. Nên làm vào cuối tuần.', 'examId' => $deToi['id'], 'minutes' => 150];
        }

        // Luyện phần yếu nhất, dùng đề đã thi rồi để không làm hỏng đề còn mới
        $tk = ThongKe::tungPhan($userId);
        $thuTu = array_keys(ThongKe::PHAN);
        usort($thuTu, fn ($a, $b) => ($tk[$a]['pct'] ?? -1) <=> ($tk[$b]['pct'] ?? -1));
        $laMoi = array_flip(array_column($moi, 'id'));
        $deLuyen = array_reverse($exams);
        usort($deLuyen, fn ($a, $b) => (isset($laMoi[$a['id']]) <=> isset($laMoi[$b['id']])) ?: (($a['id'] === $giu) <=> ($b['id'] === $giu)));
        $toiDa = array_filter($viec, fn ($t) => $t['kind'] === 'mock') ? 1 : 2;
        $chon = [];
        foreach ($thuTu as $pid) {
            foreach ($deLuyen as $e) {
                if (empty($e['parts'][$pid]['key']) || isset($daLuyen["{$e['id']}/$pid"]) || $e['id'] === $giu || ($denLuotThi && $deToi && $deToi['id'] === $e['id'])) {
                    continue;
                }
                $pct = $tk[$pid]['pct'];
                $chon[] = ['kind' => 'practice', 'title' => 'Luyện ' . ThongKe::PHAN[$pid],
                    'detail' => 'Đề ' . Kho::ma($e) . ($pct !== null ? ' · hiện đúng ' . round($pct) . '%' : ' · chưa làm phần này'),
                    'href' => route('thi-thu-b1.luyen', [$e['id'], $pid]), 'minutes' => $pid[0] === 'H' ? 15 : 20];
                break;
            }
            if (count($chon) >= $toiDa) {
                break;
            }
        }
        $viec = array_merge($viec, $chon);

        $tuTrong = Db::b('vocab')->where('user_id', $userId)->where('meaning', '')->count();
        if ($tuTrong) {
            $viec[] = ['kind' => 'vocab', 'title' => "Ghi nghĩa $tuTrong từ trong Sổ từ", 'detail' => 'Ôn từ mới gặp trong đề', 'href' => route('thi-thu-b1.so-tu'), 'minutes' => 10];
        }

        // Chia đề mới vào các tuần, đề giữ lại để tuần cuối; lịch dừng ở hôm trước ngày thi
        $tuan = [];
        if ($conLai !== null && $conLai >= 1) {
            $n = max(1, (int) ceil($conLai / 7));
            $hang = array_map([Kho::class, 'ma'], $hangDoi);
            $yeu = array_values(array_map(fn ($p) => ThongKe::PHAN[$p], array_filter($thuTu, fn ($p) => ($tk[$p]['pct'] ?? 0) < ThongKe::AN_TOAN)));
            for ($w = 0; $w < min($n, 12); $w++) {
                $cuoi = $w === $n - 1;
                $tuan[] = [
                    'n' => $w + 1,
                    'from' => $nay->copy()->addDays($w * 7)->format('d/m'),
                    'to' => $nay->copy()->addDays(min($w * 7 + 6, $conLai - 1))->format('d/m'),
                    'mock' => $cuoi && $giu ? Kho::ma(Kho::de($giu)) : array_shift($hang),
                    'focus' => $cuoi ? 'Thi thử lần cuối, ôn câu sai, nghỉ ngơi trước ngày thi' : ($yeu ? 'Tập trung: ' . $yeu[$w % count($yeu)] : 'Luyện đều các phần, giữ nhịp mỗi ngày'),
                ];
            }
        }

        return ['conLai' => $conLai, 'viec' => $viec, 'tuan' => $tuan, 'soDeMoi' => count($moi)];
    }
}
