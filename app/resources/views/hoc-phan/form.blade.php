@extends('layouts.app')

@php
    $dangSua = $hocPhan->exists;
    $soDongClo = max($clos->count() + 2, 4);
    $cloDong = [];
    if (old('clo_ky_hieu') !== null) {
        foreach (old('clo_ky_hieu') as $i => $ky) {
            $cloDong[] = ['ma' => old('clo_ma.'.$i), 'ky' => $ky, 'mo_ta' => old('clo_mo_ta.'.$i), 'plo' => array_map('intval', (array) old('clo_plo.'.$i, [])), 'pi' => old('clo_pi.'.$i)];
        }
    } else {
        foreach ($clos as $c) {
            $cloDong[] = ['ma' => $c->maClo, 'ky' => $c->kyHieu, 'mo_ta' => $c->moTa, 'plo' => $c->cloPlos->pluck('maPlo')->map(fn ($x) => (int) $x)->all(), 'pi' => $c->cloPlos->pluck('chiSoPI')->filter()->implode(', ')];
        }
        while (count($cloDong) < $soDongClo) {
            $cloDong[] = ['ma' => '', 'ky' => '', 'mo_ta' => '', 'plo' => [], 'pi' => ''];
        }
    }
@endphp

@section('tieu_de', ($dangSua ? 'Sửa' : 'Thêm').' học phần - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ $dangSua ? route('hoc-phan.show', $hocPhan->maHocPhan) : route('hoc-phan.index') }}">&larr; Quay lại</a></p>

    <div class="the">
        <h2>{{ $dangSua ? 'Sửa học phần '.$hocPhan->maHocPhan : 'Thêm học phần' }}</h2>
        <p class="ghi-chu">Chương trình đào tạo: <strong>{{ $ctdt->tenChuongTrinhDaoTao }}</strong></p>

        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0; padding-left:18px;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ $dangSua ? route('hoc-phan.cap-nhat', $hocPhan->maHocPhan) : route('hoc-phan.luu') }}">
            @csrf
            @if ($dangSua) @method('PUT') @endif
            <input type="hidden" name="ma_chuong_trinh_dao_tao" value="{{ $ctdt->maChuongTrinhDaoTao }}">

            <h3>Thông tin học phần</h3>
            <div style="display:grid; grid-template-columns: 1fr 2fr; gap:0 18px;">
                <div>
                    <label for="ma_hoc_phan">Mã học phần</label>
                    @if ($dangSua)
                        <input type="text" id="ma_hoc_phan" value="{{ $hocPhan->maHocPhan }}" disabled>
                    @else
                        <input type="text" id="ma_hoc_phan" name="ma_hoc_phan" value="{{ old('ma_hoc_phan') }}" maxlength="20" required>
                    @endif
                </div>
                <div>
                    <label for="ten_hoc_phan">Tên học phần</label>
                    <input type="text" id="ten_hoc_phan" name="ten_hoc_phan" value="{{ old('ten_hoc_phan', $hocPhan->tenHocPhan) }}" maxlength="255" required>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:0 18px;">
                <div><label for="so_tin_chi">Tổng số tín chỉ</label><input type="text" id="so_tin_chi" name="so_tin_chi" value="{{ old('so_tin_chi', $hocPhan->soTinChi) }}" required></div>
                <div><label for="so_tin_chi_lt">Tín chỉ lý thuyết - bài tập</label><input type="text" id="so_tin_chi_lt" name="so_tin_chi_lt" value="{{ old('so_tin_chi_lt', $hocPhan->soTinChiLT) }}" required></div>
                <div><label for="so_tin_chi_th">Tín chỉ thực hành - thí nghiệm</label><input type="text" id="so_tin_chi_th" name="so_tin_chi_th" value="{{ old('so_tin_chi_th', $hocPhan->soTinChiTH ?? 0) }}" required></div>
                <div><label for="so_tin_chi_thuc_tap">Tín chỉ thực tập</label><input type="text" id="so_tin_chi_thuc_tap" name="so_tin_chi_thuc_tap" value="{{ old('so_tin_chi_thuc_tap', $hocPhan->soTinChiThucTap ?? 0) }}"></div>
            </div>
            <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:0 18px;">
                <div><label for="loai_hoc_phan">Loại học phần</label><input type="text" id="loai_hoc_phan" name="loai_hoc_phan" value="{{ old('loai_hoc_phan', $hocPhan->loaiHocPhan ?: 'Bắt buộc') }}" maxlength="50" required></div>
                <div><label for="hoc_ky_du_kien">Học kỳ dự kiến (1 - 12)</label><input type="text" id="hoc_ky_du_kien" name="hoc_ky_du_kien" value="{{ old('hoc_ky_du_kien', $hocPhan->hocKyDuKien > 0 ? $hocPhan->hocKyDuKien : '') }}" required></div>
                <div>
                    <label for="bo_mon">Bộ môn phụ trách</label>
                    <input type="text" id="bo_mon" name="bo_mon" list="ds-bo-mon" value="{{ old('bo_mon', $hocPhan->boMon?->tenBoMon) }}" maxlength="255">
                    <datalist id="ds-bo-mon">@foreach ($boMons as $b)<option value="{{ $b->tenBoMon }}">@endforeach</datalist>
                </div>
            </div>

            <h3>Ma trận học phần - PLO</h3>
            <p class="ghi-chu">Chọn mức đóng góp của học phần cho từng PLO: I (giới thiệu), R (củng cố), M (thành thạo). Để trống nếu học phần không đóng góp cho PLO đó.</p>
            @if ($plos->isEmpty())
                <div class="canh-bao">Chương trình đào tạo này chưa có PLO. Hãy khai báo PLO ở mục Chương trình đào tạo trước.</div>
            @else
                <table>
                    <thead><tr><th style="width:90px;">PLO</th><th>Nội dung</th><th style="width:140px;">Mức đóng góp</th></tr></thead>
                    <tbody>
                        @foreach ($plos as $p)
                            @php $muc = old('muc_do.'.$p->maPlo, $mucDoHienTai[$p->maPlo] ?? ''); @endphp
                            <tr>
                                <td><strong>{{ $p->kyHieu }}</strong></td>
                                <td>{{ $p->moTa }}</td>
                                <td>
                                    <select name="muc_do[{{ $p->maPlo }}]">
                                        <option value="">(không)</option>
                                        @foreach (['I', 'R', 'M'] as $m)<option value="{{ $m }}" @selected($muc === $m)>{{ $m }}</option>@endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <h3>Chuẩn đầu ra học phần (CLO)</h3>
            <p class="ghi-chu" style="line-height:1.5;">
                Mỗi CLO cần ký hiệu (ví dụ CLO1), mô tả và ít nhất một PLO đã có trong ma trận ở trên. Chỉ số PI (ví dụ 1.1, 2.1) chỉ để hiển thị, phân cách bằng dấu phẩy.
                Để trống cả dòng sẽ bỏ dòng đó (với CLO đã có thì là xóa, chỉ xóa được khi chưa có câu hỏi hoặc ma trận đề thi nào dùng CLO đó).
            </p>
            <table id="bang-clo">
                <thead><tr><th style="width:90px;">Ký hiệu</th><th>Mô tả</th><th style="width:260px;">PLO tương ứng</th><th style="width:120px;">Chỉ số PI</th></tr></thead>
                <tbody>
                    @foreach ($cloDong as $i => $c)
                        <tr>
                            <td>
                                <input type="hidden" name="clo_ma[{{ $i }}]" value="{{ $c['ma'] }}">
                                <input type="text" name="clo_ky_hieu[{{ $i }}]" value="{{ $c['ky'] }}" maxlength="20" placeholder="CLO{{ $i + 1 }}">
                            </td>
                            <td><textarea name="clo_mo_ta[{{ $i }}]" rows="2" maxlength="2000">{{ $c['mo_ta'] }}</textarea></td>
                            <td>
                                @foreach ($plos as $p)
                                    <label style="display:inline-flex; gap:3px; align-items:center; font-weight:normal; margin-right:8px;"><input type="checkbox" style="width:auto;" name="clo_plo[{{ $i }}][]" value="{{ $p->maPlo }}" @checked(in_array((int) $p->maPlo, $c['plo'], true))>{{ $p->kyHieu }}</label>
                                @endforeach
                            </td>
                            <td><input type="text" name="clo_pi[{{ $i }}]" value="{{ $c['pi'] }}" maxlength="50" placeholder="1.1, 2.1"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p><button type="button" class="nut-xam" id="them-clo">+ Thêm dòng CLO</button></p>

            <div style="margin-top:18px;">
                <button type="submit" class="nut-xanh">Lưu học phần</button>
                <a href="{{ $dangSua ? route('hoc-phan.show', $hocPhan->maHocPhan) : route('hoc-phan.index') }}" style="margin-left:12px;">Hủy</a>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('them-clo').addEventListener('click', function () {
            var tbody = document.querySelector('#bang-clo tbody');
            var mau = tbody.rows[tbody.rows.length - 1];
            var i = tbody.rows.length;
            var hang = mau.cloneNode(true);
            hang.querySelectorAll('input, textarea').forEach(function (e) {
                e.name = e.name.replace(/\[\d+\]/, '[' + i + ']');
                if (e.type === 'checkbox') { e.checked = false; } else { e.value = ''; }
            });
            hang.querySelector('input[type=text]').placeholder = 'CLO' + (i + 1);
            tbody.appendChild(hang);
        });
    </script>
@endsection
