@extends('layouts.app')

@section('tieu_de', 'Tạo mẫu prompt - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('mau-prompt.index', ['loai' => $loai]) }}">&larr; Quay lại danh sách</a></p>
    <h2>Tạo phiên bản mới - {{ $loai }} (v{{ $phienBanMoi }})</h2>
    <div class="the">
        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0 0 0 18px; padding:0;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif
        @if ($loai === 'Sinh câu hỏi')
            <div class="ghi-chu" style="margin-bottom:10px;">Đây là phần vai trò và nguyên tắc gửi cho mô hình (system prompt). Hệ thống luôn tự thêm phần ngữ cảnh trích từ tài liệu, yêu cầu theo CLO/Bloom/độ khó và định dạng JSON của câu hỏi, nên không cần viết lại các phần đó. Nội dung phải nhắc mô hình trả lời bằng JSON.</div>
        @elseif ($loai === 'Thẩm định')
            <div class="ghi-chu" style="margin-bottom:10px;">Đây là phần vai trò và tiêu chí thẩm định (system prompt). Hệ thống tự thêm nội dung từng câu hỏi, đáp án, CLO và định dạng JSON kết quả. Nội dung phải nhắc mô hình trả lời bằng JSON.</div>
        @endif
        @unless ($daAPDung)
            <div class="canh-bao">Hệ thống chưa gọi LLM cho tác vụ này nên phiên bản chỉ được lưu sẵn.</div>
        @endunless
        <form method="POST" action="{{ route('mau-prompt.store') }}">
            @csrf
            <input type="hidden" name="loai" value="{{ $loai }}">
            <label for="noi_dung">Nội dung prompt @if ($goc)<span class="ghi-chu">(sao chép từ v{{ $goc->phienBan }})</span>@endif</label>
            <textarea name="noi_dung" id="noi_dung" rows="12" required maxlength="6000" style="width:100%; box-sizing:border-box; padding:9px; border:1px solid var(--vien-dam); border-radius:4px; font-family:inherit; line-height:1.5;">{{ $noiDung }}</textarea>
            <label style="font-weight:normal; display:flex; gap:8px; align-items:center; margin-top:10px;"><input type="checkbox" name="dat_ngay" value="1" @checked(old('dat_ngay'))> Đặt làm phiên bản đang sử dụng ngay</label>
            <div class="hang-nut"><button type="submit">Lưu phiên bản</button> <a class="nut nut-xam" href="{{ route('mau-prompt.index', ['loai' => $loai]) }}">Hủy</a></div>
        </form>
    </div>
@endsection
