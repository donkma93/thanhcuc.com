<?php

namespace App\Http\Controllers\ThiThuB1;

use App\Http\Controllers\Controller;
use App\ThiThuB1\AiCham;
use App\ThiThuB1\AiLoi;
use App\ThiThuB1\Cham;
use App\ThiThuB1\Db;
use App\ThiThuB1\Kho;
use App\ThiThuB1\LichHoc;
use App\ThiThuB1\TaiKhoan;
use App\ThiThuB1\ThongKe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Trang của học viên: phòng học, Luyện Viết, sổ từ, tài khoản. */
class HocVienController extends Controller
{
    public function phong(Request $r)
    {
        $u = $r->attributes->get('b1');
        $gv = $u->role === 'teacher';
        $lan = Db::b('attempts')->where('user_id', $u->id)->orderByDesc('id')->limit(20)->get();

        return view('thi-thu-b1.phong.trang-chinh', [
            'gv' => $gv,
            'de' => Kho::danhSach($gv),
            'an' => Kho::an(),
            'dangLam' => $lan->where('status', 'doing')->pluck('id', 'exam_id')->all(),
            'xong' => $lan->whereNotNull('score')->each(fn ($a) => $a->s = json_decode($a->score, true))->values(),
            'lai' => ThongKe::deDaDung($u->id),
            'loaiOn' => $loaiOn = in_array($r->query('on'), ['sai', 'dung'], true) ? $r->query('on') : 'tat',
            'on' => $on = ThongKe::nhomOn($u->id, 'tat'),
            'onHien' => $loaiOn === 'tat' ? $on : ThongKe::nhomOn($u->id, $loaiOn),
            'tot' => ThongKe::luyenTotNhat($u->id),
            'lich' => LichHoc::tinh($u->id, $u->exam_date),
            'soViet' => count(Kho::viet()),
        ] + self::tienBo($u->id));
    }

    /** Số liệu cho bảng tiến bộ (dùng chung với trang giáo viên). */
    public static function tienBo(int $userId): array
    {
        $hist = ThongKe::lichSu($userId);
        $phan = ThongKe::tungPhan($userId);

        return ['hist' => $hist, 'phan' => $phan, 'sanSang' => ThongKe::sanSang($hist, $phan), 'yeu' => ThongKe::yeuNhat($phan)];
    }

    public function ngayThi(Request $r)
    {
        $d = (string) $r->input('exam_date');
        if ($d === '' || (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]))) {
            Db::b('users')->where('id', $r->attributes->get('b1')->id)->update(['exam_date' => $d ?: null]);
        }

        return redirect()->route('thi-thu-b1.phong');
    }

    /* ===== Luyện Viết ===== */

    private function conLuot(object $u): ?int
    {
        return $u->role === 'teacher' ? null : max(0, \App\ThiThuB1\CaiDat::vietMoiNgay() - AiCham::vietHomNay($u->id));
    }

    public function luyenViet(Request $r)
    {
        $u = $r->attributes->get('b1');
        $de = Kho::viet();
        $cd = is_string($r->query('cd')) ? $r->query('cd') : null;

        return view('thi-thu-b1.phong.luyen-viet', [
            'tong' => count($de),
            'de' => $cd ? array_filter($de, fn ($t) => $t['topic'] === $cd) : $de,
            'chuDe' => array_values(array_unique(array_column($de, 'topic'))),
            'cd' => $cd,
            'tot' => Db::b('writing_practice')->where('user_id', $u->id)->groupBy('task_id')->selectRaw('task_id, MAX(points) AS best')->pluck('best', 'task_id')->all(),
            'con' => $this->conLuot($u),
        ]);
    }

    public function vietMotDe(Request $r, string $id)
    {
        $u = $r->attributes->get('b1');
        $t = Kho::deViet($id) ?? abort(404);

        return view('thi-thu-b1.phong.viet', [
            't' => $t,
            'con' => $this->conLuot($u),
            'truoc' => Db::b('writing_practice')->where('user_id', $u->id)->where('task_id', $id)->orderByDesc('id')->limit(10)->get(),
        ]);
    }

    /** Nộp bài Luyện Viết (gọi từ trang bằng JSON), AI chấm ngay. */
    public function nopViet(Request $r, string $id)
    {
        $u = $r->attributes->get('b1');
        $t = Kho::deViet($id) ?? abort(404);
        $bai = LamBaiController::baiViet(LamBaiController::json($r)['writing'] ?? '');
        if (trim($bai) === '') {
            return response()->json(['error' => 'Bạn chưa viết gì.']);
        }
        $luu = fn (array $x) => Db::b('writing_practice')->insert($x + ['user_id' => $u->id, 'task_id' => $id, 'text' => $bai, 'created_at' => Db::luc()]);
        if (!AiCham::bat()) {
            $luu(['error' => 'AI chưa bật']);

            return response()->json(['noAi' => true]);
        }
        // Mỗi người một bài một lúc, để không vượt số lượt trong ngày
        $khoa = Cache::lock('b1-viet-' . $u->id, 300);
        if (!$khoa->get()) {
            return response()->json(['error' => 'AI đang chấm bài bạn vừa nộp. Chờ xong rồi nộp tiếp.']);
        }
        try {
            // Lượt lỗi không tính vào số bài, nhưng cũng có giới hạn để không gọi AI mãi
            $goi = Db::b('writing_practice')->where('user_id', $u->id)->where('created_at', '>=', Db::bayGio()->format('Y-m-d 00:00:00'))->count();
            if ($u->role !== 'teacher' && $goi >= \App\ThiThuB1\CaiDat::vietMoiNgay() * 3) {
                return response()->json(['error' => 'Hôm nay bạn đã gửi quá nhiều lần. Ngày mai nộp tiếp nhé.']);
            }
            if ($this->conLuot($u) === 0) {
                $n = \App\ThiThuB1\CaiDat::vietMoiNgay();

                return response()->json(['error' => "Hôm nay bạn đã được AI chấm đủ $n bài Luyện Viết. Ngày mai nộp tiếp nhé."]);
            }
            $g = AiCham::bai(Kho::phanViet($t), $bai);
            $diem = Cham::viet($g);
            $luu(['grade' => Db::json($g), 'points' => $diem]);

            return response()->json(['diem' => $diem, 'html' => view('thi-thu-b1.phong.manh.kq-viet', ['g' => $g, 'diem' => $diem, 'y' => $t['points'], 'bai' => $bai])->render()]);
        } catch (AiLoi $e) {
            $luu(['error' => $e->getMessage()]);

            return response()->json(['error' => $e->getMessage()]);
        } finally {
            $khoa->release();
        }
    }

    /* ===== Sổ từ ===== */

    public function soTu(Request $r)
    {
        return view('thi-thu-b1.phong.so-tu', ['tu' => Db::b('vocab')->where('user_id', $r->attributes->get('b1')->id)->orderByDesc('id')->get()]);
    }

    public function luuTu(Request $r)
    {
        $u = $r->attributes->get('b1');
        $s = fn ($k) => is_string($r->input($k)) ? $r->input($k) : '';
        $tu = trim(preg_replace('/\s+/u', ' ', $s('word')) ?? '');
        $tu = mb_substr(preg_replace('/^[„“"\'(,.;:]+|[„“"\'),.;:!?]+$/u', '', $tu), 0, 120);
        if ($tu === '') {
            return response()->json(['error' => 'Chưa chọn từ.']);
        }
        if (Db::b('vocab')->where('user_id', $u->id)->count() >= 3000) {
            return response()->json(['error' => 'Sổ từ đã đầy (3000 từ). Xoá bớt từ đã thuộc rồi lưu tiếp.']);
        }
        $cau = mb_substr($s('context'), 0, 300);
        $nghia = mb_substr(trim($s('meaning')), 0, 300); // nghĩa vừa tra bằng AI, nếu có
        $khoa = ['user_id' => $u->id, 'word_key' => sha1($tu)];
        $moi = Db::b('vocab')->insertOrIgnore($khoa + ['word' => $tu, 'context' => $cau, 'exam_id' => mb_substr($s('exam'), 0, 20), 'part_id' => mb_substr($s('part'), 0, 8), 'created_at' => Db::luc()]
            + ($nghia !== '' ? ['meaning' => $nghia] : []));
        if (!$moi && $cau !== '') {
            Db::b('vocab')->where($khoa)->update(['context' => $cau]);
        }
        if (!$moi && $nghia !== '') {
            Db::b('vocab')->where($khoa)->where(fn ($q) => $q->whereNull('meaning')->orWhere('meaning', ''))->update(['meaning' => $nghia]);
        }

        return response()->json(['ok' => true]);
    }

    /** Tra nghĩa Đức–Việt chữ vừa bôi đen (chỉ ở chế độ luyện, ôn và xem lại, không có trong lúc thi) */
    public function traTu(Request $r)
    {
        $s = fn ($k) => is_string($r->input($k)) ? $r->input($k) : '';
        $tu = trim(preg_replace('/\s+/u', ' ', $s('word')) ?? '');
        $tu = mb_substr(preg_replace('/^[„“"\'(,.;:]+|[„“"\'),.;:!?]+$/u', '', $tu), 0, 200);
        if ($tu === '') {
            return response()->json(['error' => 'Chưa chọn từ.']);
        }
        try {
            return response()->json(['ok' => true] + AiCham::traTu($tu, mb_substr(trim($s('context')), 0, 300), $r->attributes->get('b1')->id));
        } catch (\App\ThiThuB1\AiLoi $e) {
            return response()->json(['error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Chưa tra được, thử lại.']);
        }
    }

    public function suaTu(Request $r, int $id)
    {
        $q = Db::b('vocab')->where('id', $id)->where('user_id', $r->attributes->get('b1')->id);
        $r->input('viec') === 'xoa' ? $q->delete() : $q->update(['meaning' => mb_substr((string) $r->input('meaning'), 0, 300)]);

        return redirect()->to(route('thi-thu-b1.so-tu') . ($r->input('viec') === 'xoa' ? '' : "#t$id"));
    }

    /* ===== Tài khoản ===== */

    public function taiKhoan()
    {
        return view('thi-thu-b1.phong.tai-khoan');
    }

    public function doiPin(Request $r)
    {
        $u = $r->attributes->get('b1');
        $ve = fn ($k, $s) => redirect()->route('thi-thu-b1.tai-khoan')->with("b1_$k", $s);
        $min = $u->role === 'teacher' ? 6 : 4;
        $pin = (string) $r->input('pin');
        $khoa = [TaiKhoan::khoaSai($u->name)];
        if (TaiKhoan::phaiCho($khoa)) {
            return $ve('loi', 'Nhập sai quá nhiều lần. Thử lại sau ít phút.');
        }
        if (!password_verify((string) $r->input('current'), $u->pin)) {
            TaiKhoan::ghiSai($khoa);

            return $ve('loi', 'Mã PIN hiện tại chưa đúng.');
        }
        if (!preg_match("/^\d{{$min},8}$/", $pin)) {
            return $ve('loi', "Mã PIN mới gồm $min–8 chữ số.");
        }
        if ($pin !== $r->input('pin2')) {
            return $ve('loi', 'Hai lần nhập mã PIN mới không giống nhau.');
        }
        if (preg_match('/^(\d)\1+$/', $pin) || str_contains('0123456789', $pin) || str_contains('9876543210', $pin)) {
            return $ve('loi', 'Mã PIN quá dễ đoán (toàn số giống nhau hoặc dãy liên tiếp). Chọn mã khác.');
        }
        $u->pin = TaiKhoan::maHoa($pin);
        Db::b('users')->where('id', $u->id)->update(['pin' => $u->pin]);
        TaiKhoan::vao($u, $r); // giữ đăng nhập ở máy này, máy khác phải vào lại

        return $ve('ok', 'Đã đổi mã PIN. Lần đăng nhập sau dùng mã mới.');
    }

    /* ===== Báo lỗi đề ===== */

    public function baoLoi(Request $r)
    {
        $u = $r->attributes->get('b1');
        $msg = mb_substr(trim((string) $r->input('message')), 0, 1000);
        $exam = (string) $r->input('exam');
        $part = (string) $r->input('part');
        if ($msg === '') {
            return response()->json(['error' => 'Viết ngắn gọn lỗi bạn thấy.']);
        }
        if (!isset(Kho::deCho($u->role, $exam)['parts'][$part])) {
            return response()->json(['error' => 'Không có phần này.']);
        }
        if (Db::b('reports')->where('user_id', $u->id)->where('created_at', '>=', Db::bayGio()->format('Y-m-d 00:00:00'))->count() >= 20) {
            return response()->json(['error' => 'Hôm nay bạn đã gửi 20 báo lỗi. Ngày mai gửi tiếp nhé.']);
        }
        Db::b('reports')->insert(['user_id' => $u->id, 'exam_id' => $exam, 'part_id' => $part, 'item_n' => $r->filled('n') ? max(0, min(999, (int) $r->input('n'))) : null,
            'message' => $msg, 'status' => 'open', 'created_at' => Db::luc()]);

        return response()->json(['ok' => 'Đã gửi. Cảm ơn bạn, giáo viên sẽ kiểm tra.']);
    }
}
