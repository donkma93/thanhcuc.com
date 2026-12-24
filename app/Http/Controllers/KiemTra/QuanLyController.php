<?php

namespace App\Http\Controllers\KiemTra;

use App\Http\Controllers\Controller;
use App\KiemTra\De;
use App\KiemTra\HocPhan;
use App\KiemTra\HocVien;
use App\KiemTra\Kt;
use App\KiemTra\Quyen;
use App\KiemTra\ThongKe;
use App\KiemTra\TongKet;
use App\KiemTra\Buoi;
use App\ThiThuB1\AiCham;
use App\ThiThuB1\CaiDat;
use App\ThiThuB1\Db;
use App\ThiThuB1\TaiKhoan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB as LaravelDb;

/** Trang của quản lý trung tâm, nằm trong trang quản trị của web. */
class QuanLyController extends Controller
{
    private function toi(Request $r): object
    {
        return $r->attributes->get('b1');
    }

    private function lopVaGv($q)
    {
        $gv = Kt::b('gv_lop')->join('b1_users', 'b1_users.id', '=', 'kt_gv_lop.user_id')->get(['lop_id', 'name', 'den_ngay'])->groupBy('lop_id');

        return $q->get()->map(fn ($l) => ['l' => $l, 'gv' => ($gv[$l->id] ?? collect())->pluck('name')->implode(', ')] + ThongKe::tienDo($l));
    }

    private function giaoVien()
    {
        return Db::b('users')->where('role', 'teacher')->where('active', true)->orderBy('name')->get(['id', 'name']);
    }

    /* ===== Tổng quan ===== */

    public function tongQuan()
    {
        Buoi::nopHetGio();
        $lop = $this->lopVaGv(Kt::b('lop')->where('trang_thai', 'dang')->orderByDesc('id'));
        $cap = [];
        foreach (HocPhan::tatCa() as $hp) {
            $x = $lop->filter(fn ($y) => $y['l']->hoc_phan === $hp);
            $cap[$hp] = [$x->sum('siso'), $x->count()];
        }
        $moc = Db::bayGio()->subDays(2)->format('Y-m-d H:i:s');

        return view('phong-hoc.quan-tri.tong-quan', ['lop' => $lop, 'cap' => $cap, 'chuY' => ThongKe::canChuY(), 'cauNghi' => ThongKe::cauNghi(),
            'duyet' => Kt::b('ghi_danh')->where('tk_trang_thai', 'gui')->count(), 'cho' => Kt::b('bai_lam')->where('cho_gv', true)->count(), 'choLau' => Kt::b('bai_lam')->where('cho_gv', true)->where('nop_luc', '<', $moc)->count(),
            'chuaLop' => $this->chuaLop()->count(), 'dat' => $this->tiLeDat($lop)]);
    }

    /** Tỷ lệ đạt từ 60% của bài gần nhất, theo lớp */
    private function tiLeDat($lop): array
    {
        $o = [];
        foreach ($lop as $x) {
            $b = Kt::b('buoi')->where('lop_id', $x['l']->id)->where('loai', 'chinh')->where('trang_thai', 'dong')->orderByDesc('bai')->value('id');
            $p = $b ? Kt::b('bai_lam')->where('buoi_id', $b)->whereNotNull('phan_tram')->pluck('phan_tram') : collect();
            $o[$x['l']->id] = $p->count() ? (int) round($p->filter(fn ($v) => $v >= 60)->count() / $p->count() * 100) : null;
        }

        return $o;
    }

    /** Người từng học ở đây nhưng hiện không ở lớp nào */
    private function chuaLop()
    {
        return Db::b('users')->where('role', 'student')->where('active', true)->whereIn('id', Kt::b('ghi_danh')->select('user_id'))->whereNotIn('id', Kt::b('ghi_danh')->where('trang_thai', 'hoc')->select('user_id'));
    }

    /* ===== Lớp học ===== */

    public function lopHoc()
    {
        return view('phong-hoc.quan-tri.lop-hoc', ['dang' => $this->lopVaGv(Kt::b('lop')->where('trang_thai', 'dang')->orderByDesc('id')), 'xong' => $this->lopVaGv(Kt::b('lop')->where('trang_thai', 'xong')->orderByDesc('id')->limit(50)), 'gv' => $this->giaoVien()]);
    }

    private function docLop(Request $r): array
    {
        $lich = [];
        $l = is_array($r->input('lich')) ? $r->input('lich') : [];
        foreach (array_keys(HocPhan::BAI) as $i) {
            if ($d = Kt::docNgay($l[$i] ?? null)) {
                $lich[$i] = $d;
            }
        }

        return ['ten' => mb_substr(TaiKhoan::gonTen(is_string($r->input('ten')) ? $r->input('ten') : ''), 0, 80), 'bat_dau' => Kt::docNgay($r->input('bat_dau')), 'lich' => $lich ? json_encode($lich) : null, 'thu' => (bool) $r->input('thu'), 'mo_on_b1' => (bool) $r->input('mo_on_b1')];
    }

    public function taoLop(Request $r)
    {
        $d = $this->docLop($r);
        $hp = $r->input('hoc_phan');
        if ($d['ten'] === '' || !in_array($hp, HocPhan::tatCa(), true)) {
            return back()->withInput()->with('kt_loi', 'Nhập tên lớp và chọn học phần.');
        }
        if (Kt::b('lop')->where('ten', $d['ten'])->where('trang_thai', 'dang')->exists()) {
            return back()->withInput()->with('kt_loi', 'Đã có lớp đang chạy trùng tên này.');
        }
        $id = Kt::b('lop')->insertGetId($d + ['hoc_phan' => $hp, 'tao_luc' => Db::luc()]);
        $this->themGv($id, (int) $r->input('gv'), null);
        Kt::ghi($this->toi($r)->name, 'tao-lop', $d['ten']);

        return $this->themDs($r, $id);
    }

    private function themGv(int $lop, int $gv, ?string $den): bool
    {
        if (!$this->giaoVien()->contains('id', $gv)) {
            return false;
        }
        Kt::b('gv_lop')->updateOrInsert(['lop_id' => $lop, 'user_id' => $gv], ['den_ngay' => $den]);

        return true;
    }

    /** Danh sách dán từ Excel: mỗi dòng một họ tên hoặc mã học viên. Trùng tên thì hỏi lại từng người. */
    private function themDs(Request $r, int $lopId)
    {
        $lop = Kt::b('lop')->where('id', $lopId)->first();
        $moi = $co = $trung = $loi = [];
        $daCo = Kt::b('ghi_danh')->where('lop_id', $lopId)->where('trang_thai', 'hoc')->join('b1_users', 'b1_users.id', '=', 'kt_ghi_danh.user_id')->pluck('name')->map(fn ($t) => TaiKhoan::khoaTen($t))->flip();
        foreach (array_slice(preg_split('/\R/u', is_string($r->input('ds')) ? $r->input('ds') : '') ?: [], 0, 200) as $dong) {
            $o = array_values(array_filter(array_map([TaiKhoan::class, 'gonTen'], explode("\t", $dong)), fn ($x) => $x !== '' && !preg_match('/^\d{1,4}[.)]?$/', $x))); // bỏ cột số thứ tự
            if (!$o) {
                continue;
            }
            $ten = $o[0];
            if (preg_match('/^tc\s*\d+$/i', $ten)) {
                $u = HocVien::tim($ten)->firstWhere('role', 'student');
                if ($u) {
                    HocVien::vaoLop((int) $u->id, $lop);
                    $co[] = $u->name . ' (' . HocVien::ma((int) $u->id) . ')';
                } else {
                    $loi[] = "$ten: không có mã này";
                }
                continue;
            }
            if (mb_strlen($ten) > 80 || !preg_match('/\p{L}/u', $ten)) {
                $loi[] = mb_substr($ten, 0, 60) . ': không phải họ tên';
                continue;
            }
            $cung = HocVien::trungTen($ten)->where('role', 'student');
            if ($cung->isNotEmpty() || isset($daCo[TaiKhoan::khoaTen($ten)])) {
                $trung[] = ['ten' => $ten, 'ds' => $cung->map(fn ($u) => ['id' => $u->id, 'chu' => HocVien::ma((int) $u->id) . ', ' . ($this->dangO((int) $u->id) ?: ($u->class_name ? 'lớp cũ ' . $u->class_name : 'chưa có lớp'))])->values()->all()];
                continue;
            }
            $t = HocVien::tao($ten);
            HocVien::vaoLop($t['id'], $lop);
            $moi[] = $t;
        }
        Quyen::quen();

        return redirect()->route('admin.kt.sua-lop', $lopId)->with('kt_them', compact('moi', 'co', 'trung', 'loi'));
    }

    private function dangO(int $userId): string
    {
        return HocVien::dangHoc($userId)->pluck('lop_ten')->implode('; ');
    }

    public function suaLop(int $id)
    {
        $lop = Kt::b('lop')->where('id', $id)->first();
        abort_unless($lop, 404);

        return view('phong-hoc.quan-tri.sua-lop', ['lop' => $lop, 'hv' => HocVien::cuaLop($id, ['hoc', 'bao_luu']), 'gv' => $this->giaoVien(), 'them' => session('kt_them'),
            'gvLop' => Kt::b('gv_lop')->join('b1_users', 'b1_users.id', '=', 'kt_gv_lop.user_id')->where('lop_id', $id)->get(['kt_gv_lop.*', 'b1_users.name'])]);
    }

    public function luuLop(Request $r, int $id)
    {
        $lop = Kt::b('lop')->where('id', $id)->first();
        abort_unless($lop, 404);
        $ve = fn ($ok = '', $loi = '') => redirect()->route('admin.kt.sua-lop', $id)->with(array_filter(['kt_ok' => $ok, 'kt_loi' => $loi]));
        switch ($r->input('viec')) {
            case 'sua':
                $d = $this->docLop($r);
                if ($d['ten'] === '') {
                    return $ve('', 'Nhập tên lớp.');
                }
                Kt::b('lop')->where('id', $id)->update($d);

                return $ve('Đã lưu.');
            case 'them':
                return $this->themDs($r, $id);
            case 'trung': // trả lời câu hỏi trùng tên
                $moi = $co = [];
                foreach (array_slice(is_array($r->input('nguoi')) ? $r->input('nguoi') : [], 0, 200) as $x) {
                    $ten = TaiKhoan::gonTen(is_array($x) && is_string($x['ten'] ?? null) ? $x['ten'] : '');
                    $chon = is_array($x) ? ($x['chon'] ?? '') : '';
                    if ($ten === '' || $chon === '') {
                        continue;
                    }
                    if ($chon === 'moi') {
                        $t = HocVien::tao($ten);
                        HocVien::vaoLop($t['id'], $lop);
                        $moi[] = $t;
                    } elseif ($u = HocVien::trungTen($ten)->where('role', 'student')->firstWhere('id', (int) $chon)) {
                        HocVien::vaoLop((int) $u->id, $lop);
                        $co[] = $u->name . ' (' . HocVien::ma((int) $u->id) . ')';
                    }
                }

                return redirect()->route('admin.kt.sua-lop', $id)->with('kt_them', ['moi' => $moi, 'co' => $co, 'trung' => [], 'loi' => []]);
            case 'them_gv':
                return $this->themGv($id, (int) $r->input('gv'), Kt::docNgay($r->input('den_ngay'))) ? $ve('Đã thêm giáo viên.') : $ve('', 'Chọn giáo viên.');
            case 'bo_gv':
                Kt::b('gv_lop')->where('lop_id', $id)->where('user_id', (int) $r->input('gv'))->delete();

                return $ve('Đã bỏ giáo viên khỏi lớp.');
            case 'ket_thuc':
                if (Kt::b('buoi')->where('lop_id', $id)->where('trang_thai', 'mo')->exists()) {
                    return $ve('', 'Lớp đang có buổi kiểm tra chưa đóng.');
                }
                foreach (Kt::b('ghi_danh')->where('lop_id', $id)->where('trang_thai', 'hoc')->get() as $g) {
                    $this->giuB1($g);
                    Kt::b('ghi_danh')->where('id', $g->id)->update(['trang_thai' => 'nghi', 'ra_luc' => Db::luc()]);
                }
                Kt::b('lop')->where('id', $id)->update(['trang_thai' => 'xong', 'xong_luc' => Db::luc()]);
                Kt::ghi($this->toi($r)->name, 'ket-thuc-lop', $lop->ten);

                return $ve('Đã kết thúc lớp. Kết quả cũ vẫn giữ.');
            case 'mo_lai':
                Kt::b('lop')->where('id', $id)->update(['trang_thai' => 'dang', 'xong_luc' => null]);

                return $ve('Đã mở lại lớp. Thêm lại học viên nếu cần.');
        }
        abort(400);
    }

    /** Hết lớp B1.2 hoặc lớp ôn: giữ khu ôn thêm tối đa 3 tháng để chờ thi telc */
    private function giuB1(object $g): void
    {
        $khu = ['B1.2' => 'b1', 'ON-B1' => 'b1', 'ON-B2' => 'b2'][$g->hoc_phan] ?? null;
        if ($khu) {
            Quyen::cap((int) $g->user_id, $khu, Db::bayGio()->addMonths(3)->format('Y-m-d'), 'cho_thi');
        }
    }

    /* ===== Học viên ===== */

    public function hocVien(Request $r)
    {
        $tim = TaiKhoan::gonTen(is_string($r->query('tim')) ? $r->query('tim') : '');
        $loc = $r->query('loc') === 'chua-lop' ? 'chua-lop' : '';
        $q = ($loc ? $this->chuaLop() : Db::b('users')->where('role', 'student'))->leftJoin('kt_ma', 'kt_ma.user_id', '=', 'b1_users.id');
        if ($tim !== '') {
            $q->where(fn ($w) => $w->where('name', 'like', '%' . addcslashes($tim, '%_\\') . '%')->orWhere('kt_ma.ma', 'like', addcslashes($tim, '%_\\') . '%'));
        }
        $ds = $q->orderByDesc('b1_users.id')->paginate(50, ['b1_users.id', 'name', 'class_name', 'active', 'kt_ma.ma'])->withQueryString();
        $lop = Kt::b('ghi_danh')->join('kt_lop', 'kt_lop.id', '=', 'kt_ghi_danh.lop_id')->whereIn('user_id', $ds->pluck('id'))->whereIn('kt_ghi_danh.trang_thai', ['hoc', 'bao_luu'])->get(['user_id', 'kt_lop.ten', 'kt_ghi_danh.trang_thai'])->groupBy('user_id');

        return view('phong-hoc.quan-tri.hoc-vien', ['ds' => $ds, 'lop' => $lop, 'tim' => $tim, 'loc' => $loc]);
    }

    private function hv(int $id): object
    {
        return Db::b('users')->where('id', $id)->where('role', 'student')->first() ?: abort(404);
    }

    public function motHocVien(int $id)
    {
        $u = $this->hv($id);
        $gd = Kt::b('ghi_danh')->join('kt_lop', 'kt_lop.id', '=', 'kt_ghi_danh.lop_id')->where('user_id', $id)->orderByDesc('kt_ghi_danh.id')->get(['kt_ghi_danh.*', 'kt_lop.ten as lop_ten']);

        return view('phong-hoc.quan-tri.mot-hoc-vien', ['u' => $u, 'ma' => HocVien::ma($id), 'q' => Quyen::cua($id), 'gd' => $gd, 'quyen' => Kt::b('quyen')->where('user_id', $id)->get(), 'pin' => session('kt_pin'),
            'lop' => Kt::b('lop')->where('trang_thai', 'dang')->orderBy('ten')->get(), 'lam' => $gd->mapWithKeys(fn ($g) => [$g->id => Buoi::daLam($g->id)])->all()]);
    }

    public function suaHocVien(Request $r, int $id)
    {
        $u = $this->hv($id);
        $ve = fn ($ok = '', $loi = '') => redirect()->route('admin.kt.mot-hoc-vien', $id)->with(array_filter(['kt_ok' => $ok, 'kt_loi' => $loi]));
        $g = Kt::b('ghi_danh')->where('user_id', $id)->where('id', (int) $r->input('gd'))->first();
        $lop = Kt::b('lop')->where('id', (int) $r->input('lop'))->where('trang_thai', 'dang')->first();
        $viec = $r->input('viec');
        $ma = HocVien::ma($id);
        if (in_array($viec, ['bao_luu', 'hoc_tiep', 'roi_lop', 'bo_bai'], true)) {
            abort_unless($g && in_array($g->trang_thai, ['hoc', 'bao_luu'], true), 404);
        }
        switch ($viec) {
            case 'vao_lop':
                if (!$lop) {
                    return $ve('', 'Chọn lớp.');
                }
                HocVien::vaoLop($id, $lop);
                Kt::ghi($this->toi($r)->name, 'vao-lop', "$ma → $lop->ten");

                return $ve("Đã vào lớp $lop->ten.");
            case 'bao_luu':
                Kt::b('ghi_danh')->where('id', $g->id)->update(['trang_thai' => 'bao_luu', 'ra_luc' => Db::luc()]);
                Kt::ghi($this->toi($r)->name, 'bao-luu', $ma);

                return $ve('Đã bảo lưu. Kết quả cũ vẫn giữ.');
            case 'hoc_tiep':
                Kt::b('ghi_danh')->where('id', $g->id)->update(['trang_thai' => 'hoc', 'ra_luc' => null]);

                return $ve('Đã cho học tiếp.');
            case 'roi_lop':
                Kt::b('ghi_danh')->where('id', $g->id)->update(['trang_thai' => 'nghi', 'ra_luc' => Db::luc()]);
                Kt::ghi($this->toi($r)->name, 'roi-lop', $ma);

                return $ve('Đã cho ra khỏi lớp. Kết quả cũ vẫn giữ.');
            case 'bo_bai':
                $bo = is_array($r->input('bo')) ? array_values(array_intersect(['1', '2', '3'], $r->input('bo'))) : [];
                Kt::b('ghi_danh')->where('id', $g->id)->update(['bo_bai' => implode(',', $bo)]);
                Kt::ghi($this->toi($r)->name, 'bo-bai', "$ma: " . (implode(',', $bo) ?: 'tính đủ ba bài'));

                return $ve('Đã lưu các bài không tính.');
            case 'quyen':
                $khu = $r->input('khu');
                $den = Kt::docNgay($r->input('den_ngay'));
                if (!in_array($khu, ['b1', 'b2'], true) || !$den) {
                    return $ve('', 'Chọn khu ôn và ngày hết hạn.');
                }
                Quyen::cap($id, $khu, $den, 'cap');
                Kt::ghi($this->toi($r)->name, 'cap-quyen', "$ma: $khu đến $den");

                return $ve('Đã cấp quyền ôn.');
            case 'bo_quyen':
                Kt::b('quyen')->where('user_id', $id)->where('khu', (string) $r->input('khu'))->delete();
                Kt::ghi($this->toi($r)->name, 'bo-quyen', "$ma: " . $r->input('khu'));

                return $ve('Đã bỏ quyền ôn.');
            case 'pin':
                $pin = TaiKhoan::pinMoi();
                Db::b('users')->where('id', $id)->update(['pin' => TaiKhoan::maHoa($pin)]);
                TaiKhoan::xoaSai($u->name);
                TaiKhoan::xoaSai($ma);
                Kt::ghi($this->toi($r)->name, 'cap-pin', $ma);

                return $ve()->with('kt_pin', $pin);
        }
        abort(400);
    }

    /* ===== Duyệt lên lớp ===== */

    public function duyet()
    {
        $o = [];
        foreach (Kt::b('ghi_danh')->where('tk_trang_thai', 'gui')->distinct()->pluck('lop_id') as $id) {
            $lop = Kt::b('lop')->where('id', $id)->first();
            $o[] = ['lop' => $lop, 'hv' => HocVien::cuaLop($id)->where('tk_trang_thai', 'gui')->map(fn ($g) => ['g' => $g, 'tk' => TongKet::tinh($g)]),
                'len' => Kt::b('lop')->where('trang_thai', 'dang')->where('hoc_phan', HocPhan::sau($lop->hoc_phan))->orderByDesc('id')->get(), 'lai' => Kt::b('lop')->where('trang_thai', 'dang')->where('hoc_phan', $lop->hoc_phan)->where('id', '!=', $id)->orderByDesc('id')->get()];
        }

        return view('phong-hoc.quan-tri.duyet', ['ds' => $o]);
    }

    public function xuLyDuyet(Request $r)
    {
        $ten = $this->toi($r)->name;
        $ve = fn ($ok, $loi = '') => redirect()->route('admin.kt.duyet')->with(array_filter(['kt_ok' => $ok, 'kt_loi' => $loi]));
        if ($r->input('viec') === 'tra') { // trả một phiếu lại cho giáo viên
            $n = Kt::b('ghi_danh')->where('id', (int) $r->input('gd'))->where('tk_trang_thai', 'gui')->update(['tk_trang_thai' => 'nhap']);
            $n && Kt::ghi($ten, 'tra-phieu', 'Ghi danh ' . (int) $r->input('gd'));

            return $ve($n ? 'Đã trả phiếu lại cho giáo viên.' : '');
        }
        $lop = Kt::b('lop')->where('id', (int) $r->input('lop'))->first();
        abort_unless($lop, 404);
        $dich = fn ($k, $hp) => $hp ? Kt::b('lop')->where('id', (int) $r->input($k))->where('trang_thai', 'dang')->where('hoc_phan', $hp)->first() : null;
        $len = $dich('len', HocPhan::sau($lop->hoc_phan));
        $lai = $dich('lai', $lop->hoc_phan);
        $n = LaravelDb::transaction(function () use ($lop, $len, $lai, $ten) {
            $n = 0;
            foreach (HocVien::cuaLop($lop->id)->where('tk_trang_thai', 'gui') as $g) {
                $tk = TongKet::tinh($g);
                $moi = ['tk_trang_thai' => 'duyet', 'tk_duyet' => $ten, 'tk_luc' => Db::luc(), 'tk_so' => json_encode(['t' => $tk['t'], 'tb' => $tk['tb'], 'v' => $tk['v'], 'n' => $tk['n']])];
                if ($g->ket_luan !== 'thi_lai') {
                    $moi += ['trang_thai' => 'xong', 'ra_luc' => Db::luc()];
                    $g->ket_luan === 'hoc_lai' || $this->giuB1($g);
                }
                Kt::b('ghi_danh')->where('id', $g->id)->update($moi);
                $den = ['len' => $len, 'len_kem' => $len, 'hoc_lai' => $lai][$g->ket_luan] ?? null;
                if ($den) {
                    HocVien::vaoLop((int) $g->user_id, $den);
                }
                $n++;
            }
            $n && Kt::ghi($ten, 'duyet', "$lop->ten: $n học viên");

            return $n;
        });

        return $ve("Đã duyệt $n học viên của $lop->ten.");
    }

    /* ===== Cài đặt ===== */

    public function caiDat()
    {
        $de = [];
        foreach (HocPhan::DS as $hp) {
            $n = 0;
            $thieu = 0;
            foreach (array_keys(HocPhan::BAI) as $b) {
                foreach (array_keys(De::DUOI) as $l) {
                    if (De::co($hp, $b, $l)) {
                        $n += $l === 'du' ? 0 : 1; // đề dự phòng không tính vào 8 đề của học phần
                        $thieu += is_file(De::thuMuc('am-thanh/' . De::maDe($hp, $b, $l) . '.m4a')) ? 0 : 1;
                    }
                }
            }
            $de[$hp] = [$n, $thieu];
        }
        $bang = CaiDat::coBang() && Kt::coBang();

        return view('phong-hoc.quan-tri.cai-dat', ['bang' => $bang, 'goc' => CaiDat::coBang(), 'de' => $de, 'gv' => $bang ? $this->giaoVien()->count() : 0, 'ai' => AiCham::bat(), 'mo' => $bang && Kt::daMo(), 'gioiHan' => Kt::gioiHan(),
            'chuaXep' => $bang ? Db::b('users')->where('role', 'student')->whereNotIn('id', Kt::b('ghi_danh')->select('user_id'))->count() : 0, 'nhatKy' => $bang ? Kt::b('nhat_ky')->orderByDesc('id')->limit(30)->get() : collect()]);
    }

    public function luuCaiDat(Request $r)
    {
        $ve = fn ($ok, $loi = '') => redirect()->route('admin.kt.cai-dat')->with(array_filter(['kt_ok' => $ok, 'kt_loi' => $loi]));
        if ($r->input('viec') === 'bang') {
            if (!CaiDat::coBang()) {
                return $ve('', 'Tạo bảng ở mục Cài đặt phòng thi trước.');
            }
            try { // chỉ chạy đúng file của khu này, không đụng migration khác của web
                Artisan::call('migrate', ['--path' => ['database/migrations/2026_12_24_000001_create_kiem_tra_tables.php'], '--force' => true]);
            } catch (\Throwable $e) {
                report($e);

                return $ve('', 'Chưa tạo được bảng. Kiểm tra kết nối cơ sở dữ liệu.');
            }

            return $ve('Đã tạo bảng dữ liệu.');
        }
        abort_unless(Kt::coBang(), 409);
        $ten = $this->toi($r)->name;
        switch ($r->input('viec')) {
            case 'mo':
                CaiDat::ghi('kt_mo', '1');
                Kt::ghi($ten, 'mo-khu', 'Mở cho học viên');

                return $ve('Đã mở cho học viên.');
            case 'an':
                CaiDat::ghi('kt_mo', '0');
                CaiDat::ghi('kt_gioi_han', '0');
                Kt::ghi($ten, 'an-khu', 'Ẩn với học viên');

                return $ve('Đã ẩn. Chỉ giáo viên và lớp chạy thử vào được.');
            case 'bat_gioi_han':
                if (!Kt::daMo()) {
                    return $ve('', 'Mở khu này cho học viên trước, rồi mới bật giới hạn.');
                }
                $n = Quyen::xepTam();
                CaiDat::ghi('kt_gioi_han', '1');
                Kt::ghi($ten, 'bat-gioi-han', "Giữ quyền tạm cho $n người");

                return $ve("Đã bật. $n học viên chưa có lớp được giữ tạm khu ôn đang dùng.");
            case 'tat_gioi_han':
                CaiDat::ghi('kt_gioi_han', '0');
                Kt::ghi($ten, 'tat-gioi-han', '');

                return $ve('Đã tắt. Mọi tài khoản lại vào được cả hai khu ôn.');
        }
        abort(400);
    }
}
