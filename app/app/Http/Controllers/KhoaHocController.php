<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\KhoaHoc;
use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quản trị viên quản lý danh mục khóa học. */
class KhoaHocController extends Controller
{
    public function index(): View
    {
        return view('khoa-hoc.index', ['ds' => KhoaHoc::withCount('chuongTrinhs')->orderBy('tenKhoaHoc')->get()]);
    }

    public function create(): View
    {
        return view('khoa-hoc.form', ['khoaHoc' => new KhoaHoc]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->kiemTra($request, null);
        $ban = KhoaHoc::create(['tenKhoaHoc' => $d['ten']]);
        NhatKy::ghi($request->user()->getKey(), 'Thêm khóa học', 'khóa học', $ban->getKey(), $d['ten']);

        return redirect()->route('khoa-hoc.index')->with('thanh_cong', 'Đã thêm khóa học.');
    }

    public function edit(KhoaHoc $khoaHoc): View
    {
        return view('khoa-hoc.form', ['khoaHoc' => $khoaHoc]);
    }

    public function update(Request $request, KhoaHoc $khoaHoc): RedirectResponse
    {
        $d = $this->kiemTra($request, $khoaHoc);
        $cu = $khoaHoc->tenKhoaHoc;
        $khoaHoc->update(['tenKhoaHoc' => $d['ten']]);
        NhatKy::ghi($request->user()->getKey(), 'Sửa khóa học', 'khóa học', $khoaHoc->getKey(), "{$cu} → {$d['ten']}");

        return redirect()->route('khoa-hoc.index')->with('thanh_cong', 'Đã cập nhật khóa học.');
    }

    public function destroy(Request $request, KhoaHoc $khoaHoc): RedirectResponse
    {
        $so = $khoaHoc->chuongTrinhs()->count();
        if ($so > 0) {
            return back()->with('loi', "Không thể xóa: còn {$so} chương trình đào tạo áp dụng khóa học này.");
        }
        $ten = $khoaHoc->tenKhoaHoc;
        $ma = $khoaHoc->getKey();
        $khoaHoc->delete();
        NhatKy::ghi($request->user()->getKey(), 'Xóa khóa học', 'khóa học', $ma, $ten);

        return redirect()->route('khoa-hoc.index')->with('thanh_cong', 'Đã xóa khóa học.');
    }

    /** @return array<string, mixed> */
    private function kiemTra(Request $request, ?KhoaHoc $hienTai): array
    {
        $request->merge(['ten' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('ten')))]);

        return $request->validate([
            'ten' => ['required', 'string', 'max:50', Rule::unique('khoahoc', 'tenKhoaHoc')->ignore($hienTai?->getKey(), 'maKhoaHoc')],
        ], [
            'ten.required' => 'Vui lòng nhập tên khóa học.',
            'ten.unique' => 'Đã có khóa học trùng tên.',
        ]);
    }
}
