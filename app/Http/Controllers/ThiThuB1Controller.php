<?php

namespace App\Http\Controllers;

use App\ThiThuB1\AiCham;
use App\ThiThuB1\Db;
use App\ThiThuB1\Kho;
use App\ThiThuB1\TaiKhoan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/** Cửa vào mô-đun: trang giới thiệu, đăng nhập phòng thi, cài đặt. */
class ThiThuB1Controller extends Controller
{
    /** Tình trạng cài đặt. Lỗi CSDL thì coi như chưa cài, trang giới thiệu vẫn mở được. */
    private function tinhTrang(): array
    {
        try {
            $bang = Schema::hasTable('b1_users') && Schema::hasTable('b1_login_fail');
            $gv = $bang ? TaiKhoan::soGiaoVien() : 0;
        } catch (\Throwable $e) {
            report($e);
            $bang = false;
            $gv = 0;
        }
        $de = Kho::danhSach(true);
        $thieuNghe = [];
        foreach ($de as $e) {
            foreach ($e['parts'] as $p) {
                if (!empty($p['audio']) && !is_file(Kho::thuMuc('audio') . '/' . rawurldecode(preg_replace('#^/?audio/#', '', $p['audio'])))) {
                    $thieuNghe[Kho::ma($e)] = true;
                }
            }
        }

        return ['bang' => $bang, 'gv' => $gv, 'de' => count($de), 'viet' => count(Kho::viet()), 'thieuNghe' => array_keys($thieuNghe), 'ai' => AiCham::bat(),
            'xong' => $bang && $gv > 0 && count($de) > 0];
    }

    public function index()
    {
        return view('thi-thu-b1.index', ['muc' => config('thi_thu_b1.muc'), 'daMo' => $this->tinhTrang()['xong']]);
    }

    private function den(?string $muc, object $u): string
    {
        $m = config('thi_thu_b1.muc')[$muc] ?? null;
        if ($m) {
            return route('thi-thu-b1.' . $m['den']) . (isset($m['neo']) ? '#' . $m['neo'] : '');
        }

        return route($u->role === 'teacher' ? 'thi-thu-b1.gv.index' : 'thi-thu-b1.phong');
    }

    /** Bấm một đầu mục trên menu: đã đăng nhập thì tới thẳng trang, chưa thì qua trang đăng nhập. */
    public function vao(Request $r, string $muc)
    {
        abort_unless($muc === 'giao-vien' || isset(config('thi_thu_b1.muc')[$muc]), 404);
        if (!$this->tinhTrang()['xong']) {
            return redirect()->to(route('thi-thu-b1.index') . '#' . $muc);
        }
        $u = TaiKhoan::hienTai($r);

        return $u ? redirect()->to($this->den($muc, $u)) : redirect()->route('thi-thu-b1.dang-nhap', ['ve' => $muc]);
    }

    public function dangNhap(Request $r)
    {
        if (!$this->tinhTrang()['xong']) {
            return redirect()->route('thi-thu-b1.index');
        }
        $ve = is_string($r->query('ve')) ? $r->query('ve') : null;
        if ($u = TaiKhoan::hienTai($r)) {
            return redirect()->to($this->den($ve, $u));
        }

        return view('thi-thu-b1.phong.dang-nhap', ['ve' => $ve]);
    }

    public function xuLyDangNhap(Request $r)
    {
        $ve = is_string($r->input('ve')) ? $r->input('ve') : null;
        $ten = TaiKhoan::gonTen(is_string($r->input('name')) ? $r->input('name') : '');
        $pin = is_string($r->input('pin')) ? $r->input('pin') : '';
        $loi = fn ($s) => redirect()->route('thi-thu-b1.dang-nhap', array_filter(['ve' => $ve]))->withInput(['name' => $ten])->with('b1_loi', $s);
        if ($ten === '' || $pin === '') {
            return $loi('Nhập tên và mã PIN.');
        }
        $khoa = [TaiKhoan::khoaSai($ten), 'ip:' . $r->ip()];
        $cho = fn ($p) => "Nhập sai quá nhiều lần. Thử lại sau $p phút, hoặc nhờ giáo viên đặt lại mã PIN.";
        if ($p = TaiKhoan::phaiCho($khoa)) {
            return $loi($cho($p));
        }
        $u = Db::b('users')->where('name_key', TaiKhoan::khoaTen($ten))->first();
        if (!$u || !password_verify($pin, $u->pin)) {
            TaiKhoan::ghiSai($khoa);
            $p = TaiKhoan::phaiCho($khoa);

            return $loi($p ? $cho($p) : 'Tên hoặc mã PIN chưa đúng.');
        }
        if (!$u->active) {
            return $loi('Tài khoản này đã bị khoá. Liên hệ giáo viên của trung tâm.');
        }
        TaiKhoan::xoaSai($ten);
        TaiKhoan::vao($u, $r);

        return redirect()->to($this->den($ve, $u));
    }

    public function dangXuat()
    {
        TaiKhoan::ra();

        return redirect()->route('thi-thu-b1.dang-nhap');
    }

    /** Trang cài đặt cho quản trị web: tạo bảng và tài khoản giáo viên đầu tiên, không cần dòng lệnh. */
    public function caiDat()
    {
        return view('thi-thu-b1.phong.cai-dat', ['tt' => $this->tinhTrang(), 'moi' => null, 'loi' => null]);
    }

    public function xuLyCaiDat(Request $r)
    {
        $moi = $loi = null;
        if ($r->input('viec') === 'bang') {
            // Chỉ chạy file tạo bảng của mô-đun, không đụng migration khác của web
            try {
                Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_12_000001_create_thi_thu_b1_tables.php', '--force' => true]);
            } catch (\Throwable $e) {
                report($e);
                $loi = 'Chưa tạo được bảng. Kiểm tra kết nối cơ sở dữ liệu trong .env.';
            }
        } elseif ($r->input('viec') === 'gv') {
            $ten = mb_substr(TaiKhoan::gonTen($r->input('name')), 0, 80);
            if ($ten === '') {
                $loi = 'Nhập họ tên giáo viên.';
            } elseif (TaiKhoan::trungTen($ten)) {
                $loi = "Đã có tài khoản tên \"$ten\".";
            } else {
                $moi = [TaiKhoan::tao($ten, '', 'teacher')];
            }
        }

        return view('thi-thu-b1.phong.cai-dat', ['tt' => $this->tinhTrang(), 'moi' => $moi, 'loi' => $loi]);
    }
}
