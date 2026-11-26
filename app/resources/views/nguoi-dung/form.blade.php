@extends('layouts.app')

@section('tieu_de', ($nd->exists ? 'Sửa' : 'Thêm').' tài khoản - Ngân hàng đề thi')

@section('noi_dung')
    <h2>{{ $nd->exists ? 'Sửa tài khoản' : 'Thêm tài khoản' }}</h2>
    <div class="the">
        @if ($errors->any())
            <div class="loi-khung"><ul style="margin:0 0 0 18px; padding:0;">@foreach ($errors->all() as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ $nd->exists ? route('nguoi-dung.update', $nd->maNguoiDung) : route('nguoi-dung.store') }}">
            @csrf
            @if ($nd->exists) @method('PUT') @endif

            <label for="ho_ten">Họ tên</label>
            <input type="text" name="ho_ten" id="ho_ten" value="{{ old('ho_ten', $nd->hoTen) }}" required maxlength="100">

            <label for="email">Email (dùng để đăng nhập)</label>
            <input type="text" name="email" id="email" value="{{ old('email', $nd->email) }}" required>

            <label for="hoc_vi">Trình độ học vị</label>
            @php($hv = old('hoc_vi', $nd->trinhDoHocVi))
            <select name="hoc_vi" id="hoc_vi">
                <option value="">-- Chưa khai báo --</option>
                @foreach ($hocVis as $h)<option value="{{ $h }}" @selected($hv === $h)>{{ $h }}</option>@endforeach
                @if ($hv && ! in_array($hv, $hocVis, true))<option value="{{ $hv }}" selected>{{ $hv }}</option>@endif
            </select>
            <div class="ghi-chu">Người được phân công biên soạn/phản biện phải từ thạc sĩ trở lên (BR-10).</div>

            <label for="vai_tro">Vai trò</label>
            <select name="vai_tro" id="vai_tro" required @disabled($laChinhMinh)>
                <option value="">-- Chọn vai trò --</option>
                @foreach ($vaiTros as $v)<option value="{{ $v->maVaiTro }}" @selected((string) old('vai_tro', $nd->maVaiTro) === (string) $v->maVaiTro)>{{ $v->tenVaiTro }}</option>@endforeach
            </select>
            @if ($laChinhMinh)
                <input type="hidden" name="vai_tro" value="{{ $nd->maVaiTro }}">
                <div class="ghi-chu">Bạn không thể tự đổi vai trò của chính mình.</div>
            @endif

            <div id="khung-bo-mon">
                <label for="bo_mon">Bộ môn trực thuộc</label>
                <select name="bo_mon" id="bo_mon">
                    <option value="">-- Chọn bộ môn --</option>
                    @foreach ($boMons as $b)<option value="{{ $b->maBoMon }}" @selected((string) old('bo_mon', $nd->maBoMon) === (string) $b->maBoMon)>{{ $b->tenBoMon }}</option>@endforeach
                </select>
                <div class="ghi-chu">Bắt buộc với Giảng viên và Trưởng bộ môn.</div>
            </div>

            @unless ($nd->exists)
                <p class="ghi-chu">Hệ thống tự tạo mật khẩu tạm, hiển thị một lần sau khi lưu và gửi qua email cho người dùng.</p>
            @endunless

            <div class="hang-nut">
                <button type="submit">Lưu</button>
                <a class="nut nut-xam" href="{{ route('nguoi-dung.index') }}">Hủy</a>
            </div>
        </form>
    </div>
    <script>
        (function () {
            var canBoMon = @json($canBoMon).map(String);
            var vt = document.getElementById('vai_tro'), kh = document.getElementById('khung-bo-mon');
            function capNhat() { kh.style.display = canBoMon.indexOf(String(vt.value)) >= 0 ? '' : 'none'; }
            vt.addEventListener('change', capNhat); capNhat();
        })();
    </script>
@endsection
