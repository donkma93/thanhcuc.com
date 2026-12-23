@extends('phong-hoc.quan-tri.khung')
@section('tieu-de', 'Duyệt lên lớp')
@section('trang')
@php use App\KiemTra\{HocPhan, Kt, TongKet, Trang as T}; $p = fn ($x) => $x === null ? '–' : Kt::so($x) . '%'; @endphp
<div class="wrap trang">
    <h1>Duyệt lên lớp</h1>
    @include('phong-hoc.manh.bao')
    @if (!$ds)<section class="card hop"><p>Chưa có đề nghị nào. Giáo viên gửi sau khi lớp thi cuối xong.</p></section>@endif
    @foreach ($ds as $x)
        @php $lop = $x['lop']; $sau = HocPhan::sau($lop->hoc_phan); $u = route('admin.kt.duyet'); @endphp
        <section class="card hop"><div class="hang"><h2>{{ $lop->ten }}</h2><span class="muted s14">{{ $x['hv']->first()['g']->tk_nguoi }} gửi</span></div>
            <div class="tl"><table class="tbl"><thead><tr><th>Học viên</th><th>Ba bài</th><th>Bài viết</th><th>Nói</th><th>Tổng kết</th><th>Kết luận</th><th>Nhận xét của giáo viên</th><th></th></tr></thead><tbody>
            @foreach ($x['hv'] as $y)
                @php $g = $y['g']; $t = $y['tk']; $khac = $t['goi_y'] && $t['goi_y'][0] !== $g->ket_luan; @endphp
                <tr><td><b>{{ $g->name }}</b></td><td class="num">{{ $p($t['tb']) }}</td><td class="num">{{ $p($t['v']) }}</td><td class="num">{{ $p($t['n']) }}</td><td class="num"><b>{{ $p($t['t']) }}</b></td>
                    <td>{{ T::chip(TongKet::tenKl($g->ket_luan, $lop->hoc_phan), ['len' => 'green', 'len_kem' => 'amber'][$g->ket_luan] ?? 'red') }}@if ($khac)<br><span class="s13 chu-sai">Khác gợi ý: {{ TongKet::tenKl($t['goi_y'][0], $lop->hoc_phan) }}</span>@endif</td>
                    <td class="s14" style="min-width:220px">{{ $g->nhan_xet ?: 'Không có' }}</td>
                    <td><form method="post" action="{{ $u }}">@csrf<input type="hidden" name="viec" value="tra"><input type="hidden" name="gd" value="{{ $g->id }}"><button class="btn ghost sm">Trả lại</button></form></td></tr>
            @endforeach</tbody></table></div>
            <form method="post" action="{{ $u }}" style="display:grid;gap:14px;margin-top:16px" data-mot-lan="Đang duyệt…">@csrf<input type="hidden" name="lop" value="{{ $lop->id }}">
                <div class="cot2">
                    @if ($sau)<div class="field"><label for="len{{ $lop->id }}">Người lên {{ $sau }} vào lớp</label><select class="input" id="len{{ $lop->id }}" name="len"><option value="">Chờ xếp lớp sau</option>@foreach ($x['len'] as $l)<option value="{{ $l->id }}">{{ $l->ten }}</option>@endforeach</select></div>@endif
                    <div class="field"><label for="lai{{ $lop->id }}">Người học lại vào lớp</label><select class="input" id="lai{{ $lop->id }}" name="lai"><option value="">Chờ xếp lớp sau</option>@foreach ($x['lai'] as $l)<option value="{{ $l->id }}">{{ $l->ten }}</option>@endforeach</select></div>
                </div>
                <p class="muted s14">Người "Ôn và thi lại" ở lại {{ $lop->hoc_phan }} đến khi thi xong.</p>
                <div><button class="btn amber">Duyệt và chuyển lớp</button></div></form></section>
    @endforeach
</div>
@endsection
