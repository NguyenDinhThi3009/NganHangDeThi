@extends('layouts.app')

@section('tieu_de', 'Gán học phần - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('bo-mon.index') }}">&larr; Quay lại danh sách bộ môn</a></p>
    <h2>Học phần của bộ môn {{ $boMon->tenBoMon }}</h2>
    <p class="ghi-chu">Tích chọn các học phần thuộc bộ môn này. Học phần đang thuộc bộ môn khác sẽ được chuyển sang đây khi lưu; bỏ tích thì học phần chưa thuộc bộ môn nào.</p>
    <input type="text" id="loc" placeholder="Lọc theo mã hoặc tên học phần..." style="max-width:360px; margin-bottom:10px;">
    <form method="POST" action="{{ route('bo-mon.hoc-phan.luu', $boMon->maBoMon) }}">
        @csrf
        <table id="bang">
            <thead><tr><th style="width:40px;"></th><th>Mã</th><th>Tên học phần</th><th>Bộ môn hiện tại</th></tr></thead>
            <tbody>
                @foreach ($hocPhans as $h)
                    <tr>
                        <td><input type="checkbox" name="hoc_phan[]" value="{{ $h->maHocPhan }}" @checked((int) $h->maBoMon === (int) $boMon->maBoMon)></td>
                        <td>{{ $h->maHocPhan }}</td>
                        <td>{{ $h->tenHocPhan }}</td>
                        <td>@if ($h->maBoMon && (int) $h->maBoMon !== (int) $boMon->maBoMon)<span style="color:var(--vang);">{{ $h->boMon?->tenBoMon }}</span>@elseif ($h->maBoMon) Bộ môn này @else — @endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="hang-nut"><button type="submit">Lưu</button> <a class="nut nut-xam" href="{{ route('bo-mon.index') }}">Hủy</a></div>
    </form>
    <script>
        document.getElementById('loc').addEventListener('input', function () {
            var t = this.value.toLowerCase();
            document.querySelectorAll('#bang tbody tr').forEach(function (r) { r.style.display = r.textContent.toLowerCase().indexOf(t) >= 0 ? '' : 'none'; });
        });
    </script>
@endsection
