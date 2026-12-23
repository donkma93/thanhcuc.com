<?php

// Khu "Phòng học & thi" A1–B1: bảng riêng kt_*, dùng chung tài khoản b1_users với phòng thi thử.
return [
    // Đề và file nghe: không nằm trong public, không đưa lên GitHub
    'thu_muc' => env('KIEM_TRA_THU_MUC', storage_path('app/kiem-tra')),
    'noi_toi_da' => 15,      // điểm Nói tối đa của Thi cuối
    'cho_thi_lai_ngay' => 7, // thi lại sau ít nhất chừng này ngày
];
