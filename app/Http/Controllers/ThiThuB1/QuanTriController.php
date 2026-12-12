<?php

namespace App\Http\Controllers\ThiThuB1;

use App\Http\Controllers\Controller;
use App\ThiThuB1\CaiDat;
use App\ThiThuB1\Db;
use App\ThiThuB1\Kho;
use Illuminate\Http\Request;

/** Phần chỉ có trong trang quản trị của web: kho đề (xem, ẩn, hiện). */
class QuanTriController extends Controller
{
    /** Lý do trong de-an.json viết cho người sửa file; ở đây đã có nút bấm. */
    private function an(): array
    {
        return array_map(fn ($x) => preg_replace('/xoá dòng này( để hiện đề)?/u', 'bấm "Cho học viên thấy"', $x), Kho::an());
    }

    public function khoDe()
    {
        $thi = Db::b('attempts')->whereNotNull('score')->groupBy('exam_id')->selectRaw('exam_id, COUNT(*) AS n')->pluck('n', 'exam_id');
        $luyen = Db::b('practice')->groupBy('exam_id')->selectRaw('exam_id, COUNT(*) AS n')->pluck('n', 'exam_id');

        return view('thi-thu-b1.quan-tri.kho-de', ['de' => Kho::danhSach(true), 'an' => $this->an(), 'thi' => $thi, 'luyen' => $luyen, 'viet' => Kho::viet()]);
    }

    public function xemDe(string $id)
    {
        return view('thi-thu-b1.quan-tri.xem-de', ['e' => Kho::de($id) ?? abort(404), 'an' => $this->an()]);
    }

    public function anHien(Request $r, string $id)
    {
        $e = Kho::de($id) ?? abort(404);
        $an = $r->input('viec') === 'an';
        $lyDo = trim(mb_substr((string) $r->input('ly_do'), 0, 300)) ?: (Kho::lyDoAnGoc($id) ?? 'Quản trị tạm ẩn đề này.');
        CaiDat::datDeAn($id, $an ? $lyDo : null);

        return redirect()->back(302, [], route('admin.thi-thu-b1.kho-de'))
            ->with('success', $an ? 'Đã ẩn ' . Kho::ma($e) . ' với học viên.' : 'Học viên đã thấy ' . Kho::ma($e) . '.');
    }
}
