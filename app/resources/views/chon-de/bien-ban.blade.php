<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>{{ $soBienBan }} - Biên bản chọn đề thi</title>
    <style>
        body { font-family: "DejaVu Serif", "Times New Roman", serif; font-size: 13px; line-height: 1.55; color: #000; margin: 28px 40px; }
        h1 { text-align: center; font-size: 17px; margin: 18px 0 4px; text-transform: uppercase; }
        .giua { text-align: center; }
        .quoc-hieu { text-align: center; font-weight: bold; line-height: 1.3; }
        table.thong-tin { width: 100%; border-collapse: collapse; margin: 14px 0; }
        table.thong-tin td { border: 1px solid #444; padding: 6px 9px; vertical-align: top; }
        table.thong-tin td:first-child { width: 190px; font-weight: bold; }
        table.ky { width: 100%; margin-top: 26px; text-align: center; border-collapse: collapse; }
        table.ky td { width: 33%; vertical-align: top; padding: 4px; }
        .khoang-ky { height: 80px; }
        .thanh-nut { margin-bottom: 14px; }
        .thanh-nut button, .thanh-nut a { font: inherit; padding: 6px 14px; margin-right: 8px; cursor: pointer; }
        @media print { .thanh-nut { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    @if ($inTrucTiep)
        <div class="thanh-nut">
            <button type="button" onclick="window.print()">In biên bản</button>
            @if (class_exists(\Dompdf\Dompdf::class))
                <a href="{{ route('chon-de.bien-ban', ['suDung' => $suDung->maSuDung, 'pdf' => 1]) }}">Tải PDF</a>
            @endif
            <a href="{{ route('chon-de.show', $suDung->maSuDung) }}">Quay lại</a>
        </div>
    @endif

    <div class="quoc-hieu">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM<br>Độc lập - Tự do - Hạnh phúc</div>
    <h1>Biên bản chọn đề thi</h1>
    <div class="giua">Số: {{ $soBienBan }}</div>

    <p>Hôm nay, lúc {{ ($thoiGianChon ?? $ngayLap)->format('H:i') }} ngày {{ ($thoiGianChon ?? $ngayLap)->format('d/m/Y') }}, Ban đề thi đã tiến hành chọn ngẫu nhiên đề thi từ ngân hàng đề thi bằng hệ thống, kết quả như sau:</p>

    <table class="thong-tin">
        <tr><td>Học phần</td><td>{{ $hocPhan?->maHocPhan }} - {{ $hocPhan?->tenHocPhan }}</td></tr>
        <tr><td>Học kỳ, năm học</td><td>Học kỳ {{ $suDung->hocKy }}, năm học {{ $suDung->namHoc }}</td></tr>
        <tr><td>Ngày thi</td><td>{{ $suDung->ngaySuDung?->format('d/m/Y') }}</td></tr>
        <tr><td>Hình thức thi</td><td>{{ $deThi->hinhThucThi }}</td></tr>
        <tr><td>Đề thi được chọn</td><td>Đề số {{ $deThi->maDeThi }}@if ($deThi->tenDeThi) - {{ $deThi->tenDeThi }}@endif ({{ $soCau }} câu)</td></tr>
        <tr><td>Người biên soạn</td><td>{{ $deThi->nguoiTao?->hoTen }}</td></tr>
        <tr><td>Phê duyệt đề</td><td>{{ $deThi->nguoiDuyet?->hoTen ?? '-' }}@if ($deThi->ngayDuyet), ngày {{ $deThi->ngayDuyet->format('d/m/Y') }}@endif</td></tr>
        @if ($cacMa)
            <tr><td>Mã đề trắc nghiệm đã tạo</td><td>{{ implode(', ', $cacMa) }}</td></tr>
        @endif
        <tr><td>Cách thực hiện</td><td>Hệ thống chọn ngẫu nhiên một đề đã được phê duyệt, chưa sử dụng trong học kỳ và năm học này. Lần chọn được ghi nhận trong nhật ký hệ thống.</td></tr>
        <tr><td>Người thực hiện chọn</td><td>{{ $nguoiChon ?? '(không rõ)' }}</td></tr>
    </table>

    <p>Biên bản được lập xác nhận việc chọn đề nêu trên và được lưu cùng hồ sơ kỳ thi.</p>

    <table class="ky">
        <tr>
            <td>Người thực hiện<br><em>(ký, ghi rõ họ tên)</em><div class="khoang-ky"></div>{{ $nguoiChon }}</td>
            <td>Thành viên Ban đề thi<br><em>(ký, ghi rõ họ tên)</em><div class="khoang-ky"></div></td>
            <td>Trưởng Ban đề thi<br><em>(ký, ghi rõ họ tên)</em><div class="khoang-ky"></div></td>
        </tr>
    </table>
</body>
</html>
