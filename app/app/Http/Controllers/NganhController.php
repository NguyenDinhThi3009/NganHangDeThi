<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\BoMon;
use App\Models\NganHangDeThi\Nganh;
use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quản trị viên quản lý danh mục ngành (mỗi ngành thuộc một bộ môn, có các chương trình đào tạo riêng). */
class NganhController extends Controller
{
    public function index(): View
    {
        return view('nganh.index', [
            'ds' => Nganh::with('boMon.khoa')->withCount('chuongTrinhs')->orderBy('tenNganh')->get(),
        ]);
    }

    public function create(): View
    {
        return view('nganh.form', ['nganh' => new Nganh, 'boMons' => $this->boMons()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->kiemTra($request, null);
        $nganh = Nganh::create($d);
        NhatKy::ghi($request->user()->getKey(), 'Thêm ngành', 'Ngành', $nganh->getKey(), $nganh->tenDayDu());

        return redirect()->route('nganh.index')->with('thanh_cong', 'Đã thêm ngành.');
    }

    public function edit(Nganh $nganh): View
    {
        return view('nganh.form', ['nganh' => $nganh, 'boMons' => $this->boMons()]);
    }

    public function update(Request $request, Nganh $nganh): RedirectResponse
    {
        $d = $this->kiemTra($request, $nganh);
        $cu = $nganh->tenDayDu();
        $nganh->update($d);
        NhatKy::ghi($request->user()->getKey(), 'Sửa ngành', 'Ngành', $nganh->getKey(), $cu.' → '.$nganh->tenDayDu());

        return redirect()->route('nganh.index')->with('thanh_cong', 'Đã cập nhật ngành.');
    }

    public function destroy(Request $request, Nganh $nganh): RedirectResponse
    {
        $so = $nganh->chuongTrinhs()->count();
        if ($so > 0) {
            return back()->with('loi', "Không thể xóa: ngành còn {$so} chương trình đào tạo.");
        }
        $ten = $nganh->tenDayDu();
        $ma = $nganh->getKey();
        $nganh->delete();
        NhatKy::ghi($request->user()->getKey(), 'Xóa ngành', 'Ngành', $ma, $ten);

        return redirect()->route('nganh.index')->with('thanh_cong', 'Đã xóa ngành.');
    }

    private function boMons()
    {
        return BoMon::with('khoa')->orderBy('tenBoMon')->get();
    }

    /** @return array<string, mixed> */
    private function kiemTra(Request $request, ?Nganh $hienTai): array
    {
        $request->merge([
            'ten' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('ten'))),
            'ma_so' => preg_replace('/\s+/u', '', (string) $request->input('ma_so')),
        ]);

        $d = $request->validate([
            'ten' => ['required', 'string', 'max:255'],
            'ma_so' => ['nullable', 'string', 'max:20', Rule::unique('nganh', 'maSoNganh')->ignore($hienTai?->getKey(), 'maNganh')],
            'ma_bo_mon' => ['required', 'integer', 'exists:bomon,maBoMon'],
        ], [
            'ten.required' => 'Vui lòng nhập tên ngành.',
            'ma_so.unique' => 'Đã có ngành khác dùng mã ngành này.',
            'ma_bo_mon.required' => 'Vui lòng chọn bộ môn quản lý ngành.',
            'ma_bo_mon.exists' => 'Bộ môn đã chọn không tồn tại.',
        ]);

        return [
            'tenNganh' => $d['ten'],
            'maSoNganh' => $d['ma_so'] !== '' ? $d['ma_so'] : null,
            'maBoMon' => (int) $d['ma_bo_mon'],
        ];
    }
}
