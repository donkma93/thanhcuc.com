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
use App\KiemTra\TongKet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Trang của học viên: lộ trình, làm bài tại lớp, kết quả. */
class HocVienController extends Controller
{
    private const MAY = 'kt_may';

    private function toi(Request $r): object
    {
        return $r->attributes->get('b1');
    }

    /** Bài của chính mình, không thì 404 */
    private function bai(Request $r, int $id): object
    {
        $l = Kt::b('bai_lam')->where('id', $id)->where('user_id', $this->toi($r)->id)->first();
        abort_unless($l, 404);

        return $l;
    }

    /** Mỗi bài chỉ làm trên một máy: so dấu của máy trong cookie */
    private function dungMay(Request $r, object $l): bool
    {
        return is_string($r->cookie(self::MAY)) && $l->may !== null && hash_equals($l->may, $r->cookie(self::MAY));
    }

    public function trang(Request $r)
    {
        $u = $this->toi($r);
        Buoi::nopHetGio();
        $lt = $cu = [];
        foreach (Kt::b('ghi_danh')->join('kt_lop', 'kt_lop.id', '=', 'kt_ghi_danh.lop_id')->where('kt_ghi_danh.user_id', $u->id)->orderByDesc('kt_ghi_danh.id')
            ->get(['kt_ghi_danh.*', 'kt_lop.ten as lop_ten', 'kt_lop.lich', 'kt_lop.bat_dau', 'kt_lop.trang_thai as lop_tt']) as $g) {
            if (!HocPhan::coBai($g->hoc_phan)) {
                continue;
            }
            $dl = Buoi::daLam($g->id);
            $x = ['g' => $g, 'lam' => $dl, 'tk' => TongKet::tinh($g, $dl)];
            if ($g->trang_thai === 'hoc' && $g->lop_tt === 'dang') {
                $lt[] = $x;
            } elseif ($dl) {
                $cu[] = $x;
            }
        }
        $cham = Kt::b('bai_lam')->where('user_id', $u->id)->where('trang_thai', 'nop')->where('cho_gv', false)->pluck('id')->all();

        return view('phong-hoc.trang', ['lt' => $lt, 'cu' => $cu, 'dangHoc' => HocVien::dangHoc((int) $u->id), 'mo' => Buoi::dangMo((int) $u->id), 'q' => Quyen::cua((int) $u->id), 'ma' => HocVien::ma((int) $u->id), 'cham' => $cham]);
    }

    public function vaoPhong(Request $r)
    {
        $may = $r->cookie(self::MAY);
        if (!is_string($may) || !preg_match('/^[a-f0-9]{40}$/', $may)) {
            $may = bin2hex(random_bytes(20));
            cookie()->queue(cookie(self::MAY, $may, 60 * 24 * 365, '/', null, $r->isSecure(), true, false, 'lax'));
        }
        // Đếm lần nhập sai theo từng học viên: cả lớp dùng chung một mạng nên không đếm theo địa chỉ mạng
        $khoa = 'kt-phong:' . $this->toi($r)->id;
        if (RateLimiter::tooManyAttempts($khoa, 10)) {
            return redirect()->route('kt.trang')->with('kt_loi', 'Nhập sai mã quá nhiều lần. Chờ một phút rồi thử lại.');
        }
        $kq = Buoi::vao((int) $this->toi($r)->id, preg_replace('/\D/', '', (string) $r->input('ma')), $may);
        if (!is_int($kq)) {
            RateLimiter::hit($khoa, 60);
        }

        return is_int($kq) ? redirect()->route('kt.lam', $kq) : redirect()->route('kt.trang')->with('kt_loi', $kq);
    }

    public function lam(Request $r, int $id)
    {
        Buoi::nopHetGio();
        $l = $this->bai($r, $id);
        if (in_array($l->trang_thai, ['nop', 'xong'], true)) {
            return redirect()->route('kt.trang');
        }
        if (!$this->dungMay($r, $l)) {
            return redirect()->route('kt.trang')->with('kt_loi', 'Bài này đang làm trên máy khác. Báo giáo viên bấm "Cho đổi máy", rồi nhập lại mã phòng.');
        }
        $de = De::lay($l->de);
        $b = Kt::b('buoi')->where('id', $l->buoi_id)->first();
        // Người phải làm đề khác với cả lớp thì tự nghe bằng tai nghe
        $chung = $b->nghe_chung && $l->de === De::maDe($de['hoc_phan'], (int) $b->bai, $b->loai);

        return view('phong-hoc.lam', ['l' => $l, 'de' => $de, 'chung' => $chung, 'dl' => $l->trang_thai !== 'lam' ? null : [
            'id' => $l->id, 'de' => De::congKhai($de), 'tl' => (object) (json_decode($l->tra_loi, true) ?: []), 'viet' => $l->viet, 'con' => Buoi::conGiay($l), 'nghe' => (int) $l->nghe_giay, 'roi' => (int) $l->roi_man,
            'chung' => $chung, 'ten' => $this->toi($r)->name, 'luu' => route('kt.luu', $l->id, false), 'nop' => route('kt.nop', $l->id, false), 'amThanh' => route('kt.am-thanh', $l->id, false), 've' => route('kt.trang', [], false),
        ]]);
    }

    public function batDau(Request $r, int $id)
    {
        $l = $this->bai($r, $id);
        if ($this->dungMay($r, $l) && Kt::b('buoi')->where('id', $l->buoi_id)->where('trang_thai', 'mo')->exists()) {
            Buoi::batDau($l);
        }

        return redirect()->route('kt.lam', $id);
    }

    private function json(Request $r): array
    {
        $j = strlen($r->getContent()) < 200000 ? json_decode($r->getContent(), true) : null;

        return is_array($j) ? $j : [];
    }

    public function luu(Request $r, int $id)
    {
        $l = $this->bai($r, $id);
        if (!$this->dungMay($r, $l)) {
            return response()->json(['error' => 'Bài này đang làm trên máy khác.'], 409);
        }
        $ok = Buoi::luu($l, $this->json($r));
        if (!$ok && $l->trang_thai === 'lam') {
            Buoi::nop($id);
        }
        $m = Kt::b('bai_lam')->where('id', $id)->first();

        return response()->json(['lam' => $m->trang_thai === 'lam', 'con' => Buoi::conGiay($m)]);
    }

    public function nop(Request $r, int $id)
    {
        $l = $this->bai($r, $id);
        if (!$this->dungMay($r, $l)) {
            return response()->json(['error' => 'Bài này đang làm trên máy khác.'], 409);
        }
        Buoi::luu($l, $this->json($r));
        Buoi::nop($id);

        return response()->json(['ok' => true]);
    }

    /** AI chấm bài viết, chạy ngầm sau khi nộp. Không trả điểm: điểm chỉ hiện khi giáo viên đóng bài. */
    public function cham(Request $r, int $id)
    {
        $this->bai($r, $id);
        ignore_user_abort(true);
        @set_time_limit(300);

        return response()->json(['xong' => AiViet::cham($id)]);
    }

    public function amThanh(Request $r, int $id)
    {
        $l = $this->bai($r, $id);
        abort_unless($l->trang_thai === 'lam' && $this->dungMay($r, $l), 404);

        return self::phat($l->de);
    }

    public static function phat(string $de)
    {
        $f = De::thuMuc('am-thanh/' . basename($de) . '.m4a');
        abort_unless(is_file($f), 404);

        return response()->file($f, ['Content-Type' => 'audio/mp4', 'Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function ketQua(Request $r, int $id)
    {
        $l = $this->bai($r, $id);
        $b = Kt::b('buoi')->where('id', $l->buoi_id)->first();
        if (!in_array($l->trang_thai, ['nop', 'xong'], true) || $b->trang_thai !== 'dong') {
            return redirect()->route('kt.trang')->with('kt_loi', 'Kết quả hiện ra khi giáo viên đóng bài cho cả lớp.');
        }
        $de = De::lay($l->de);
        $q = Quyen::cua((int) $this->toi($r)->id);

        return view('phong-hoc.ket-qua', ['l' => $l, 'de' => $de, 'd' => json_decode($l->diem, true), 'tl' => json_decode($l->tra_loi, true) ?: [], 'cau' => De::cau($de), 'cv' => $l->cham_viet ? json_decode($l->cham_viet, true) : null, 'q' => $q]);
    }

    public function xinXemLai(Request $r, int $id)
    {
        $l = $this->bai($r, $id);
        abort_unless($l->trang_thai === 'xong' && Kt::b('buoi')->where('id', $l->buoi_id)->where('trang_thai', 'dong')->exists(), 404);
        $ld = mb_substr(trim((string) $r->input('ly_do')), 0, 300);
        Kt::b('bai_lam')->where('id', $id)->update(['cho_gv' => true, 'ly_do' => json_encode(['Học viên xin xem lại' . ($ld !== '' ? ': ' . $ld : '')], JSON_UNESCAPED_UNICODE)]);

        return redirect()->route('kt.ket-qua', $id)->with('kt_ok', 'Đã gửi giáo viên. Điểm có thể đổi sau khi giáo viên xem.');
    }
}
