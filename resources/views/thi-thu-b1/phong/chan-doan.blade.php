@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Bài chẩn đoán')
@section('noi-dung')
@php
    use App\ThiThuB1\{Hien as H, Kho, ThongKe as T};
    $kn = ['L' => 'Đọc hiểu', 'S' => 'Ngữ pháp & từ vựng (Sprachbausteine)', 'H' => 'Nghe hiểu'];
    $muc = fn ($p) => $p >= 75 ? ['Điểm mạnh', 'green', 'check'] : ($p >= 50 ? ['Cần củng cố', 'amber', 'alert'] : ['Ưu tiên luyện', 'red', 'alert']);
    $yeu = $kq ? array_filter($kq['skills'], fn ($v) => $v['pct'] < 75) : [];
    uasort($yeu, fn ($a, $b) => $a['pct'] <=> $b['pct']);
@endphp
@include('thi-thu-b1.phong.dau', ['o' => 'phong'])
<main class="wrap trang" style="max-width:960px">
    <div>
        <a class="ve" href="{{ route('thi-thu-b1.phong') }}">{{ H::icon('back', 16) }} Trang của tôi</a>
        <h1 style="margin-top:6px">Bài chẩn đoán</h1>
        <p class="muted" style="margin-top:4px">30 câu trong khoảng 25 phút: Đọc phần 1, Ngữ pháp phần 1–2, Nghe phần 1 (nghe một lần). Kết quả cho biết kỹ năng nào là điểm mạnh, kỹ năng nào cần luyện trước. Đây <b>không phải</b> dự báo đỗ hay trượt.</p>
    </div>
    @if ($kq)
        <section class="card hop" aria-labelledby="ho-so">
            <h2 id="ho-so">Hồ sơ của bạn · {{ H::ngay($cuoi->created_at, 10) }}</h2>
            <p class="muted" style="font-size:13.5px">Theo đề {{ Kho::ma(Kho::de($cuoi->exam_id), $cuoi->exam_id) }}. Từ 75%: điểm mạnh · 50–74%: cần củng cố · dưới 50%: ưu tiên luyện.</p>
            <div class="spark-grid" style="margin-top:14px">
                @foreach ($kn as $k => $ten)
                    @continue(!isset($kq['skills'][$k]))
                    @php $v = $kq['skills'][$k]; [$nhan, $cls, $hinh] = $muc($v['pct']); @endphp
                    <div class="fb">
                        <div class="hang" style="gap:6px;align-items:center"><b>{{ $ten }}</b><span class="chip {{ $cls }}">{{ H::icon($hinh, 13) }} {{ $nhan }}</span></div>
                        <div class="head num" style="font-size:26px;font-weight:600;margin-top:4px">{{ round($v['pct']) }}%</div>
                        <div class="muted num s13">{{ $v['correct'] }}/{{ $v['total'] }} câu đúng</div>
                    </div>
                @endforeach
            </div>
            <h3 class="h15" style="margin-top:20px">Nên làm tiếp</h3>
            <ul style="margin:8px 0 0;padding-left:20px;display:grid;gap:6px">
                @if (!$yeu)<li>Cả ba kỹ năng đều tốt. Làm một đề thi thử đầy đủ để luyện sức bền 150 phút.</li>@endif
                @foreach ($yeu as $k => $v)
                    @php $co = array_filter($goiY, fn ($pid) => $pid[0] === $k, ARRAY_FILTER_USE_KEY); @endphp
                    <li><b>{{ $kn[$k] }}</b>: luyện
                        @forelse ($co as $pid => $e)<a href="{{ route('thi-thu-b1.luyen', [$e['id'], $pid]) }}">{{ T::PHAN[$pid] }}</a> <span class="muted">({{ Kho::ma($e) }})</span>{{ $loop->last ? '.' : ', ' }}@empty các phần này (bạn đã luyện hết).@endforelse
                    </li>
                @endforeach
                <li>Các câu làm sai đã vào mục <a href="{{ route('thi-thu-b1.phong') }}">Ôn câu sai</a>.</li>
            </ul>
        </section>
    @endif
    <section class="card hop">
        @if ($chon)
            <div class="hang" style="gap:16px;align-items:center">
                <div><b>{{ $kq ? 'Làm lại bài chẩn đoán' : 'Bắt đầu bài chẩn đoán' }}</b>
                    <p class="muted s14">Dùng các phần của đề {{ Kho::ma($chon) }}{{ isset($daDung[$chon['id']]) ? ' (bạn đã làm đề này, nên kết quả có thể cao hơn thực tế)' : '' }}. Chuẩn bị tai nghe.</p></div>
                <a class="btn amber" href="{{ route('thi-thu-b1.chan-doan', ['lam' => 1]) }}">{{ $kq ? 'Làm lại' : 'Bắt đầu' }} {{ H::icon('arrow', 18) }}</a>
            </div>
        @else
            <p class="muted">Chưa có đề nào đủ các phần để làm bài chẩn đoán.</p>
        @endif
    </section>
</main>
@endsection
