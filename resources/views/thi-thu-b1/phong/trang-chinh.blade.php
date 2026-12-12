@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Phòng thi thử B1')
@section('noi-dung')
@php
    use App\ThiThuB1\{Cham, Hien as H, Kho, ThongKe as T};
    $cuoi = $xong[0]->s ?? null;
@endphp
@include('thi-thu-b1.phong.dau', ['o' => 'phong'])
<section class="gridbg" style="padding-bottom:72px">
    <div class="wrap" style="padding-top:28px">
        <p style="color:#A9B4C7;font-size:14px">Xin chào,</p>
        <h1 style="font-size:32px;margin-top:4px">{{ $toi->name }}</h1>
        <p style="color:#C9D2E1;margin-top:8px;max-width:620px">Thi thử như thật (Đọc + Ngữ pháp 90 phút, Nghe khoảng 30 phút, Viết 30 phút), hoặc luyện từng phần với đáp án và giải thích ngay. Câu làm sai được gom lại để ôn.</p>
    </div>
</section>
<main class="wrap" style="margin-top:-48px;padding-bottom:48px;display:grid;gap:20px">
    <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
        @foreach ([
            ['Số đề đã nộp', count($xong), 'doc'],
            ['Trắc nghiệm lần gần nhất', $cuoi ? Cham::so($cuoi['mc']) . ' / 180' : '—', 'trend'],
            ['Viết lần gần nhất', isset($cuoi['writing']) ? Cham::so($cuoi['writing']) . ' / 45' : ($cuoi ? 'Chờ chấm' : '—'), 'pen'],
        ] as [$nhan, $so, $hinh])
            <div class="card" style="padding:20px;display:flex;gap:14px;align-items:center">
                <span class="tile" style="background:var(--amber-soft);color:var(--amber-ink)">{{ H::icon($hinh) }}</span>
                <div><div class="muted s13">{{ $nhan }}</div><div class="head num" style="font-size:22px;font-weight:600">{{ $so }}</div></div>
            </div>
        @endforeach
    </div>

    @include('thi-thu-b1.phong.manh.lich-hoc')

    @if ($on)
        <section class="card hop" style="border-color:#F1D9AE" aria-labelledby="on-tap">
            <div class="hang">
                <h2 id="on-tap">Ôn câu sai · {{ array_sum(array_map(fn ($g) => count($g['items']), $on)) }} câu</h2>
                <span class="muted" style="font-size:13.5px">Làm đúng 2 lần liên tiếp thì câu rời khỏi bộ ôn</span>
            </div>
            <div class="cum" style="gap:10px;margin-top:14px">
                @foreach (array_slice($on, 0, 8) as $g)
                    <a class="btn ghost" href="{{ route('thi-thu-b1.luyen', [$g['exam_id'], $g['part_id']]) }}" style="height:auto;padding:10px 14px;flex-direction:column;align-items:flex-start;gap:2px;white-space:normal">
                        <span>{{ T::PHAN[$g['part_id']] ?? $g['part_id'] }} · <span class="chip amber" style="padding:1px 8px">{{ count($g['items']) }} câu</span></span>
                        <span class="muted" style="font-size:12.5px;font-weight:500">{{ Kho::ma(Kho::de($g['exam_id'])) }} · câu {{ implode(', ', $g['items']) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="card hop">
        <h2 id="kho-de">Kho đề thi thử</h2>
        <p class="muted" style="margin-top:4px">Đề đầy đủ: Đọc + Ngữ pháp, Nghe, Viết.</p>
        <div style="display:grid;gap:12px;margin-top:16px">
            @foreach ($de as $e)
                @continue(!Kho::tronDe($e))
                @php $do = isset($dangLam[$e['id']]); $l = $lai[$e['id']] ?? null; @endphp
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px;padding:16px;border:1px solid var(--line);border-radius:14px">
                    <span class="tile" style="background:var(--blue-soft);color:var(--blue-ink)">{{ H::icon('book') }}</span>
                    <div style="flex:1 1 240px">
                        <div class="head" style="font-weight:600;font-size:16px">{{ $e['title'] }}</div>
                        <div class="muted" style="font-size:13.5px">{{ $e['subtitle'] }} · {{ Kho::soCau($e) }} câu trắc nghiệm + 1 bài viết · 150 phút</div>
                    </div>
                    @if ($gv && !empty($e['status']) && $e['status'] !== 'Đã duyệt')<span class="chip gray" title="Giáo viên chưa duyệt xong đáp án của đề này">{{ $e['status'] }}</span>@endif
                    @if (isset($an[$e['id']]))<span class="chip red" title="{{ $an[$e['id']] }}">Ẩn với học viên</span>@endif
                    @if ($do)<span class="chip amber">Đang làm dở</span>@elseif (!$gv && $l)<span class="chip gray" title="{{ T::GHI_CHU_LAI[$l] }}">{{ $l === 'thi lại' ? 'Đã thi · lần sau không tính tiến bộ' : 'Đã luyện · không còn mới' }}</span>@endif
                    <form action="{{ route('thi-thu-b1.bat-dau', $e['id']) }}" method="post">@csrf<button class="btn" type="submit">{{ $do ? 'Làm tiếp' : 'Bắt đầu' }} {{ H::icon('arrow', 18) }}</button></form>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card hop" aria-labelledby="luyen">
        <div class="hang">
            <h2 id="luyen">Luyện từng phần</h2>
            <span class="cum s14" style="gap:14px"><a href="{{ route('thi-thu-b1.luyen-viet') }}">Luyện Viết {{ $soViet }} đề →</a><a href="{{ route('thi-thu-b1.chan-doan') }}">Bài chẩn đoán 30 câu →</a></span>
        </div>
        <p class="muted" style="margin-top:4px">Không tính giờ, bấm Kiểm tra là có đáp án, giải thích và câu chứa đáp án được tô trong bài. Lưu ý: luyện trước một phần thì lần thi thử đề đó sẽ không còn mới.</p>
        <div class="scroll-x" style="margin-top:12px">
            <table class="tbl">
                <thead><tr><th>Đề</th>@foreach (T::PHAN as $ten)<th class="giua">{{ explode(' · ', $ten)[0] }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($de as $e)
                        <tr>
                            <td class="kl" style="font-weight:600">{{ Kho::ma($e) }}</td>
                            @foreach (T::PHAN as $pid => $ten)
                                @php $b = $tot["{$e['id']}/$pid"] ?? null; @endphp
                                <td class="giua">@if (isset($e['parts'][$pid]))<a class="btn sm {{ $b ? 'ghost' : 'soft' }}" href="{{ route('thi-thu-b1.luyen', [$e['id'], $pid]) }}" style="min-width:64px" aria-label="Luyện {{ $ten }} đề {{ Kho::ma($e) }}">@if ($b)<span class="num">{{ $b->best }}/{{ $b->total }}</span>@else Luyện @endif</a>@else — @endif</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="muted s13" style="margin-top:8px">Số trên nút là kết quả tốt nhất của bạn ở phần đó.</p>
    </section>

    @include('thi-thu-b1.phong.manh.tien-bo', ['ten' => 'Tiến bộ của bạn'])

    <section class="card hop">
        <h2 id="lich-su">Lịch sử làm bài</h2>
        @if (!count($xong))
            <p class="muted" style="margin-top:8px">Chưa có bài nào. Bắt đầu một đề ở trên.</p>
        @else
            <div class="scroll-x" style="margin-top:12px">
                <table class="tbl">
                    <thead><tr><th>Đề</th><th>Ngày nộp</th><th>Đọc</th><th>Ngữ pháp</th><th>Nghe</th><th>Viết</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($xong as $a)
                            <tr>
                                <td style="font-weight:600">{{ Kho::de($a->exam_id)['title'] ?? $a->exam_id }} @if ($a->retake)<span class="chip gray" title="{{ T::GHI_CHU_LAI[$a->retake] ?? '' }}">Thi lại</span>@endif</td>
                                <td class="num">{{ H::ngay($a->submitted_at) }}</td>
                                <td class="num">{{ Cham::so($a->s['lesen']) }}/75</td><td class="num">{{ Cham::so($a->s['sprach']) }}/30</td><td class="num">{{ Cham::so($a->s['hoeren']) }}/75</td>
                                <td>@if (isset($a->s['writing']))<span class="num">{{ Cham::so($a->s['writing']) }}/45</span>@else<span class="chip gray">Chờ chấm</span>@endif</td>
                                <td><a href="{{ route('thi-thu-b1.ket-qua', $a->id) }}">Xem phiếu</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>
@endsection
