@extends('layouts.app')

@section('tieu_de', ($nganh->exists ? 'Sửa' : 'Thêm').' ngành - Ngân hàng đề thi')

@section('noi_dung')
    <h2>{{ $nganh->exists ? 'Sửa ngành' : 'Thêm ngành' }}</h2>
    <div class="the" style="max-width:560px;">
        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0 0 0 18px; padding:0;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ $nganh->exists ? route('nganh.update', $nganh->maNganh) : route('nganh.store') }}">
            @csrf
            @if ($nganh->exists) @method('PUT') @endif
            <label for="ten">Tên ngành</label>
            <input type="text" name="ten" id="ten" value="{{ old('ten', $nganh->tenNganh) }}" required maxlength="255">
            <label for="ma_so">Mã ngành (nếu có, ví dụ 7510301)</label>
            <input type="text" name="ma_so" id="ma_so" value="{{ old('ma_so', $nganh->maSoNganh) }}" maxlength="20">
            <label for="ma_bo_mon">Bộ môn quản lý ngành</label>
            <select name="ma_bo_mon" id="ma_bo_mon" required>
                <option value="">-- Chọn bộ môn --</option>
                @foreach ($boMons as $b)
                    <option value="{{ $b->maBoMon }}" @selected((string) old('ma_bo_mon', $nganh->maBoMon) === (string) $b->maBoMon)>
                        {{ $b->tenBoMon }}{{ $b->khoa ? ' - '.$b->khoa->tenKhoa : '' }}
                    </option>
                @endforeach
            </select>
            <div class="hang-nut">
                <button type="submit">Lưu</button>
                <a class="nut nut-xam" href="{{ route('nganh.index') }}">Hủy</a>
            </div>
        </form>
    </div>
@endsection
