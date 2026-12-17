<?php

namespace App\Http\Controllers\ThiThuB1;

use App\Http\Controllers\Controller;
use App\ThiThuB1\AiCham;
use App\ThiThuB1\Cham;
use App\ThiThuB1\Db;
use App\ThiThuB1\Hien;
use App\ThiThuB1\Kho;
use App\ThiThuB1\TaiKhoan;
use App\ThiThuB1\ThongKe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB as LaravelDb;

/** Trang giáo viên: chấm Viết, lớp, báo cáo tuần, báo lỗi đề, tài khoản. */
class GiaoVienController extends Controller
{
    public function index()
    {
        $ds = Db::b('attempts')->join('b1_users', 'b1_users.id', '=', 'b1_attempts.user_id')
            ->whereIn('b1_attempts.status', ['submitted', 'graded'])
            ->orderByRaw("CASE WHEN b1_attempts.status = 'graded' THEN 1 ELSE 0 END")->orderByDesc('b1_attempts.submitted_at')->limit(200)
            ->get(['b1_attempts.*', 'b1_users.name', 'b1_users.class_name'])
            ->each(function ($a) {
                $a->s = json_decode($a->score, true);
                $a->boiAi = $a->writing_grade && str_starts_with(json_decode($a->writing_grade, true)['grader'], 'AI');
            });

        return view('thi-thu-b1.phong.gv.cham-bai', [
            'ds' => $ds,
            'cho' => $ds->where('status', 'submitted')->count(),
            // Bài học viên nộp rồi đóng máy trước khi AI chấm: trang này gọi AI chấm nốt
            'sotAi' => AiCham::bat() ? $ds->where('status', 'submitted')->whereNull('ai_note')->pluck('id')->values() : collect(),
        ]);
    }

    private function bai(int $id): object
    {
        $a = Db::b('attempts')->where('id', $id)->first();
        abort_if(!$a || $a->status === 'doing' || !$a->score, 404);

        return $a;
    }

    public function cham(int $id)
    {
        $a = $this->bai($id);
        $e = Kho::de($a->exam_id) ?? abort(404);

        return view('thi-thu-b1.phong.gv.cham', ['a' => $a, 'e' => $e, 'w' => Kho::phanW($e, json_decode((string) $a->answers, true)) ?? abort(404), 'chu' => Db::b('users')->where('id', $a->user_id)->first(),
            'g' => $a->writing_grade ? json_decode($a->writing_grade, true) : null]);
    }

    public function luuDiem(Request $r, int $id)
    {
        $a = $this->bai($id);
        $g = [];
        foreach (['c1', 'c2', 'c3'] as $k) {
            if (!in_array($r->input($k), ['A', 'B', 'C', 'D'], true)) {
                return redirect()->to(Hien::r('gv.cham', $id))->with('b1_loi', 'Chọn mức A/B/C/D cho cả 3 tiêu chí.');
            }
            $g[$k] = $r->input($k);
        }
        $g += ['bonus' => (int) $r->boolean('b1') + (int) $r->boolean('b2'), 'comment' => mb_substr((string) $r->input('comment'), 0, 4000), 'grader' => $r->attributes->get('b1')->name];
        $cu = $a->writing_grade ? json_decode($a->writing_grade, true) : [];
        if (!empty($cu['ai'])) {
            $g['ai'] = $cu['ai']; // giữ nhận xét chi tiết của AI cho học viên xem
        }
        $s = json_decode($a->score, true);
        $s['writing'] = Cham::viet($g);
        Db::b('attempts')->where('id', $id)->update(['writing_grade' => Db::json($g), 'score' => Db::json($s), 'status' => 'graded', 'graded_at' => Db::luc()]);

        return redirect()->to(Hien::r('gv.index'));
    }

    /* ===== Lớp học ===== */

    public function lop(Request $r)
    {
        $tatCa = Db::b('users')->where('role', 'student')->orderBy('name')->get();
        $lop = $tatCa->pluck('class_name')->unique()->sort()->values()->all();
        $cur = $r->has('lop') && in_array((string) $r->query('lop'), $lop, true) ? (string) $r->query('lop') : ($lop[0] ?? '');
        $hang = [];
        foreach ($tatCa->where('class_name', $cur) as $s) {
            $hang[] = ['s' => $s, 'luyen' => Db::b('practice')->where('user_id', $s->id)->count(), 'cuoi' => ThongKe::hoatDongCuoi($s->id),
                'baiCuoi' => Db::b('attempts')->where('user_id', $s->id)->whereNotNull('score')->orderByDesc('submitted_at')->orderByDesc('id')->value('id')] + HocVienController::tienBo($s->id);
        }
        // Trung bình lớp: chỉ tính học viên đã có số liệu
        $tb = $phan = [];
        foreach (ThongKe::KY_NANG as $k => $_) {
            $v = array_filter(array_map(fn ($h) => $h['sanSang'][$k]['pct'], $hang), fn ($x) => $x !== null);
            $tb[$k] = $v ? array_sum($v) / count($v) : null;
        }
        foreach (ThongKe::PHAN as $id => $_) {
            $c = array_sum(array_map(fn ($h) => $h['phan'][$id]['correct'], $hang));
            $t = array_sum(array_map(fn ($h) => $h['phan'][$id]['total'], $hang));
            $phan[$id] = ['pct' => $t ? $c / $t * 100 : null, 'correct' => $c, 'total' => $t];
        }
        $moc = Db::bayGio()->subDays(7)->format('Y-m-d H:i:s');

        return view('thi-thu-b1.phong.gv.lop', ['lop' => $lop, 'cur' => $cur, 'hang' => $hang, 'tb' => $tb, 'yeuLop' => ThongKe::yeuNhat($phan),
            'hd7' => count(array_filter($hang, fn ($h) => $h['cuoi'] && $h['cuoi'] > $moc))]);
    }

    /* ===== Báo cáo tuần ===== */

    public function baoCaoTuan(Request $r)
    {
        $lui = max(0, min(52, (int) $r->query('tuan')));
        $den = Db::bayGio()->subDays($lui * 7);
        $tu = $den->copy()->subDays(6);
        $kh = [$tu->format('Y-m-d 00:00:00'), $den->format('Y-m-d 23:59:59')];

        $hv = Db::b('users')->where('role', 'student')->orderBy('class_name')->orderBy('name')->get(['id', 'name', 'class_name']);
        $luyen = Db::b('practice')->whereBetween('created_at', $kh)->get(['user_id', 'part_id', 'correct', 'total']);
        $thi = Db::b('attempts')->whereNotNull('score')->whereNull('retake')->whereBetween('submitted_at', $kh)->get(['user_id', 'score']);

        $lop = [];
        foreach ($hv->groupBy('class_name') as $ten => $ss) {
            $ids = $ss->pluck('id');
            $l = $luyen->whereIn('user_id', $ids);
            $t = $thi->whereIn('user_id', $ids);
            $hd = $l->pluck('user_id')->merge($t->pluck('user_id'))->unique();
            $phan = array_fill_keys(array_keys(ThongKe::PHAN), ['correct' => 0, 'total' => 0]);
            $mc = [];
            $cong = function ($pid, $c, $n) use (&$phan) {
                if (isset($phan[$pid])) {
                    $phan[$pid]['correct'] += $c;
                    $phan[$pid]['total'] += $n;
                }
            };
            foreach ($l as $x) {
                $cong($x->part_id, $x->correct, $x->total);
            }
            foreach ($t as $x) {
                $s = json_decode($x->score, true);
                $mc[] = $s['mc'];
                foreach ($s['parts'] as $pid => $v) {
                    $cong($pid, $v['correct'], $v['total']);
                }
            }
            $phan = array_map(fn ($p) => $p + ['pct' => $p['total'] >= 5 ? $p['correct'] / $p['total'] * 100 : null], $phan);
            $lop[] = ['ten' => (string) $ten, 'so' => $ss->count(), 'hd' => $hd->count(), 'luyen' => $l->count(), 'thi' => $t->count(), 'mc' => $mc ? array_sum($mc) / count($mc) : null,
                'yeu' => ThongKe::yeuNhat($phan), 'nghi' => $ss->whereNotIn('id', $hd)->values()];
        }
        $choCham = Db::b('attempts')->where('status', 'submitted')->count();
        $moLoi = Db::b('reports')->where('status', 'open')->count();

        return view('thi-thu-b1.phong.gv.bao-cao-tuan', ['lui' => $lui, 'tu' => $tu, 'den' => $den, 'lop' => $lop, 'o' => [
            'Học viên hoạt động' => array_sum(array_column($lop, 'hd')) . '/' . $hv->count(),
            'Lượt luyện' => $luyen->count(),
            'Đề thi thử đã nộp' => $thi->count(),
            'Bài chẩn đoán' => Db::b('diagnostic')->whereBetween('created_at', $kh)->count(),
            'Bài Viết đã chấm' => Db::b('attempts')->whereBetween('graded_at', $kh)->count() . ($choCham ? " · còn $choCham chờ" : ''),
            'Báo lỗi đề mới' => Db::b('reports')->whereBetween('created_at', $kh)->count() . ($moLoi ? " · $moLoi chưa xử lý" : ''),
        ]]);
    }

    /* ===== Báo lỗi đề ===== */

    public function baoLoi(Request $r)
    {
        $tatCa = $r->query('xem') === 'tat-ca';
        $ds = Db::b('reports')->join('b1_users', 'b1_users.id', '=', 'b1_reports.user_id')
            ->when(!$tatCa, fn ($q) => $q->where('b1_reports.status', 'open'))
            ->orderByRaw("CASE WHEN b1_reports.status = 'open' THEN 0 ELSE 1 END")->orderByDesc('b1_reports.id')->limit(300)
            ->get(['b1_reports.*', 'b1_users.name', 'b1_users.class_name']);

        return view('thi-thu-b1.phong.gv.bao-loi', ['tatCa' => $tatCa, 'ds' => $ds, 'mo' => Db::b('reports')->where('status', 'open')->count()]);
    }

    public function xuLyBaoLoi(Request $r)
    {
        $st = $r->input('status');
        abort_unless(in_array($st, ['open', 'fixed', 'rejected'], true), 422);
        Db::b('reports')->where('id', (int) $r->input('id'))
            ->update(['status' => $st, 'resolved_at' => $st === 'open' ? null : Db::luc(), 'resolved_by' => $st === 'open' ? null : $r->attributes->get('b1')->name]);

        return redirect()->back(302, [], Hien::r('gv.bao-loi'));
    }

    /* ===== Bài Luyện Viết của học viên ===== */

    public function luyenViet(Request $r)
    {
        $hv = (int) $r->query('hv');

        return view('thi-thu-b1.phong.gv.luyen-viet', [
            'ds' => Db::b('writing_practice')->join('b1_users', 'b1_users.id', '=', 'b1_writing_practice.user_id')
                ->when($hv, fn ($q) => $q->where('b1_writing_practice.user_id', $hv))
                ->orderByDesc('b1_writing_practice.id')->select(['b1_writing_practice.*', 'b1_users.name', 'b1_users.class_name'])->simplePaginate(50)->withQueryString(),
            'hv' => $hv ? Db::b('users')->where('id', $hv)->value('name') : null,
            'de' => array_column(Kho::viet(), null, 'id'),
        ]);
    }

    public function xemViet(int $id)
    {
        $b = Db::b('writing_practice')->where('id', $id)->first() ?? abort(404);

        return view('thi-thu-b1.phong.gv.xem-viet', ['b' => $b, 't' => Kho::deViet($b->task_id), 'g' => $b->grade ? json_decode($b->grade, true) : null,
            'chu' => Db::b('users')->where('id', $b->user_id)->first()]);
    }

    /* ===== Tài khoản ===== */

    /** Danh sách. Các form gửi về đúng trang này; PIN mới hiện ngay trong trang trả về, không lưu ở đâu. */
    public function hocVien(Request $r)
    {
        $kq = $r->isMethod('post') ? $this->viec($r) : [];
        if (!empty($kq['chuyen'])) {
            return redirect()->to(Hien::r('gv.hoc-vien'));
        }
        $nop = Db::b('attempts')->where('status', '!=', 'doing')->groupBy('user_id')->selectRaw('user_id, COUNT(*) AS n')->pluck('n', 'user_id');
        $hv = Db::b('users')->where('role', 'student')->orderByDesc('active')->orderBy('class_name')->orderBy('name')->get()->each(fn ($s) => $s->n = $nop[$s->id] ?? 0);
        $loc = $r->has('lop') ? (string) $r->query('lop') : null;

        return view('thi-thu-b1.phong.gv.hoc-vien', [
            'hv' => $hv, 'hien' => $loc === null ? $hv : $hv->filter(fn ($s) => $s->class_name === $loc), 'loc' => $loc,
            'lop' => $hv->pluck('class_name')->unique()->sort()->values(),
            'gv' => Db::b('users')->where('role', 'teacher')->orderByDesc('active')->orderBy('name')->get(),
            'kq' => $kq,
        ]);
    }

    public function motHocVien(Request $r, int $id)
    {
        $kq = [];
        if ($r->isMethod('post')) {
            $r->merge(['id' => $id]);
            $kq = $this->viec($r);
            if (!empty($kq['chuyen'])) {
                return $kq['chuyen'] === 'xoa' ? redirect()->to(Hien::r('gv.hoc-vien')) : redirect()->to(Hien::r('gv.mot-hoc-vien', $id));
            }
        }
        $s = Db::b('users')->where('id', $id)->where('role', 'student')->first() ?? abort(404);

        return view('thi-thu-b1.phong.gv.mot-hoc-vien', [
            's' => $s,
            'lan' => Db::b('attempts')->where('user_id', $id)->whereNotNull('score')->orderByDesc('submitted_at')->get()->each(fn ($a) => $a->s = json_decode($a->score, true)),
            'luyen' => Db::b('practice')->where('user_id', $id)->orderByDesc('id')->limit(15)->get(),
            'on' => ThongKe::nhomOn($id, 'tat'),
            'kq' => $kq,
        ] + HocVienController::tienBo($id));
    }

    /** Trả về: loi, moi (tài khoản kèm PIN), boQua, o (form nào), chuyen (xong, tải lại trang). */
    private function viec(Request $r): array
    {
        $toi = $r->attributes->get('b1');
        $viec = (string) $r->input('viec');
        $ten = mb_substr(TaiKhoan::gonTen($r->input('name')), 0, 80);
        $lop = mb_substr(TaiKhoan::gonTen($r->input('class_name')), 0, 40);

        if ($viec === 'them') {
            $pin = (string) $r->input('pin');
            if ($ten === '') {
                return ['o' => $viec, 'loi' => 'Nhập họ tên học viên.'];
            }
            if ($pin !== '' && !preg_match('/^\d{4,8}$/', $pin)) {
                return ['o' => $viec, 'loi' => 'Mã PIN gồm 4–8 chữ số (hoặc để trống để app tự tạo).'];
            }
            if (TaiKhoan::trungTen($ten)) {
                return ['o' => $viec, 'loi' => "Đã có tài khoản tên \"$ten\". Hai người không được trùng tên vì học viên đăng nhập bằng tên — thêm chữ đệm, tên lớp hoặc năm sinh, ví dụ \"$ten (" . ($lop ?: 'B1') . ')".'];
            }

            return ['o' => $viec, 'moi' => [TaiKhoan::tao($ten, $lop, 'student', $pin)]];
        }
        if ($viec === 'them-lop') {
            return ['o' => $viec] + $this->themLop((string) $r->input('list'), $lop);
        }
        if ($viec === 'them-gv') {
            if ($ten === '' || TaiKhoan::trungTen($ten)) {
                return ['o' => $viec, 'loi' => $ten === '' ? 'Nhập họ tên giáo viên.' : "Đã có tài khoản tên \"$ten\"."];
            }

            return ['o' => $viec, 'moi' => [TaiKhoan::tao($ten, '', 'teacher')]];
        }

        // Việc trên một tài khoản có sẵn
        $u = Db::b('users')->where('id', (int) $r->input('id'))->first();
        if (!$u) {
            return ['loi' => 'Không tìm thấy tài khoản.'];
        }
        $o = ['o' => 'tk-' . $u->id];
        $laToi = $u->id == $toi->id;
        $conGv = Hien::quanTri() || $u->role !== 'teacher' || TaiKhoan::soGiaoVien((int) $u->id) > 0;
        switch ($viec) {
            case 'pin':
                $pin = TaiKhoan::pinMoi();
                $u->pin = TaiKhoan::maHoa($pin);
                Db::b('users')->where('id', $u->id)->update(['pin' => $u->pin]);
                TaiKhoan::xoaSai($u->name);
                if ($laToi) {
                    TaiKhoan::vao($u, $r);
                }

                return $o + ['moi' => [['id' => $u->id, 'name' => $u->name, 'class_name' => $u->class_name, 'role' => $u->role, 'pin' => $pin]]];
            case 'khoa':
                if ($laToi) {
                    return $o + ['loi' => 'Không thể tự khoá tài khoản của chính mình.'];
                }
                if (!$conGv) {
                    return $o + ['loi' => 'Phải còn ít nhất một giáo viên đang dùng.'];
                }
                Db::b('users')->where('id', $u->id)->update(['active' => false]);

                return ['chuyen' => 'khoa'];
            case 'mo':
                Db::b('users')->where('id', $u->id)->update(['active' => true]);

                return ['chuyen' => 'mo'];
            case 'xoa':
                if ($laToi) {
                    return $o + ['loi' => 'Không thể tự xoá tài khoản của chính mình.'];
                }
                if (TaiKhoan::khoaTen((string) $r->input('xac_nhan')) !== $u->name_key) {
                    return $o + ['loi' => 'Họ tên gõ lại chưa khớp, chưa xoá.'];
                }
                if (!$conGv) {
                    return $o + ['loi' => 'Phải còn ít nhất một giáo viên đang dùng.'];
                }
                TaiKhoan::xoa((int) $u->id);

                return ['chuyen' => 'xoa'];
        }

        return $o + ['loi' => 'Không rõ việc cần làm.'];
    }

    /** Mỗi dòng một học viên; dán từ Excel được (cột 1 họ tên, cột 2 lớp nếu có). */
    private function themLop(string $list, string $lopChung): array
    {
        $dong = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $list)), fn ($l) => $l !== ''));
        if (!$dong) {
            return ['loi' => 'Dán danh sách học viên, mỗi dòng một người.'];
        }
        if (count($dong) > 200) {
            return ['loi' => 'Mỗi lần tối đa 200 học viên (đang có ' . count($dong) . ' dòng).'];
        }
        @set_time_limit(120); // mã hoá 200 mã PIN mất vài chục giây trên hosting chậm
        $moi = $boQua = $thay = [];
        LaravelDb::transaction(function () use ($dong, $lopChung, &$moi, &$boQua, &$thay) {
            foreach ($dong as $l) {
                $cot = preg_split('/\t|;/', $l);
                $ten = mb_substr(preg_replace('/^\d+[.)]\s*/', '', TaiKhoan::gonTen($cot[0])), 0, 80); // bỏ số thứ tự "1."
                $lop = mb_substr(TaiKhoan::gonTen($cot[1] ?? ''), 0, 40) ?: $lopChung;
                if ($ten === '' || preg_match('/^(họ (và )?tên|ho ten|name|stt)$/iu', $ten)) {
                    continue; // dòng tiêu đề
                }
                $k = TaiKhoan::khoaTen($ten);
                if (isset($thay[$k])) {
                    $boQua[] = ['name' => $ten, 'reason' => 'trùng với một dòng khác trong danh sách'];
                    continue;
                }
                $thay[$k] = true;
                if (TaiKhoan::trungTen($ten)) {
                    $boQua[] = ['name' => $ten, 'reason' => 'đã có tài khoản cùng tên'];
                    continue;
                }
                $moi[] = TaiKhoan::tao($ten, $lop, 'student');
            }
        });

        return $moi || $boQua ? ['moi' => $moi, 'boQua' => $boQua] : ['loi' => 'Không đọc được tên nào trong danh sách.'];
    }
}
