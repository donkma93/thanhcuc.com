@extends(App\KiemTra\Trang::khung())
@section('tieu-de', 'Bài chờ xem')
@section('muc', 'kt.gv.cho-xem')
@section('trang')
@php use App\KiemTra\{HocPhan, Kt, Trang as T}; @endphp
<div class="wrap trang">
    <div><h1>Bài chờ xem</h1><p class="muted" style="margin-top:6px">AI chấm bài viết. Chỉ bài AI chưa chắc, bài sát mốc đạt hoặc bài học viên xin xem lại mới tới đây.</p></div>
    @include('phong-hoc.manh.bao')
    <section class="card hop">
        @if ($bai->isEmpty())<p>Không có bài nào chờ xem.</p>@else
        <div class="tl"><table class="tbl"><thead><tr><th>Học viên</th><th>Bài</th><th>Vì sao</th><th>Nộp lúc</th><th></th></tr></thead><tbody>
        @foreach ($bai as $l)<tr><td><b>{{ $l->name }}</b><br><span class="muted s13">{{ $l->lop_ten }}</span></td><td>{{ HocPhan::BAI[$l->bai] }}</td><td class="s14">{{ implode('. ', json_decode((string) $l->ly_do, true) ?: []) }}</td><td class="num kl">{{ Kt::ngay($l->nop_luc) }}</td><td><a class="btn sm" href="{{ T::r('bai', $l->id) }}">Xem bài</a></td></tr>@endforeach
        </tbody></table></div>@endif
    </section>
</div>
@endsection
