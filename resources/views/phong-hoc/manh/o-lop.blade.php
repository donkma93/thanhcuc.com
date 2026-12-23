{{-- Các ô chung của phiếu tạo lớp và sửa lớp --}}
@php use App\KiemTra\HocPhan; $lh = old('lich', $lop ? (json_decode((string) $lop->lich, true) ?: []) : []); @endphp
<details @if ($lop) open @endif><summary class="dam">Ngày dự kiến của bốn bài (để hệ thống nhắc khi quá lịch)</summary>
    <div class="cot2" style="margin-top:12px">@foreach (HocPhan::BAI as $i => $t)<div class="field"><label for="lich{{ $i }}">{{ $t }}</label><input class="input" type="date" id="lich{{ $i }}" name="lich[{{ $i }}]" value="{{ $lh[$i] ?? '' }}"></div>@endforeach</div></details>
<label class="cum"><input type="checkbox" name="thu" value="1" @checked(old('thu', $lop->thu ?? false)) style="width:18px;height:18px"> Lớp chạy thử: học viên vào được cả khi khu này còn ẩn</label>
<label class="cum"><input type="checkbox" name="mo_on_b1" value="1" @checked(old('mo_on_b1', $lop->mo_on_b1 ?? false)) style="width:18px;height:18px"> Lớp B1.1: cho vào khu ôn telc B1 sớm</label>
