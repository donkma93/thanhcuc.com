@php use App\KiemTra\{HocPhan, Kt}; @endphp
@if ($x['l']->trang_thai === 'xong') Đã kết thúc
@elseif (!HocPhan::coBai($x['l']->hoc_phan)) Không có bài kiểm tra
@elseif ($x['dangMo']) {{ HocPhan::BAI[$x['dangMo']] }}: đang mở
@elseif (!$x['ke']) Đã xong bốn bài
@elseif ($x['tre']) <b class="chu-sai">{{ HocPhan::BAI[$x['ke']] }}: quá lịch {{ $x['tre'] }} ngày</b>
@else {{ HocPhan::BAI[$x['ke']] }}{{ $x['ngay'] ? ': ' . Kt::ngay($x['ngay']) : ': chưa đặt ngày' }}
@endif
