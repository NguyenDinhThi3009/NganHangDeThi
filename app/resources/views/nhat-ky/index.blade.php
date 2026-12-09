@extends('layouts.app')

@section('tieu_de', 'Nhật ký hệ thống - Ngân hàng đề thi')

@section('noi_dung')
    <h2>Nhật ký hệ thống</h2>

    <div style="display:flex; gap:8px; margin-bottom:12px;">
        <a class="nut {{ $loai === 'thao-tac' ? '' : 'nut-xam' }}" href="{{ route('nhat-ky.index', ['loai' => 'thao-tac']) }}">Thao tác người dùng</a>
        <a class="nut {{ $loai === 'llm' ? '' : 'nut-xam' }}" href="{{ route('nhat-ky.index', ['loai' => 'llm']) }}">Gọi LLM</a>
    </div>

    @if ($errors->any())
        <div class="loi-khung">@foreach ($errors->all() as $l){{ $l }} @endforeach</div>
    @endif

    <form method="GET" class="the" style="display:flex; flex-wrap:wrap; gap:10px; align-items:end; margin-bottom:14px;">
        <input type="hidden" name="loai" value="{{ $loai }}">
        <div style="flex:1; min-width:170px;"><label style="margin-top:0;">Người dùng</label>
            <select name="nguoi_dung"><option value="">Tất cả</option>
                @foreach ($nguoiDungs as $n)<option value="{{ $n->maNguoiDung }}" @selected((string) request('nguoi_dung') === (string) $n->maNguoiDung)>{{ $n->hoTen }}</option>@endforeach
            </select></div>
        @if ($loai === 'thao-tac')
            <div style="flex:1; min-width:150px;"><label style="margin-top:0;">Hành động</label>
                <select name="hanh_dong"><option value="">Tất cả</option>@foreach ($hanhDongs as $v)<option value="{{ $v }}" @selected(request('hanh_dong') === $v)>{{ $v }}</option>@endforeach</select></div>
            <div style="flex:1; min-width:150px;"><label style="margin-top:0;">Đối tượng</label>
                <select name="doi_tuong"><option value="">Tất cả</option>@foreach ($doiTuongs as $v)<option value="{{ $v }}" @selected(request('doi_tuong') === $v)>{{ $v }}</option>@endforeach</select></div>
            <div style="flex:1; min-width:150px;"><label style="margin-top:0;">Từ khóa trong chi tiết</label><input type="text" name="q" value="{{ $tuKhoa }}"></div>
        @else
            <div style="flex:1; min-width:130px;"><label style="margin-top:0;">Loại tác vụ</label>
                <select name="tac_vu"><option value="">Tất cả</option>@foreach ($tacVus as $v)<option value="{{ $v }}" @selected(request('tac_vu') === $v)>{{ $v }}</option>@endforeach</select></div>
            <div style="flex:1; min-width:130px;"><label style="margin-top:0;">Mô hình</label>
                <select name="model"><option value="">Tất cả</option>@foreach ($models as $v)<option value="{{ $v }}" @selected(request('model') === $v)>{{ $v }}</option>@endforeach</select></div>
            <div style="flex:1; min-width:120px;"><label style="margin-top:0;">Trạng thái</label>
                <select name="trang_thai"><option value="">Tất cả</option>@foreach ($trangThais as $v)<option value="{{ $v }}" @selected(request('trang_thai') === $v)>{{ $v }}</option>@endforeach</select></div>
        @endif
        <div><label style="margin-top:0;">Từ ngày</label><input type="date" name="tu_ngay" value="{{ request('tu_ngay') }}"></div>
        <div><label style="margin-top:0;">Đến ngày</label><input type="date" name="den_ngay" value="{{ request('den_ngay') }}"></div>
        <button type="submit">Lọc</button>
        <a class="nut nut-xam" href="{{ route('nhat-ky.index', ['loai' => $loai]) }}">Xóa lọc</a>
    </form>

    @if ($loai === 'llm')
        <p class="ghi-chu">Tổng theo bộ lọc: <strong>{{ number_format($tong->so_lan, 0, ',', '.') }}</strong> lần gọi · token vào <strong>{{ number_format($tong->vao, 0, ',', '.') }}</strong> · token ra <strong>{{ number_format($tong->ra, 0, ',', '.') }}</strong> · thời gian xử lý trung bình <strong>{{ number_format($tong->tb_ms / 1000, 1, ',', '.') }} giây</strong></p>
        <table>
            <thead><tr><th>Thời gian</th><th>Người dùng</th><th>Tác vụ</th><th>Mô hình</th><th>Token vào</th><th>Token ra</th><th>Thời gian xử lý</th><th>Trạng thái</th></tr></thead>
            <tbody>
                @forelse ($ban as $b)
                    <tr>
                        <td>{{ $b->ngayTao?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $b->nguoiDung?->hoTen ?? '—' }}</td>
                        <td>{{ $b->loaiTacVu }}</td>
                        <td>{{ $b->tenModel }}</td>
                        <td>{{ number_format($b->soTokenVao, 0, ',', '.') }}</td>
                        <td>{{ number_format($b->soTokenRa, 0, ',', '.') }}</td>
                        <td>{{ number_format($b->thoiGianXuLyMs / 1000, 1, ',', '.') }} giây</td>
                        <td>
                            @if ($b->thongBaoLoi)
                                <details><summary style="cursor:pointer; color:var(--do);">{{ $b->trangThai }}</summary><div style="max-width:380px; white-space:pre-wrap; margin-top:4px;">{{ $b->thongBaoLoi }}</div></details>
                            @else
                                {{ $b->trangThai }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="ghi-chu">Không tìm thấy kết quả.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table>
            <thead><tr><th style="width:150px;">Thời gian</th><th>Người dùng</th><th>Hành động</th><th>Đối tượng</th><th>Chi tiết</th></tr></thead>
            <tbody>
                @forelse ($ban as $b)
                    <tr>
                        <td>{{ $b->thoiGian?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $b->nguoiDung?->hoTen ?? '—' }}</td>
                        <td>{{ $b->hanhDong }}</td>
                        <td>{{ $b->doiTuongTacDong }}@if ($b->maDoiTuong) #{{ $b->maDoiTuong }}@endif</td>
                        <td>
                            @if ($b->chiTiet && mb_strlen($b->chiTiet) > 80)
                                <details><summary style="cursor:pointer;">{{ \Illuminate\Support\Str::limit($b->chiTiet, 80) }}</summary><div style="white-space:pre-wrap; margin-top:4px;">{{ $b->chiTiet }}</div></details>
                            @else
                                {{ $b->chiTiet ?: '—' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="ghi-chu">Không tìm thấy kết quả.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if ($ban->hasPages())
        <div style="margin-top:12px; display:flex; gap:14px; align-items:center;">
            @if ($ban->previousPageUrl())<a href="{{ $ban->previousPageUrl() }}">&laquo; Trước</a>@endif
            <span class="ghi-chu">Trang {{ $ban->currentPage() }}/{{ $ban->lastPage() }} ({{ number_format($ban->total(), 0, ',', '.') }} bản ghi)</span>
            @if ($ban->nextPageUrl())<a href="{{ $ban->nextPageUrl() }}">Sau &raquo;</a>@endif
        </div>
    @endif
@endsection
