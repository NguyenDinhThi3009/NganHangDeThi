@extends('layouts.app')

@section('tieu_de', ($khoa->exists ? 'Sửa' : 'Thêm').' khoa - Ngân hàng đề thi')

@section('noi_dung')
    <h2>{{ $khoa->exists ? 'Sửa khoa' : 'Thêm khoa' }}</h2>
    <div class="the" style="max-width:560px;">
        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0 0 0 18px; padding:0;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ $khoa->exists ? route('khoa.update', $khoa->getKey()) : route('khoa.store') }}">
            @csrf
            @if ($khoa->exists) @method('PUT') @endif
            <label for="ten">Tên khoa</label>
            <input type="text" name="ten" id="ten" value="{{ old('ten', $khoa->tenKhoa) }}" required maxlength="255">
            <div class="hang-nut">
                <button type="submit">Lưu</button>
                <a class="nut nut-xam" href="{{ route('khoa.index') }}">Hủy</a>
            </div>
        </form>
    </div>
@endsection
