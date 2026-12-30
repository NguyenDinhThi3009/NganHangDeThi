<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>{{ $soBienBan }} - Biên bản bốc thăm đề thi</title>
    <style>
        body { font-family: "DejaVu Serif", "Times New Roman", serif; font-size: 13px; line-height: 1.55; color: #000; margin: 28px 40px; }
        h1 { text-align: center; font-size: 16px; margin: 10px 0 4px; text-transform: uppercase; }
        .giua { text-align: center; }
        .quoc-hieu { text-align: center; font-weight: bold; line-height: 1.3; }
        table.dau-trang { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        table.dau-trang td { vertical-align: top; padding: 0 6px; }
        table.de { width: 100%; border-collapse: collapse; margin: 12px 0; }
        table.de th, table.de td { border: 1px solid #444; padding: 6px 8px; vertical-align: middle; text-align: center; }
        table.de th { background: #e5e7eb; font-weight: bold; }
        table.de td.trai { text-align: left; }
        table.ky { width: 100%; margin-top: 26px; text-align: center; border-collapse: collapse; }
        table.ky td { width: 33%; vertical-align: top; padding: 4px; }
        .khoang-ky { height: 80px; }
        .ban-de-thi div { margin: 2px 0; }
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

    <table class="dau-trang">
        <tr>
            <td class="giua" style="width:45%;">
                @if ($daiHoc !== '')<strong>{{ mb_strtoupper($daiHoc) }}</strong><br>@endif
                <strong>{{ mb_strtoupper($tenTruong) }}</strong>
            </td>
            <td class="quoc-hieu">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM<br>Độc lập - Tự do - Hạnh phúc</td>
        </tr>
    </table>

    <h1>Biên bản bốc thăm đề thi kết thúc học phần</h1>
    <div class="giua">Số: {{ $soBienBan }}</div>
    <div class="giua">Học kỳ {{ $suDung->hocKy }} - Năm học {{ $suDung->namHoc }}</div>

    <p style="margin-top:14px;">Hôm nay, lúc {{ ($thoiGianChon ?? $ngayLap)->format('H:i') }} ngày {{ ($thoiGianChon ?? $ngayLap)->format('d/m/Y') }}, Ban đề thi gồm:</p>
    <div class="ban-de-thi">
        <div>Trưởng Ban đề thi: <strong>{{ $banDeThi['truong_ban'] ?: '.........................................' }}</strong></div>
        @forelse ($banDeThi['thanh_vien'] ?? [] as $tv)
            <div>Thành viên: <strong>{{ $tv }}</strong></div>
        @empty
            <div>Thành viên: <strong>.........................................</strong></div>
        @endforelse
        <div>Thư ký: <strong>{{ $banDeThi['thu_ky'] ?: '.........................................' }}</strong></div>
    </div>

    <p>đã tiến hành bốc thăm ngẫu nhiên đề thi từ ngân hàng đề thi bằng hệ thống, kết quả như sau:</p>

    <table class="de">
        <tr>
            <th rowspan="2" style="width:30px;">STT</th>
            <th rowspan="2" style="width:90px;">Mã HP</th>
            <th rowspan="2">Học phần</th>
            <th colspan="2">Đề chính thức</th>
            <th colspan="2">Đề dự phòng</th>
        </tr>
        <tr>
            <th style="width:40px;">SL</th>
            <th>Mã đề thi</th>
            <th style="width:40px;">SL</th>
            <th>Mã đề thi</th>
        </tr>
        <tr>
            <td>1</td>
            <td>{{ $hocPhan?->maHocPhan }}</td>
            <td class="trai">{{ $hocPhan?->tenHocPhan }} ({{ $deThi->hinhThucThi }}, {{ $soCau }} câu)</td>
            <td>{{ $cacMa ? count($cacMa) : 1 }}</td>
            <td>{{ $cacMa ? implode(', ', $cacMa) : 'Đề số '.$deThi->maDeThi }}</td>
            <td>{{ $deDuPhong ? ($cacMaDuPhong ? count($cacMaDuPhong) : 1) : '' }}</td>
            <td>{{ $deDuPhong ? ($cacMaDuPhong ? implode(', ', $cacMaDuPhong) : 'Đề số '.$deDuPhong->maDeThi) : '' }}</td>
        </tr>
    </table>
    <p>Danh sách có 1 học phần./.</p>

    <table class="dau-trang">
        <tr>
            <td style="width:50%;">
                <strong>Ngày thi:</strong> {{ $suDung->ngaySuDung?->format('d/m/Y') }}<br>
                <strong>Người biên soạn đề:</strong> {{ $deThi->nguoiTao?->hoTen }}<br>
                <strong>Phê duyệt đề:</strong> {{ $deThi->nguoiDuyet?->hoTen ?? '-' }}@if ($deThi->ngayDuyet), ngày {{ $deThi->ngayDuyet->format('d/m/Y') }}@endif
            </td>
            <td>
                <strong>Cách thực hiện:</strong> Hệ thống chọn ngẫu nhiên một đề đã được phê duyệt, chưa sử dụng trong học kỳ và năm học này. Lần chọn được ghi nhận trong nhật ký hệ thống.<br>
                <strong>Người thực hiện bốc thăm:</strong> {{ $nguoiChon ?? '(không rõ)' }}
            </td>
        </tr>
    </table>

    <table class="ky">
        <tr>
            <td><strong>Thư ký</strong><br><em>(ký, ghi rõ họ tên)</em><div class="khoang-ky"></div>{{ $banDeThi['thu_ky'] ?? '' }}</td>
            <td><strong>Thành viên</strong><br><em>(ký, ghi rõ họ tên)</em><div class="khoang-ky"></div></td>
            <td><strong>Trưởng Ban đề thi</strong><br><em>(ký, ghi rõ họ tên)</em><div class="khoang-ky"></div>{{ $banDeThi['truong_ban'] ?? '' }}</td>
        </tr>
    </table>
</body>
</html>
