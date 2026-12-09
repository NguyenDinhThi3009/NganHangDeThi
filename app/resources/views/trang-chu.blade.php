@extends('layouts.app')

@section('tieu_de', 'Trang chủ - Ngân hàng đề thi')

@section('noi_dung')
    <div class="the" style="background:linear-gradient(135deg,#eaf2fd 0%,#ffffff 70%); border-color:#cfe0f6;">
        <h2 style="font-size:24px;">Xin chào, {{ auth()->user()->hoTen }} 👋</h2>
        <p class="ghi-chu" style="font-size:14px; margin:0;">Vai trò: <span class="huy-hieu xanh">{{ auth()->user()->vaiTro->tenVaiTro }}</span></p>
    </div>

    @php
        $vt = auth()->user()->vaiTro->tenVaiTro;
        $lien = [];
        if (in_array($vt, ['Giảng viên', 'Quản trị viên', 'Phòng ĐT&ĐBCLGD'], true)) {
            $lien[] = [route('tai-lieu.index'), 'Tài liệu học phần', 'Tải lên và quản lý tài liệu phục vụ sinh câu hỏi'];
        }
        if ($vt === 'Quản trị viên') {
            $lien[] = [route('quan-tri'), 'Khu vực Quản trị viên', 'Thử phân quyền và các thiết lập hệ thống'];
        }
    @endphp
    @if ($lien)
        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:16px; margin-top:18px;">
            @foreach ($lien as [$url, $tieu, $mo])
                <a href="{{ $url }}" class="the" style="display:block; color:inherit; transition:box-shadow .15s, border-color .15s;"
                   onmouseover="this.style.borderColor='#9fc0f3'" onmouseout="this.style.borderColor=''">
                    <strong style="color:var(--xanh-dam); font-size:15px;">{{ $tieu }} →</strong>
                    <div class="ghi-chu" style="margin-top:4px;">{{ $mo }}</div>
                </a>
            @endforeach
        </div>
    @endif
@endsection
