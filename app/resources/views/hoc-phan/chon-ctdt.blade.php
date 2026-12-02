@extends('layouts.app')

@section('tieu_de', 'Thêm học phần - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('hoc-phan.index') }}">&larr; Danh sách học phần</a></p>
    <div class="the">
        <h2>Thêm học phần</h2>
        @if ($ctdts->isEmpty())
            <div class="canh-bao">Chưa có chương trình đào tạo nào. Hãy <a href="{{ route('chuong-trinh.create') }}">tạo chương trình đào tạo</a> (kèm PLO) trước.</div>
        @else
            <form method="GET" action="{{ route('hoc-phan.tao') }}">
                <label for="ctdt">Chọn chương trình đào tạo của học phần</label>
                <select id="ctdt" name="ctdt" required>
                    @foreach ($ctdts as $c)
                        <option value="{{ $c->maChuongTrinhDaoTao }}">{{ $c->tenChuongTrinhDaoTao }}</option>
                    @endforeach
                </select>
                <div class="ghi-chu">Chương trình đào tạo quyết định danh sách PLO dùng cho ma trận học phần - PLO và CLO, và không đổi được sau khi tạo.</div>
                <div class="hang-nut"><button type="submit">Tiếp tục</button></div>
            </form>
        @endif
    </div>
@endsection
