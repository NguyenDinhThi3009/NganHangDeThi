<?php

namespace App\Support;

use App\Models\NganHangDeThi\CauHoi;
use App\Models\NganHangDeThi\DeThiCauHoi;
use App\Models\NganHangDeThi\NguoiDung;
use App\Models\NganHangDeThi\PhanCongHocPhan;

/** Quy tắc quyền thao tác và toàn vẹn dữ liệu của câu hỏi (UC-08, UC-09, BR-02, BR-15). */
class QuyenCauHoi
{
    /** Quản trị viên thao tác mọi câu hỏi, giảng viên chỉ thao tác câu hỏi do mình tạo. */
    public static function duocThaoTac(NguoiDung $nguoiDung, CauHoi $cauHoi): bool
    {
        return $nguoiDung->vaiTro->tenVaiTro === 'Quản trị viên'
            || $cauHoi->maNguoiTao === $nguoiDung->getKey();
    }

    /** Học phần người dùng đang được phân công (Biên soạn hoặc Phản biện) còn hiệu lực. */
    public static function maHocPhanPhanCong(NguoiDung $nguoiDung): array
    {
        return PhanCongHocPhan::where('maNguoiDung', $nguoiDung->getKey())
            ->where('trangThai', 'Đang hiệu lực')
            ->pluck('maHocPhan')->unique()->values()->all();
    }

    /**
     * Quyền xem: Quản trị viên xem tất cả; người tạo xem câu của mình;
     * giảng viên được phân công học phần xem thêm các câu ĐÃ DUYỆT của học phần đó (câu Nháp/Từ chối chỉ người tạo thấy).
     */
    public static function duocXem(NguoiDung $nguoiDung, CauHoi $cauHoi): bool
    {
        if (self::duocThaoTac($nguoiDung, $cauHoi)) {
            return true;
        }

        return $nguoiDung->vaiTro->tenVaiTro === 'Giảng viên'
            && $cauHoi->trangThaiDuyet === 'Đã duyệt'
            && in_array($cauHoi->maHocPhan, self::maHocPhanPhanCong($nguoiDung), true);
    }

    /** Câu hỏi đang nằm trong một đề thi bất kỳ -> không được xóa. */
    public static function trongDeThi(CauHoi $cauHoi): bool
    {
        return DeThiCauHoi::where('maCauHoi', $cauHoi->getKey())->exists();
    }

    /** BR-15: nằm trong đề thi đã rời trạng thái "Nháp" -> khóa sửa. */
    public static function biKhoaSua(CauHoi $cauHoi): bool
    {
        return DeThiCauHoi::where('maCauHoi', $cauHoi->getKey())
            ->whereHas('deThi', fn ($q) => $q->where('trangThai', '!=', 'Nháp'))
            ->exists();
    }

    /**
     * Kiểm tra toàn vẹn đáp án của câu hỏi (đã nạp sẵn quan hệ đáp án).
     *
     * @return list<string>
     */
    public static function loiToanVen(CauHoi $cauHoi): array
    {
        $loi = [];

        if ($cauHoi->loaiCauHoi === 'Trắc nghiệm') {
            $phuongAn = $cauHoi->dapAnTracNghiems;
            if ($phuongAn->count() < 3) {
                $loi[] = 'Câu trắc nghiệm cần ít nhất 3 phương án.';
            }
            if ($phuongAn->where('laDapAnDung', true)->count() !== 1) {
                $loi[] = 'Câu trắc nghiệm phải có đúng 1 đáp án đúng.';
            }
        } elseif (in_array($cauHoi->loaiCauHoi, ['Tự luận', 'Vấn đáp'], true)) {
            $cacY = $cauHoi->dapAnTuLuanYs;
            if ($cacY->isEmpty()) {
                $loi[] = 'Câu '.mb_strtolower($cauHoi->loaiCauHoi).' cần có đáp án theo ý.';
            }
            foreach ($cacY as $y) {
                $diem = (float) $y->diemY;
                if ($diem <= 0 || $diem > 0.5) {
                    $loi[] = "Ý {$y->thuTu} có điểm không hợp lệ: mỗi ý phải lớn hơn 0 và tối đa 0,5 điểm.";
                }
            }
        }

        return $loi;
    }
}
