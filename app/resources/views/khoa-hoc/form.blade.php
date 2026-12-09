@extends('layouts.app')

@section('tieu_de', ($khoaHoc->exists ? 'Sửa' : 'Thêm').' khóa học - Ngân hàng đề thi')

@section('noi_dung')
    <h2>{{ $khoaHoc->exists ? 'Sửa khóa học' : 'Thêm khóa học' }}</h2>
    <div class="the" style="max-width:560px;">
        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0 0 0 18px; padding:0;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ $khoaHoc->exists ? route('khoa-hoc.update', $khoaHoc->getKey()) : route('khoa-hoc.store') }}">
            @csrf
            @if ($khoaHoc->exists) @method('PUT') @endif
            <label for="ten">Tên khóa học</label>
            <input type="text" name="ten" id="ten" value="{{ old('ten', $khoaHoc->tenKhoaHoc) }}" required maxlength="255">
            <div class="hang-nut">
                <button type="submit">Lưu</button>
                <a class="nut nut-xam" href="{{ route('khoa-hoc.index') }}">Hủy</a>
            </div>
        </form>
    </div>
@endsection
