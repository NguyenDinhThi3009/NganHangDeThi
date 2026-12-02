<?php

namespace App\Jobs;

use App\Models\NganHangDeThi\CauHoi;
use App\Models\NganHangDeThi\MauPrompt;
use App\Models\NganHangDeThi\NhatKyGoiLLM;
use App\Models\NganHangDeThi\ThamDinhCauHoi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Thẩm định câu hỏi bằng LLM (UC-06): đề xuất Bloom, độ khó và ghi độ phân hóa.
 * Bloom và độ khó chỉ được lưu làm đề xuất; người dùng bấm "Áp dụng" mới ghi đè vào câu hỏi.
 */
class ThamDinhCauHoiJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 600;

    private const MOI_LAN = 8; // số câu gửi trong một lần gọi LLM

    /** @param  list<int>  $maCauHois */
    public function __construct(public int $maNguoiDung, public array $maCauHois)
    {
    }

    public static function khoaTrangThai(int $maNguoiDung): string
    {
        return 'tham_dinh:'.$maNguoiDung;
    }

    public function handle(): void
    {
        $cauHois = CauHoi::with(['hocPhan', 'clo', 'dapAnTracNghiems', 'dapAnTuLuanYs'])
            ->whereIn('maCauHoi', $this->maCauHois)->orderBy('maCauHoi')->get();

        $mau = MauPrompt::where('loaiTacVu', 'Thẩm định')->where('dangSuDung', true)->orderByDesc('phienBan')->first();
        $daXong = 0;
        $loiCuoi = null;

        foreach ($cauHois->groupBy('maHocPhan') as $nhom) {
            foreach ($nhom->chunk(self::MOI_LAN) as $lo) {
                $batDau = microtime(true);
                try {
                    $items = $lo->map(fn (CauHoi $c) => $this->moTa($c))->values()->all();
                    $phanHoi = Http::timeout(config('rag.timeout'))->acceptJson()
                        ->post(rtrim(config('rag.url'), '/').'/v1/questions/assess', [
                            'hoc_phan' => (string) $lo->first()->hocPhan?->tenHocPhan,
                            'items' => $items,
                            'system_prompt' => $mau?->noiDungPrompt,
                        ]);
                    if ($phanHoi->failed()) {
                        $ct = $phanHoi->json('detail') ?? $phanHoi->body();
                        throw new RuntimeException('RAG service trả về '.$phanHoi->status().': '.(is_string($ct) ? $ct : json_encode($ct, JSON_UNESCAPED_UNICODE)));
                    }
                    $kq = $phanHoi->json();

                    $nhatKy = NhatKyGoiLLM::create([
                        'maNguoiDung' => $this->maNguoiDung,
                        'maMauPrompt' => $mau?->maMauPrompt,
                        'loaiTacVu' => 'Thẩm định',
                        'tenModel' => Str::limit($kq['ten_model'] ?? 'unknown', 100, ''),
                        'soTokenVao' => (int) ($kq['so_token_vao'] ?? 0),
                        'soTokenRa' => (int) ($kq['so_token_ra'] ?? 0),
                        'thoiGianXuLyMs' => (int) round((microtime(true) - $batDau) * 1000),
                        'trangThai' => 'Thành công',
                        'thongBaoLoi' => null,
                        'ngayTao' => now(),
                    ]);

                    foreach ($kq['results'] ?? [] as $r) {
                        $ma = (int) ($r['ma_cau_hoi'] ?? 0);
                        if (! $lo->contains('maCauHoi', $ma)) {
                            continue;
                        }
                        $phanHoa = isset($r['do_phan_hoa']) ? round(max(0, min(1, (float) $r['do_phan_hoa'])), 2) : null;
                        ThamDinhCauHoi::updateOrCreate(['maCauHoi' => $ma], [
                            'bloomDeXuat' => $r['bloom'] ?? null,
                            'doKhoDeXuat' => $r['do_kho'] ?? null,
                            'doPhanHoa' => $phanHoa,
                            'lyDo' => Str::limit((string) ($r['ly_do'] ?? ''), 1000, ''),
                            'maNhatKyLLM' => $nhatKy->getKey(),
                            'ngayThamDinh' => now(),
                        ]);
                        CauHoi::where('maCauHoi', $ma)->update(['doPhanHoa' => $phanHoa]);
                        $daXong++;
                    }
                } catch (Throwable $loi) {
                    $loiCuoi = Str::limit($loi->getMessage(), 400);
                    NhatKyGoiLLM::create([
                        'maNguoiDung' => $this->maNguoiDung,
                        'maMauPrompt' => $mau?->maMauPrompt,
                        'loaiTacVu' => 'Thẩm định',
                        'tenModel' => 'unknown',
                        'soTokenVao' => 0,
                        'soTokenRa' => 0,
                        'thoiGianXuLyMs' => (int) round((microtime(true) - $batDau) * 1000),
                        'trangThai' => 'Lỗi',
                        'thongBaoLoi' => Str::limit($loi->getMessage(), 2000),
                        'ngayTao' => now(),
                    ]);
                }
            }
        }

        $tong = count($this->maCauHois);
        if ($daXong === 0 && $loiCuoi) {
            $this->ghi('Lỗi', "Không thẩm định được câu nào: {$loiCuoi}");
        } elseif ($loiCuoi) {
            $this->ghi('Hoàn tất', "Đã thẩm định {$daXong}/{$tong} câu; các câu còn lại bị lỗi: {$loiCuoi}");
        } else {
            $this->ghi('Hoàn tất', "Đã thẩm định {$daXong}/{$tong} câu. Xem đề xuất Bloom, độ khó ở trang chi tiết từng câu.");
        }
    }

    public function failed(Throwable $loi): void
    {
        $this->ghi('Lỗi', 'Tiến trình bị dừng: '.Str::limit($loi->getMessage(), 300));
    }

    private function moTa(CauHoi $c): array
    {
        $tn = $c->dapAnTracNghiems->sortBy('thuTu')->values();
        $dung = [];
        foreach ($tn as $i => $da) {
            if ($da->laDapAnDung) {
                $dung[] = $i + 1;
            }
        }

        return [
            'ma_cau_hoi' => (int) $c->maCauHoi,
            'loai_cau_hoi' => $c->loaiCauHoi,
            'noi_dung' => $c->noiDungCauHoi,
            'phuong_an' => $tn->pluck('noiDungDapAn')->all(),
            'dap_an_dung' => $dung,
            'y_dap_an' => $c->dapAnTuLuanYs->sortBy('thuTu')->pluck('noiDungY')->values()->all(),
            'clo_ky_hieu' => (string) $c->clo?->kyHieu,
            'clo_mo_ta' => (string) $c->clo?->moTa,
            'do_kho_hien_tai' => $c->doKho,
        ];
    }

    private function ghi(string $trangThai, string $thongBao): void
    {
        Cache::put(self::khoaTrangThai($this->maNguoiDung), [
            'trang_thai' => $trangThai,
            'thong_bao' => $thongBao,
            'so_cau' => count($this->maCauHois),
            'cap_nhat' => now()->format('H:i:s d/m/Y'),
        ], now()->addHours(6));
    }
}
