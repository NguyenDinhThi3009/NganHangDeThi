@extends('layouts.app')

@section('tieu_de', 'Khoa - Ngân hàng đề thi')

@section('noi_dung')
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Khoa</h2>
        <a class="nut" href="{{ route('khoa.create') }}">+ Thêm khoa</a>
    </div>
    <table>
        <thead><tr><th>Tên khoa</th><th>Số bộ môn</th><th></th></tr></thead>
        <tbody>
            @forelse ($ds as $b)
                <tr>
                    <td>{{ $b->tenKhoa }}</td>
                    <td>{{ $b->bo_mons_count }}</td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a class="nut nut-nho nut-xam" href="{{ route('khoa.edit', $b->getKey()) }}">Sửa</a>
                            <form method="POST" action="{{ route('khoa.destroy', $b->getKey()) }}" onsubmit="return confirm('Xóa khoa này?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="nut-nho nut-xam">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="ghi-chu">Chưa có khoa nào.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
