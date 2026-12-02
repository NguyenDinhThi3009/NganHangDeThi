<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Tài khoản bị khóa khi đang đăng nhập thì bị đăng xuất ở yêu cầu kế tiếp (UC-12). */
class TaiKhoanHoatDong
{
    public function handle(Request $request, Closure $next): Response
    {
        $nguoiDung = $request->user();
        if ($nguoiDung && $nguoiDung->trangThai !== 'Hoạt động') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.']);
        }

        return $next($request);
    }
}
