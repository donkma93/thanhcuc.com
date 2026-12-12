<section class="card" style="padding:22px;display:grid;gap:14px">
    <div style="display:flex;gap:16px;align-items:baseline;flex-wrap:wrap">
        <h2>Kết quả</h2>
        <span class="head num" style="font-size:30px;font-weight:700">{{ $diem }}<span class="muted" style="font-size:16px"> / 45</span></span>
        <span class="muted num">I {{ $g['c1'] }} · II {{ $g['c2'] }} · III {{ $g['c3'] }}{{ $g['bonus'] ? ' · +' . $g['bonus'] : '' }}</span>
        <span class="chip {{ $diem >= 27 ? 'green' : 'amber' }}">{{ $diem >= 27 ? 'Đạt mức an toàn 60%' : 'Dưới mức an toàn 60% (27/45)' }}</span>
    </div>
    @include('thi-thu-b1.phong.manh.nhan-xet', ['g' => $g, 'y' => $y])
    <details><summary class="dam">Bài bạn đã nộp</summary><article class="paper dong" style="padding:18px 22px;margin-top:8px" lang="de">{{ $bai }}</article></details>
    <div><button type="button" class="btn ghost" data-viet-lai>Viết lại đề này</button></div>
</section>
