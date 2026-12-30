<p class="giua tieu-de" style="margin-bottom:10pt;">PHIẾU CHẤM THI VẤN ĐÁP</p>

<table class="luoi" style="margin-bottom:10pt;">
    <tr>
        <td style="width:50%;">Mã học phần: <strong>{{ $de['ma_hoc_phan'] }}</strong></td>
        <td>Họ và tên SV: ............................................</td>
    </tr>
    <tr>
        <td>Học phần: <strong>{{ $de['hoc_phan'] }}</strong></td>
        <td>Mã SV: ........................ &nbsp; STT: ..........</td>
    </tr>
    <tr>
        <td>Ngày thi: <strong>{{ $de['ngay_thi'] ?? '..................' }}</strong></td>
        <td>ĐỀ SỐ: <strong>{{ $de['ma_de'] }}</strong></td>
    </tr>
</table>

<p><strong>I. NỘI DUNG ĐÁNH GIÁ</strong></p>
<p><strong>Nội dung trả lời:</strong></p>
<div style="height:60pt;"></div>

<p><strong>II. CHẤM ĐIỂM</strong></p>
@php $tieuChi = ['Kiến thức chuyên môn', 'Khả năng trình bày, diễn đạt', 'Tư duy phân tích, lập luận', 'Thái độ, tác phong']; @endphp
<table class="luoi">
    <thead>
        <tr><th class="giua" style="width:40px;">STT</th><th>Tiêu chí đánh giá</th><th class="giua" style="width:90px;">Điểm tối đa</th><th class="giua" style="width:90px;">Điểm chấm</th></tr>
    </thead>
    <tbody>
        @foreach ($tieuChi as $i => $ten)
            <tr><td class="giua">{{ $i + 1 }}</td><td>{{ $ten }}</td><td></td><td></td></tr>
        @endforeach
        <tr><td></td><td class="phai"><strong>Tổng cộng</strong></td><td></td><td></td></tr>
    </tbody>
</table>

<p style="margin-top:16pt;"><strong>III. NHẬN XÉT CỦA GIẢNG VIÊN</strong></p>
<div style="height:50pt;"></div>

<table class="ky">
    <tr>
        <td class="giua" style="width:50%;"><strong>Cán bộ chấm thi 1</strong><br><span class="nho">(ký, ghi rõ họ tên)</span></td>
        <td class="giua"><strong>Cán bộ chấm thi 2</strong><br><span class="nho">(ký, ghi rõ họ tên)</span></td>
    </tr>
</table>
