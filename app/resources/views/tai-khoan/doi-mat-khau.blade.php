@extends('layouts.app')

@section('tieu_de', 'Đổi mật khẩu - Ngân hàng đề thi')

@section('noi_dung')
    <h2>Đổi mật khẩu</h2>
    <div class="the" style="max-width:480px;">
        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0 0 0 18px; padding:0;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('doi-mat-khau.doi') }}" autocomplete="off">
            @csrf
            <label for="mat_khau_cu">Mật khẩu hiện tại</label>
            <input type="password" name="mat_khau_cu" id="mat_khau_cu" required style="width:100%; padding:9px; border:1px solid var(--vien-dam); border-radius:4px; box-sizing:border-box;">

            <label for="mat_khau_moi">Mật khẩu mới</label>
            <input type="password" name="mat_khau_moi" id="mat_khau_moi" required minlength="8" style="width:100%; padding:9px; border:1px solid var(--vien-dam); border-radius:4px; box-sizing:border-box;">
            <div class="ghi-chu">Ít nhất 8 ký tự, gồm cả chữ và số.</div>

            <label for="mat_khau_moi_confirmation">Nhập lại mật khẩu mới</label>
            <input type="password" name="mat_khau_moi_confirmation" id="mat_khau_moi_confirmation" required style="width:100%; padding:9px; border:1px solid var(--vien-dam); border-radius:4px; box-sizing:border-box;">

            <div class="hang-nut">
                <button type="submit">Đổi mật khẩu</button>
                <a class="nut nut-xam" href="{{ route('trang-chu') }}">Hủy</a>
            </div>
        </form>
    </div>
@endsection
