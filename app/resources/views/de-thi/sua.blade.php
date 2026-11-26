@extends('layouts.app')

@section('tieu_de', 'Sửa đề thi #'.$deThi->maDeThi.' - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('de-thi.show', $deThi->maDeThi) }}">&larr; Quay lại đề thi</a></p>
    <div class="the">
        <h2>Sửa đề thi #{{ $deThi->maDeThi }}</h2>
        <p class="ghi-chu">{{ $deThi->maTranDeThi?->maHocPhan }} - {{ $deThi->maTranDeThi?->hocPhan?->tenHocPhan }} · {{ $deThi->hinhThucThi }}</p>

        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0 0 0 18px; padding:0;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif
        @foreach ($loiCauTruc as $loi)<div class="loi-khung">{{ $loi }}</div>@endforeach

        <form method="POST" action="{{ route('de-thi.update', $deThi->maDeThi) }}">
            @csrf
            @method('PUT')
            <label for="ten">Tên đề thi</label>
            <input type="text" name="ten" id="ten" value="{{ old('ten', $deThi->tenDeThi) }}" required maxlength="255">
            @if ($deThi->hinhThucThi === 'Vấn đáp')
                <label for="chuan_bi">Thời gian chuẩn bị (phút, tối đa 15)</label>
                <input type="text" name="chuan_bi" id="chuan_bi" value="{{ old('chuan_bi', $deThi->thoiGianChuanBi) }}" style="width:200px;">
                <label for="tra_loi">Thời gian trình bày (phút, tối đa 7)</label>
                <input type="text" name="tra_loi" id="tra_loi" value="{{ old('tra_loi', $deThi->thoiGianTraLoi) }}" style="width:200px;">
            @else
                <label for="lam_bai">Thời gian làm bài (phút)</label>
                <input type="text" name="lam_bai" id="lam_bai" value="{{ old('lam_bai', $deThi->thoiGianLamBai) }}" style="width:200px;">
            @endif
            <div class="hang-nut"><button type="submit">Lưu thông tin</button></div>
        </form>

        <h3>Các câu hỏi</h3>
        <p class="ghi-chu">Có thể thay một câu bằng câu đã duyệt khác cùng học phần, CLO, mức Bloom và độ khó. Điểm của câu được giữ nguyên.</p>
        @php $dinhDang = fn ($d) => rtrim(rtrim(number_format((float) $d, 2, ',', ''), '0'), ','); @endphp
        <table>
            <thead><tr><th style="width:50px;">Câu</th><th>Nội dung</th><th style="width:70px;">Điểm</th><th style="width:100px;"></th></tr></thead>
            <tbody>
                @foreach ($muc as $m)
                    <tr>
                        <td>{{ $m['thuTu'] }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($m['cauHoi']->noiDungCauHoi, 160) }}<div class="ghi-chu">#{{ $m['cauHoi']->maCauHoi }} · {{ $m['cauHoi']->clo?->kyHieu }} · {{ \App\Support\MucDoBloom::sangNhan($m['cauHoi']->mucDoBloom) }} · {{ $m['cauHoi']->doKho }}</div></td>
                        <td>{{ $dinhDang($m['diemSo']) }}</td>
                        <td><a class="nut nut-nho" href="{{ route('de-thi.doi-cau', [$deThi->maDeThi, $maDong[$m['cauHoi']->maCauHoi]]) }}">Thay câu</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p><strong>Tổng điểm: {{ $dinhDang($tongDiem) }}</strong> · {{ count($muc) }} câu</p>
    </div>
@endsection
