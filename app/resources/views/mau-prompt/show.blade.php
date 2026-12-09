@extends('layouts.app')

@section('tieu_de', 'Mẫu prompt - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('mau-prompt.index', ['loai' => $m->loaiTacVu]) }}">&larr; Quay lại danh sách</a></p>
    <div class="the">
        <h2>{{ $m->loaiTacVu }} - phiên bản {{ $m->phienBan }}</h2>
        <p class="ghi-chu">Tạo {{ $m->ngayTao?->format('d/m/Y H:i') }} · đã dùng {{ $m->nhat_ky_goi_l_l_ms_count }} lần · {{ $m->dangSuDung ? 'đang sử dụng' : 'không sử dụng' }}</p>
        <pre style="white-space:pre-wrap; background:var(--nen-xanh); padding:12px; border-radius:6px; line-height:1.5;">{{ $m->noiDungPrompt }}</pre>
        <div class="hang-nut">
            <a class="nut" href="{{ route('mau-prompt.create', ['loai' => $m->loaiTacVu, 'tu' => $m->maMauPrompt]) }}">Tạo phiên bản mới từ bản này</a>
        </div>
    </div>
@endsection
