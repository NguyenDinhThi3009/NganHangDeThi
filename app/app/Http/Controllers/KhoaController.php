<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\Khoa;
use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quản trị viên quản lý danh mục khoa. */
class KhoaController extends Controller
{
    public function index(): View
    {
        return view('khoa.index', ['ds' => Khoa::withCount('boMons')->orderBy('tenKhoa')->get()]);
    }

    public function create(): View
    {
        return view('khoa.form', ['khoa' => new Khoa]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->kiemTra($request, null);
        $ban = Khoa::create(['tenKhoa' => $d['ten']]);
        NhatKy::ghi($request->user()->getKey(), 'Thêm khoa', 'khoa', $ban->getKey(), $d['ten']);

        return redirect()->route('khoa.index')->with('thanh_cong', 'Đã thêm khoa.');
    }

    public function edit(Khoa $khoa): View
    {
        return view('khoa.form', ['khoa' => $khoa]);
    }

    public function update(Request $request, Khoa $khoa): RedirectResponse
    {
        $d = $this->kiemTra($request, $khoa);
        $cu = $khoa->tenKhoa;
        $khoa->update(['tenKhoa' => $d['ten']]);
        NhatKy::ghi($request->user()->getKey(), 'Sửa khoa', 'khoa', $khoa->getKey(), "{$cu} → {$d['ten']}");

        return redirect()->route('khoa.index')->with('thanh_cong', 'Đã cập nhật khoa.');
    }

    public function destroy(Request $request, Khoa $khoa): RedirectResponse
    {
        $so = $khoa->boMons()->count();
        if ($so > 0) {
            return back()->with('loi', "Không thể xóa: khoa còn {$so} bộ môn. Hãy chuyển bộ môn sang khoa khác trước.");
        }
        $ten = $khoa->tenKhoa;
        $ma = $khoa->getKey();
        $khoa->delete();
        NhatKy::ghi($request->user()->getKey(), 'Xóa khoa', 'khoa', $ma, $ten);

        return redirect()->route('khoa.index')->with('thanh_cong', 'Đã xóa khoa.');
    }

    /** @return array<string, mixed> */
    private function kiemTra(Request $request, ?Khoa $hienTai): array
    {
        $request->merge(['ten' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('ten')))]);

        return $request->validate([
            'ten' => ['required', 'string', 'max:255', Rule::unique('khoa', 'tenKhoa')->ignore($hienTai?->getKey(), 'maKhoa')],
        ], [
            'ten.required' => 'Vui lòng nhập tên khoa.',
            'ten.unique' => 'Đã có khoa trùng tên.',
        ]);
    }
}
