<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\BoMon;
use App\Models\NganHangDeThi\HocPhan;
use App\Models\NganHangDeThi\Khoa;
use App\Models\NganHangDeThi\PhanCongHocPhan;
use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quản lý danh mục bộ môn và gán học phần cho bộ môn (UC-20, phần của Quản trị viên). */
class BoMonController extends Controller
{
    public function index(): View
    {
        return view('bo-mon.index', [
            'boMons' => BoMon::with('khoa')->withCount(['nguoiDungs', 'hocPhans', 'nganhs'])->orderBy('tenBoMon')->get(),
            'chuaGan' => HocPhan::whereNull('maBoMon')->count(),
        ]);
    }

    public function create(): View
    {
        return view('bo-mon.form', ['boMon' => new BoMon, 'khoas' => Khoa::orderBy('tenKhoa')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->kiemTra($request, null);
        $boMon = BoMon::create(['tenBoMon' => $d['ten'], 'maKhoa' => (int) $d['ma_khoa']]);
        NhatKy::ghi($request->user()->getKey(), 'Thêm bộ môn', 'Bộ môn', $boMon->getKey(), $boMon->tenBoMon);

        return redirect()->route('bo-mon.hoc-phan', $boMon->getKey())->with('thanh_cong', 'Đã thêm bộ môn. Hãy chọn các học phần thuộc bộ môn này.');
    }

    public function edit(BoMon $boMon): View
    {
        return view('bo-mon.form', ['boMon' => $boMon, 'khoas' => Khoa::orderBy('tenKhoa')->get()]);
    }

    public function update(Request $request, BoMon $boMon): RedirectResponse
    {
        $d = $this->kiemTra($request, $boMon);
        $cu = $boMon->tenBoMon;
        $boMon->update(['tenBoMon' => $d['ten'], 'maKhoa' => (int) $d['ma_khoa']]);
        NhatKy::ghi($request->user()->getKey(), 'Sửa bộ môn', 'Bộ môn', $boMon->getKey(), "{$cu} → {$boMon->tenBoMon}");

        return redirect()->route('bo-mon.index')->with('thanh_cong', 'Đã cập nhật bộ môn.');
    }

    public function destroy(Request $request, BoMon $boMon): RedirectResponse
    {
        $soNguoi = $boMon->nguoiDungs()->count();
        $soHocPhan = $boMon->hocPhans()->count();
        $soNganh = $boMon->nganhs()->count();
        if ($soNguoi > 0 || $soHocPhan > 0 || $soNganh > 0) {
            return back()->with('loi', "Không thể xóa: bộ môn còn {$soNguoi} người dùng, {$soHocPhan} học phần và {$soNganh} ngành. Hãy chuyển sang bộ môn khác trước.");
        }
        $ten = $boMon->tenBoMon;
        $boMon->delete();
        NhatKy::ghi($request->user()->getKey(), 'Xóa bộ môn', 'Bộ môn', $boMon->getKey(), $ten);

        return redirect()->route('bo-mon.index')->with('thanh_cong', 'Đã xóa bộ môn.');
    }

    /** Màn hình gán học phần cho bộ môn. */
    public function hocPhan(BoMon $boMon): View
    {
        return view('bo-mon.hoc-phan', [
            'boMon' => $boMon,
            'hocPhans' => HocPhan::with('boMon')->orderBy('maHocPhan')->get(),
        ]);
    }

    public function luuHocPhan(Request $request, BoMon $boMon): RedirectResponse
    {
        $chon = array_values(array_unique(array_map('strval', (array) $request->input('hoc_phan', []))));
        $hop = HocPhan::whereIn('maHocPhan', $chon)->pluck('maHocPhan')->map(fn ($v) => (string) $v)->all();
        if (count($hop) !== count($chon)) {
            return back()->with('loi', 'Có học phần không tồn tại trong danh sách đã chọn.');
        }

        $hienCo = HocPhan::where('maBoMon', $boMon->getKey())->pluck('maHocPhan')->map(fn ($v) => (string) $v)->all();
        $them = array_values(array_diff($hop, $hienCo));
        $bo = array_values(array_diff($hienCo, $hop));

        $chuyenTuBoMonKhac = HocPhan::whereIn('maHocPhan', $them)->whereNotNull('maBoMon')->count();
        HocPhan::whereIn('maHocPhan', $them)->update(['maBoMon' => $boMon->getKey()]);
        HocPhan::whereIn('maHocPhan', $bo)->update(['maBoMon' => null]);

        NhatKy::ghi($request->user()->getKey(), 'Gán học phần cho bộ môn', 'Bộ môn', $boMon->getKey(),
            "{$boMon->tenBoMon}: thêm ".(count($them) ?: 'không').' học phần, bỏ '.(count($bo) ?: 'không').' học phần'
            .($them ? '; thêm: '.implode(', ', $them) : '').($bo ? '; bỏ: '.implode(', ', $bo) : ''));

        $phanHoi = redirect()->route('bo-mon.index')->with('thanh_cong', 'Đã cập nhật học phần của bộ môn '.$boMon->tenBoMon.'.');
        $coPhanCong = PhanCongHocPhan::whereIn('maHocPhan', $bo)->where('trangThai', 'Đang hiệu lực')->exists();
        if ($coPhanCong) {
            $phanHoi->with('canh_bao', 'Một số học phần vừa bỏ khỏi bộ môn vẫn còn phân công đang hiệu lực. Trưởng bộ môn mới của học phần cần kiểm tra lại phân công.');
        } elseif ($chuyenTuBoMonKhac > 0) {
            $phanHoi->with('canh_bao', "{$chuyenTuBoMonKhac} học phần đã được chuyển từ bộ môn khác sang bộ môn này.");
        }

        return $phanHoi;
    }

    /** @return array<string, mixed> */
    private function kiemTra(Request $request, ?BoMon $hienTai): array
    {
        $request->merge(['ten' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('ten')))]);

        return $request->validate([
            'ten' => ['required', 'string', 'max:255', Rule::unique('bomon', 'tenBoMon')->ignore($hienTai?->getKey(), 'maBoMon')],
            'ma_khoa' => ['required', 'integer', 'exists:khoa,maKhoa'],
        ], [
            'ma_khoa.required' => 'Vui lòng chọn khoa của bộ môn.',
            'ma_khoa.exists' => 'Khoa đã chọn không tồn tại.',
            'ten.required' => 'Vui lòng nhập tên bộ môn.',
            'ten.unique' => 'Đã có bộ môn trùng tên.',
        ]);
    }
}
