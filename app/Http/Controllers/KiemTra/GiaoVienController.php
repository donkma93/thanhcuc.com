<?php

namespace App\Http\Controllers\KiemTra;

use App\Http\Controllers\Controller;
use App\KiemTra\AiViet;
use App\KiemTra\Buoi;
use App\KiemTra\Cham;
use App\KiemTra\De;
use App\KiemTra\HocPhan;
use App\KiemTra\HocVien;
use App\KiemTra\Kt;
use App\KiemTra\Quyen;
use App\KiemTra\ThongKe;
use App\KiemTra\TongKet;
use App\KiemTra\Trang;
use App\ThiThuB1\Db;
use App\ThiThuB1\TaiKhoan;
use Illuminate\Http\Request;

/** Trang của giáo viên. Quản trị vào cùng các trang này và thấy mọi lớp. */
class GiaoVienController extends Controller
{
    private function toi(Request $r): object
    {
        return $r->attributes->get('b1');
    }

    /** Lớp mình dạy, không thì 404 */
    private function cuaToi(Request $r, int $id): object
    {
        $ds = Quyen::lopCua($this->toi($r));
        abort_unless($ds === null || in_array($id, $ds, true), 404);
        $lop = Kt::b('lop')->where('id', $id)->first();
        abort_unless($lop, 404);

        return $lop;
    }

    private function ve(int $lop, string $muc, string $ok = '', string $loi = '')
    {
        return redirect()->to(Trang::r('lop', ['id' => $lop, 'muc' => $muc]))->with(array_filter(['kt_ok' => $ok, 'kt_loi' => $loi]));
    }

    public function index(Request $r)
    {
        $ds = Quyen::lopCua($this->toi($r));
        if ($ds === null) {
            return redirect()->route('admin.kt.tong-quan');
        }
        $lop = Kt::b('lop')->whereIn('id', $ds)->orderBy('trang_thai')->orderByDesc('id')->get();

        return view('phong-hoc.gv.index', ['lop' => $lop->map(fn ($l) => ['l' => $l] + ThongKe::tienDo($l))]);
    }

    public function lop(Request $r, int $id)
    {
        $lop = $this->cuaToi($r, $id);
        Buoi::nopHetGio();
        $muc = in_array($r->query('muc'), ['hoc-vien', 'len-lop'], true) ? $r->query('muc') : 'kiem-tra';
        $hv = HocVien::cuaLop($id);
        $dl = ['lop' => $lop, 'muc' => $muc, 'hv' => $hv, 'pin' => session('kt_pin'), 'td' => ThongKe::tienDo($lop)];
        if ($muc === 'kiem-tra') {
            $dl += ['mo' => Kt::b('buoi')->where('lop_id', $id)->where('trang_thai', 'mo')->first(), 'buoi' => Kt::b('buoi')->where('lop_id', $id)->where('trang_thai', 'dong')->orderByDesc('id')->get()];
            if ($dl['mo']) {
                $dl['theo'] = $this->bangTheo($dl['mo'], $hv);
            } else {
                foreach (HocPhan::coBai($lop->hoc_phan) ? array_keys(HocPhan::BAI) : [] as $b) {
                    $dl['rieng'][$b] = Buoi::canRieng($lop, $b);
                }
            }
            $xem = $dl['buoi']->firstWhere('id', (int) $r->query('buoi')) ?: $dl['buoi']->first();
            $dl['xem'] = $xem;
            $dl['kq'] = $xem ? ThongKe::buoi($xem) : null;
            $dl['choCham'] = Kt::b('bai_lam')->join('kt_buoi', 'kt_buoi.id', '=', 'kt_bai_lam.buoi_id')->where('lop_id', $id)->where('kt_bai_lam.trang_thai', 'nop')->where('cho_gv', false)->count();
        } else {
            $dl['tk'] = $hv->mapWithKeys(fn ($g) => [$g->id => TongKet::tinh($g)])->all();
        }

        return view('phong-hoc.gv.lop', $dl);
    }

    private function bangTheo(object $buoi, $hv): array
    {
        $cho = $buoi->cho_ai ? json_decode($buoi->cho_ai, true) : null;
        $lam = Kt::b('bai_lam')->where('buoi_id', $buoi->id)->get()->keyBy('ghi_danh_id');
        $o = [];
        foreach ($hv as $g) {
            if ($cho !== null && !in_array((int) $g->id, $cho, true)) {
                continue;
            }
            $l = $lam[$g->id] ?? null;
            $n = 0;
            if ($l) {
                $de = De::lay($l->de);
                $n = (int) round((count(json_decode($l->tra_loi, true) ?: []) + (trim($l->viet) !== '' ? 1 : 0)) / (count(De::cau($de)) + 1) * 100);
            }
            $o[] = ['g' => $g, 'l' => $l, 'pt' => $n, 'con' => $l && $l->trang_thai === 'lam' ? (int) ceil(max(0, Buoi::conGiay($l)) / 60) : null];
        }

        return $o;
    }

    public function theoDoi(Request $r, int $id)
    {
        $lop = $this->cuaToi($r, $id);
        $mo = Kt::b('buoi')->where('lop_id', $lop->id)->where('trang_thai', 'mo')->first();
        if (!$mo) {
            return response()->json(['dong' => true]);
        }
        Buoi::nopHetGio($mo->id);

        return response()->json(['html' => view('phong-hoc.manh.theo-doi', ['theo' => $this->bangTheo($mo, HocVien::cuaLop($id)), 'lop' => $lop])->render()]);
    }

    /** Chấm nốt một bài viết còn chờ AI của lớp. Trình duyệt gọi lại tới khi hết. */
    public function chamSot(Request $r, int $id)
    {
        $this->cuaToi($r, $id);
        ignore_user_abort(true);
        @set_time_limit(300);
        $q = fn () => Kt::b('bai_lam')->join('kt_buoi', 'kt_buoi.id', '=', 'kt_bai_lam.buoi_id')->where('lop_id', $id)->where('kt_bai_lam.trang_thai', 'nop')->where('cho_gv', false);
        $bai = $q()->orderByRaw('ai_luc IS NOT NULL')->orderBy('ai_luc')->value('kt_bai_lam.id');
        $xong = $bai ? AiViet::cham((int) $bai) : false;

        return response()->json(['xong' => $xong, 'con' => $q()->count()]);
    }

    public function viec(Request $r, int $id)
    {
        $lop = $this->cuaToi($r, $id);
        $toi = $this->toi($r);
        $gd = fn () => HocVien::cuaLop($id)->firstWhere('id', (int) $r->input('gd')) ?: abort(404);
        $bl = fn () => Kt::b('bai_lam')->join('kt_buoi', 'kt_buoi.id', '=', 'kt_bai_lam.buoi_id')->where('lop_id', $id)->where('kt_buoi.trang_thai', 'mo')->where('kt_bai_lam.id', (int) $r->input('bai_lam'))->first(['kt_bai_lam.*']) ?: abort(404);
        switch ($r->input('viec')) {
            case 'mo':
                $ds = is_array($r->input('gds')) ? array_map('intval', $r->input('gds')) : [];
                $loi = Buoi::mo($lop, (int) $r->input('bai'), $r->input('loai') === 'lai' ? 'lai' : 'chinh', (bool) $r->input('nghe_chung'), $ds, $toi->name);

                return $this->ve($id, 'kiem-tra', '', (string) $loi);
            case 'dong':
                $b = Kt::b('buoi')->where('lop_id', $id)->where('trang_thai', 'mo')->first();
                if ($b) {
                    Buoi::dong($b, $toi->name);
                }

                return $this->ve($id, 'kiem-tra', $b ? 'Đã đóng bài. Học viên xem được kết quả.' : '');
            case 'them_phut':
                $l = $bl();
                if ($l->trang_thai === 'lam') {
                    $goc = max(time(), Db::ngay($l->het_gio)->getTimestamp());
                    Kt::b('bai_lam')->where('id', $l->id)->update(['het_gio' => Db::bayGio()->setTimestamp($goc + 300)->format('Y-m-d H:i:s')]);
                    Kt::ghi($toi->name, 'them-phut', "Bài làm $l->id: thêm 5 phút");
                }

                return $this->ve($id, 'kiem-tra', 'Đã thêm 5 phút.');
            case 'doi_may':
                $l = $bl();
                Kt::b('bai_lam')->where('id', $l->id)->update(['may' => null]);
                Kt::ghi($toi->name, 'doi-may', "Bài làm $l->id");

                return $this->ve($id, 'kiem-tra', 'Học viên nhập lại mã phòng trên máy mới để làm tiếp.');
            case 'pin':
                $g = $gd();
                $pin = TaiKhoan::pinMoi();
                abort_unless(Db::b('users')->where('id', $g->user_id)->where('role', 'student')->update(['pin' => TaiKhoan::maHoa($pin)]), 404);
                TaiKhoan::xoaSai($g->name);
                TaiKhoan::xoaSai(HocVien::ma((int) $g->user_id));
                Kt::ghi($toi->name, 'cap-pin', HocVien::ma((int) $g->user_id));

                return $this->ve($id, 'hoc-vien')->with('kt_pin', ['gd' => $g->id, 'pin' => $pin]);
            case 'noi':
                return $this->luuNoi($r, $lop);
            case 'gui':
                return $this->guiDuyet($r, $lop);
        }
        abort(400);
    }

    /** Điểm Nói: noi[ghi danh][lần] trên 15 */
    private function luuNoi(Request $r, object $lop)
    {
        $max = config('kiem_tra.noi_toi_da');
        $n = 0;
        $hv = HocVien::cuaLop($lop->id)->keyBy('id');
        foreach (is_array($r->input('noi')) ? $r->input('noi') : [] as $gid => $lan) {
            $g = $hv[(int) $gid] ?? null;
            if (!$g || !is_array($lan) || $this->dangGui($g)) {
                continue;
            }
            $co = Kt::b('noi')->where('ghi_danh_id', $g->id)->orderBy('id')->get();
            foreach ([0, 1] as $i) {
                $v = str_replace(',', '.', trim((string) ($lan[$i] ?? '')));
                if ($v === '' || ($i === 1 && !isset($co[0]))) {
                    continue;
                }
                if (!is_numeric($v) || $v < 0 || $v > $max || fmod($v * 2, 1) != 0) {
                    return $this->ve($lop->id, 'len-lop', '', "Điểm Nói của {$g->name} phải từ 0 đến $max, theo bước 0,5.");
                }
                if (isset($co[$i])) {
                    if ((float) $co[$i]->diem === (float) $v) {
                        continue;
                    }
                    Kt::b('noi')->where('id', $co[$i]->id)->update(['diem' => $v, 'nguoi' => $this->toi($r)->name, 'luc' => Db::luc()]);
                    Kt::ghi($this->toi($r)->name, 'sua-noi', "Ghi danh $g->id: {$co[$i]->diem} → $v");
                } else {
                    Kt::b('noi')->insert(['ghi_danh_id' => $g->id, 'diem' => $v, 'toi_da' => $max, 'nguoi' => $this->toi($r)->name, 'luc' => Db::luc()]);
                }
                $n++;
            }
        }

        return $this->ve($lop->id, 'len-lop', $n ? 'Đã lưu điểm Nói.' : 'Không có điểm nào thay đổi.');
    }

    private function dangGui(object $g): bool
    {
        return $g->tk_trang_thai === 'gui';
    }

    public function phieu(Request $r, int $id, int $gd)
    {
        $lop = $this->cuaToi($r, $id);
        $g = HocVien::cuaLop($id, ['hoc', 'xong'])->firstWhere('id', $gd) ?: abort(404);

        return view('phong-hoc.gv.phieu', ['lop' => $lop, 'g' => $g, 'tk' => TongKet::tinh($g), 'khoa' => $this->dangGui($g) || $g->trang_thai === 'xong']);
    }

    public function luuPhieu(Request $r, int $id, int $gd)
    {
        $lop = $this->cuaToi($r, $id);
        $g = HocVien::cuaLop($id)->firstWhere('id', $gd) ?: abort(404);
        $kl = (string) $r->input('ket_luan');
        $nx = mb_substr(trim((string) $r->input('nhan_xet')), 0, 1500);
        $tk = TongKet::tinh($g);
        $loi = null;
        if ($this->dangGui($g)) {
            $loi = 'Phiếu này đang chờ quản lý duyệt.';
        } elseif (!$tk['goi_y']) {
            $loi = 'Chưa tổng kết được: còn thiếu ' . implode(', ', $tk['thieu']) . '.';
        } elseif (!isset(TongKet::KET_LUAN[$kl])) {
            $loi = 'Chọn kết luận.';
        } elseif ($kl !== $tk['goi_y'][0] && mb_strlen($nx) < 10) {
            $loi = 'Kết luận khác gợi ý của hệ thống: ghi lý do vào phần nhận xét.';
        }
        if ($loi) {
            return redirect()->to(Trang::r('phieu', ['id' => $id, 'gd' => $gd]))->withInput()->with('kt_loi', $loi);
        }
        Kt::b('ghi_danh')->where('id', $gd)->update(['ket_luan' => $kl, 'nhan_xet' => $nx, 'tk_trang_thai' => 'nhap', 'tk_nguoi' => $this->toi($r)->name, 'tk_luc' => Db::luc()]);

        return $this->ve($id, 'len-lop', "Đã lưu phiếu của {$g->name}.");
    }

    /** Gửi quản lý: mọi học viên đã tổng kết được. Ai chưa có phiếu thì lấy theo gợi ý. */
    private function guiDuyet(Request $r, object $lop)
    {
        $n = 0;
        foreach (HocVien::cuaLop($lop->id) as $g) {
            $tk = TongKet::tinh($g);
            if (!$tk['goi_y'] || $this->dangGui($g)) {
                continue;
            }
            // Đã duyệt "Ôn và thi lại" mà chưa có điểm mới thì không gửi lại
            if ($g->tk_trang_thai === 'duyet' && (json_decode((string) $g->tk_so, true)['t'] ?? null) == $tk['t']) {
                continue;
            }
            $nhap = $g->tk_trang_thai === 'nhap';
            Kt::b('ghi_danh')->where('id', $g->id)->update(['ket_luan' => $nhap ? $g->ket_luan : $tk['goi_y'][0], 'nhan_xet' => $nhap ? $g->nhan_xet : '',
                'tk_trang_thai' => 'gui', 'tk_nguoi' => $this->toi($r)->name, 'tk_luc' => Db::luc()]);
            $n++;
        }
        if ($n) {
            Kt::ghi($this->toi($r)->name, 'gui-duyet', "$lop->ten: $n học viên");
        }

        return $this->ve($lop->id, 'len-lop', $n ? "Đã gửi quản lý $n học viên." : '', $n ? '' : 'Chưa có học viên nào đủ điểm để tổng kết.');
    }

    /* ===== Bài chờ giáo viên xem ===== */

    public function choXem(Request $r)
    {
        $ds = Quyen::lopCua($this->toi($r));
        $bai = Kt::b('bai_lam')->join('kt_buoi', 'kt_buoi.id', '=', 'kt_bai_lam.buoi_id')->join('kt_lop', 'kt_lop.id', '=', 'kt_buoi.lop_id')->join('b1_users', 'b1_users.id', '=', 'kt_bai_lam.user_id')
            ->where('cho_gv', true)->when($ds !== null, fn ($q) => $q->whereIn('kt_buoi.lop_id', $ds))->orderBy('nop_luc')->limit(200)->get(['kt_bai_lam.*', 'kt_lop.ten as lop_ten', 'b1_users.name']);

        return view('phong-hoc.gv.cho-xem', ['bai' => $bai]);
    }

    private function motBai(Request $r, int $id): object
    {
        $l = Kt::b('bai_lam')->join('kt_buoi', 'kt_buoi.id', '=', 'kt_bai_lam.buoi_id')->where('kt_bai_lam.id', $id)->whereIn('kt_bai_lam.trang_thai', ['nop', 'xong'])->first(['kt_bai_lam.*', 'kt_buoi.lop_id']);
        abort_unless($l, 404);
        // Thấy cả bài ở lớp trước của học viên đang học lớp mình
        $ds = Quyen::lopCua($this->toi($r));
        abort_unless($ds === null || in_array((int) $l->lop_id, $ds, true) || Kt::b('ghi_danh')->where('user_id', $l->user_id)->whereIn('lop_id', $ds)->where('trang_thai', 'hoc')->exists(), 404);

        return $l;
    }

    public function bai(Request $r, int $id)
    {
        $l = $this->motBai($r, $id);
        $de = De::lay($l->de);
        $ds = Quyen::lopCua($this->toi($r));

        return view('phong-hoc.gv.bai', ['l' => $l, 'de' => $de, 'd' => json_decode($l->diem, true), 'tl' => json_decode($l->tra_loi, true) ?: [], 'cau' => De::cau($de), 'cv' => $l->cham_viet ? json_decode($l->cham_viet, true) : null,
            'ten' => Db::b('users')->where('id', $l->user_id)->value('name'), 'lop' => Kt::b('lop')->where('id', $l->lop_id)->first(), 'sua' => $ds === null || in_array((int) $l->lop_id, $ds, true)]);
    }

    public function chot(Request $r, int $id)
    {
        $l = $this->motBai($r, $id);
        $this->cuaToi($r, (int) $l->lop_id);
        $g = Kt::b('ghi_danh')->where('id', $l->ghi_danh_id)->first();
        $loi = fn ($s) => redirect()->to(Trang::r('bai', $id))->with('kt_loi', $s);
        if ($g && ($this->dangGui($g) || $g->trang_thai === 'xong') && (int) $this->toi($r)->id !== 0) {
            return $loi('Kết quả học phần này đã gửi hoặc đã duyệt. Cần sửa thì báo quản lý.');
        }
        $de = De::lay($l->de);
        $diem = [];
        $v = is_array($r->input('diem')) ? $r->input('diem') : [];
        foreach ($de['viet']['tieu_chi'] as $i => $t) {
            $x = $v[$i] ?? null;
            if (!is_string($x) || !is_numeric($x) || !in_array((float) $x, [0.0, $t['toi_da'] / 2, (float) $t['toi_da']], true)) {
                return $loi('Chọn điểm cho đủ các tiêu chí của bài viết.');
            }
            $diem[] = (float) $x;
        }
        $sua = [];
        $o = is_array($r->input('o')) ? $r->input('o') : [];
        $tl = json_decode($l->tra_loi, true) ?: [];
        foreach (De::cau($de) as $n => $c) {
            if ($c['kieu'] === 'dien' && isset($o[$n]) && in_array($o[$n], ['0', '1'], true) && (int) $o[$n] !== (int) Cham::dung($c, $tl[$n] ?? null)) {
                $sua[$n] = (int) $o[$n];
            }
        }
        Buoi::gvChot($l, $diem, $sua, mb_substr(trim((string) $r->input('nhan_xet')), 0, 1000), $this->toi($r)->name);

        return redirect()->to(Trang::r('cho-xem'))->with('kt_ok', 'Đã chốt điểm.');
    }

    public function amThanh(Request $r, int $id)
    {
        $b = Kt::b('buoi')->where('id', $id)->first();
        abort_unless($b, 404);
        $lop = $this->cuaToi($r, (int) $b->lop_id);

        return HocVienController::phat(De::maDe($lop->hoc_phan, (int) $b->bai, $b->loai));
    }

    public function bangDiem(Request $r, int $id)
    {
        $lop = $this->cuaToi($r, $id);
        // Ô bắt đầu bằng = + - @ sẽ bị Excel hiểu là công thức
        $o = fn ($s) => '"' . str_replace('"', '""', preg_match('/^[=+\-@\t\r]/', (string) $s) ? "'" . $s : (string) $s) . '"';
        $pt = fn ($x) => is_float($x) ? Kt::so($x) : ($x === 'bo' ? 'không tính' : '');
        $d = [['Mã học viên', 'Họ tên', 'Bài 1 (%)', 'Bài 2 (%)', 'Bài 3 (%)', 'Trung bình ba bài (%)', 'Thi cuối, bài viết (%)', 'Thi cuối, Nói (%)', 'Tổng kết (%)', 'Kết luận', 'Nhận xét']];
        foreach (HocVien::cuaLop($id, ['hoc', 'xong']) as $g) {
            $t = TongKet::tinh($g);
            $d[] = [$g->ma, $g->name, $pt($t['bai'][1]), $pt($t['bai'][2]), $pt($t['bai'][3]), $pt($t['tb']), $pt($t['v']), $pt($t['n']), $pt($t['t']), TongKet::tenKl($g->ket_luan, $lop->hoc_phan), $g->nhan_xet];
        }
        $csv = "\xEF\xBB\xBF" . implode("\r\n", array_map(fn ($h) => implode(';', array_map($o, $h)), $d));

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="bang-diem-' . preg_replace('/[^A-Za-z0-9.-]+/', '-', \Illuminate\Support\Str::ascii($lop->ten)) . '.csv"']);
    }
}
