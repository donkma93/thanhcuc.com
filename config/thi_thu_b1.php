<?php

// Mô-đun "Thi thử tiếng Đức B1": chạy ngay trong web này, dùng bảng riêng b1_*.
return [

    // Đề, file nghe: không nằm trong public, không đưa lên GitHub
    'thu_muc' => env('B1_THU_MUC', storage_path('app/b1')),
    // Kho đề B2: cùng cấu trúc (exams/, audio/, de-an.json); bài ôn lẻ trong luyen-tap/
    'thu_muc_b2' => env('B2_THU_MUC', storage_path('app/b2')),

    // AI chấm Viết. Chưa có khoá thì bài Viết chờ giáo viên chấm.
    'ai_key' => env('ANTHROPIC_API_KEY', ''),
    'ai_model' => env('B1_AI_MODEL', 'claude-haiku-5-5'),
    'ai_url' => env('B1_AI_URL', 'https://api.anthropic.com'),

    // Số bài Luyện Viết AI chấm tối đa mỗi học viên mỗi ngày
    'viet_moi_ngay' => (int) env('B1_VIET_MOI_NGAY', 5),
    // Số bài thi thử AI tự chấm phần Viết mỗi học viên mỗi ngày
    'thi_ai_moi_ngay' => (int) env('B1_THI_AI_MOI_NGAY', 5),

    // Đầu mục trên menu và trang giới thiệu. "den" = trang trong phòng thi, "neo" = vị trí trong trang.
    'muc' => [
        'thi-thu' => [
            'den' => 'phong', 'neo' => 'kho-de',
            'ten' => 'Thi thử trọn đề',
            'icon' => 'fa-file-signature',
            'mo_ta' => 'Làm một đề đầy đủ phần thi viết: Đọc và Ngữ pháp 90 phút, Nghe khoảng 30 phút, Viết 30 phút. Có đồng hồ, tự lưu bài và phiếu điểm.',
            'nut' => 'Vào thi thử',
        ],
        'luyen-tung-phan' => [
            'den' => 'phong', 'neo' => 'luyen',
            'ten' => 'Luyện từng phần',
            'icon' => 'fa-layer-group',
            'mo_ta' => 'Chọn riêng một phần Đọc, Ngữ pháp hoặc Nghe. Không tính giờ, bấm kiểm tra là có đáp án và giải thích.',
            'nut' => 'Luyện từng phần',
        ],
        'luyen-viet' => [
            'den' => 'luyen-viet',
            'ten' => 'Luyện Viết',
            'icon' => 'fa-pen-nib',
            'mo_ta' => 'Viết thư theo chủ đề. AI chấm điểm, chỉ lỗi và gợi ý cách sửa ngay sau khi nộp.',
            'nut' => 'Luyện Viết',
        ],
        'chan-doan' => [
            'den' => 'chan-doan',
            'ten' => 'Bài chẩn đoán',
            'icon' => 'fa-stethoscope',
            'mo_ta' => '30 câu để biết bạn đang yếu phần nào và nên luyện gì trước.',
            'nut' => 'Làm bài chẩn đoán',
        ],
        'so-tu' => [
            'den' => 'so-tu',
            'ten' => 'Sổ từ của tôi',
            'icon' => 'fa-book-open',
            'mo_ta' => 'Xem lại những từ bạn đã lưu trong lúc làm bài và luyện đề.',
            'nut' => 'Mở sổ từ',
        ],
        'ket-qua' => [
            'den' => 'phong', 'neo' => 'lich-su',
            'ten' => 'Kết quả của tôi',
            'icon' => 'fa-chart-line',
            'mo_ta' => 'Xem phiếu điểm các đề đã nộp và tiến bộ qua từng lần thi.',
            'nut' => 'Xem kết quả',
        ],
    ],
];
