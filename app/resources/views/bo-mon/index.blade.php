@extends('layouts.app')

@section('tieu_de', 'Bộ môn - Ngân hàng đề thi')

@section('noi_dung')
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Bộ môn</h2>
        <a class="nut" href="{{ route('bo-mon.create') }}">+ Thêm bộ môn</a>
    </div>
    @if ($chuaGan > 0)
        <div class="canh-bao">Có {{ $chuaGan }} học phần chưa thuộc bộ môn nào. Hãy chọn "Gán học phần" ở bộ môn tương ứng để Trưởng bộ môn phân công được.</div>
    @endif
    <table>
        <thead><tr><th>Tên bộ môn</th><th>Khoa</th><th>Số ngành</th><th>Số học phần</th><th>Số người dùng</th><th></th></tr></thead>
        <tbody>
            @forelse ($boMons as $b)
                <tr>
                    <td>{{ $b->tenBoMon }}</td>
                    <td>{{ $b->khoa?->tenKhoa }}</td>
                    <td>{{ $b->nganhs_count }}</td>
                    <td>{{ $b->hoc_phans_count }}</td>
                    <td>{{ $b->nguoi_dungs_count }}</td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a class="nut nut-nho" href="{{ route('bo-mon.hoc-phan', $b->maBoMon) }}">Gán học phần</a>
                            <a class="nut nut-nho nut-xam" href="{{ route('bo-mon.edit', $b->maBoMon) }}">Sửa</a>
                            <form method="POST" action="{{ route('bo-mon.destroy', $b->maBoMon) }}" onsubmit="return confirm('Xóa bộ môn này?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="nut-nho nut-xam">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="ghi-chu">Chưa có bộ môn nào.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
