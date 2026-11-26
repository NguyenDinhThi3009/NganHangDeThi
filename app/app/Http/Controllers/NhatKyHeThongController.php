<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\NguoiDung;
use App\Models\NganHangDeThi\NhatKyGoiLLM;
use App\Models\NganHangDeThi\NhatKyThaoTac;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Xem nhật ký thao tác và nhật ký gọi LLM (UC-22, FR-23): chỉ Quản trị viên. */
class NhatKyHeThongController extends Controller
{
    public function index(Request $request): View
    {
        $loai = $request->query('loai') === 'llm' ? 'llm' : 'thao-tac';
        $request->validate([
            'tu_ngay' => ['nullable', 'date'],
            'den_ngay' => ['nullable', 'date', 'after_or_equal:tu_ngay'],
        ], ['den_ngay.after_or_equal' => 'Đến ngày phải sau hoặc bằng Từ ngày.']);

        return $loai === 'llm' ? $this->nhatKyLlm($request) : $this->nhatKyThaoTac($request);
    }

    private function nhatKyThaoTac(Request $request): View
    {
        $tuKhoa = trim((string) $request->query('q', ''));
        $ban = NhatKyThaoTac::with('nguoiDung')
            ->when($request->query('nguoi_dung'), fn ($q, $v) => $q->where('maNguoiDung', $v))
            ->when($request->query('hanh_dong'), fn ($q, $v) => $q->where('hanhDong', $v))
            ->when($request->query('doi_tuong'), fn ($q, $v) => $q->where('doiTuongTacDong', $v))
            ->when($request->query('tu_ngay'), fn ($q, $v) => $q->where('thoiGian', '>=', $v.' 00:00:00'))
            ->when($request->query('den_ngay'), fn ($q, $v) => $q->where('thoiGian', '<=', $v.' 23:59:59'))
            ->when($tuKhoa !== '', fn ($q) => $q->where('chiTiet', 'like', "%{$tuKhoa}%"))
            ->orderByDesc('thoiGian')->orderByDesc('maNhatKyThaoTac')
            ->paginate(30)->withQueryString();

        return view('nhat-ky.index', [
            'loai' => 'thao-tac', 'ban' => $ban, 'tuKhoa' => $tuKhoa,
            'nguoiDungs' => NguoiDung::orderBy('hoTen')->get(['maNguoiDung', 'hoTen', 'email']),
            'hanhDongs' => NhatKyThaoTac::distinct()->orderBy('hanhDong')->pluck('hanhDong'),
            'doiTuongs' => NhatKyThaoTac::distinct()->orderBy('doiTuongTacDong')->pluck('doiTuongTacDong'),
        ]);
    }

    private function nhatKyLlm(Request $request): View
    {
        $loc = fn () => NhatKyGoiLLM::query()
            ->when($request->query('nguoi_dung'), fn ($q, $v) => $q->where('maNguoiDung', $v))
            ->when($request->query('tac_vu'), fn ($q, $v) => $q->where('loaiTacVu', $v))
            ->when($request->query('model'), fn ($q, $v) => $q->where('tenModel', $v))
            ->when($request->query('trang_thai'), fn ($q, $v) => $q->where('trangThai', $v))
            ->when($request->query('tu_ngay'), fn ($q, $v) => $q->where('ngayTao', '>=', $v.' 00:00:00'))
            ->when($request->query('den_ngay'), fn ($q, $v) => $q->where('ngayTao', '<=', $v.' 23:59:59'));

        $tong = $loc()->selectRaw('COUNT(*) as so_lan, COALESCE(SUM(soTokenVao),0) as vao, COALESCE(SUM(soTokenRa),0) as ra, COALESCE(AVG(thoiGianXuLyMs),0) as tb_ms')->first();

        return view('nhat-ky.index', [
            'loai' => 'llm',
            'ban' => $loc()->with('nguoiDung')->orderByDesc('ngayTao')->orderByDesc('maNhatKyLLM')->paginate(30)->withQueryString(),
            'tong' => $tong,
            'nguoiDungs' => NguoiDung::orderBy('hoTen')->get(['maNguoiDung', 'hoTen', 'email']),
            'tacVus' => NhatKyGoiLLM::distinct()->orderBy('loaiTacVu')->pluck('loaiTacVu'),
            'models' => NhatKyGoiLLM::distinct()->orderBy('tenModel')->pluck('tenModel'),
            'trangThais' => NhatKyGoiLLM::distinct()->orderBy('trangThai')->pluck('trangThai'),
        ]);
    }
}
