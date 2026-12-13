@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Luyện Viết: ' . $t['ten'])
@section('noi-dung')
@php use App\ThiThuB1\{AiCham, Hien as H, Kho}; @endphp
@include('thi-thu-b1.phong.dau', ['o' => 'luyen-viet'])
<main style="max-width:1400px;margin:0 auto;padding:24px 20px 48px;display:grid;gap:18px">
    <div>
        <a class="ve" href="{{ route('thi-thu-b1.luyen-viet') }}">{{ H::icon('back', 16) }} Luyện Viết</a>
        <h1 style="font-size:26px;margin-top:6px">{{ $t['ten'] }}</h1>
        <p class="muted s14" style="margin-top:2px">{{ $t['code'] }} · {{ $t['topic'] }}</p>
        <p class="muted s14">Antworten Sie auf den Brief. Schreiben Sie etwas zu den vier Punkten, mit passender Einleitung, Schluss, Datum und Anrede. Khoảng 100–150 từ, 30 phút.</p>
    </div>
    <div id="b1-man" style="display:grid;gap:18px"></div>
    <script type="application/json" id="b1-dl">{{ H::json(['loai' => 'viet', 'id' => $toi->id . '-' . $t['id'], 'part' => Kho::phanViet($t), 'ai' => AiCham::bat(), 'con' => $con, 'moiNgay' => \App\ThiThuB1\CaiDat::vietMoiNgay(), 'nop' => route('thi-thu-b1.viet', $t['id'], false)]) }}</script>
    @if (count($truoc))
        <section class="card scroll-x" style="padding:18px">
            <h2 style="font-size:17px">Các lần bạn đã viết đề này</h2>
            <table class="tbl" style="margin-top:8px">
                <thead><tr><th>Lúc</th><th>Số từ</th><th>Điểm</th></tr></thead>
                <tbody>@foreach ($truoc as $p)<tr><td class="num">{{ $p->created_at }}</td><td class="num">{{ AiCham::soTu($p->text) }}</td><td>@if ($p->points !== null)<span class="chip green num">{{ $p->points }}/45</span>@else<span class="chip gray" title="{{ $p->error }}">Chưa chấm</span>@endif</td></tr>@endforeach</tbody>
            </table>
        </section>
    @endif
</main>
@endsection
