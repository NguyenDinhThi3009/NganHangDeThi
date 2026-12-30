<?php

namespace App\Console\Commands;

use App\Models\NganHangDeThi\SuDungDeThi;
use App\Services\ChonDeThiService;
use App\Services\TaoDeThiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Tạo bù mã đề cho các ca thi dùng đề hỗn hợp "Tự luận + Trắc nghiệm" đã được chọn từ trước khi hệ thống
 * biết tạo mã đề cho hình thức này (đề chính thức và đề dự phòng). Chạy an toàn nhiều lần: chỉ ca thi chưa có mã đề mới bị xử lý.
 */
class TaoMaDeBuCommand extends Command
{
    protected $signature = 'ma-de:tao-bu {--so-ma-de=4 : Số mã đề mỗi đề (3 hoặc 4)} {--dry-run : Chỉ liệt kê, không tạo}';

    protected $description = 'Tạo bù mã đề cho các ca thi đề hỗn hợp Tự luận + Trắc nghiệm chưa có mã đề';

    public function handle(ChonDeThiService $dichVu): int
    {
        $soMaDe = (int) $this->option('so-ma-de');
        if (! in_array($soMaDe, [3, 4], true)) {
            $this->error('Số mã đề phải là 3 hoặc 4.');

            return self::FAILURE;
        }
        $chiLietKe = (bool) $this->option('dry-run');

        $cacCa = SuDungDeThi::with(['deThi', 'deDuPhong', 'maDeTracNghiems', 'maDeTracNghiemsDuPhong'])->orderBy('maSuDung')->get();

        $viec = [];
        foreach ($cacCa as $ca) {
            if ($ca->deThi?->hinhThucThi === TaoDeThiService::HINH_THUC[3] && $ca->maDeTracNghiems->isEmpty()) {
                $viec[] = [$ca, $ca->deThi, 'Chính thức'];
            }
            if ($ca->deDuPhong?->hinhThucThi === TaoDeThiService::HINH_THUC[3] && $ca->maDeTracNghiemsDuPhong->isEmpty()) {
                $viec[] = [$ca, $ca->deDuPhong, 'Dự phòng'];
            }
        }

        if ($viec === []) {
            $this->info('Không có ca thi đề hỗn hợp nào thiếu mã đề.');

            return self::SUCCESS;
        }

        $thanhCong = 0;
        $loi = 0;
        foreach ($viec as [$ca, $deThi, $loai]) {
            $nhan = "Ca thi #{$ca->maSuDung} - đề {$loai} #{$deThi->getKey()} ({$deThi->tenDeThi}), học kỳ {$ca->hocKy} {$ca->namHoc}";
            if ($chiLietKe) {
                $this->line("[sẽ tạo {$soMaDe} mã đề] {$nhan}");

                continue;
            }
            try {
                DB::transaction(fn () => $dichVu->taoMaDe($ca, $deThi, $soMaDe, $loai));
                $thanhCong++;
                $this->info("[đã tạo {$soMaDe} mã đề] {$nhan}");
            } catch (Throwable $e) {
                $loi++;
                $this->error("[lỗi] {$nhan}: {$e->getMessage()}");
            }
        }

        if ($chiLietKe) {
            $this->comment(count($viec).' đề cần tạo mã đề. Bỏ --dry-run để thực hiện.');
        } else {
            $this->comment("Hoàn tất: {$thanhCong} đề đã tạo mã đề, {$loi} lỗi.");
        }

        return $loi > 0 ? self::FAILURE : self::SUCCESS;
    }
}
