@extends('layouts.app')

@section('tieu_de', 'Thêm câu hỏi - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('cau-hoi.index') }}">&larr; Quay lại ngân hàng câu hỏi</a></p>
    <div class="the" style="max-width:860px;">
        <h2>Thêm câu hỏi nhập tay</h2>

        <form method="GET" action="{{ route('cau-hoi.them') }}">
            <label for="hoc_phan">Học phần</label>
            <select id="hoc_phan" name="hoc_phan" onchange="this.form.submit()">
                <option value="">-- Chọn học phần --</option>
                @foreach ($hocPhans as $hp)
                    <option value="{{ $hp->maHocPhan }}" @selected($hocPhanChon?->maHocPhan === $hp->maHocPhan)>{{ $hp->maHocPhan }} - {{ $hp->tenHocPhan }}</option>
                @endforeach
            </select>
        </form>

        @if ($hocPhanChon)
            @if ($errors->any())
                <div class="loi-khung" style="margin-top:16px;"><ul style="margin:0; padding-left:18px;">@foreach ($errors->all() as $loi)<li>{{ $loi }}</li>@endforeach</ul></div>
            @endif
            @if ($clos->isEmpty())
                <div class="loi">Học phần này chưa có CLO nào nên chưa thêm được câu hỏi.</div>
            @else
            <form method="POST" action="{{ route('cau-hoi.luu') }}">
                @csrf
                <input type="hidden" name="ma_hoc_phan" value="{{ $hocPhanChon->maHocPhan }}">

                <label for="loai">Loại câu hỏi</label>
                <select id="loai" name="loai" required>
                    @foreach ($loais as $l)<option value="{{ $l }}" @selected(old('loai', 'Trắc nghiệm') === $l)>{{ $l }}</option>@endforeach
                </select>

                <label for="ma_clo">Chuẩn đầu ra (CLO)</label>
                <select id="ma_clo" name="ma_clo" required>
                    <option value="">-- Chọn CLO --</option>
                    @foreach ($clos as $clo)<option value="{{ $clo->maClo }}" @selected((string) old('ma_clo') === (string) $clo->maClo)>{{ $clo->kyHieu }} - {{ \Illuminate\Support\Str::limit($clo->moTa, 110) }}</option>@endforeach
                </select>

                <label for="muc_do_bloom">Mức độ Bloom</label>
                <select id="muc_do_bloom" name="muc_do_bloom" required>
                    @foreach ($bloom as $b)<option value="{{ $b }}" @selected(old('muc_do_bloom') === $b)>{{ $b }}</option>@endforeach
                </select>

                <label for="do_kho">Độ khó</label>
                <select id="do_kho" name="do_kho" required>
                    @foreach ($doKho as $d)<option value="{{ $d }}" @selected(old('do_kho', 'Trung bình') === $d)>{{ $d }}</option>@endforeach
                </select>

                <label for="noi_dung">Nội dung câu hỏi</label>
                <textarea id="noi_dung" name="noi_dung" rows="4" required>{{ old('noi_dung') }}</textarea>

                <div id="khung-tn">
                    <label>Phương án (ít nhất 3, chọn đúng 1 đáp án đúng; để trống dòng không dùng)</label>
                    @for ($i = 0; $i < $soDongPhuongAn; $i++)
                        <div style="display:flex; align-items:center; gap:10px; margin:6px 0;">
                            <input type="radio" name="dap_an_dung" value="{{ $i }}" style="width:auto;" @checked((string) old('dap_an_dung') === (string) $i)>
                            <strong style="width:20px;">{{ chr(65 + $i) }}</strong>
                            <input type="text" name="phuong_an[{{ $i }}]" value="{{ old('phuong_an.'.$i) }}" maxlength="1000">
                        </div>
                    @endfor
                    <div class="ghi-chu">Nút tròn bên trái đánh dấu phương án là đáp án đúng.</div>
                </div>

                <div id="khung-tl">
                    <label>Đáp án theo ý (mỗi ý tối đa 0,5 điểm; để trống dòng không dùng)</label>
                    @for ($i = 0; $i < $soDongY; $i++)
                        <div style="display:flex; align-items:center; gap:10px; margin:6px 0;">
                            <strong style="width:24px;">{{ $i + 1 }}</strong>
                            <input type="text" name="y_noi_dung[{{ $i }}]" value="{{ old('y_noi_dung.'.$i) }}" maxlength="1000">
                            <input type="text" name="y_diem[{{ $i }}]" value="{{ old('y_diem.'.$i) }}" placeholder="điểm" style="width:80px;">
                        </div>
                    @endfor
                    <div class="ghi-chu">Điểm dùng dấu phẩy hoặc dấu chấm đều được (ví dụ 0,5 hoặc 0.25). Điểm của câu trong đề sẽ được hệ thống quy đổi theo thang điểm.</div>
                </div>

                <div style="margin-top:22px;">
                    <button type="submit">Lưu câu hỏi (Nháp)</button>
                    <a href="{{ route('cau-hoi.index') }}" style="margin-left:12px;">Hủy</a>
                </div>
            </form>
            <script>
                (function () {
                    var loai = document.getElementById('loai'), tn = document.getElementById('khung-tn'), tl = document.getElementById('khung-tl');
                    function capNhat() { var la = loai.value === 'Trắc nghiệm'; tn.style.display = la ? '' : 'none'; tl.style.display = la ? 'none' : ''; }
                    loai.addEventListener('change', capNhat); capNhat();
                })();
            </script>
            @endif
        @endif
    </div>
@endsection
