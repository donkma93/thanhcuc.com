@php use App\KiemTra\{HocPhan, Kt, Trang as T}; $co = HocPhan::coBai($lop->hoc_phan); $o = fn ($x) => is_float($x) ? Kt::so($x) . '%' : ($x === 'bo' ? 'không tính' : '–'); @endphp
<section class="card hop">
    <div class="hang"><h2>Học viên</h2>@if ($co)<a class="btn ghost sm" href="{{ T::r('bang-diem', $lop->id) }}">Tải bảng điểm cho Excel</a>@endif</div>
    <div class="tl"><table class="tbl"><thead><tr><th>Học viên</th><th>Mã</th>@if ($co)<th>Bài 1</th><th>Bài 2</th><th>Bài 3</th><th>Thi cuối</th><th>Nói</th>@endif<th>Mã PIN</th></tr></thead><tbody>
    @forelse ($hv as $g)
        <tr><td><b>{{ $g->name }}</b></td><td class="num">{{ $g->ma }}</td>
            @if ($co) @php $t = $tk[$g->id]; @endphp @foreach ([1, 2, 3] as $i)<td class="num">{{ $o($t['bai'][$i]) }}</td>@endforeach<td class="num">{{ $o($t['v']) }}</td><td class="num">{{ $o($t['n']) }}</td>@endif
            <td>@if (($pin['gd'] ?? 0) === $g->id)<b class="num">PIN mới: {{ $pin['pin'] }}</b>@else<form method="post" action="{{ T::r('lop', $lop->id) }}" data-kt-hoi="Cấp mã PIN mới cho {{ $g->name }}? Mã cũ hết dùng được.">@csrf<input type="hidden" name="viec" value="pin"><input type="hidden" name="gd" value="{{ $g->id }}"><button class="btn ghost sm">Cấp lại PIN</button></form>@endif</td></tr>
    @empty<tr><td colspan="8">Lớp chưa có học viên.</td></tr>@endforelse
    </tbody></table></div>
</section>
