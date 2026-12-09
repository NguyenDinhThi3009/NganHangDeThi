@extends('layouts.app')

@section('tieu_de', 'Khóa học - Ngân hàng đề thi')

@section('noi_dung')
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Khóa học</h2>
        <a class="nut" href="{{ route('khoa-hoc.create') }}">+ Thêm khóa học</a>
    </div>
    <table>
        <thead><tr><th>Tên khóa học</th><th>Số chương trình áp dụng</th><th></th></tr></thead>
        <tbody>
            @forelse ($ds as $b)
                <tr>
                    <td>{{ $b->tenKhoaHoc }}</td>
                    <td>{{ $b->chuong_trinhs_count }}</td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a class="nut nut-nho nut-xam" href="{{ route('khoa-hoc.edit', $b->getKey()) }}">Sửa</a>
                            <form method="POST" action="{{ route('khoa-hoc.destroy', $b->getKey()) }}" onsubmit="return confirm('Xóa khóa học này?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="nut-nho nut-xam">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="ghi-chu">Chưa có khóa học nào.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
