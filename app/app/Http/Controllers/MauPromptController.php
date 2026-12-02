<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\MauPrompt;
use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Quản lý phiên bản mẫu prompt cho từng loại tác vụ LLM (UC-21, FR-22): chỉ Quản trị viên. */
class MauPromptController extends Controller
{
    /** Loại tác vụ => đã được hệ thống áp dụng chưa. */
    public const LOAI = ['Sinh câu hỏi' => true, 'Thẩm định' => true, 'Embedding' => false];

    public function index(Request $request): View
    {
        $loai = $this->loai($request->query('loai'));

        return view('mau-prompt.index', [
            'loai' => $loai,
            'daAPDung' => self::LOAI[$loai],
            'loais' => array_keys(self::LOAI),
            'phienBans' => MauPrompt::where('loaiTacVu', $loai)->withCount('nhatKyGoiLLMs')->orderByDesc('phienBan')->get(),
        ]);
    }

    public function show(MauPrompt $mauPrompt): View
    {
        $mauPrompt->loadCount('nhatKyGoiLLMs');

        return view('mau-prompt.show', ['m' => $mauPrompt, 'daAPDung' => self::LOAI[$mauPrompt->loaiTacVu] ?? false]);
    }

    public function create(Request $request): View
    {
        $loai = $this->loai($request->query('loai'));
        $goc = $request->query('tu') ? MauPrompt::where('loaiTacVu', $loai)->find($request->query('tu')) : null;
        $goc ??= MauPrompt::where('loaiTacVu', $loai)->where('dangSuDung', true)->first();

        return view('mau-prompt.form', [
            'loai' => $loai,
            'noiDung' => old('noi_dung', $goc?->noiDungPrompt),
            'goc' => $goc,
            'phienBanMoi' => ((int) MauPrompt::where('loaiTacVu', $loai)->max('phienBan')) + 1,
            'daAPDung' => self::LOAI[$loai],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'loai' => ['required', 'in:'.implode(',', array_keys(self::LOAI))],
            'noi_dung' => ['required', 'string', 'min:20', 'max:6000'],
        ], [
            'noi_dung.required' => 'Nội dung prompt không được để trống.',
            'noi_dung.min' => 'Nội dung prompt quá ngắn (tối thiểu 20 ký tự).',
            'noi_dung.max' => 'Nội dung prompt quá dài (tối đa 6000 ký tự).',
        ]);
        $noiDung = trim(str_replace("\r\n", "\n", $d['noi_dung']));
        if ($noiDung === '') {
            return back()->withInput()->withErrors(['noi_dung' => 'Nội dung prompt không được để trống.']);
        }
        if (in_array($d['loai'], ['Sinh câu hỏi', 'Thẩm định'], true) && ! preg_match('/json/i', $noiDung)) {
            return back()->withInput()->withErrors(['noi_dung' => 'Prompt sinh câu hỏi phải yêu cầu mô hình trả lời bằng JSON (hệ thống đọc kết quả theo định dạng JSON).']);
        }

        $m = DB::transaction(function () use ($d, $noiDung, $request) {
            $phienBan = ((int) MauPrompt::where('loaiTacVu', $d['loai'])->lockForUpdate()->max('phienBan')) + 1;
            $m = MauPrompt::create(['loaiTacVu' => $d['loai'], 'phienBan' => $phienBan, 'noiDungPrompt' => $noiDung, 'dangSuDung' => false, 'ngayTao' => now()]);
            if ($request->boolean('dat_ngay')) {
                $this->kichHoatBan($m);
            }

            return $m;
        });
        NhatKy::ghi($request->user()->getKey(), 'Thêm mẫu prompt', 'Mẫu prompt', $m->getKey(), "{$m->loaiTacVu} phiên bản {$m->phienBan}".($m->dangSuDung ? ' (đặt đang sử dụng)' : ''));

        return redirect()->route('mau-prompt.index', ['loai' => $m->loaiTacVu])->with('thanh_cong', "Đã tạo phiên bản {$m->phienBan}".($m->dangSuDung ? ' và đặt làm bản đang sử dụng.' : '.'));
    }

    public function kichHoat(Request $request, MauPrompt $mauPrompt): RedirectResponse
    {
        if ($mauPrompt->dangSuDung) {
            return back()->with('canh_bao', 'Phiên bản này đang được sử dụng.');
        }
        DB::transaction(fn () => $this->kichHoatBan($mauPrompt));
        NhatKy::ghi($request->user()->getKey(), 'Đổi mẫu prompt đang sử dụng', 'Mẫu prompt', $mauPrompt->getKey(), "{$mauPrompt->loaiTacVu} phiên bản {$mauPrompt->phienBan}");

        return redirect()->route('mau-prompt.index', ['loai' => $mauPrompt->loaiTacVu])->with('thanh_cong', "Phiên bản {$mauPrompt->phienBan} đã được đặt làm bản đang sử dụng.");
    }

    public function destroy(Request $request, MauPrompt $mauPrompt): RedirectResponse
    {
        if ($mauPrompt->dangSuDung) {
            return back()->with('loi', 'Không xóa được phiên bản đang sử dụng. Hãy đặt phiên bản khác làm đang sử dụng trước.');
        }
        if ($mauPrompt->nhatKyGoiLLMs()->exists()) {
            return back()->with('loi', 'Phiên bản này đã được dùng trong nhật ký gọi LLM nên không được xóa (để truy vết).');
        }
        $mauPrompt->delete();
        NhatKy::ghi($request->user()->getKey(), 'Xóa mẫu prompt', 'Mẫu prompt', $mauPrompt->getKey(), "{$mauPrompt->loaiTacVu} phiên bản {$mauPrompt->phienBan}");

        return redirect()->route('mau-prompt.index', ['loai' => $mauPrompt->loaiTacVu])->with('thanh_cong', 'Đã xóa phiên bản.');
    }

    /** Mỗi loại tác vụ chỉ có một phiên bản đang sử dụng. */
    private function kichHoatBan(MauPrompt $m): void
    {
        MauPrompt::where('loaiTacVu', $m->loaiTacVu)->where('maMauPrompt', '!=', $m->getKey())->update(['dangSuDung' => false]);
        $m->update(['dangSuDung' => true]);
    }

    private function loai(?string $loai): string
    {
        return array_key_exists((string) $loai, self::LOAI) ? $loai : 'Sinh câu hỏi';
    }
}
