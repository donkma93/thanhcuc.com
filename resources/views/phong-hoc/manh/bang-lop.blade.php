@php use App\KiemTra\HocPhan; @endphp
<div class="tl"><table class="tbl"><thead><tr><th>Lớp</th><th>Giáo viên</th><th>Học viên</th><th>Tiến độ</th>@isset($dat)<th>Đạt bài gần nhất</th>@endisset<th>Tiếp theo</th><th></th></tr></thead><tbody>
@forelse ($lop as $x)
    <tr><td><b>{{ $x['l']->ten }}</b>@if ($x['l']->thu)<br><span class="muted s13">chạy thử</span>@endif</td><td>{{ $x['gv'] ?: 'Chưa có' }}</td><td class="num">{{ $x['siso'] }}</td><td>{{ HocPhan::coBai($x['l']->hoc_phan) ? $x['xong'] . ' / 4 bài' : 'Lớp ôn' }}</td>
        @isset($dat)<td class="num">{{ $dat[$x['l']->id] === null ? '–' : $dat[$x['l']->id] . '%' }}</td>@endisset
        <td>@include('phong-hoc.manh.tiep-theo', ['x' => $x])</td><td><div class="cum" style="flex-wrap:nowrap"><a class="btn ghost sm" href="{{ route('admin.kt.lop', $x['l']->id) }}">Vào lớp</a><a class="btn ghost sm" href="{{ route('admin.kt.sua-lop', $x['l']->id) }}">Sửa</a></div></td></tr>
@empty<tr><td colspan="7">Chưa có lớp nào.</td></tr>@endforelse
</tbody></table></div>
