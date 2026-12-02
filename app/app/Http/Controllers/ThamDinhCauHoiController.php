<?php

namespace App\Http\Controllers;

use App\Jobs\ThamDinhCauHoiJob;
use App\Models\NganHangDeThi\CauHoi;
use App\Support\MucDoBloom;
use App\Support\NhatKy;
use App\Support\QuyenCauHoi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Thẩm định câu hỏi bằng LLM (UC-06). */
class ThamDinhCauHoiController extends Controller
{
    /** Thẩm định các câu đã chọn trong danh sách (chạy nền). */
    public function nhieu(Request $request): RedirectResponse
    {
        $ids = array_map('intval', (array) $request->input('ids', []));
        if (! $ids) {
            return back()->with('loi', 'Hãy chọn ít nhất một câu hỏi để thẩm định.');
        }
        $nd = $request->user();
        $duocPhep = CauHoi::whereIn('maCauHoi', $ids)->get()->filter(fn ($c) => QuyenCauHoi::duocThaoTac($nd, $c))->pluck('maCauHoi')->all();
        if (! $duocPhep) {
            return back()->with('loi', 'Bạn không có quyền thẩm định các câu đã chọn.');
        }
        $duocPhep = array_slice($duocPhep, 0, 40);

        Cache::put(ThamDinhCauHoiJob::khoaTrangThai($nd->getKey()), [
            'trang_thai' => 'Đang thẩm định', 'thong_bao' => 'Đang thẩm định '.count($duocPhep).' câu hỏi...',
            'so_cau' => count($duocPhep), 'cap_nhat' => now()->format('H:i:s d/m/Y'),
        ], now()->addHours(6));
        ThamDinhCauHoiJob::dispatch($nd->getKey(), array_values($duocPhep));
        NhatKy::ghi($nd->getKey(), 'Thẩm định câu hỏi', 'Câu hỏi', null, count($duocPhep).' câu');

        return redirect()->route('cau-hoi.index')->with('thanh_cong', 'Đã gửi thẩm định '.count($duocPhep).' câu, kết quả sẽ hiện sau ít phút.');
    }

    /** Thẩm định một câu ngay từ trang chi tiết. */
    public function mot(Request $request, CauHoi $cauHoi): RedirectResponse
    {
        abort_unless(QuyenCauHoi::duocThaoTac($request->user(), $cauHoi), 403);
        $nd = $request->user();
        Cache::put(ThamDinhCauHoiJob::khoaTrangThai($nd->getKey()), [
            'trang_thai' => 'Đang thẩm định', 'thong_bao' => 'Đang thẩm định câu #'.$cauHoi->maCauHoi.'...',
            'so_cau' => 1, 'cap_nhat' => now()->format('H:i:s d/m/Y'),
        ], now()->addHours(6));
        ThamDinhCauHoiJob::dispatch($nd->getKey(), [(int) $cauHoi->maCauHoi]);

        return redirect()->route('cau-hoi.show', $cauHoi->maCauHoi)->with('thanh_cong', 'Đã gửi thẩm định, tải lại trang sau ít phút để xem kết quả.');
    }

    /** Áp dụng Bloom và độ khó đề xuất vào câu hỏi. */
    public function apDung(Request $request, CauHoi $cauHoi): RedirectResponse
    {
        abort_unless(QuyenCauHoi::duocThaoTac($request->user(), $cauHoi), 403);
        $td = $cauHoi->thamDinh;
        if (! $td) {
            return back()->with('loi', 'Câu hỏi này chưa có kết quả thẩm định.');
        }
        $bloom = in_array($td->bloomDeXuat, MucDoBloom::BANG, true) ? $td->bloomDeXuat : $cauHoi->mucDoBloom;
        $doKho = in_array($td->doKhoDeXuat, ['Dễ', 'Trung bình', 'Khó'], true) ? $td->doKhoDeXuat : $cauHoi->doKho;
        $cauHoi->update(['mucDoBloom' => $bloom, 'doKho' => $doKho]);
        NhatKy::ghi($request->user()->getKey(), 'Áp dụng đề xuất thẩm định', 'Câu hỏi', $cauHoi->getKey(), "{$bloom}, {$doKho}");

        return back()->with('thanh_cong', 'Đã cập nhật mức Bloom và độ khó theo đề xuất.');
    }
}
