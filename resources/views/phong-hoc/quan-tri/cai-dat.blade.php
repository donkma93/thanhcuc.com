@extends('phong-hoc.quan-tri.khung')
@section('tieu-de', 'Cài đặt khu học')
@section('trang')
@php
    use App\KiemTra\{HocPhan, Kt};
    $u = route('admin.kt.cai-dat');
    $deDu = array_filter($de, fn ($x) => $x[0] === 8 && !$x[1]);
    $o = [['Bảng dữ liệu', $bang, $bang ? 'Đã tạo' : 'Chưa tạo'], ['Đề và file nghe', (bool) $deDu, $deDu ? 'Đủ 8 đề: ' . implode(', ', array_keys($deDu)) : 'Chưa có học phần nào đủ 8 đề'], ['Giáo viên', $gv > 0, $gv ? "$gv tài khoản" : 'Chưa có. Tạo ở Cài đặt phòng thi'], ['AI chấm bài viết', $ai, $ai ? 'Đang bật' : 'Đang tắt: mọi bài viết chờ giáo viên chấm']];
@endphp
<div class="wrap trang">
    <h1>Cài đặt khu học</h1>
    @include('phong-hoc.manh.bao')
    <section class="card hop20 tl"><table class="tbl"><tbody>@foreach ($o as [$t, $ok, $tin])<tr><td><b>{{ $t }}</b></td><td><span class="chip {{ $ok ? 'green' : 'amber' }}">{{ $ok ? 'Xong' : 'Chưa' }}</span></td><td>{{ $tin }}</td></tr>@endforeach</tbody></table></section>
    @if (!$bang)
        <section class="card hop"><h2>Tạo bảng dữ liệu</h2><p class="muted" style="margin:6px 0 12px">Chỉ thêm các bảng có tên bắt đầu bằng kt_. Không đổi bảng nào đang có của web. Nên sao lưu cơ sở dữ liệu trước.</p>
            <form method="post" action="{{ $u }}" data-mot-lan="Đang tạo…">@csrf<input type="hidden" name="viec" value="bang"><button class="btn">Tạo bảng</button></form></section>
    @else
        <section class="card hop"><h2>Mở cho học viên</h2>
            <p class="muted" style="margin:6px 0 12px">{{ $mo ? 'Đang mở: học viên có lớp đăng nhập ở ' . request()->getHost() . '/phong-hoc.' : 'Đang ẩn: chỉ giáo viên và học viên của lớp chạy thử vào được. Menu của web chưa có mục này.' }}</p>
            <form method="post" action="{{ $u }}" data-kt-hoi="{{ $mo ? 'Ẩn khu này với học viên?' : 'Mở khu này cho mọi học viên?' }}">@csrf<input type="hidden" name="viec" value="{{ $mo ? 'an' : 'mo' }}"><button class="btn {{ $mo ? 'ghost' : '' }}">{{ $mo ? 'Ẩn với học viên' : 'Mở cho học viên' }}</button></form></section>
        <section class="card hop"><h2>Giới hạn khu ôn B1, B2 theo lớp</h2>
            <p class="muted" style="margin:6px 0 12px">{{ $gioiHan ? 'Đang bật: ai học lớp nào thì chỉ vào khu ôn của lớp đó.' : "Đang tắt: tài khoản nào cũng vào được cả hai khu ôn, như trước nay. Khi bật, $chuaXep học viên chưa xếp lớp được giữ tạm khu đã từng dùng, không ai mất quyền đột ngột." }}</p>
            @if ($mo || $gioiHan)<form method="post" action="{{ $u }}" data-kt-hoi="{{ $gioiHan ? 'Tắt giới hạn?' : 'Bật giới hạn khu ôn theo lớp?' }}">@csrf<input type="hidden" name="viec" value="{{ $gioiHan ? 'tat_gioi_han' : 'bat_gioi_han' }}"><button class="btn ghost">{{ $gioiHan ? 'Tắt giới hạn' : 'Bật giới hạn' }}</button></form>@else<p class="s14">Bật được sau khi đã mở khu này cho học viên.</p>@endif</section>
        <section class="card hop"><h2>Nhật ký</h2><div class="tl"><table class="tbl"><tbody>@forelse ($nhatKy as $n)<tr><td class="num kl">{{ substr($n->luc, 11, 5) }} {{ Kt::ngay($n->luc) }}</td><td>{{ $n->nguoi }}</td><td>{{ $n->viec }}</td><td class="s14">{{ $n->chi_tiet }}</td></tr>@empty<tr><td class="muted">Chưa có gì.</td></tr>@endforelse</tbody></table></div></section>
    @endif
</div>
@endsection
