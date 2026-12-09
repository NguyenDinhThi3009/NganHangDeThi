@extends('layouts.app')

@section('tieu_de', 'Mẫu prompt - Ngân hàng đề thi')

@section('noi_dung')
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Mẫu prompt</h2>
        <a class="nut" href="{{ route('mau-prompt.create', ['loai' => $loai]) }}">+ Tạo phiên bản mới</a>
    </div>
    <div style="display:flex; gap:8px; margin-bottom:12px;">
        @foreach ($loais as $l)
            <a class="nut {{ $l === $loai ? '' : 'nut-xam' }}" href="{{ route('mau-prompt.index', ['loai' => $l]) }}">{{ $l }}</a>
        @endforeach
    </div>
    @unless ($daAPDung)
        <div class="canh-bao">Hiện hệ thống chưa gọi LLM cho tác vụ "{{ $loai }}" nên phiên bản ở đây chỉ được lưu sẵn, chưa ảnh hưởng đến kết quả.</div>
    @endunless
    <table>
        <thead><tr><th style="width:80px;">Phiên bản</th><th>Nội dung</th><th style="width:130px;">Ngày tạo</th><th style="width:90px;">Lần dùng</th><th style="width:120px;">Trạng thái</th><th style="width:240px;"></th></tr></thead>
        <tbody>
            @forelse ($phienBans as $p)
                <tr>
                    <td>v{{ $p->phienBan }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($p->noiDungPrompt, 140) }}</td>
                    <td>{{ $p->ngayTao?->format('d/m/Y H:i') }}</td>
                    <td>{{ $p->nhat_ky_goi_l_l_ms_count }}</td>
                    <td>@if ($p->dangSuDung)<strong style="color:var(--xanh-la);">Đang sử dụng</strong>@else —@endif</td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a class="nut nut-nho nut-xam" href="{{ route('mau-prompt.show', $p->maMauPrompt) }}">Xem</a>
                            <a class="nut nut-nho nut-xam" href="{{ route('mau-prompt.create', ['loai' => $loai, 'tu' => $p->maMauPrompt]) }}">Sao chép</a>
                            @unless ($p->dangSuDung)
                                <form method="POST" action="{{ route('mau-prompt.kich-hoat', $p->maMauPrompt) }}" onsubmit="return confirm('Đặt phiên bản này làm bản đang sử dụng?');">@csrf<button type="submit" class="nut-nho">Dùng</button></form>
                                <form method="POST" action="{{ route('mau-prompt.destroy', $p->maMauPrompt) }}" onsubmit="return confirm('Xóa phiên bản này?');">@csrf @method('DELETE')<button type="submit" class="nut-nho nut-xam">Xóa</button></form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="ghi-chu">Chưa có phiên bản nào cho tác vụ này.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
