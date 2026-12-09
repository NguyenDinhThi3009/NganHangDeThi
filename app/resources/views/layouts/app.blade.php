@php
    $nguoiDung = auth()->user();
    $vaiTro = $nguoiDung->vaiTro->tenVaiTro;
    $co = fn (array $dsVaiTro) => in_array($vaiTro, $dsVaiTro, true);

    // Biểu tượng (nét đơn giản, 24x24)
    $bieuTuong = [
        'nha' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'tai-lieu' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/>',
        'cau-hoi' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .9-1 1.7"/><path d="M12 17h.01"/>',
        'ma-tran' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/>',
        'de-thi' => '<path d="M4 4h12l4 4v12H4z"/><path d="M8 12h8M8 16h5"/>',
        'phan-bien' => '<path d="M21 12a8 8 0 0 1-11.5 7.2L4 21l1.8-5.5A8 8 0 1 1 21 12z"/>',
        'phan-cong' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M17 11l2 2 3-4"/>',
        'ngan-hang' => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6"/><path d="M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
        'chon-de' => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 12l3 3 5-6"/>',
        'phe-duyet' => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2.2 2.2L15.5 10"/>',
        'chuong-trinh' => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.4 2.7 3 6 3s6-1.6 6-3v-4.5"/>',
        'hoc-phan' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/>',
        'khoa' => '<path d="M3 21h18M6 21V10l6-5 6 5v11"/><path d="M10 21v-5h4v5"/>',
        'nganh' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'khoa-hoc' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'bo-mon' => '<path d="M3 21h18M5 21V8l7-4 7 4v13"/><path d="M9 21v-6h6v6M9 11h.01M15 11h.01"/>',
        'nguoi-dung' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M17 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-3.5-5.8"/>',
        'mau-prompt' => '<path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z"/>',
        'nhat-ky' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];

    $menu = [
        ['Tổng quan', [
            ['trang-chu', 'Trang chủ', 'nha', 'trang-chu', null],
        ]],
        ['Soạn đề', [
            ['tai-lieu.index', 'Tài liệu', 'tai-lieu', 'tai-lieu.*', ['Giảng viên', 'Quản trị viên', 'Phòng ĐT&ĐBCLGD']],
            ['cau-hoi.index', 'Câu hỏi', 'cau-hoi', 'cau-hoi.*', ['Giảng viên', 'Quản trị viên']],
            ['ma-tran.index', 'Ma trận đề', 'ma-tran', 'ma-tran.*', ['Giảng viên', 'Quản trị viên']],
            ['de-thi.index', 'Đề thi', 'de-thi', 'de-thi.*', ['Giảng viên', 'Quản trị viên']],
        ]],
        ['Thẩm định & duyệt', [
            ['phan-bien.index', 'Phản biện đề', 'phan-bien', 'phan-bien.*', ['Giảng viên', 'Trưởng bộ môn']],
            ['phe-duyet.index', 'Phê duyệt đề', 'phe-duyet', 'phe-duyet.*', ['Trưởng bộ môn']],
            ['phan-cong.index', 'Phân công học phần', 'phan-cong', 'phan-cong.*', ['Trưởng bộ môn', 'Quản trị viên']],
            ['ngan-hang.index', 'Ngân hàng đề thi', 'ngan-hang', 'ngan-hang.*', ['Phòng ĐT&ĐBCLGD', 'Quản trị viên']],
            ['chon-de.index', 'Chọn đề thi', 'chon-de', 'chon-de.*', ['Phòng ĐT&ĐBCLGD', 'Quản trị viên']],
        ]],
        ['Quản trị', [
            ['khoa.index', 'Khoa', 'khoa', 'khoa.*', ['Quản trị viên']],
            ['bo-mon.index', 'Bộ môn', 'bo-mon', 'bo-mon.*', ['Quản trị viên']],
            ['nganh.index', 'Ngành', 'nganh', 'nganh.*', ['Quản trị viên']],
            ['khoa-hoc.index', 'Khóa học', 'khoa-hoc', 'khoa-hoc.*', ['Quản trị viên']],
            ['chuong-trinh.index', 'Chương trình đào tạo', 'chuong-trinh', 'chuong-trinh.*', ['Quản trị viên']],
            ['hoc-phan.index', 'Học phần', 'hoc-phan', 'hoc-phan.*', ['Quản trị viên']],
            ['nguoi-dung.index', 'Người dùng', 'nguoi-dung', 'nguoi-dung.*', ['Quản trị viên']],
            ['mau-prompt.index', 'Mẫu prompt', 'mau-prompt', 'mau-prompt.*', ['Quản trị viên']],
            ['nhat-ky.index', 'Nhật ký', 'nhat-ky', 'nhat-ky.*', ['Quản trị viên']],
        ]],
    ];

    $chuCai = mb_strtoupper(mb_substr(trim((string) $nguoiDung->hoTen), 0, 1)) ?: '?';
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieu_de', 'Ngân hàng đề thi')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/giao-dien.css') }}?v={{ @filemtime(public_path('css/giao-dien.css')) }}">
    @stack('head')
</head>
<body>
    <div class="khung-trang">
        <aside class="thanh-ben" id="thanh-ben">
            <a class="thuong-hieu" href="{{ route('trang-chu') }}">
                <span class="logo">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.4 2.7 3 6 3s6-1.6 6-3v-4.5"/></svg>
                </span>
                <span>Ngân hàng đề thi<small>Thẩm định &amp; sinh đề</small></span>
            </a>
            <nav class="menu">
                @foreach ($menu as [$tenNhom, $muc])
                    @php $hienThi = array_filter($muc, fn ($m) => $m[4] === null || $co($m[4])); @endphp
                    @if ($hienThi)
                        @if ($tenNhom !== 'Tổng quan')<div class="menu-nhom">{{ $tenNhom }}</div>@endif
                        @foreach ($hienThi as [$tuyen, $nhan, $icon, $mau])
                            <a href="{{ route($tuyen) }}" class="{{ request()->routeIs($mau) ? 'dang-chon' : '' }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true">{!! $bieuTuong[$icon] !!}</svg>
                                {{ $nhan }}
                            </a>
                        @endforeach
                    @endif
                @endforeach
            </nav>
        </aside>
        <div class="lop-phu" onclick="document.body.classList.remove('mo-menu')"></div>

        <div class="vung-chinh">
            <header class="thanh-tren">
                <button type="button" class="nut-menu" aria-label="Mở menu" onclick="document.body.classList.toggle('mo-menu')">
                    <svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="nguoi-dung-tren">
                    <div class="avatar">{{ $chuCai }}</div>
                    <div class="thong-tin-tk"><b>{{ $nguoiDung->hoTen }}</b><span>{{ $vaiTro }}</span></div>
                    <a class="lien-ket-phu" href="{{ route('doi-mat-khau') }}">Đổi mật khẩu</a>
                    <form method="POST" action="{{ route('dang-xuat') }}">
                        @csrf
                        <button type="submit" class="nut-xam">Đăng xuất</button>
                    </form>
                </div>
            </header>
            <main>
                @if (session('thanh_cong'))
                    <div class="thanh-cong">{{ session('thanh_cong') }}</div>
                @endif
                @if (session('canh_bao'))
                    <div class="canh-bao">{{ session('canh_bao') }}</div>
                @endif
                @if (session('loi'))
                    <div class="loi-khung">{{ session('loi') }}</div>
                @endif
                @yield('noi_dung')
            </main>
        </div>
    </div>

    <script>
        // Gắn huy hiệu màu cho các ô chỉ chứa trạng thái (không đổi nội dung/logic phía server)
        (function () {
            var map = {
                'Nháp': 'xam', 'Chờ xử lý': 'xam', 'Chờ duyệt': 'vang', 'Chờ phản biện': 'vang',
                'Đang xử lý': 'xanh', 'Đang đọc': 'xanh', 'Đang sinh': 'xanh', 'Đang thẩm định': 'xanh', 'Đang hiệu lực': 'xanh',
                'Đã duyệt': 'la', 'Hoàn tất': 'la', 'Hoạt động': 'la', 'Đã xử lý': 'la', 'Đã chốt': 'la',
                'Từ chối': 'do', 'Lỗi': 'do', 'Khóa': 'do'
            };
            document.querySelectorAll('td').forEach(function (td) {
                if (td.children.length) return;
                var t = td.textContent.trim();
                if (map[t]) td.innerHTML = '<span class="huy-hieu ' + map[t] + '">' + t + '</span>';
            });
        })();
    </script>
</body>
</html>
