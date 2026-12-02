<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\BoMon;
use App\Models\NganHangDeThi\NguoiDung;
use App\Models\NganHangDeThi\PhanCongHocPhan;
use App\Models\NganHangDeThi\VaiTro;
use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quản lý người dùng và phân quyền (UC-12, FR-13): chỉ Quản trị viên. */
class NguoiDungController extends Controller
{
    public const HOC_VI = ['Cử nhân', 'Kỹ sư', 'Thạc sĩ', 'Tiến sĩ', 'Phó giáo sư', 'Giáo sư'];

    private const CAN_BO_MON = ['Giảng viên', 'Trưởng bộ môn'];

    public function index(Request $request): View
    {
        $tuKhoa = trim((string) $request->query('q', ''));
        $vaiTro = $request->query('vai_tro');
        $trangThai = $request->query('trang_thai');

        $nguoiDungs = NguoiDung::with(['vaiTro', 'boMon'])
            ->when($tuKhoa !== '', fn ($q) => $q->where(fn ($w) => $w->where('hoTen', 'like', "%{$tuKhoa}%")->orWhere('email', 'like', "%{$tuKhoa}%")))
            ->when($vaiTro, fn ($q) => $q->where('maVaiTro', $vaiTro))
            ->when(in_array($trangThai, ['Hoạt động', 'Khóa'], true), fn ($q) => $q->where('trangThai', $trangThai))
            ->orderBy('hoTen')->paginate(20)->withQueryString();

        return view('nguoi-dung.index', [
            'nguoiDungs' => $nguoiDungs,
            'vaiTros' => VaiTro::orderBy('maVaiTro')->get(),
            'tuKhoa' => $tuKhoa, 'locVaiTro' => $vaiTro, 'locTrangThai' => $trangThai,
        ]);
    }

    public function create(): View
    {
        return $this->bieuMau(new NguoiDung(['trangThai' => 'Hoạt động']));
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->kiemTra($request, null);
        $matKhau = self::taoMatKhauTam();

        $nd = NguoiDung::create([
            'hoTen' => $d['ho_ten'], 'email' => $d['email'], 'matKhauMaHoa' => $matKhau,
            'maVaiTro' => $d['vai_tro'], 'maBoMon' => $d['bo_mon'] ?? null,
            'trinhDoHocVi' => $d['hoc_vi'] ?? null, 'trangThai' => 'Hoạt động', 'ngayTao' => now(),
        ]);
        NhatKy::ghi($request->user()->getKey(), 'Thêm tài khoản', 'Người dùng', $nd->getKey(), "{$nd->email}, vai trò {$nd->vaiTro->tenVaiTro}");
        $daGui = $this->guiThongBao($nd, $matKhau, 'Tài khoản của bạn đã được tạo');

        return redirect()->route('nguoi-dung.index')->with('thanh_cong', "Đã thêm tài khoản {$nd->email}.")
            ->with('mat_khau_tam', ['email' => $nd->email, 'mat_khau' => $matKhau, 'da_gui' => $daGui]);
    }

    public function edit(NguoiDung $nguoiDung): View
    {
        return $this->bieuMau($nguoiDung);
    }

    public function update(Request $request, NguoiDung $nguoiDung): RedirectResponse
    {
        $d = $this->kiemTra($request, $nguoiDung);

        $vaiTroMoi = (int) $d['vai_tro'];
        if ($vaiTroMoi !== (int) $nguoiDung->maVaiTro) {
            if ($nguoiDung->is($request->user())) {
                return back()->withInput()->with('loi', 'Bạn không thể tự đổi vai trò của chính mình.');
            }
            if ($this->laQtvCuoiCung($nguoiDung)) {
                return back()->withInput()->with('loi', 'Đây là quản trị viên đang hoạt động cuối cùng, không thể đổi vai trò.');
            }
        }

        $cu = $nguoiDung->only(['hoTen', 'email', 'maVaiTro', 'maBoMon', 'trinhDoHocVi']);
        $nguoiDung->update([
            'hoTen' => $d['ho_ten'], 'email' => $d['email'], 'maVaiTro' => $vaiTroMoi,
            'maBoMon' => $d['bo_mon'] ?? null, 'trinhDoHocVi' => $d['hoc_vi'] ?? null,
        ]);
        $moi = $nguoiDung->only(['hoTen', 'email', 'maVaiTro', 'maBoMon', 'trinhDoHocVi']);
        $doi = [];
        foreach ($moi as $k => $v) {
            if ((string) $v !== (string) $cu[$k]) {
                $doi[] = "{$k}: ".($cu[$k] ?? '—').' → '.($v ?? '—');
            }
        }
        NhatKy::ghi($request->user()->getKey(), 'Sửa tài khoản', 'Người dùng', $nguoiDung->getKey(), $doi ? implode('; ', $doi) : 'Không thay đổi');

        $phanHoi = redirect()->route('nguoi-dung.index')->with('thanh_cong', 'Đã cập nhật tài khoản.');
        if ($vaiTroMoi !== (int) $cu['maVaiTro'] && $this->coPhanCongDangHieuLuc($nguoiDung)) {
            $phanHoi->with('canh_bao', 'Tài khoản này vẫn còn phân công học phần đang hiệu lực. Hãy kiểm tra lại ở menu Phân công học phần.');
        }

        return $phanHoi;
    }

    public function doiTrangThai(Request $request, NguoiDung $nguoiDung): RedirectResponse
    {
        if ($nguoiDung->trangThai === 'Hoạt động') {
            if ($nguoiDung->is($request->user())) {
                return back()->with('loi', 'Bạn không thể tự khóa tài khoản của mình.');
            }
            if ($this->laQtvCuoiCung($nguoiDung)) {
                return back()->with('loi', 'Đây là quản trị viên đang hoạt động cuối cùng, không thể khóa.');
            }
            $nguoiDung->update(['trangThai' => 'Khóa']);
            $hanhDong = 'Khóa tài khoản';
            $thongBao = "Đã khóa tài khoản {$nguoiDung->email}.";
        } else {
            $nguoiDung->update(['trangThai' => 'Hoạt động']);
            $hanhDong = 'Mở khóa tài khoản';
            $thongBao = "Đã mở khóa tài khoản {$nguoiDung->email}.";
        }
        NhatKy::ghi($request->user()->getKey(), $hanhDong, 'Người dùng', $nguoiDung->getKey(), $nguoiDung->email);

        $phanHoi = back()->with('thanh_cong', $thongBao);
        if ($nguoiDung->trangThai === 'Khóa' && $this->coPhanCongDangHieuLuc($nguoiDung)) {
            $phanHoi->with('canh_bao', 'Tài khoản vừa khóa vẫn còn phân công học phần đang hiệu lực. Hãy kết thúc phân công hoặc phân công người khác.');
        }

        return $phanHoi;
    }

    public function datLaiMatKhau(Request $request, NguoiDung $nguoiDung): RedirectResponse
    {
        $matKhau = self::taoMatKhauTam();
        $nguoiDung->update(['matKhauMaHoa' => $matKhau]);
        NhatKy::ghi($request->user()->getKey(), 'Đặt lại mật khẩu', 'Người dùng', $nguoiDung->getKey(), $nguoiDung->email);
        $daGui = $this->guiThongBao($nguoiDung, $matKhau, 'Mật khẩu của bạn đã được đặt lại');

        return back()->with('thanh_cong', "Đã đặt lại mật khẩu cho {$nguoiDung->email}.")
            ->with('mat_khau_tam', ['email' => $nguoiDung->email, 'mat_khau' => $matKhau, 'da_gui' => $daGui]);
    }

    private function bieuMau(NguoiDung $nguoiDung): View
    {
        return view('nguoi-dung.form', [
            'nd' => $nguoiDung,
            'vaiTros' => VaiTro::orderBy('maVaiTro')->get(),
            'boMons' => BoMon::orderBy('tenBoMon')->get(),
            'hocVis' => self::HOC_VI,
            'canBoMon' => VaiTro::whereIn('tenVaiTro', self::CAN_BO_MON)->pluck('maVaiTro')->all(),
            'laChinhMinh' => $nguoiDung->exists && $nguoiDung->is(auth()->user()),
        ]);
    }

    /** @return array<string, mixed> */
    private function kiemTra(Request $request, ?NguoiDung $hienTai): array
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $d = $request->validate([
            'ho_ten' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('nguoidung', 'email')->ignore($hienTai?->getKey(), 'maNguoiDung')],
            'vai_tro' => ['required', Rule::exists('vaitro', 'maVaiTro')],
            'bo_mon' => ['nullable', Rule::exists('bomon', 'maBoMon')],
            'hoc_vi' => ['nullable', 'string', 'max:50'],
        ], [
            'ho_ten.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email này đã có tài khoản.',
            'vai_tro.required' => 'Vui lòng chọn vai trò.',
        ]);

        $ten = VaiTro::where('maVaiTro', $d['vai_tro'])->value('tenVaiTro');
        if (in_array($ten, self::CAN_BO_MON, true) && empty($d['bo_mon'])) {
            abort(back()->withInput()->withErrors(['bo_mon' => 'Giảng viên và Trưởng bộ môn phải thuộc một bộ môn.']));
        }
        if (! in_array($ten, self::CAN_BO_MON, true)) {
            $d['bo_mon'] = null; // vai trò khác không gắn bộ môn
        }

        return $d;
    }

    private function laQtvCuoiCung(NguoiDung $nguoiDung): bool
    {
        if ($nguoiDung->vaiTro?->tenVaiTro !== 'Quản trị viên' || $nguoiDung->trangThai !== 'Hoạt động') {
            return false;
        }

        return NguoiDung::where('trangThai', 'Hoạt động')
            ->whereHas('vaiTro', fn ($q) => $q->where('tenVaiTro', 'Quản trị viên'))
            ->where('maNguoiDung', '!=', $nguoiDung->getKey())->doesntExist();
    }

    private function coPhanCongDangHieuLuc(NguoiDung $nguoiDung): bool
    {
        return PhanCongHocPhan::where('maNguoiDung', $nguoiDung->getKey())->where('trangThai', 'Đang hiệu lực')->exists();
    }

    private static function taoMatKhauTam(): string
    {
        $chuCai = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $so = '23456789';
        $kyTu = [];
        for ($i = 0; $i < 8; $i++) {
            $kyTu[] = $chuCai[random_int(0, strlen($chuCai) - 1)];
        }
        $kyTu[] = $so[random_int(0, 7)];
        $kyTu[] = $so[random_int(0, 7)];
        shuffle($kyTu);

        return implode('', $kyTu);
    }

    /** Gửi email thông báo; lỗi gửi không làm hỏng thao tác (QTV vẫn thấy mật khẩu tạm trên màn hình). */
    private function guiThongBao(NguoiDung $nd, string $matKhau, string $tieuDe): bool
    {
        try {
            Mail::raw("Xin chào {$nd->hoTen},\n\n{$tieuDe} trên hệ thống Ngân hàng đề thi.\nEmail đăng nhập: {$nd->email}\nMật khẩu tạm: {$matKhau}\n\nVui lòng giữ bí mật mật khẩu này.", function ($m) use ($nd, $tieuDe) {
                $m->to($nd->email)->subject($tieuDe.' - Ngân hàng đề thi');
            });

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
