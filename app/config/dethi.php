<?php

return [
    // Đại học chủ quản (dòng trên cùng), tên trường và đơn vị hiện trên đầu file đề thi/đáp án/biên bản xuất ra.
    // Đổi trong .env: DETHI_DAI_HOC="...", DETHI_TEN_TRUONG="...", DETHI_TEN_KHOA="..."
    'dai_hoc' => env('DETHI_DAI_HOC', 'ĐẠI HỌC ĐÀ NẴNG'),
    'ten_truong' => env('DETHI_TEN_TRUONG', 'TRƯỜNG ĐẠI HỌC SƯ PHẠM KỸ THUẬT'),
    'ten_khoa' => env('DETHI_TEN_KHOA', ''),

    // Cấp đào tạo hiện trên đề thi/đáp án. Đổi trong .env: DETHI_CAP_DAO_TAO="..."
    'cap_dao_tao' => env('DETHI_CAP_DAO_TAO', 'Đại học'),

    // Ban đề thi mặc định ký trong biên bản bốc thăm đề thi. Đây là tên mặc định tạm thời;
    // có thể đổi trong .env hoặc (về sau) thêm màn hình quản trị để khai báo theo từng học kỳ.
    // DETHI_BAN_TRUONG_BAN="...", DETHI_BAN_THU_KY="...", DETHI_BAN_THANH_VIEN="A;B;C" (phân tách bởi ;)
    'ban_de_thi' => [
        'truong_ban' => env('DETHI_BAN_TRUONG_BAN', ''),
        'thanh_vien' => array_filter(array_map('trim', explode(';', (string) env('DETHI_BAN_THANH_VIEN', '')))),
        'thu_ky' => env('DETHI_BAN_THU_KY', ''),
    ],
];
