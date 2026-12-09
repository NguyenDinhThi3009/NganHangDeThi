@extends('layouts.app')

@section('tieu_de', ($boMon->exists ? 'Sửa' : 'Thêm').' bộ môn - Ngân hàng đề thi')

@section('noi_dung')
    <h2>{{ $boMon->exists ? 'Sửa bộ môn' : 'Thêm bộ môn' }}</h2>
    <div class="the" style="max-width:560px;">
        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0 0 0 18px; padding:0;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ $boMon->exists ? route('bo-mon.update', $boMon->maBoMon) : route('bo-mon.store') }}">
            @csrf
            @if ($boMon->exists) @method('PUT') @endif
            <label for="ten">Tên bộ môn</label>
            <input type="text" name="ten" id="ten" value="{{ old('ten', $boMon->tenBoMon) }}" required maxlength="255">
            <label for="ma_khoa">Khoa</label>
            <select name="ma_khoa" id="ma_khoa" required>
                <option value="">-- Chọn khoa --</option>
                @foreach ($khoas as $k)
                    <option value="{{ $k->maKhoa }}" @selected((string) old('ma_khoa', $boMon->maKhoa) === (string) $k->maKhoa)>{{ $k->tenKhoa }}</option>
                @endforeach
            </select>
            <div class="hang-nut">
                <button type="submit">Lưu</button>
                <a class="nut nut-xam" href="{{ route('bo-mon.index') }}">Hủy</a>
            </div>
        </form>
    </div>
@endsection
