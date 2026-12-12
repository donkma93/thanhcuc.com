@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Phiếu kết quả')
@section('noi-dung')
@php
    use App\ThiThuB1\{Cham, Hien as H, ThongKe as T, To};
    $co = isset($s['writing']);
    $tong = $s['mc'] + ($s['writing'] ?? 0);
    $dat = $co && $tong >= Cham::DAT;
    $gv = $toi->role === 'teacher';
    $w = $e['parts']['W'] ?? [];
@endphp
@include('thi-thu-b1.phong.dau', ['o' => $gv ? 'gv.index' : 'phong'])
<section class="gridbg" style="padding-bottom:80px">
    <div class="wrap" style="padding-top:28px;display:flex;flex-wrap:wrap;gap:20px;align-items:flex-end;justify-content:space-between">
        <div>
            <p style="color:#A9B4C7;font-size:14px">Phiếu kết quả · {{ $e['title'] }} · {{ $chu }}</p>
            <h1 style="font-size:30px;margin-top:6px">{{ !$co ? 'Trắc nghiệm đã có điểm, chờ chấm Viết' : ($dat ? 'Đạt bài thi thử' : 'Chưa đạt bài thi thử') }}</h1>
            @if ($a->retake)<p style="margin-top:8px"><span class="chip amber">Thi lại</span> <span style="color:#E9D9B8;font-size:14px">{{ T::GHI_CHU_LAI[$a->retake] ?? '' }}</span></p>@endif
            <p style="color:#C9D2E1;margin-top:6px">Nộp lúc {{ $a->submitted_at }} · Điều kiện đạt: từ {{ Cham::DAT }}/{{ Cham::TONG }} điểm (60%) cho Đọc, Ngữ pháp, Nghe và Viết.</p>
        </div>
        <div style="text-align:right">
            <div class="head num" style="font-size:48px;font-weight:600;line-height:1">{{ Cham::so($tong) }}<span style="font-size:22px;color:#A9B4C7"> / {{ $co ? Cham::TONG : 180 }}</span></div>
            @if ($co)<span class="chip {{ $dat ? 'green' : 'red' }}" style="margin-top:8px">{{ $dat ? 'Đạt' : 'Chưa đạt' }}</span>@endif
        </div>
    </div>
</section>
<main class="wrap" style="margin-top:-56px;padding-bottom:48px;display:grid;gap:20px">
    <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(230px,1fr))">
        @foreach ([['Leseverstehen (Đọc)', $s['lesen'], 75], ['Sprachbausteine (Ngữ pháp)', $s['sprach'], 30], ['Hörverstehen (Nghe)', $s['hoeren'], 75]] as [$ten, $v, $max])
            <div class="card hop20">
                <div class="muted s13">{{ $ten }}</div>
                <div class="head num" style="font-size:26px;font-weight:600">{{ Cham::so($v) }} <span class="muted" style="font-size:15px">/ {{ $max }}</span></div>
                <div class="prog" style="margin-top:10px"><span style="width:{{ $v / $max * 100 }}%;background:var(--{{ $v / $max >= .6 ? 'green' : 'amber' }})"></span></div>
            </div>
        @endforeach
        <div class="card hop20">
            <div class="muted s13">Schriftlicher Ausdruck (Viết)</div>
            @if ($co)
                <div class="head num" style="font-size:26px;font-weight:600">{{ Cham::so($s['writing']) }} <span class="muted" style="font-size:15px">/ 45</span></div>
                <div class="muted s13">I {{ $g['c1'] }} · II {{ $g['c2'] }} · III {{ $g['c3'] }}{{ $g['bonus'] ? " (+{$g['bonus']})" : '' }} ×3 · {{ $g['grader'] }}</div>
            @else
                <div style="margin-top:8px"><span class="chip gray" @if ($choAi) data-cho-ai="{{ route('thi-thu-b1.ai', $a->id, false) }}" @endif>{{ H::icon('clock', 14) }} {{ $choAi ? 'AI đang chấm, chờ khoảng 1 phút' : 'Giáo viên đang chấm' }}</span></div>
            @endif
        </div>
    </div>

    <div class="card hop20">
        <h2 class="h18">Cách tính đạt</h2>
        <p class="muted s14" style="margin-top:4px">
            Bài thi thử gồm Đọc 75 · Ngữ pháp 30 · Nghe 75 · Viết 45 = {{ Cham::TONG }} điểm, đạt từ {{ Cham::DAT }} điểm (60%) như telc B1 (phần Đọc, Nghe, Viết).
            @if ($co) Bạn đạt <b>{{ Cham::so($tong) }}</b> điểm, tức {{ round($tong / Cham::TONG * 100) }}%{{ $dat ? ', cao hơn mức đạt ' . Cham::so($tong - Cham::DAT) . ' điểm.' : ', còn thiếu ' . Cham::so(Cham::DAT - $tong) . ' điểm.' }}@endif
        </p>
    </div>

    @if ($g && ($g['comment'] || !empty($g['ai'])))
        <div class="card hop20" style="display:grid;gap:12px">
            <h2 class="h18">Nhận xét bài Viết</h2>
            @include('thi-thu-b1.phong.manh.nhan-xet', ['g' => $g, 'y' => $w['points'] ?? []])
        </div>
    @endif

    <section class="card hop20">
        <h2 class="h18">Xem lại từng câu</h2>
        <p class="muted s14" style="margin-top:4px">Bấm vào từng phần để xem đáp án và giải thích. Câu sai được mở sẵn giải thích và đã vào bộ "Ôn câu sai" ở trang chủ.</p>
        <div style="display:grid;gap:10px;margin-top:12px">
            @foreach ($e['parts'] as $pid => $p)
                @continue($p['kind'] === 'letter')
                @php $cum = To::cum($p['explain'] ?? null); @endphp
                <details style="border:1px solid var(--line);border-radius:14px;padding:12px 16px">
                    <summary style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
                        <b>{{ $p['title'] }}</b>
                        <span style="display:flex;gap:4px;flex-wrap:wrap;align-items:center">
                            @foreach ($p['items'] as $it)<span title="Câu {{ $it['n'] }}" style="width:10px;height:10px;border-radius:3px;background:var(--{{ Cham::dung($p, $ans, $it['n']) ? 'green' : 'red' }});display:inline-block"></span>@endforeach
                            <span class="num muted" style="margin-left:8px">{{ $s['parts'][$pid]['correct'] ?? 0 }}/{{ $s['parts'][$pid]['total'] ?? 0 }} · {{ Cham::so($s['parts'][$pid]['points'] ?? 0) }} đ</span>
                        </span>
                    </summary>
                    <div style="margin-top:10px">
                        @foreach ($p['items'] as $it)
                            @php
                                $n = $it['n'];
                                $ok = Cham::dung($p, $ans, $n);
                                $ex = $p['explain'][$n] ?? null;
                                $cau = $it['stem'] ?? ($p['kind'] !== 'headings' ? ($it['text'] ?? null) : null);
                                $mau = $ok ? 'green' : 'red';
                            @endphp
                            <div class="qrow" style="padding:10px 0">
                                <span class="qn num" style="background:var(--{{ $mau }}-soft);color:var(--{{ $mau }});border-color:transparent">{{ $n }}</span>
                                <div style="flex:1;min-width:0">
                                    @if ($cau)<p class="serif" style="font-size:15.5px">{{ $cau }}</p>@endif
                                    <p class="s14" style="margin-top:2px"><span class="muted">Bạn chọn:</span> <b style="color:var(--{{ $mau }})">{{ H::dapAn($p, $it, $ans[$n] ?? null) }}</b>@if (!$ok) · <span class="muted">Đáp án:</span> <b>{{ H::dapAn($p, $it, $p['key'][$n]) }}</b>@endif</p>
                                    @if ($ex && $ok)
                                        <details style="margin-top:4px"><summary class="muted" style="font-size:13.5px">Giải thích</summary><p class="s14 dong" style="margin-top:4px">{{ $ex }}</p></details>
                                    @elseif ($ex)
                                        <p class="s14 dong" style="margin-top:6px;padding:8px 12px;background:var(--amber-soft);border-radius:10px">{{ $ex }}</p>
                                    @endif
                                    @if ($cuaMinh)<span data-bao-loi='@json([$a->exam_id, $pid, $n])'></span>@endif
                                </div>
                            </div>
                        @endforeach
                        @php
                            $bai = [];
                            if ($cum && empty($p['audio'])) {
                                if ($p['kind'] === 'headings') foreach ($p['items'] as $it) $bai[] = ["Text {$it['n']}", $it['text'] ?? ''];
                                if ($p['kind'] === 'mc_text') foreach ($p['passages'] ?? [] as $x) $bai[] = [$x['title'] ?? '', $x['text']];
                                if ($p['kind'] === 'ads') foreach ($p['options'] ?? [] as $o) $bai[] = [$o['key'] . (!empty($o['title']) ? " · {$o['title']}" : ''), $o['text']];
                            }
                        @endphp
                        @if ($bai)
                            <details style="margin-top:8px"><summary class="dam s14">Bài đọc · tô vàng câu chứa đáp án</summary>
                                <div class="paper" style="padding:16px;margin-top:8px;font-size:15.5px;display:grid;gap:10px">
                                    @foreach ($bai as [$dau, $chu2])<div>@if ($dau)<b style="font-family:var(--f-ui);font-size:13.5px">{{ $dau }}</b>@endif{!! To::doan($chu2, $cum) !!}</div>@endforeach
                                </div>
                            </details>
                        @endif
                        @if ($cuaMinh)<p style="margin-top:10px"><a class="btn sm soft" href="{{ route('thi-thu-b1.luyen', [$a->exam_id, $pid]) }}">Luyện lại phần này</a></p>@endif
                        @if (!empty($p['transcript']))
                            <details style="margin-top:8px"><summary class="dam s14">Lời thoại bài nghe · tô vàng câu chứa đáp án</summary><div class="paper" style="padding:16px;margin-top:8px;font-size:15px">{!! To::doan($p['transcript'], $cum) !!}</div></details>
                        @endif
                    </div>
                </details>
            @endforeach
        </div>
    </section>

    @if (trim((string) $a->writing) !== '')
        <section class="card hop20">
            <h2 class="h18">Bài viết đã nộp</h2>
            <div class="paper dong" style="padding:20px;margin-top:10px" lang="de">{{ $a->writing }}</div>
            @if (!empty($w['sample']) && $co)
                <details style="margin-top:12px"><summary class="dam">Bài mẫu tham khảo</summary><div class="paper dong" style="padding:20px;margin-top:8px" lang="de">{{ $w['sample'] }}</div></details>
            @endif
        </section>
    @endif
    <div><a class="btn ghost" href="{{ route($gv ? 'thi-thu-b1.gv.index' : 'thi-thu-b1.phong') }}">{{ H::icon('back', 18) }} Quay lại</a></div>
</main>
@endsection
