@extends('layouts.app')

@section('tieu_de', $hocPhan->maHocPhan.' - Học phần - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('hoc-phan.index') }}">&larr; Danh sách học phần</a></p>

    <div class="the">
        <h2>{{ $hocPhan->maHocPhan }} - {{ $hocPhan->tenHocPhan }}</h2>

        <table>
            <tbody>
                <tr><th style="width:220px">Tín chỉ</th><td>{{ $hocPhan->soTinChi }} (lý thuyết {{ $hocPhan->soTinChiLT }}, thực hành {{ $hocPhan->soTinChiTH }}@if ($hocPhan->soTinChiThucTap > 0), thực tập {{ $hocPhan->soTinChiThucTap }}@endif)</td></tr>
                <tr><th>Loại học phần</th><td>{{ $hocPhan->loaiHocPhan ?: '-' }}</td></tr>
                <tr><th>Học kỳ dự kiến</th><td>{{ $hocPhan->hocKyDuKien > 0 ? $hocPhan->hocKyDuKien : '(chưa nhập)' }}</td></tr>
                <tr><th>Bộ môn</th><td>{{ $hocPhan->boMon?->tenBoMon ?? '-' }}</td></tr>
                <tr><th>Chương trình đào tạo</th><td>{{ $hocPhan->chuongTrinhDaoTao?->tenChuongTrinhDaoTao ?? '-' }}</td></tr>
                <tr><th>Dữ liệu liên quan</th><td>{{ $soTaiLieu }} tài liệu, {{ $soCauHoi }} câu hỏi</td></tr>
            </tbody>
        </table>
    </div>

    <div class="the">
        <h3>Chuẩn đầu ra học phần (CLO) và ánh xạ PLO ({{ $hocPhan->clos->count() }} CLO)</h3>
        <table>
            <thead>
                <tr><th style="width:90px">CLO</th><th>Mô tả</th><th style="width:220px">PLO tương ứng (chỉ số PI)</th></tr>
            </thead>
            <tbody>
                @forelse ($hocPhan->clos as $clo)
                    <tr>
                        <td><strong>{{ $clo->kyHieu }}</strong></td>
                        <td>{{ $clo->moTa }}</td>
                        <td>
                            @forelse ($clo->cloPlos as $cp)
                                {{ $plos[$cp->maPlo]->kyHieu ?? '?' }}@if ($cp->chiSoPI) ({{ $cp->chiSoPI }})@endif @if (! $loop->last), @endif
                            @empty
                                <span class="ghi-chu">chưa ánh xạ</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="ghi-chu">Học phần chưa có CLO.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="the">
        <h3>Mức độ đóng góp của học phần cho PLO</h3>
        <table>
            <thead>
                <tr><th style="width:90px">PLO</th><th>Mô tả</th><th style="width:140px">Mức độ</th></tr>
            </thead>
            <tbody>
                @forelse ($hocPhanPlos as $hp)
                    <tr>
                        <td><strong>{{ $plos[$hp->maPlo]->kyHieu ?? '?' }}</strong></td>
                        <td>{{ $plos[$hp->maPlo]->moTa ?? '' }}</td>
                        <td>{{ $hp->mucDo ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="ghi-chu">Chưa có ma trận học phần - PLO.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
