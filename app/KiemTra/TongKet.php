<?php

namespace App\KiemTra;

/** Đánh giá tổng kết một học phần: ba bài kiểm tra 30%, bài viết Thi cuối 50%, Nói 20%. */
class TongKet
{
    public const HE_SO = ['bai' => 30, 'viet' => 50, 'noi' => 20];

    public const DAT = 60;

    public const SAN = 50;

    public const KET_LUAN = ['len' => 'Lên lớp', 'len_kem' => 'Lên lớp, kèm thêm', 'thi_lai' => 'Ôn và thi lại', 'hoc_lai' => 'Học lại'];

    public static function tenKl(?string $kl, string $hp): string
    {
        $sau = HocPhan::sau($hp);

        return ['len' => $sau ? "Lên $sau" : 'Hoàn thành khóa', 'len_kem' => $sau ? "Lên $sau, kèm thêm" : 'Hoàn thành, cần ôn thêm', 'thi_lai' => 'Ôn và thi lại', 'hoc_lai' => "Học lại $hp"][$kl] ?? '';
    }

    /**
     * Tính cho một lượt học.
     * bai: 1..3 => %|null|'bo'; tb, v, n, t: phần trăm; kn: kỹ năng Thi cuối; thieu: việc còn thiếu;
     * goi_y: [mã kết luận, lý do]; thi_lai_bai: bài nên thi lại; thi_lai_noi
     */
    public static function tinh(object $g, ?array $daLam = null): array
    {
        $daLam ??= Buoi::daLam($g->id);
        $bo = array_filter(explode(',', (string) $g->bo_bai));
        $o = ['bai' => [], 'lan' => [], 'tb' => null, 'v' => null, 'n' => null, 't' => null, 'kn' => [], 'thieu' => [], 'goi_y' => null, 'thi_lai_bai' => [], 'thi_lai_noi' => false];
        $diem = [];
        $tot = null; // bài Thi cuối điểm cao nhất
        foreach (HocPhan::BAI as $i => $ten) {
            $ds = array_values(array_filter($daLam[$i] ?? [], fn ($b) => $b->phan_tram !== null && $b->buoi_tt === 'dong'));
            $o['lan'][$i] = array_map(fn ($b) => (float) $b->phan_tram, $ds);
            $cho = count($daLam[$i] ?? []) > count($ds);
            $cao = $o['lan'][$i] ? max($o['lan'][$i]) : null; // thi lại: lấy điểm cao hơn
            if ($i === HocPhan::CUOI) {
                $o['v'] = $cao;
                foreach ($ds as $b) {
                    if ((float) $b->phan_tram === $cao) {
                        $tot = $b;
                    }
                }
            } else {
                $o['bai'][$i] = $cao ?? (in_array((string) $i, $bo, true) ? 'bo' : null);
                if ($cao !== null) {
                    $diem[] = $cao;
                }
            }
            if ($cao === null && ($i === HocPhan::CUOI || $o['bai'][$i] !== 'bo')) {
                $o['thieu'][] = $ten . ($cho ? ' đang chấm' : '');
            }
        }
        $noi = Kt::b('noi')->where('ghi_danh_id', $g->id)->orderBy('id')->get();
        $o['lan_noi'] = $noi->map(fn ($x) => round($x->diem / $x->toi_da * 100, 1))->all();
        $o['n'] = $o['lan_noi'] ? max($o['lan_noi']) : null;
        if ($o['n'] === null) {
            $o['thieu'][] = 'Nói';
        }
        if ($diem) {
            $o['tb'] = array_sum($diem) / count($diem);
        }
        if ($tot) {
            foreach (json_decode($tot->diem, true)['kn'] as $k => [$d, $m]) {
                $o['kn'][$k] = $m ? round($d / $m * 100, 1) : null;
            }
        }
        if ($o['thieu']) {
            return $o;
        }
        [$hb, $hv, $hn] = array_values(self::HE_SO);
        // Vào sau cả ba bài: bài viết và Nói chia lại 50 : 20
        $o['t'] = round($o['tb'] === null ? ($o['v'] * $hv + $o['n'] * $hn) / ($hv + $hn) : ($o['tb'] * $hb + $o['v'] * $hv + $o['n'] * $hn) / 100, 1);

        return self::goiY($o);
    }

    private static function goiY(array $o): array
    {
        $so = fn ($x) => Kt::so($x) . '%';
        $conV = count($o['lan'][HocPhan::CUOI]) < 2;
        $conN = count($o['lan_noi']) < 2;
        $yeu = function (float $moc) use ($o) {
            return array_filter(['v' => $o['v'] < $moc ? 'bài viết' : null, 'n' => $o['n'] < $moc ? 'phần Nói' : null]);
        };
        $daThiLai = !$conV || !$conN; // thi lại bài kiểm tra giữa chừng rồi ôn tốt thì vẫn lên lớp bình thường
        if ($o['t'] < self::DAT || $yeu(self::SAN)) {
            $dat = $o['t'] >= self::DAT;
            $y = $yeu($dat ? self::SAN : self::DAT);
            $con = array_filter(['v' => isset($y['v']) && $conV ? 'bài viết' : null, 'n' => isset($y['n']) && $conN ? 'phần Nói' : null]);
            $vi = $dat ? "Tổng kết đạt {$so($o['t'])} nhưng " . implode(' và ', $y) . ' dưới mốc sàn 50%.' : "Tổng kết {$so($o['t'])}, chưa tới mốc 60%.";
            if (!$y) { // hai phần Thi cuối đều đạt: thi lại bài kiểm tra thấp nhất chưa thi lại
                $b = array_filter($o['bai'], fn ($x, $i) => is_float($x) && $x < self::DAT && count($o['lan'][$i]) < 2, ARRAY_FILTER_USE_BOTH);
                if ($b) {
                    $i = array_keys($b, min($b))[0];
                    $o['thi_lai_bai'] = [$i];
                    $o['goi_y'] = ['thi_lai', $vi . ' Thi lại ' . HocPhan::BAI[$i] . ', sau ít nhất 7 ngày.'];

                    return $o;
                }
            }
            if ($con) {
                $o['thi_lai_bai'] = isset($con['v']) ? [HocPhan::CUOI] : [];
                $o['thi_lai_noi'] = isset($con['n']);
                $o['goi_y'] = ['thi_lai', $vi . ' Thi lại ' . implode(' và ', $con) . ', sau ít nhất 7 ngày.'];

                return $o;
            }
            $o['goi_y'] = ['hoc_lai', $vi . ' Đã hết lượt thi lại.'];

            return $o;
        }
        $kem = [];
        foreach ($o['kn'] as $k => $p) {
            if ($p !== null && $p < self::SAN) {
                $kem[] = Cham::KY_NANG[$k];
            }
        }
        if ($kem) {
            $o['goi_y'] = ['len_kem', "Tổng kết {$so($o['t'])} là đạt, nhưng " . implode(', ', $kem) . ' dưới 50%.'];
        } elseif ($daThiLai) {
            $o['goi_y'] = ['len_kem', "Tổng kết {$so($o['t'])} sau khi thi lại. Nên kèm thêm các phần còn yếu."];
        } else {
            $o['goi_y'] = ['len', "Tổng kết {$so($o['t'])}, không phần nào dưới 50%."];
        }

        return $o;
    }
}
