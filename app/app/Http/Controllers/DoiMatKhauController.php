<?php

namespace App\Http\Controllers;

use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/** Người dùng tự đổi mật khẩu của mình. */
class DoiMatKhauController extends Controller
{
    public function form(): View
    {
        return view('tai-khoan.doi-mat-khau');
    }

    public function doi(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'mat_khau_cu' => ['required', 'string'],
            'mat_khau_moi' => ['required', 'string', 'min:8', 'max:72', 'regex:/[A-Za-z]/', 'regex:/\d/', 'confirmed'],
        ], [
            'mat_khau_cu.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'mat_khau_moi.required' => 'Vui lòng nhập mật khẩu mới.',
            'mat_khau_moi.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'mat_khau_moi.max' => 'Mật khẩu mới tối đa 72 ký tự.',
            'mat_khau_moi.regex' => 'Mật khẩu mới phải gồm cả chữ và số.',
            'mat_khau_moi.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        $nguoiDung = $request->user();
        if (! Hash::check($d['mat_khau_cu'], $nguoiDung->matKhauMaHoa)) {
            return back()->withErrors(['mat_khau_cu' => 'Mật khẩu hiện tại không đúng.']);
        }
        if (Hash::check($d['mat_khau_moi'], $nguoiDung->matKhauMaHoa)) {
            return back()->withErrors(['mat_khau_moi' => 'Mật khẩu mới phải khác mật khẩu hiện tại.']);
        }

        $nguoiDung->update(['matKhauMaHoa' => $d['mat_khau_moi']]);
        NhatKy::ghi($nguoiDung->getKey(), 'Đổi mật khẩu', 'Người dùng', $nguoiDung->getKey(), 'Người dùng tự đổi mật khẩu');
        $request->session()->regenerate();

        return redirect()->route('trang-chu')->with('thanh_cong', 'Đã đổi mật khẩu.');
    }
}
