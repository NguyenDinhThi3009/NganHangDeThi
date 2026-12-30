<p class="giua tieu-de" style="margin-bottom:10pt;">PHIẾU TRẢ LỜI TRẮC NGHIỆM</p>

<table class="luoi" style="margin-bottom:10pt;">
    <tr>
        <td style="width:50%;">Mã học phần: <strong>{{ $de['ma_hoc_phan'] }}</strong> &nbsp; Học phần: <strong>{{ $de['hoc_phan'] }}</strong></td>
        <td>Ngày thi: <strong>{{ $de['ngay_thi'] ?? '..................' }}</strong> &nbsp; Mã đề: <strong>{{ $de['ma_de'] }}</strong></td>
    </tr>
</table>

<table class="luoi" style="margin-bottom:10pt;">
    <tr>
        <td style="width:65%;">Họ và tên SV: ............................................</td>
        <td class="giua"><strong>Giám thị 1</strong></td>
        <td class="giua"><strong>Giám thị 2</strong></td>
    </tr>
    <tr>
        <td>Mã SV: ........................ &nbsp; STT: ..........</td>
        <td></td>
        <td></td>
    </tr>
</table>

<p class="deu"><strong><u>Chú ý:</u></strong> Cách chọn: gạch chéo (X) vào ô đã chọn, nếu bỏ chọn thì khoanh tròn và gạch chéo chọn lại. Chỉ được phép chọn lại 01 (một) lần. Ghi lại mã đề trên bảng trả lời (sinh viên nhận điểm 0 nếu không có mã đề kèm theo).</p>

@php $soCot = 4; $soCau = max(1, (int) $de['so_cau']); $soHang = (int) ceil($soCau / $soCot); @endphp
<table class="luoi giua" style="margin-top:8pt;">
    <thead>
        <tr>
            @for ($k = 0; $k < $soCot; $k++)
                <th>Câu</th><th>A</th><th>B</th><th>C</th><th>D</th>
            @endfor
        </tr>
    </thead>
    <tbody>
        @for ($h = 0; $h < $soHang; $h++)
            <tr>
                @for ($k = 0; $k < $soCot; $k++)
                    @php $stt = $h + $k * $soHang + 1; @endphp
                    <td>{{ $stt <= $soCau ? $stt : '' }}</td>
                    <td class="o-chon"></td><td class="o-chon"></td><td class="o-chon"></td><td class="o-chon"></td>
                @endfor
            </tr>
        @endfor
    </tbody>
</table>
