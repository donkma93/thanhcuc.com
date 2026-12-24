<?php

namespace App\KiemTra;

use App\ThiThuB1\AiCham;
use App\ThiThuB1\Db;
use Illuminate\Support\Facades\DB as LaravelDb;

/** Một buổi kiểm tra tại lớp: mở, vào phòng, tính giờ, nộp, đóng. */
class Buoi
{
    /** Mạng chậm: bài gửi tới muộn chừng này giây sau giờ vẫn nhận */
    private const TRE = 45;

    /* ===== Ai được làm bài nào ===== */

    /** Các bài đã làm của một lượt học, theo số bài: [1 => [bản ghi…], …] */
    public static function daLam(int $ghiDanhId): array
    {
        $o = [];
        foreach (Kt::b('bai_lam')->join('kt_buoi', 'kt_buoi.id', '=', 'kt_bai_lam.buoi_id')->where('ghi_danh_id', $ghiDanhId)->where('kt_bai_lam.trang_thai', '!=', 'cho')
            ->orderBy('kt_bai_lam.id')->get(['kt_bai_lam.*', 'kt_buoi.trang_thai as buoi_tt', 'kt_buoi.dong_luc']) as $b) {
            $o[$b->bai][] = $b;
        }

        return $o;
    }

    /**
     * Người cần buổi riêng: vắng (làm bù) hoặc cần thi lại.
     * Trả về [['g' => ghi danh, 'viec' => 'bu'|'lai', 'tu' => ngày sớm nhất|null], …]
     */
    public static function canRieng(object $lop, int $bai): array
    {
        $daMo = Kt::b('buoi')->where('lop_id', $lop->id)->where('bai', $bai)->where('trang_thai', 'dong')->exists();
        $o = [];
        foreach (HocVien::cuaLop($lop->id) as $g) {
            $l = self::daLam($g->id)[$bai] ?? [];
            if (!$l) {
                if ($daMo && !in_array((string) $bai, explode(',', $g->bo_bai), true)) {
                    $o[] = ['g' => $g, 'viec' => 'bu', 'tu' => null];
                }
                continue;
            }
            if (count($l) > 1 || $l[0]->phan_tram === null || $l[0]->buoi_tt !== 'dong') {
                continue; // đã thi lại rồi, hoặc chưa có điểm
            }
            $tk = TongKet::tinh($g);
            if ($l[0]->phan_tram < 60 || in_array($bai, $tk['thi_lai_bai'], true)) {
                $tu = Db::ngay($l[0]->nop_luc)->addDays(config('kiem_tra.cho_thi_lai_ngay'))->format('Y-m-d');
                $o[] = ['g' => $g, 'viec' => 'lai', 'tu' => $tu > Db::bayGio()->format('Y-m-d') ? $tu : null];
            }
        }

        return $o;
    }

    /* ===== Mở, đóng ===== */

    /** Trả về chuỗi báo lỗi, hoặc null nếu đã mở. */
    public static function mo(object $lop, int $bai, string $loai, bool $ngheChung, array $ghiDanhIds, string $nguoi): ?string
    {
        if (!HocPhan::coBai($lop->hoc_phan) || !isset(HocPhan::BAI[$bai])) {
            return 'Lớp này không có bài kiểm tra đó.';
        }
        if (!De::co($lop->hoc_phan, $bai) || !De::co($lop->hoc_phan, $bai, 'lai')) {
            return 'Đề ' . HocPhan::BAI[$bai] . ' ' . $lop->hoc_phan . ' chưa được đưa lên web.';
        }
        if ($loai === 'chinh' && Kt::b('buoi')->where('lop_id', $lop->id)->where('bai', $bai)->where('loai', 'chinh')->exists()) {
            return 'Lớp đã làm bài này. Người vắng hoặc cần thi lại thì mở buổi riêng.';
        }
        $choAi = null;
        if ($loai === 'lai') {
            $duoc = [];
            foreach (self::canRieng($lop, $bai) as $x) {
                if ($x['tu'] === null && in_array((int) $x['g']->id, $ghiDanhIds, true)) {
                    $duoc[] = (int) $x['g']->id;
                }
            }
            if (!$duoc) {
                return 'Chọn ít nhất một học viên đã tới ngày được thi lại hoặc làm bù.';
            }
            $choAi = json_encode($duoc);
        }

        return LaravelDb::transaction(function () use ($lop, $bai, $loai, $ngheChung, $choAi, $nguoi) {
            Kt::b('lop')->where('id', $lop->id)->lockForUpdate()->first(); // hai người bấm cùng lúc thì chỉ mở một buổi
            if (Kt::b('buoi')->where('lop_id', $lop->id)->where('trang_thai', 'mo')->exists()) {
                return 'Lớp đang có một buổi kiểm tra chưa đóng.';
            }
            $dung = Kt::b('buoi')->where('trang_thai', 'mo')->pluck('ma_phong')->all();
            do {
                $ma = (string) random_int(1000, 9999);
            } while (in_array($ma, $dung, true));
            Kt::b('buoi')->insert(['lop_id' => $lop->id, 'bai' => $bai, 'loai' => $loai, 'ma_phong' => $ma, 'nghe_chung' => $ngheChung, 'cho_ai' => $choAi, 'nguoi_mo' => $nguoi, 'mo_luc' => Db::luc()]);
            Kt::ghi($nguoi, 'mo-bai', $lop->ten . ': ' . HocPhan::BAI[$bai] . ($loai === 'lai' ? ' (thi lại, làm bù)' : ''));

            return null;
        });
    }

    public static function dong(object $buoi, string $nguoi): void
    {
        foreach (Kt::b('bai_lam')->where('buoi_id', $buoi->id)->where('trang_thai', 'lam')->pluck('id') as $id) {
            self::nop((int) $id);
        }
        Kt::b('bai_lam')->where('buoi_id', $buoi->id)->where('trang_thai', 'cho')->delete(); // vào phòng nhưng chưa bắt đầu: coi như vắng
        if (Kt::b('buoi')->where('id', $buoi->id)->where('trang_thai', 'mo')->update(['trang_thai' => 'dong', 'dong_luc' => Db::luc()])) {
            Kt::ghi($nguoi, 'dong-bai', "Buổi $buoi->id: " . HocPhan::BAI[$buoi->bai]);
        }
    }

    /* ===== Học viên vào phòng và làm bài ===== */

    /** Buổi đang mở mà học viên này được vào: [['g' => ghi danh, 'b' => buổi, 'l' => bài làm|null], …] */
    public static function dangMo(int $userId): array
    {
        $o = [];
        foreach (HocVien::dangHoc($userId) as $g) {
            $b = Kt::b('buoi')->where('lop_id', $g->lop_id)->where('trang_thai', 'mo')->first();
            if (!$b) {
                continue;
            }
            $l = Kt::b('bai_lam')->where('buoi_id', $b->id)->where('user_id', $userId)->first();
            $duoc = $b->loai === 'lai' ? in_array((int) $g->id, json_decode($b->cho_ai, true), true)
                : ($l || !(self::daLam($g->id)[$b->bai] ?? [])); // lớp mới mở bài mà người chuyển tới đã làm rồi thì thôi
            if ($duoc) {
                $o[] = ['g' => $g, 'b' => $b, 'l' => $l];
            }
        }

        return $o;
    }

    /** Đề cho một người: đề của buổi, hoặc đề kế tiếp nếu người đó đã gặp (kể cả ở lượt học trước). Gặp hết thì làm đề thi lại. */
    public static function chonDe(int $userId, string $hp, int $bai, string $loai): string
    {
        foreach ($loai === 'lai' ? ['lai', 'du'] : ['chinh', 'lai', 'du'] as $k) {
            $id = De::maDe($hp, $bai, $k);
            if (De::co($hp, $bai, $k) && !self::daGap($userId, $id)) {
                return $id;
            }
        }

        return De::maDe($hp, $bai, 'lai');
    }

    /** Đã làm đề này tại lớp, hoặc đã gặp đề gốc của nó ở khu ôn telc tại nhà */
    private static function daGap(int $userId, string $id): bool
    {
        if (Kt::b('bai_lam')->where('user_id', $userId)->where('de', $id)->where('trang_thai', '!=', 'cho')->exists()) {
            return true;
        }
        $goc = De::lay($id)['goc'] ?? null;
        foreach ($goc ? ['attempts', 'practice', 'diagnostic'] : [] as $bang) {
            if (Db::b($bang)->where('user_id', $userId)->where('exam_id', $goc)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** Vào phòng bằng mã. Trả về id bài làm hoặc chuỗi báo lỗi. */
    public static function vao(int $userId, string $ma, string $may)
    {
        foreach (self::dangMo($userId) as $x) {
            if ($x['b']->ma_phong !== $ma) {
                continue;
            }
            $l = $x['l'];
            if (!$l) {
                $truoc = count(self::daLam($x['g']->id)[$x['b']->bai] ?? []);
                Kt::b('bai_lam')->insertOrIgnore(['buoi_id' => $x['b']->id, 'user_id' => $userId, 'ghi_danh_id' => $x['g']->id, 'de' => self::chonDe($userId, $x['g']->hoc_phan, (int) $x['b']->bai, $x['b']->loai),
                    'bai' => $x['b']->bai, 'thi_lai' => $truoc > 0, 'may' => $may, 'tra_loi' => '{}', 'viet' => '']);
                $l = Kt::b('bai_lam')->where('buoi_id', $x['b']->id)->where('user_id', $userId)->first();
            }
            if (in_array($l->trang_thai, ['nop', 'xong'], true)) {
                return 'Bạn đã nộp bài này rồi.';
            }
            if ($l->may === null) {
                Kt::b('bai_lam')->where('id', $l->id)->whereNull('may')->update(['may' => $may]);
            } elseif (!hash_equals($l->may, $may)) {
                return 'Tài khoản này đang làm bài trên máy khác. Báo giáo viên bấm "Cho đổi máy".';
            }

            return (int) $l->id;
        }

        return 'Mã phòng chưa đúng. Xem lại mã trên bảng.';
    }

    public static function batDau(object $l): void
    {
        $de = De::lay($l->de);
        Kt::b('bai_lam')->where('id', $l->id)->where('trang_thai', 'cho')->update(['trang_thai' => 'lam', 'bat_dau' => Db::luc(),
            'het_gio' => Db::bayGio()->addMinutes($de['phut'])->format('Y-m-d H:i:s')]);
    }

    public static function conGiay(object $l): int
    {
        return $l->het_gio ? Db::ngay($l->het_gio)->getTimestamp() - time() : 0;
    }

    /** Ghi bài đang làm. Trả về false nếu bài không còn nhận nữa. */
    public static function luu(object $l, array $j): bool
    {
        if ($l->trang_thai !== 'lam' || self::conGiay($l) < -self::TRE) {
            return false;
        }
        $de = De::lay($l->de);
        $moi = [];
        if (array_key_exists('tl', $j)) {
            $moi['tra_loi'] = Db::json(Cham::loc($de, $j['tl']));
        }
        if (is_string($j['viet'] ?? null)) {
            $moi['viet'] = mb_substr($j['viet'], 0, 6000);
        }
        if (is_int($j['nghe'] ?? null) && $l->nghe_giay !== -1) {
            $moi['nghe_giay'] = $j['nghe'] === -1 ? -1 : max((int) $l->nghe_giay, min(7200, max(0, $j['nghe'])));
        }
        if (is_int($j['roi'] ?? null)) {
            $moi['roi_man'] = max((int) $l->roi_man, min(9999, max(0, $j['roi'])));
        }

        return $moi === [] || Kt::b('bai_lam')->where('id', $l->id)->where('trang_thai', 'lam')->update($moi) >= 0;
    }

    /** Nộp: chấm ngay phần máy chấm được, bài viết chờ AI. */
    public static function nop(int $id): void
    {
        $l = Kt::b('bai_lam')->where('id', $id)->where('trang_thai', 'lam')->first();
        if (!$l) {
            return;
        }
        $de = De::lay($l->de);
        $trong = trim($l->viet) === '';
        $d = Cham::tinh($de, json_decode($l->tra_loi, true) ?: [], $trong ? 0.0 : null);
        $nop = min(time(), Db::ngay($l->het_gio)->getTimestamp());
        $moi = ['trang_thai' => 'nop', 'nop_luc' => Db::bayGio()->setTimestamp($nop)->format('Y-m-d H:i:s'), 'diem' => Db::json($d)];
        if ($trong) { // không viết gì: 0 điểm, không cần AI
            $moi['cham_viet'] = json_encode(['luot' => [], 'chot' => ['diem' => array_map(fn () => 0, $de['viet']['tieu_chi']), 'ly_do' => [], 'loi' => [], 'nhan_xet' => 'Bài viết để trống.', 'nguoi' => '']], JSON_UNESCAPED_UNICODE);
            $sat = $de['bai'] === HocPhan::CUOI && $d['pt'] >= 56 && $d['pt'] <= 63;
            $moi += $sat ? ['cho_gv' => true, 'ly_do' => json_encode(['Thi cuối sát mốc đạt 60%'], JSON_UNESCAPED_UNICODE)] : ['phan_tram' => $d['pt']];
            $moi['trang_thai'] = $sat ? 'nop' : 'xong';
        } elseif (!AiCham::bat()) {
            $moi += ['cho_gv' => true, 'ly_do' => json_encode(['AI chấm Viết đang tắt. Cần giáo viên chấm.'], JSON_UNESCAPED_UNICODE)];
        }
        Kt::b('bai_lam')->where('id', $id)->where('trang_thai', 'lam')->update($moi);
    }

    /** Bài quá giờ mà máy học viên không gửi được: hệ thống nộp thay. */
    public static function nopHetGio(?int $buoiId = null): void
    {
        $moc = Db::bayGio()->subSeconds(self::TRE)->format('Y-m-d H:i:s');
        foreach (Kt::b('bai_lam')->where('trang_thai', 'lam')->where('het_gio', '<', $moc)->when($buoiId, fn ($q) => $q->where('buoi_id', $buoiId))->pluck('id') as $id) {
            self::nop((int) $id);
        }
    }

    /* ===== Ghi điểm Viết ===== */

    /** Kết quả AI: hai lượt khớp thì chốt, không thì chờ giáo viên. */
    public static function ghiCham(int $id, array $luot, array $lyDo): void
    {
        $l = Kt::b('bai_lam')->where('id', $id)->first();
        $de = De::lay($l->de);
        $cu = json_decode($l->diem, true);
        $moi = ['ai_luc' => null];
        if (count($luot) === 2) {
            $chot = $luot[$luot[1]['tong'] > $luot[0]['tong'] ? 1 : 0]; // lệch ít thì lấy lượt có lợi cho học viên
            $d = Cham::tinh($de, json_decode($l->tra_loi, true) ?: [], (float) $chot['tong'], (array) ($cu['sua'] ?? []));
            $lyDo = AiViet::lyDo($de, $luot, $d);
            $moi['cham_viet'] = json_encode(['luot' => $luot, 'chot' => $chot + ['nguoi' => 'AI']], JSON_UNESCAPED_UNICODE);
            $moi['diem'] = Db::json($lyDo ? Cham::tinh($de, json_decode($l->tra_loi, true) ?: [], null, (array) ($cu['sua'] ?? [])) : $d); // chờ giáo viên: chưa cộng điểm bài viết
            if (!$lyDo) {
                $moi += ['trang_thai' => 'xong', 'phan_tram' => $d['pt']];
            }
        } elseif ($luot) {
            $moi['cham_viet'] = json_encode(['luot' => $luot], JSON_UNESCAPED_UNICODE);
        }
        if ($lyDo) {
            $moi += ['cho_gv' => true, 'ly_do' => json_encode($lyDo, JSON_UNESCAPED_UNICODE)];
        }
        Kt::b('bai_lam')->where('id', $id)->where('trang_thai', 'nop')->update($moi); // giáo viên đã chốt trong lúc AI chạy thì giữ điểm của giáo viên
    }

    /** Giáo viên chốt điểm bài viết và các ô biểu mẫu. */
    public static function gvChot(object $l, array $diem, array $sua, string $nhanXet, string $nguoi): void
    {
        $de = De::lay($l->de);
        $cv = $l->cham_viet ? json_decode($l->cham_viet, true) : ['luot' => []];
        $d = Cham::tinh($de, json_decode($l->tra_loi, true) ?: [], Cham::tongViet($de, $diem), $sua);
        $goc = $cv['chot'] ?? ($cv['luot'][0] ?? []);
        $cv['chot'] = ['diem' => $diem, 'ly_do' => $goc['ly_do'] ?? [], 'loi' => $goc['loi'] ?? [], 'nhan_xet' => $nhanXet, 'nguoi' => $nguoi];
        Kt::b('bai_lam')->where('id', $l->id)->update(['diem' => Db::json($d), 'cham_viet' => json_encode($cv, JSON_UNESCAPED_UNICODE), 'phan_tram' => $d['pt'], 'trang_thai' => 'xong', 'cho_gv' => false, 'ai_luc' => null]);
        Kt::ghi($nguoi, 'cham-viet', "Bài làm $l->id: " . Kt::so($l->phan_tram) . '% → ' . Kt::so($d['pt']) . '%');
    }
}
