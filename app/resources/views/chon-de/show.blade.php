@extends('layouts.app')

@section('tieu_de', 'Ca thi #'.$suDung->maSuDung.' - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('chon-de.index') }}">&larr; Chọn đề thi</a></p>

    <div class="the">
        <h2>Đề thi đã chọn: {{ $deThi->tenDeThi }}</h2>
        <table style="margin:12px 0;">
            <tr><th style="width:200px;">Học phần</th><td>{{ $deThi->maTranDeThi?->maHocPhan }} - {{ $deThi->maTranDeThi?->hocPhan?->tenHocPhan }}</td></tr>
            <tr><th>Hình thức thi</th><td>{{ $deThi->hinhThucThi }} ({{ $soCau }} câu)</td></tr>
            <tr><th>Học kỳ, năm học</th><td>{{ $suDung->hocKy }} / {{ $suDung->namHoc }}</td></tr>
            <tr><th>Ngày thi</th><td>{{ $suDung->ngaySuDung?->format('d/m/Y') }}</td></tr>
            <tr><th>Duyệt đề</th><td>{{ $deThi->nguoiDuyet?->hoTen }} - {{ $deThi->ngayDuyet?->format('d/m/Y') }}</td></tr>
            <tr><th>Người biên soạn</th><td>{{ $deThi->nguoiTao?->hoTen }}</td></tr>
        </table>

        <div class="hang-nut">
            <a class="nut nut-xanh" href="{{ route('chon-de.bien-ban', $suDung->maSuDung) }}" target="_blank">Xuất biên bản chọn đề</a>
        </div>

        <div class="hang-nut">
            <form method="GET" action="{{ route('chon-de.xuat', $suDung->maSuDung) }}" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <strong>Xuất file:</strong>
                @if ($cacMa)
                    <select name="ma" style="width:170px;">
                        <option value="tat-ca">Tất cả mã đề</option>
                        @foreach ($cacMa as $m)
                            <option value="{{ $m['ma']->maMaDe }}">Mã đề {{ $m['ma']->kyHieuMa }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="mau" style="width:200px;">
                    <option value="ca-hai">Đề thi và đáp án</option>
                    <option value="de">Chỉ đề thi (để in)</option>
                    <option value="dap-an">Chỉ đáp án</option>
                </select>
                <select name="dinh_dang" style="width:130px;">
                    <option value="docx">Word (.docx)</option>
                    <option value="pdf">PDF</option>
                </select>
                <button type="submit" class="nut-xanh">Tải về</button>
            </form>
            <form method="POST" action="{{ route('chon-de.huy', $suDung->maSuDung) }}" style="display:flex; gap:8px; align-items:center;"
                  onsubmit="return confirm('Hủy lần chọn này? Các mã đề đã tạo sẽ bị xóa và đề được trả lại danh sách có thể chọn.');">
                @csrf
                <input type="text" name="ly_do" maxlength="300" placeholder="Lý do hủy (không bắt buộc)" style="width:240px;">
                <button type="submit" class="nut-do">Hủy lần chọn</button>
            </form>
        </div>

        @if ($cacMa)
            <h3>Mã đề và đáp án đúng</h3>
            <div class="ghi-chu">Mỗi mã đề có thứ tự câu và thứ tự phương án riêng. Ô hiển thị "số câu: đáp án" theo thứ tự trong mã đề đó.</div>
            @foreach ($cacMa as $m)
                <div style="margin:14px 0 6px;"><strong>Mã đề {{ $m['ma']->kyHieuMa }}</strong></div>
                <div style="display:flex; flex-wrap:wrap; gap:4px;">
                    @foreach ($m['du_lieu']['cau'] as $c)
                        <span style="border:1px solid var(--vien-dam); border-radius:4px; padding:2px 8px; min-width:52px; text-align:center;">{{ $c['stt'] }}: <strong>{{ $c['dap_an_dung'] }}</strong></span>
                    @endforeach
                </div>
            @endforeach
        @elseif (in_array($deThi->hinhThucThi, \App\Services\ChonDeThiService::CO_MA_DE, true))
            <div class="canh-bao">Lần chọn này chưa có mã đề.</div>
        @else
            <div class="ghi-chu">Đề {{ mb_strtolower($deThi->hinhThucThi) }} không có mã đề trắc nghiệm.</div>
        @endif
    </div>

    <div class="the" style="margin-top:16px;">
        <h2>Đề dự phòng</h2>

        @if ($deDuPhong)
            <table style="margin:12px 0;">
                <tr><th style="width:200px;">Đề dự phòng</th><td>Đề #{{ $deDuPhong->maDeThi }} - {{ $deDuPhong->tenDeThi }} ({{ $soCauDuPhong }} câu)</td></tr>
                <tr><th>Người biên soạn</th><td>{{ $deDuPhong->nguoiTao?->hoTen }}</td></tr>
                <tr><th>Duyệt đề</th><td>{{ $deDuPhong->nguoiDuyet?->hoTen }} - {{ $deDuPhong->ngayDuyet?->format('d/m/Y') }}</td></tr>
            </table>

            <div class="hang-nut">
                <form method="GET" action="{{ route('chon-de.xuat', $suDung->maSuDung) }}" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <input type="hidden" name="loai" value="du-phong">
                    <strong>Xuất đề dự phòng:</strong>
                    @if ($cacMaDuPhong)
                        <select name="ma" style="width:170px;">
                            <option value="tat-ca">Tất cả mã đề</option>
                            @foreach ($cacMaDuPhong as $m)
                                <option value="{{ $m['ma']->maMaDe }}">Mã đề {{ $m['ma']->kyHieuMa }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select name="mau" style="width:200px;">
                        <option value="ca-hai">Đề thi và đáp án</option>
                        <option value="de">Chỉ đề thi (để in)</option>
                        <option value="dap-an">Chỉ đáp án</option>
                    </select>
                    <select name="dinh_dang" style="width:130px;">
                        <option value="docx">Word (.docx)</option>
                        <option value="pdf">PDF</option>
                    </select>
                    <button type="submit" class="nut-xanh">Tải về</button>
                </form>
                <form method="POST" action="{{ route('chon-de.du-phong.huy', $suDung->maSuDung) }}"
                      onsubmit="return confirm('Hủy đề dự phòng này? Đề chính thức của ca thi vẫn được giữ nguyên.');">
                    @csrf
                    <button type="submit" class="nut-do">Hủy đề dự phòng</button>
                </form>
            </div>

            @if ($cacMaDuPhong)
                <h3>Mã đề và đáp án đúng (dự phòng)</h3>
                @foreach ($cacMaDuPhong as $m)
                    <div style="margin:14px 0 6px;"><strong>Mã đề {{ $m['ma']->kyHieuMa }}</strong></div>
                    <div style="display:flex; flex-wrap:wrap; gap:4px;">
                        @foreach ($m['du_lieu']['cau'] as $c)
                            <span style="border:1px solid var(--vien-dam); border-radius:4px; padding:2px 8px; min-width:52px; text-align:center;">{{ $c['stt'] }}: <strong>{{ $c['dap_an_dung'] }}</strong></span>
                        @endforeach
                    </div>
                @endforeach
            @endif
        @else
            <div class="ghi-chu">Ca thi này chưa có đề dự phòng. Hệ thống sẽ chọn ngẫu nhiên một đề khác (cùng hình thức thi, đã duyệt, chưa dùng trong học kỳ này).</div>
            <form method="POST" action="{{ route('chon-de.du-phong', $suDung->maSuDung) }}" style="margin-top:10px;">
                @csrf
                <button type="submit" class="nut-xanh">Chọn đề dự phòng</button>
            </form>
        @endif
    </div>
@endsection
