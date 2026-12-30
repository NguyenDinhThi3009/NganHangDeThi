<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>{{ $tieuDe }}</title>
    <style>
        @page { size: A4; margin: 2cm 2cm 2cm 2.5cm; }
        body { font-family: "DejaVu Serif", "Times New Roman", serif; font-size: 11pt; line-height: 1.45; color: #000; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; }
        .giua { text-align: center; }
        .phai { text-align: right; }
        .deu { text-align: justify; }
        .nho { font-size: 10pt; }
        .dau-trang td { padding: 0 6px; }
        .tieu-de { font-weight: bold; font-size: 12pt; }
        .thong-tin { border: 1px solid #000; padding: 6px 10px; margin: 8px 0 10px; }
        .thong-tin div { margin: 2px 0; }
        .de-so { text-align: center; font-weight: bold; margin: 8px 0 10px; }
        .cau { margin-top: 9pt; page-break-inside: avoid; }
        .pa { margin: 1pt 0 1pt 22pt; }
        .luoi th, .luoi td { border: 1px solid #000; padding: 3px 6px; }
        .luoi th { background: #e5e7eb; }
        .ngat { page-break-before: always; }
        .ky td { padding-top: 6px; }
        .o-chon { border: 1px solid #000; width: 22px; height: 18px; text-align: center; padding: 2px; }
        .thanh-cong { background: #eef2ff; padding: 10px 14px; margin-bottom: 16px; font-family: Arial, sans-serif; font-size: 13px; }
        @media print { .thanh-cong { display: none; } }
        @media screen { body { max-width: 760px; margin: 20px auto; padding: 0 16px; } }
    </style>
</head>
<body>
@if ($inTrucTiep)
    <div class="thanh-cong">
        Máy chủ chưa cài thư viện tạo PDF (dompdf), nên đây là bản in của đề.
        Nhấn <strong>Ctrl + P</strong>, chọn máy in <strong>Lưu dưới dạng PDF</strong>.
        <button onclick="window.print()">In / Lưu PDF</button>
    </div>
@endif

@php $dau = true; @endphp
@foreach ($cacDe as $de)
    @php
        $hocKyNamHoc = $de['hoc_ky'] ? "HỌC KỲ {$de['hoc_ky']} - NĂM HỌC {$de['nam_hoc']}" : 'HỌC KỲ ..... - NĂM HỌC .......... - ..........';
        $nhanDe = in_array($de['hinh_thuc'], ['Trắc nghiệm', 'Tự luận + Trắc nghiệm'], true) ? 'Mã đề' : 'ĐỀ SỐ';
    @endphp
    @foreach (($mau === 'ca-hai' ? ['de', 'dap-an'] : [$mau]) as $phan)
        <div @class(['ngat' => ! $dau])>
            @php $dau = false; @endphp

            <table class="dau-trang">
                <tr>
                    <td class="giua nho" style="width:42%;">
                        @if ($de['dai_hoc'] !== '')<strong>{{ mb_strtoupper($de['dai_hoc']) }}</strong><br>@endif
                        <strong>{{ mb_strtoupper($de['truong']) }}</strong><br>
                        @if ($de['khoa'] !== '')<strong>{{ mb_strtoupper($de['khoa']) }}</strong><br>@endif
                        @if ($de['bo_mon'] !== '')<strong>BỘ MÔN {{ mb_strtoupper($de['bo_mon']) }}</strong>@endif
                    </td>
                    <td class="giua nho">
                        <span class="tieu-de">{{ $phan === 'de' ? 'ĐỀ THI KẾT THÚC HỌC PHẦN' : 'ĐÁP ÁN VÀ THANG ĐIỂM' }}</span><br>
                        <strong>{{ $hocKyNamHoc }}</strong>
                    </td>
                </tr>
            </table>

            <div class="thong-tin">
                <div>Mã học phần: <strong>{{ $de['ma_hoc_phan'] }}</strong> &nbsp;&nbsp; Tên Học phần: <strong>{{ $de['hoc_phan'] }}</strong></div>
                <div>
                    Hình thức thi: <strong>{{ $de['hinh_thuc'] }}</strong> &nbsp;&nbsp;
                    {{ $de['hinh_thuc'] === 'Vấn đáp' ? 'Thời gian' : 'Thời gian làm bài' }}: <strong>{{ $de['thoi_gian'] }}</strong> &nbsp;&nbsp;
                    Ngày thi: <strong>{{ $de['ngay_thi'] ?? '..................' }}</strong>
                </div>
                <div>
                    <strong>Không được sử dụng tài liệu</strong> &nbsp;&nbsp; Đề thi có: ..... trang &nbsp;&nbsp;
                    Cấp đào tạo: <strong>{{ $de['cap_dao_tao'] }}</strong>
                </div>
            </div>
            <div class="de-so">{{ $nhanDe }}: {{ $de['ma_de'] }}</div>
            @if ($de['la_ban_nhap'])
                <div class="giua nho"><em>(Bản nháp, chưa được phê duyệt - trạng thái: {{ $de['trang_thai'] }})</em></div>
            @endif

            @if ($phan === 'de')
                <p style="margin:10pt 0;"><em>
                    @if ($de['hinh_thuc'] === 'Trắc nghiệm') Chọn một phương án đúng nhất cho mỗi câu. @endif
                    @if ($de['hinh_thuc'] === 'Tự luận + Trắc nghiệm') Phần I làm tự luận, Phần II chọn một phương án đúng nhất cho mỗi câu. @endif
                    Đề gồm {{ $de['so_cau'] }} câu, thang điểm {{ $de['tong_diem'] }}.
                </em></p>

                @php $phanHienTai = null; @endphp
                @foreach ($de['cau'] as $c)
                    @if ($de['hinh_thuc'] === 'Vấn đáp' && $phanHienTai !== $c['phan'])
                        @php $phanHienTai = $c['phan']; @endphp
                        <p style="margin:14pt 0 2pt;"><strong>{{ $c['phan'] === 1 ? 'Phần 1 - Câu hỏi bắt buộc' : 'Phần 2 - Câu hỏi thêm' }}</strong></p>
                    @endif
                    @if ($de['hinh_thuc'] === 'Tự luận + Trắc nghiệm' && $phanHienTai !== $c['phan'])
                        @php $phanHienTai = $c['phan']; @endphp
                        <p style="margin:14pt 0 2pt;"><strong>{{ $c['phan'] === 1 ? 'Phần I - Tự luận' : 'Phần II - Trắc nghiệm' }}</strong></p>
                    @endif
                    <div class="cau deu">
                        <strong>Câu {{ $c['stt'] }}</strong> <em>({{ $c['diem'] }} điểm).</em> {!! nl2br(e($c['noi_dung'])) !!}
                        @foreach ($c['phuong_an'] as $pa)
                            <div class="pa">{{ $pa['nhan'] }}. {{ $pa['noi_dung'] }}</div>
                        @endforeach
                    </div>
                @endforeach

                <p style="margin-top:16pt;"><strong><u>Ghi chú:</u></strong></p>
                <p style="margin:2pt 0;">+ Cán bộ coi thi không giải thích gì thêm.</p>
                <p style="margin:2pt 0;">+ Những yêu cầu khác của GV đối với sinh viên (nếu có).</p>

                <p class="giua" style="margin-top:18pt;"><strong>--- HẾT ---</strong></p>
                <table class="ky">
                    <tr>
                        <td class="giua" style="width:50%;"><strong>Giảng viên ra đề</strong><br><span class="nho">(ký, ghi rõ họ tên)</span><br><br><br>{{ $de['nguoi_bien_soan'] }}</td>
                        <td class="giua"><strong>Duyệt đề</strong><br><span class="nho">(ký, ghi rõ họ tên)</span></td>
                    </tr>
                </table>

                @if ($de['hinh_thuc'] === 'Trắc nghiệm')
                    <div class="ngat">
                        @include('xuat.phieu-tra-loi', ['de' => $de])
                    </div>
                @elseif ($de['hinh_thuc'] === 'Tự luận + Trắc nghiệm')
                    {{-- Phiếu trả lời chỉ dành cho Phần II - Trắc nghiệm, không gồm câu Tự luận --}}
                    <div class="ngat">
                        @include('xuat.phieu-tra-loi', ['de' => ['so_cau' => count(array_filter($de['cau'], fn ($c) => (int) ($c['phan'] ?? 0) === 2))] + $de])
                    </div>
                @elseif ($de['hinh_thuc'] === 'Vấn đáp')
                    <div class="ngat">
                        @include('xuat.phieu-cham-van-dap', ['de' => $de])
                    </div>
                @endif
            @else
                <p class="giua nho"><em>Tài liệu lưu hành nội bộ, chỉ dùng cho chấm thi và phúc khảo.</em></p>

                @if ($de['hinh_thuc'] === 'Trắc nghiệm')
                    @include('xuat._dap-an-trac-nghiem', ['cau' => $de['cau']])
                @elseif ($de['hinh_thuc'] === 'Tự luận + Trắc nghiệm')
                    <p style="margin:14pt 0 2pt;"><strong>Phần I - Tự luận</strong></p>
                    @foreach (array_filter($de['cau'], fn ($c) => (int) ($c['phan'] ?? 0) === 1) as $c)
                        @include('xuat._dap-an-tu-luan-mot-cau', ['c' => $c])
                    @endforeach

                    <p style="margin:14pt 0 2pt;"><strong>Phần II - Trắc nghiệm</strong></p>
                    @include('xuat._dap-an-trac-nghiem', ['cau' => array_filter($de['cau'], fn ($c) => (int) ($c['phan'] ?? 0) === 2)])
                @else
                    @php $phanHienTai = null; @endphp
                    @foreach ($de['cau'] as $c)
                        @if ($de['hinh_thuc'] === 'Vấn đáp' && $phanHienTai !== $c['phan'])
                            @php $phanHienTai = $c['phan']; @endphp
                            <p style="margin:14pt 0 2pt;"><strong>{{ $c['phan'] === 1 ? 'Phần 1 - Câu hỏi bắt buộc' : 'Phần 2 - Câu hỏi thêm' }}</strong></p>
                        @endif
                        @include('xuat._dap-an-tu-luan-mot-cau', ['c' => $c])
                    @endforeach
                @endif
                <p style="margin-top:12pt;"><strong>Tổng điểm: {{ $de['tong_diem'] }}</strong></p>
            @endif
        </div>
    @endforeach
@endforeach
</body>
</html>
