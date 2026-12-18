<?php

namespace App\Http\Controllers\ThiThuB1;

use App\Http\Controllers\Controller;
use App\ThiThuB1\AiCham;
use App\ThiThuB1\Cap;
use App\ThiThuB1\Cham;
use App\ThiThuB1\Db;
use App\ThiThuB1\Kho;
use App\ThiThuB1\ThongKe;
use App\ThiThuB1\To;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB as LaravelDb;

/** Làm bài: thi thử, luyện từng phần, chẩn đoán, phiếu kết quả, file nghe. */
class LamBaiController extends Controller
{
    /** Đọc thẳng phần thân JSON, để bài viết không bị middleware của web cắt khoảng trắng. */
    public static function json(Request $r): array
    {
        $j = json_decode($r->getContent(), true);

        return is_array($j) ? $j : [];
    }

    public static function baiViet($s): string
    {
        return mb_substr(is_string($s) ? $s : '', 0, 8000);
    }

    private function cua(Request $r, int $id): object
    {
        return Db::b('attempts')->where('id', $id)->where('user_id', $r->attributes->get('b1')->id)->first() ?? abort(404);
    }

    /* ===== Thi thử ===== */

    public function batDau(Request $r, string $exam)
    {
        $u = $r->attributes->get('b1');
        $id = $this->dangThi($u->id, $exam); // đang thi dở thì làm tiếp được, kể cả khi đề vừa bị ẩn
        $e = $id ? Kho::de($exam) : Kho::deCho($u->role, $exam);
        abort_unless($e && Kho::tronDe($e), 404);
        $id ??= Db::b('attempts')->insertGetId(['user_id' => $u->id, 'exam_id' => $exam, 'status' => 'doing', 'started_at' => Db::luc(),
                'answers' => '{}', 'writing' => '', 'block_times' => '{}', 'retake' => ThongKe::lyDoThiLai($u->id, $exam)]);

        return redirect()->route('thi-thu-b1.lam-bai', $id);
    }

    public function lam(Request $r, int $id)
    {
        $a = $this->cua($r, $id);
        if ($a->status !== 'doing') {
            return redirect()->route('thi-thu-b1.ket-qua', $id);
        }
        $e = Kho::de($a->exam_id) ?? abort(404);

        return view('thi-thu-b1.phong.man-thi', ['tieuDe' => $e['title'], 'dl' => [
            'loai' => 'thi', 'exam' => Kho::congKhai($e), 'answers' => json_decode($a->answers), 'writing' => $a->writing, 'times' => json_decode($a->block_times),
            'bayGio' => (int) round(microtime(true) * 1000),
            'luu' => route('thi-thu-b1.luu', $id, false), 'nop' => route('thi-thu-b1.nop', $id, false),
        ]]);
    }

    public function luu(Request $r, int $id)
    {
        $a = $this->cua($r, $id);
        if ($a->status !== 'doing') {
            return response()->json(['ok' => false, 'daNop' => true]);
        }
        $j = self::json($r);
        $gio = [];
        foreach (array_slice(is_array($j['times'] ?? null) ? $j['times'] : [], 0, 60, true) as $k => $v) {
            if (is_int($v) || is_float($v)) {
                $gio[mb_substr((string) $k, 0, 300)] = $v;
            }
        }
        // Chỉ ghi khi bài còn đang làm: lượt tự lưu tới muộn không đè lên bài đã nộp
        Db::b('attempts')->where('id', $id)->where('status', 'doing')
            ->update(['answers' => Db::json(Cham::loc($j['answers'] ?? [])), 'writing' => self::baiViet($j['writing'] ?? ''), 'block_times' => Db::json($gio)]);

        return response()->json(['ok' => true]);
    }

    public function nop(Request $r, int $id)
    {
        $a = $this->cua($r, $id);
        $j = self::json($r);
        $e = Kho::de($a->exam_id) ?? abort(404);
        LaravelDb::transaction(function () use ($a, $e, $j, $id) {
            $ans = Cham::loc($j['answers'] ?? []);
            $n = Db::b('attempts')->where('id', $id)->where('status', 'doing')->update([
                'answers' => Db::json($ans), 'writing' => self::baiViet($j['writing'] ?? ''), 'score' => Db::json(Cham::tracNghiem($e, $ans) + ['writing' => null]),
                'status' => 'submitted', 'submitted_at' => Db::luc(),
            ]);
            if (!$n) {
                return; // đã nộp rồi (bấm hai lần)
            }
            foreach ($e['parts'] as $pid => $p) {
                if (!empty($p['key'])) {
                    $kq = [];
                    foreach ($p['items'] as $it) {
                        $kq[$it['n']] = Cham::dung($p, $ans, $it['n']);
                    }
                    Cham::ghiOn($a->user_id, $a->exam_id, $pid, $kq);
                }
            }
        });

        return response()->json(['den' => route('thi-thu-b1.ket-qua', $id, false)]);
    }

    /* ===== Phiếu kết quả ===== */

    private function xemDuoc(Request $r, int $id): object
    {
        $u = $r->attributes->get('b1');
        $a = Db::b('attempts')->where('id', $id)->first();
        abort_if(!$a || ($a->user_id != $u->id && $u->role !== 'teacher') || !$a->score, 404);

        return $a;
    }

    public function ketQua(Request $r, int $id)
    {
        $a = $this->xemDuoc($r, $id);

        return view('thi-thu-b1.phong.ket-qua', [
            'a' => $a,
            'e' => $e = Kho::de($a->exam_id) ?? abort(404),
            's' => json_decode($a->score, true),
            'ans' => json_decode($a->answers, true),
            'g' => $a->writing_grade ? json_decode($a->writing_grade, true) : null,
            'chu' => Db::b('users')->where('id', $a->user_id)->value('name'),
            'cuaMinh' => $a->user_id == $r->attributes->get('b1')->id,
            'choAi' => AiCham::bat() && $a->status === 'submitted' && !$a->ai_note && empty(Kho::phanW($e)['b2']),
        ]);
    }

    /** Trang kết quả và trang giáo viên gọi vào đây để AI chấm bài Viết. Giáo viên gửi lai=1 để chấm lại. */
    public function ai(Request $r, int $id)
    {
        $a = $this->xemDuoc($r, $id);
        $lai = $r->attributes->get('b1')->role === 'teacher' && !empty(self::json($r)['lai']);
        if (!$lai && ($a->status !== 'submitted' || $a->ai_note)) {
            return response()->json(['xong' => true]);
        }
        $loi = AiCham::lanThi($id, $lai);

        return response()->json(['xong' => $loi !== 'AI đang chấm bài này.', 'loi' => $loi]);
    }

    /* ===== Luyện từng phần ===== */

    private function phan(Request $r, string $exam, string $part): array
    {
        $e = Kho::deCho($r->attributes->get('b1')->role, $exam);
        $p = $e['parts'][$part] ?? null;
        abort_if(!$p || Kho::laViet($p) || empty($p['key']), 404);

        return [$e, $p];
    }

    public function luyen(Request $r, string $exam, string $part)
    {
        $u = $r->attributes->get('b1');
        [$e, $p] = $this->phan($r, $exam, $part);
        // Đang thi thử đúng đề này thì không cho xem đáp án: quay lại làm cho xong
        if ($dang = $this->dangThi($u->id, $exam)) {
            return redirect()->route('thi-thu-b1.lam-bai', $dang);
        }
        $thuTu = [];
        foreach ($e['blocks'] as $b) {
            foreach ($b['parts'] as $pid) {
                if (!Kho::laViet($e['parts'][$pid])) {
                    $thuTu[] = $pid;
                }
            }
        }
        $sau = $thuTu[array_search($part, $thuTu, true) + 1] ?? null;
        $chung = !empty($p['audio']) && count(array_filter($e['parts'], fn ($x) => ($x['audio'] ?? null) === $p['audio'])) > 1;

        return view('thi-thu-b1.phong.man-thi', ['tieuDe' => 'Luyện: ' . $p['title'], 'dl' => [
            'loai' => 'luyen', 'examId' => $exam, 'examTitle' => $e['title'], 'partId' => $part, 'part' => Kho::congKhai($e)['parts'][$part], 'ngheChung' => $chung,
            'on' => $this->daLam($u->id, $exam, $part),
            'sau' => $sau ? ['url' => route('thi-thu-b1.luyen', [$exam, $sau], false), 'ten' => $e['parts'][$sau]['name']] : null,
            'kiemTra' => route('thi-thu-b1.luyen', [$exam, $part], false),
        ]]);
    }

    /** Câu đang sai và câu đã đúng ở những lần làm trước */
    private function daLam(int $userId, string $exam, string $part): array
    {
        $o = ['sai' => [], 'dung' => []];
        foreach (Db::b('review')->where('user_id', $userId)->where('exam_id', $exam)->where('part_id', $part)->orderBy('item_n')->get(['item_n', 'retired']) as $r) {
            $o[$r->retired ? 'dung' : 'sai'][] = (int) $r->item_n;
        }

        return $o;
    }

    private function dangThi(int $userId, string $exam): ?int
    {
        return Db::b('attempts')->where('user_id', $userId)->where('exam_id', $exam)->where('status', 'doing')->orderByDesc('id')->value('id');
    }

    public function kiemTra(Request $r, string $exam, string $part)
    {
        $u = $r->attributes->get('b1');
        [$e, $p] = $this->phan($r, $exam, $part);
        if ($this->dangThi($u->id, $exam)) {
            return response()->json(['error' => 'Bạn đang thi thử đề này. Nộp bài xong rồi luyện.'], 409);
        }
        $ans = Cham::loc(self::json($r)['answers'] ?? []);
        $truoc = Cham::lanTruoc($u->id, $exam, $part);
        $cau = $kq = [];
        foreach ($p['items'] as $it) {
            $n = $it['n'];
            $kq[$n] = Cham::dung($p, $ans, $n);
            $cau[] = ['n' => $n, 'given' => $ans[$n] ?? '', 'key' => $p['key'][$n], 'ok' => $kq[$n], 'truoc' => $truoc[$n] ?? null, 'explain' => $p['explain'][$n] ?? null];
        }
        $dung = count(array_filter($kq));
        $this->ghiLuyen($u->id, $exam, $part, $ans, $dung, $kq);

        return response()->json(['correct' => $dung, 'total' => count($cau), 'items' => $cau, 'phrases' => To::cum($p['explain'] ?? null), 'transcript' => $p['transcript'] ?? null]);
    }

    private function ghiLuyen(int $userId, string $exam, string $part, array $ans, int $dung, array $kq): void
    {
        LaravelDb::transaction(function () use ($userId, $exam, $part, $ans, $dung, $kq) {
            Db::b('practice')->insert(['user_id' => $userId, 'exam_id' => $exam, 'part_id' => $part, 'answers' => Db::json(array_intersect_key($ans, $kq)),
                'correct' => $dung, 'total' => count($kq), 'created_at' => Db::luc()]);
            Cham::ghiOn($userId, $exam, $part, $kq);
        });
    }

    /* ===== Bài chẩn đoán: Đọc 1 + Ngữ pháp 1–2 + Nghe 1 = 30 câu, 25 phút ===== */

    public const CD_PHAN = ['L1', 'S1', 'S2', 'H1'];
    public const CD_PHUT = 25;

    /** Đề có bài nghe phần 1 riêng, không dùng chung file với phần 2. */
    private function ngheRieng(array $e): bool
    {
        $a = $e['parts']['H1']['audio'] ?? null;

        return $a && ($e['parts']['H2']['audio'] ?? null) !== $a;
    }

    private function duCd(array $e): bool
    {
        foreach (self::CD_PHAN as $p) {
            if (empty($e['parts'][$p]['key'])) {
                return false;
            }
        }

        return true;
    }

    public function chanDoan(Request $r)
    {
        abort_if(Cap::b2(), 404); // bài chẩn đoán chỉ có ở B1
        $u = $r->attributes->get('b1');
        $cuoi = Db::b('diagnostic')->where('user_id', $u->id)->orderByDesc('id')->first();
        $luyen = Db::b('practice')->where('user_id', $u->id)->distinct()->get(['exam_id', 'part_id']);
        $deLuyen = $luyen->pluck('exam_id', 'exam_id')->all();
        $daDung = $deLuyen + Db::b('attempts')->where('user_id', $u->id)->pluck('exam_id', 'exam_id')->all() + Db::b('diagnostic')->where('user_id', $u->id)->pluck('exam_id', 'exam_id')->all();

        // Ưu tiên đề đã luyện (không làm hỏng đề còn mới), rồi đề có bài nghe phần 1 riêng
        $ds = array_reverse(array_values(array_filter(Kho::danhSach(), fn ($e) => $this->duCd($e) && !$this->dangThi($u->id, $e['id'])))); // bỏ đề đang thi dở
        usort($ds, fn ($a, $b) => (isset($deLuyen[$b['id']]) <=> isset($deLuyen[$a['id']])) ?: ($this->ngheRieng($b) <=> $this->ngheRieng($a)));
        $chon = $ds[0] ?? null;

        if ($r->query('lam') && $chon) {
            $e = Kho::congKhai($chon);
            $e['parts'] = array_intersect_key($e['parts'], array_flip(self::CD_PHAN));

            return view('thi-thu-b1.phong.man-thi', ['tieuDe' => 'Bài chẩn đoán', 'dl' => [
                'loai' => 'chan-doan', 'exam' => $e, 'parts' => self::CD_PHAN, 'minutes' => self::CD_PHUT, 'ngheChung' => !$this->ngheRieng($chon),
                'nop' => route('thi-thu-b1.chan-doan', [], false), 'khoa' => $u->id . '-' . $chon['id'],
            ]]);
        }

        $daLuyen = [];
        foreach ($luyen as $x) {
            $daLuyen["$x->exam_id/$x->part_id"] = true;
        }
        $uuTien = array_reverse(Kho::danhSach());
        usort($uuTien, fn ($a, $b) => (($a['id'] !== ($cuoi->exam_id ?? null)) <=> ($b['id'] !== ($cuoi->exam_id ?? null))) ?: (!isset($daDung[$a['id']]) <=> !isset($daDung[$b['id']])));
        $goiY = [];
        foreach (ThongKe::PHAN as $pid => $_) {
            foreach ($uuTien as $e) {
                if (!empty($e['parts'][$pid]['key']) && !isset($daLuyen["{$e['id']}/$pid"])) {
                    $goiY[$pid] = $e;
                    break;
                }
            }
        }

        return view('thi-thu-b1.phong.chan-doan', ['cuoi' => $cuoi, 'kq' => $cuoi ? json_decode($cuoi->result, true) : null, 'chon' => $chon, 'daDung' => $daDung, 'goiY' => $goiY]);
    }

    public function nopChanDoan(Request $r)
    {
        abort_if(Cap::b2(), 404); // bài chẩn đoán chỉ có ở B1
        $u = $r->attributes->get('b1');
        $j = self::json($r);
        $exam = is_string($j['exam'] ?? null) ? $j['exam'] : '';
        $e = Kho::deCho($u->role, $exam);
        abort_unless($e && $this->duCd($e), 404);
        if ($this->dangThi($u->id, $exam)) { // không để dùng bài chẩn đoán dò đáp án lúc đang thi
            return response()->json(['error' => 'Bạn đang thi thử đề này. Nộp bài xong rồi làm chẩn đoán.'], 409);
        }
        $ans = Cham::loc($j['answers'] ?? []);
        $parts = $skills = [];
        foreach (self::CD_PHAN as $pid) {
            $p = $e['parts'][$pid];
            $kq = [];
            foreach ($p['items'] as $it) {
                $kq[$it['n']] = Cham::dung($p, $ans, $it['n']);
            }
            $dung = count(array_filter($kq));
            $parts[$pid] = ['correct' => $dung, 'total' => count($kq)];
            $k = $pid[0];
            $c = ($skills[$k]['correct'] ?? 0) + $dung;
            $t = ($skills[$k]['total'] ?? 0) + count($kq);
            $skills[$k] = ['correct' => $c, 'total' => $t, 'pct' => $c / $t * 100];
            $this->ghiLuyen($u->id, $exam, $pid, $ans, $dung, $kq);
        }
        Db::b('diagnostic')->insert(['user_id' => $u->id, 'exam_id' => $exam, 'result' => Db::json(['skills' => $skills, 'parts' => $parts]), 'created_at' => Db::luc()]);

        return response()->json(['den' => route('thi-thu-b1.chan-doan', [], false)]);
    }

    /* ===== File nghe: chỉ người đã đăng nhập, hỗ trợ tua (Range) ===== */

    public function amThanh(string $file = '')
    {
        $goc = realpath(Kho::thuMuc('audio'));
        $f = realpath(Kho::thuMuc('audio') . '/' . $file);
        abort_unless($goc && $f && str_starts_with($f, $goc . DIRECTORY_SEPARATOR) && is_file($f), 404);
        $loai = ['mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg'][strtolower(pathinfo($f, PATHINFO_EXTENSION))] ?? null;
        abort_unless($loai, 404);

        return response()->file($f, ['Content-Type' => $loai, 'Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }
}
