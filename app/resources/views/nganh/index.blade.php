@extends('layouts.app')

@section('tieu_de', 'Ngành - Ngân hàng đề thi')

@section('noi_dung')
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Ngành</h2>
        <a class="nut" href="{{ route('nganh.create') }}">+ Thêm ngành</a>
    </div>
    <table>
        <thead><tr><th>Mã ngành</th><th>Tên ngành</th><th>Bộ môn</th><th>Khoa</th><th>Số chương trình</th><th></th></tr></thead>
        <tbody>
            @forelse ($ds as $n)
                <tr>
                    <td>{{ $n->maSoNganh }}</td>
                    <td>{{ $n->tenNganh }}</td>
                    <td>{{ $n->boMon?->tenBoMon }}</td>
                    <td>{{ $n->boMon?->khoa?->tenKhoa }}</td>
                    <td>{{ $n->chuong_trinhs_count }}</td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a class="nut nut-nho nut-xam" href="{{ route('nganh.edit', $n->maNganh) }}">Sửa</a>
                            <form method="POST" action="{{ route('nganh.destroy', $n->maNganh) }}" onsubmit="return confirm('Xóa ngành này?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="nut-nho nut-xam">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="ghi-chu">Chưa có ngành nào.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
