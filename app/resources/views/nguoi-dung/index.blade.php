@extends('layouts.app')

@section('tieu_de', 'Quản lý người dùng - Ngân hàng đề thi')

@section('noi_dung')
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Quản lý người dùng</h2>
        <a class="nut" href="{{ route('nguoi-dung.create') }}">+ Thêm tài khoản</a>
    </div>

    @if (session('mat_khau_tam'))
        @php($mk = session('mat_khau_tam'))
        <div class="canh-bao">
            Mật khẩu tạm của <strong>{{ $mk['email'] }}</strong>: <code style="font-size:16px; user-select:all;">{{ $mk['mat_khau'] }}</code><br>
            <span class="ghi-chu">Chỉ hiển thị một lần, hãy chuyển cho người dùng. {{ $mk['da_gui'] ? 'Hệ thống cũng đã gửi email thông báo.' : 'Chưa gửi được email thông báo (kiểm tra cấu hình MAIL trong .env).' }}</span>
        </div>
    @endif

    <form method="GET" class="the" style="display:flex; gap:10px; align-items:end; margin-bottom:14px;">
        <div style="flex:2;"><label style="margin-top:0;">Tìm theo tên hoặc email</label><input type="text" name="q" value="{{ $tuKhoa }}"></div>
        <div style="flex:1;"><label style="margin-top:0;">Vai trò</label>
            <select name="vai_tro"><option value="">Tất cả</option>
                @foreach ($vaiTros as $v)<option value="{{ $v->maVaiTro }}" @selected((string) $locVaiTro === (string) $v->maVaiTro)>{{ $v->tenVaiTro }}</option>@endforeach
            </select></div>
        <div style="flex:1;"><label style="margin-top:0;">Trạng thái</label>
            <select name="trang_thai"><option value="">Tất cả</option>
                @foreach (['Hoạt động', 'Khóa'] as $t)<option value="{{ $t }}" @selected($locTrangThai === $t)>{{ $t }}</option>@endforeach
            </select></div>
        <button type="submit">Lọc</button>
    </form>

    <table>
        <thead><tr><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Bộ môn</th><th>Học vị</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
            @forelse ($nguoiDungs as $n)
                <tr>
                    <td>{{ $n->hoTen }}</td>
                    <td>{{ $n->email }}</td>
                    <td>{{ $n->vaiTro?->tenVaiTro }}</td>
                    <td>{{ $n->boMon?->tenBoMon ?? '—' }}</td>
                    <td>{{ $n->trinhDoHocVi ?: '—' }}</td>
                    <td>@if ($n->trangThai === 'Hoạt động') Hoạt động @else <span style="color:var(--do);">Khóa</span> @endif</td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a class="nut nut-nho nut-xam" href="{{ route('nguoi-dung.edit', $n->maNguoiDung) }}">Sửa</a>
                            @if (! $n->is(auth()->user()))
                                <form method="POST" action="{{ route('nguoi-dung.trang-thai', $n->maNguoiDung) }}" onsubmit="return confirm('{{ $n->trangThai === 'Hoạt động' ? 'Khóa' : 'Mở khóa' }} tài khoản này?');">
                                    @csrf
                                    <button type="submit" class="nut-nho">{{ $n->trangThai === 'Hoạt động' ? 'Khóa' : 'Mở khóa' }}</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('nguoi-dung.mat-khau', $n->maNguoiDung) }}" onsubmit="return confirm('Đặt lại mật khẩu cho tài khoản này?');">
                                @csrf
                                <button type="submit" class="nut-nho nut-xam">Đặt lại MK</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="ghi-chu">Không có tài khoản phù hợp.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($nguoiDungs->hasPages())
        <div style="margin-top:12px; display:flex; gap:14px; align-items:center;">
            @if ($nguoiDungs->previousPageUrl())<a href="{{ $nguoiDungs->previousPageUrl() }}">&laquo; Trước</a>@endif
            <span class="ghi-chu">Trang {{ $nguoiDungs->currentPage() }}/{{ $nguoiDungs->lastPage() }} ({{ $nguoiDungs->total() }} tài khoản)</span>
            @if ($nguoiDungs->nextPageUrl())<a href="{{ $nguoiDungs->nextPageUrl() }}">Sau &raquo;</a>@endif
        </div>
    @endif
@endsection
