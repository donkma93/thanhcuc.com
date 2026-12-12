@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Báo lỗi đề')
@section('noi-dung')
@php
    use App\ThiThuB1\{Hien as H, Kho, ThongKe as T};
    $tt = ['open' => ['Chưa xử lý', 'amber'], 'fixed' => ['Đã sửa', 'green'], 'rejected' => ['Không phải lỗi', 'gray']];
@endphp
@include('thi-thu-b1.phong.dau', ['o' => 'gv.bao-loi'])
<main class="wrap trang">
    <div class="hang" style="gap:12px;align-items:flex-end">
        <div><h1>Học viên báo lỗi đề</h1><p class="muted" style="margin-top:4px">{{ $mo }} báo lỗi chưa xử lý. Sửa trong ngân hàng đề (11_Ngan_hang_de_B1.xlsx), nhập lại đề, rồi đánh dấu "Đã sửa".</p></div>
        <div class="cum" style="gap:6px"><a class="btn sm {{ $tatCa ? 'ghost' : '' }}" href="{{ route('thi-thu-b1.gv.bao-loi') }}">Chưa xử lý</a><a class="btn sm {{ $tatCa ? '' : 'ghost' }}" href="{{ route('thi-thu-b1.gv.bao-loi', ['xem' => 'tat-ca']) }}">Tất cả</a></div>
    </div>
    @forelse ($ds as $r)
        @php
            $e = Kho::de($r->exam_id);
            $p = $e['parts'][$r->part_id] ?? null;
            $it = $p ? collect($p['items'])->firstWhere('n', $r->item_n) : null;
            [$nhan, $cls] = $tt[$r->status];
        @endphp
        <article class="card" style="padding:18px;display:grid;gap:8px">
            <div class="hang" style="align-items:center">
                <b>{{ Kho::ma($e, $r->exam_id) }} · {{ T::PHAN[$r->part_id] ?? $r->part_id }}{{ $r->item_n ? ' · câu ' . $r->item_n : '' }}</b>
                <span class="chip {{ $cls }}">{{ $nhan }}{{ $r->resolved_by ? ' · ' . $r->resolved_by : '' }}</span>
            </div>
            <p class="dong">“{{ $r->message }}”</p>
            <p class="muted s13">{{ $r->name }}{{ $r->class_name ? " ($r->class_name)" : '' }} · {{ $r->created_at }}</p>
            @if ($it)
                <div class="s14" style="background:var(--ground);border-radius:10px;padding:8px 12px">
                    @if ($it['stem'] ?? $it['text'] ?? null)<p class="serif">{{ $it['stem'] ?? $it['text'] }}</p>@endif
                    <p><span class="muted">Đáp án hiện tại:</span> <b>{{ H::dapAn($p, $it, $p['key'][$it['n']] ?? null) }}</b></p>
                    @if (!empty($p['explain'][$it['n']]))<p class="muted dong">{{ $p['explain'][$it['n']] }}</p>@endif
                </div>
            @endif
            <form method="post" action="{{ route('thi-thu-b1.gv.bao-loi') }}" class="cum">
                @csrf<input type="hidden" name="id" value="{{ $r->id }}">
                @if ($r->status === 'open')<button class="btn sm" name="status" value="fixed">Đã sửa</button><button class="btn sm ghost" name="status" value="rejected">Không phải lỗi</button>@else<button class="btn sm ghost" name="status" value="open">Mở lại</button>@endif
            </form>
        </article>
    @empty
        <div class="card hop"><p class="muted">Không có báo lỗi nào{{ $tatCa ? '' : ' đang chờ' }}.</p></div>
    @endforelse
</main>
@endsection
