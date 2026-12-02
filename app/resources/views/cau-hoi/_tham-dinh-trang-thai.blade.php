@if (! empty($thamDinhTrangThai))
    @php
        $lop = match ($thamDinhTrangThai['trang_thai']) {
            'Hoàn tất' => 'thanh-cong',
            'Lỗi' => 'loi-khung',
            default => 'canh-bao',
        };
    @endphp
    <div class="{{ $lop }}">
        <strong>Thẩm định bằng AI ({{ $thamDinhTrangThai['cap_nhat'] }}): {{ $thamDinhTrangThai['trang_thai'] }}.</strong>
        {{ $thamDinhTrangThai['thong_bao'] }}
    </div>
@endif
