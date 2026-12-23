@php use App\KiemTra\Trang as T; @endphp
<p class="muted s14" style="margin:4px 0 6px">{{ collect($theo)->filter(fn ($x) => $x['l'] && in_array($x['l']->trang_thai, ['nop', 'xong'], true))->count() }} trên {{ count($theo) }} đã nộp</p>
<div class="tl"><table class="tbl"><thead><tr><th>Học viên</th><th>Đã trả lời</th><th>Trạng thái</th><th>Rời trang</th><th></th></tr></thead><tbody>
@foreach ($theo as $x)
    @php $l = $x['l']; @endphp
    <tr><td><b>{{ $x['g']->name }}</b><br><span class="muted s13 num">{{ $x['g']->ma }}</span></td>
        <td><div class="thanh"><i style="width:{{ $x['pt'] }}%"></i></div></td>
        <td>{{ !$l ? T::chip('Chưa vào', 'gray') : ($l->trang_thai === 'cho' ? T::chip('Đã vào phòng', 'gray') : ($l->trang_thai === 'lam' ? T::chip('Đang làm, còn ' . $x['con'] . ' phút') : T::chip('Đã nộp', 'green'))) }}</td>
        <td class="num">{{ $l ? $l->roi_man : '–' }}</td>
        <td>@if ($l && in_array($l->trang_thai, ['cho', 'lam'], true))<div class="cum">
            @if ($l->trang_thai === 'lam')<form method="post" action="{{ T::r('lop', $lop->id) }}">@csrf<input type="hidden" name="viec" value="them_phut"><input type="hidden" name="bai_lam" value="{{ $l->id }}"><button class="btn ghost sm">+5 phút</button></form>@endif
            <form method="post" action="{{ T::r('lop', $lop->id) }}">@csrf<input type="hidden" name="viec" value="doi_may"><input type="hidden" name="bai_lam" value="{{ $l->id }}"><button class="btn ghost sm">Cho đổi máy</button></form></div>@endif</td></tr>
@endforeach
</tbody></table></div>
