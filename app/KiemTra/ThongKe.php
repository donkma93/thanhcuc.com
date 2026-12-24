<?php

namespace App\KiemTra;

use App\ThiThuB1\Db;

/** Số liệu cho giáo viên và quản lý. */
class ThongKe
{
    /** Tiến độ một lớp: số bài đã xong, bài kế tiếp, có quá lịch không */
    public static function tienDo(object $lop): array
    {
        $n = Kt::b('ghi_danh')->where('lop_id', $lop->id)->where('trang_thai', 'hoc')->count();
        $o = ['siso' => $n, 'xong' => 0, 'ke' => null, 'ngay' => null, 'tre' => 0, 'dangMo' => null];
        if (!HocPhan::coBai($lop->hoc_phan)) {
            return $o;
        }
        $b = Kt::b('buoi')->where('lop_id', $lop->id)->where('loai', 'chinh')->get();
        $xong = $b->where('trang_thai', 'dong')->pluck('bai')->map(fn ($x) => (int) $x)->all();
        $o['xong'] = count(array_unique($xong));
        $o['dangMo'] = Kt::b('buoi')->where('lop_id', $lop->id)->where('trang_thai', 'mo')->value('bai');
        $lich = json_decode((string) $lop->lich, true) ?: [];
        foreach (array_keys(HocPhan::BAI) as $i) {
            if (!in_array($i, $xong, true)) {
                $o['ke'] = $i;
                $o['ngay'] = $lich[$i] ?? null;
                $o['tre'] = $o['ngay'] && $lop->trang_thai === 'dang' ? max(0, (int) floor((strtotime(Db::bayGio()->format('Y-m-d')) - strtotime($o['ngay'])) / 86400)) : 0;
                break;
            }
        }

        return $o;
    }

    /** Kết quả một buổi đã đóng: từng người, và phần cả lớp còn yếu */
    public static function buoi(object $buoi): array
    {
        $lam = Kt::b('bai_lam')->join('b1_users', 'b1_users.id', '=', 'kt_bai_lam.user_id')->where('buoi_id', $buoi->id)->whereIn('trang_thai', ['nop', 'xong'])->orderBy('b1_users.name')->get(['kt_bai_lam.*', 'b1_users.name']);
        $kt = [];
        foreach ($lam as $l) {
            $d = json_decode($l->diem, true);
            foreach (De::cau(De::lay($l->de)) as $n => $c) {
                $k = $c['kien_thuc'];
                $kt[$k] = [($kt[$k][0] ?? 0) + ($d['cau'][$n] ?? 0), ($kt[$k][1] ?? 0) + 1, $c['bai']];
            }
        }
        $yeu = [];
        foreach ($kt as $k => [$d, $m, $bai]) {
            if ($m >= 3 && $d / $m < 0.6) {
                $yeu[] = [$k, (int) round($d / $m * 100), $bai];
            }
        }
        usort($yeu, fn ($a, $b) => $a[1] <=> $b[1]);
        $co = $lam->whereNotNull('phan_tram');
        $vang = $buoi->loai === 'lai' ? collect() : HocVien::cuaLop($buoi->lop_id)->filter(fn ($g) => !$lam->contains('ghi_danh_id', $g->id) && !in_array((string) $buoi->bai, explode(',', $g->bo_bai), true));

        return ['lam' => $lam, 'yeu' => array_slice($yeu, 0, 6), 'tb' => $co->count() ? $co->avg('phan_tram') : null, 'vang' => $vang->values()];
    }

    /** Học viên cần chú ý trong các lớp đang chạy: dưới 60%, hoặc cùng một kỹ năng dưới một nửa ở hai bài liên tiếp */
    public static function canChuY(): array
    {
        $o = [];
        $ds = Kt::b('ghi_danh')->join('kt_lop', 'kt_lop.id', '=', 'kt_ghi_danh.lop_id')->join('b1_users', 'b1_users.id', '=', 'kt_ghi_danh.user_id')->where('kt_ghi_danh.trang_thai', 'hoc')->where('kt_lop.trang_thai', 'dang')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('kt_bai_lam')->whereColumn('kt_bai_lam.ghi_danh_id', 'kt_ghi_danh.id')->whereNotNull('phan_tram'))->get(['kt_ghi_danh.id', 'kt_ghi_danh.lop_id', 'b1_users.name', 'kt_lop.ten']);
        foreach ($ds as $g) {
            $bai = array_values(array_filter(array_map(fn ($l) => collect($l)->whereNotNull('phan_tram')->sortByDesc('phan_tram')->first(), Buoi::daLam($g->id))));
            if (!$bai) {
                continue;
            }
            $cuoi = end($bai);
            $vi = [];
            if ($cuoi->phan_tram < 60) {
                $vi[] = HocPhan::BAI[$cuoi->bai] . ' đạt ' . Kt::so($cuoi->phan_tram) . '%';
            }
            if (count($bai) > 1) {
                $a = json_decode($bai[count($bai) - 2]->diem, true)['kn'];
                foreach (json_decode($cuoi->diem, true)['kn'] as $k => [$d, $m]) {
                    if ($m && $d / $m < 0.5 && isset($a[$k]) && $a[$k][1] && $a[$k][0] / $a[$k][1] < 0.5) {
                        $vi[] = Cham::KY_NANG[$k] . ' dưới một nửa hai bài liền';
                    }
                }
            }
            if ($vi) {
                $o[] = ['ten' => $g->name, 'lop' => $g->ten, 'lop_id' => $g->lop_id, 'vi' => implode(', ', $vi)];
            }
        }

        return $o;
    }

    /** Câu có thể hỏng: từ 10 lượt làm, 60% trở lên sai */
    public static function cauNghi(): array
    {
        $dem = [];
        foreach (Kt::b('bai_lam')->whereIn('trang_thai', ['nop', 'xong'])->orderByDesc('id')->limit(2000)->get(['de', 'diem']) as $l) {
            foreach (json_decode($l->diem, true)['cau'] ?? [] as $n => $d) {
                $dem[$l->de][$n] = [($dem[$l->de][$n][0] ?? 0) + $d, ($dem[$l->de][$n][1] ?? 0) + 1];
            }
        }
        $o = [];
        foreach ($dem as $id => $cs) {
            $de = De::lay($id);
            foreach ($cs as $n => [$d, $m]) {
                if ($de && $m >= 10 && $d / $m <= 0.4) {
                    $o[] = ['de' => De::ten($de) . (De::tenLoai($de) ? ' (' . De::tenLoai($de) . ')' : ''), 'cau' => $n, 'hoi' => De::cau($de)[$n]['hoi'], 'pt' => (int) round($d / $m * 100), 'n' => $m];
                }
            }
        }
        usort($o, fn ($a, $b) => $a['pt'] <=> $b['pt']);

        return array_slice($o, 0, 10);
    }
}
