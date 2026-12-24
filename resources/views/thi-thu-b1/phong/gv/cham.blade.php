@extends(App\ThiThuB1\Hien::khung())
@section('tieu-de', 'Chấm bài Viết')
@section('muc', 'gv.index')
@section('trang')
@php
    use App\ThiThuB1\AiCham;
    $ai = $g['ai'] ?? null;
    $lv = $ai['levels'] ?? $g;
    $tc = [
        'c1' => ['I · Nội dung: 4 ý (Berücksichtigung der Leitpunkte)', '5: đủ 4 ý · 3: ba ý · 1: hai ý · 0: một ý hoặc không có'],
        'c2' => ['II · Cách viết thư (Kommunikative Gestaltung)', 'Thứ tự ý, nối câu, lời lẽ hợp người nhận, ngày tháng và lời chào. 5: hoàn toàn phù hợp · 3: nhìn chung phù hợp · 1: khó chấp nhận · 0: không đạt'],
        'c3' => ['III · Độ chính xác (Formale Richtigkeit)', 'Cú pháp, dạng từ, chính tả. 5: không hoặc rất ít lỗi · 3: lỗi không cản trở hiểu · 1: lỗi ở chỗ quan trọng, khó hiểu · 0: gần như không hiểu được'],
    ];
    if (!empty($w['b2'])) {
        $tc['c1'] = ['I · Hoàn thành yêu cầu (Aufgabenbewältigung)', 'Ít nhất 2 ý của đề và 1 ý tự thêm, đúng dạng thư, khoảng 150 từ. 5: đầy đủ · 3: nhìn chung đủ · 1: thiếu nhiều · 0: lạc đề hoặc không có'];
    }
@endphp
<div style="max-width:1400px;margin:0 auto;padding:24px 20px 48px">
    <p class="muted s14">{{ $e['title'] }} · {{ $chu->name }}{{ $chu->class_name ? ' · ' . $chu->class_name : '' }} · nộp {{ $a->submitted_at }}</p>
    <h1 style="font-size:26px;margin-top:4px">Chấm bài Viết</h1>
    <div class="panes" style="padding:18px 0 0">
        <div class="pane-text" style="display:grid;gap:14px">
            <details class="card" style="padding:14px 18px"><summary class="dam">{{ !empty($w['b2']) ? 'Đề ' . $w['task'] . ' học viên đã chọn: ' . $w['label'] : 'Đề bài và 4 ý cần viết' }}</summary>
                @if (!empty($w['b2']))<p class="serif" style="margin-top:10px;font-style:italic">{{ $w['intro'] }}</p>@endif
                <div class="paper dong" style="padding:16px;margin-top:10px;font-size:15px">{{ $w['letter'] }}</div>
                <ul class="serif">@foreach ($w['points'] as $p)<li>{{ $p }}</li>@endforeach</ul>
            </details>
            <article class="paper dong" style="padding:22px 26px;min-height:300px" lang="de">@if (trim((string) $a->writing) !== ''){{ $a->writing }}@else<span class="muted" lang="vi">Học viên không viết gì.</span>@endif</article>
            <p class="muted num s14">{{ AiCham::soTu((string) $a->writing) }} từ</p>
        </div>
        <div class="pane-q" style="flex-basis:440px;display:grid;gap:16px;align-content:start">
            @if ($ai)
                <section class="card" style="padding:18px;display:grid;gap:10px">
                    <h2 style="font-size:17px">{{ str_starts_with($g['grader'], 'AI') ? 'AI đã chấm' : 'Nhận xét của AI' }} · <span class="num">{{ App\ThiThuB1\Cham::cachTinhViet($lv + ['bonus' => 0]) }}</span></h2>
                    @include('thi-thu-b1.phong.manh.nhan-xet', ['g' => $g, 'y' => $w['points'], 'hienMuc' => false, 'bai' => (string) $a->writing])
                </section>
            @endif
            @if ($a->ai_note)<p class="alert err">AI chưa chấm được: {{ $a->ai_note }}</p>@endif
            @if (AiCham::bat() && empty($w['b2']))
                <div style="display:grid;gap:8px"><button type="button" class="btn ghost" data-ai-cham="{{ App\ThiThuB1\Hien::r('ai', $a->id, false) }}">{{ $ai ? 'Chấm lại bằng AI' : 'Chấm bằng AI' }}</button></div>
            @endif
            @if ($ai)<p class="muted" style="font-size:13.5px">Đồng ý với AI thì không cần làm gì. Muốn sửa điểm: chọn mức bên dưới rồi lưu (nhận xét của AI vẫn giữ cho học viên xem).</p>@endif
            <form method="post" action="{{ App\ThiThuB1\Hien::r('gv.cham', $a->id) }}" class="card" style="padding:20px;display:grid;gap:18px" id="b1-cham">
                @csrf
                <div class="muted" style="font-size:13.5px">{{ !empty($w['b2']) ? 'Các ý' : '4 ý' }}: {{ implode(' · ', $w['points']) }}</div>
                @foreach ($tc as $k => [$ten, $mo])
                    <fieldset style="border:0;padding:0;margin:0">
                        <legend style="font-weight:600">{{ $ten }}</legend>
                        <p class="muted s13" style="margin:2px 0 8px">{{ $mo }}</p>
                        <div class="level">@foreach (['D', 'C', 'B', 'A'] as $l)<label><input type="radio" name="{{ $k }}" value="{{ $l }}" required @checked(($g[$k] ?? '') === $l)><span title="Mức {{ $l }}">{{ App\ThiThuB1\Cham::mucDiem($l) }}</span></label>@endforeach</div>
                    </fieldset>
                @endforeach
                <fieldset style="border:0;padding:0;margin:0" id="b1-cong">
                    <legend style="font-weight:600">Điểm cộng</legend>
                    <p class="muted s13" style="margin:2px 0 8px">Cộng thẳng vào tổng sau khi nhân 3. Chỉ khi không tiêu chí nào dưới 3 điểm và bài chưa đạt tối đa.</p>
                    <label style="display:flex;gap:8px;align-items:center;min-height:36px"><input type="checkbox" name="b1" value="1" @checked(($g['bonus'] ?? 0) >= 1)> +1 từ vựng, cấu trúc phong phú</label>
                    <label style="display:flex;gap:8px;align-items:center;min-height:36px"><input type="checkbox" name="b2" value="1" @checked(($g['bonus'] ?? 0) >= 2)> +1 bài dài, ý đầy đủ</label>
                </fieldset>
                <div class="field"><label for="comment">Nhận xét cho học viên</label><textarea id="comment" name="comment" class="input" style="min-height:120px;padding:12px">{{ $g['comment'] ?? '' }}</textarea></div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;border-top:1px solid var(--line);padding-top:14px">
                    <div><div class="muted s13">Điểm Viết = tổng 3 tiêu chí × 3</div><div class="head num" style="font-size:28px;font-weight:600"><span id="b1-diem">–</span> / 45</div><div class="muted" style="font-size:12.5px" id="b1-thieu">Chọn mức cho đủ 3 tiêu chí</div></div>
                    <button class="btn" type="submit">Lưu điểm</button>
                </div>
                @if (session('b1_loi'))<p class="alert err" role="alert">{{ session('b1_loi') }}</p>@endif
            </form>
        </div>
    </div>
</div>
@endsection
