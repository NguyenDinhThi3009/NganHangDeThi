<?php

use App\Models\NganHangDeThi\KiemTraTrungLap;
use Illuminate\Database\Migrations\Migration;

/**
 * Trước đây duyệt câu hỏi sẽ tự chuyển cảnh báo trùng lặp thành "Đã xử lý" dù hai câu vẫn giống nhau.
 * Mở lại các cảnh báo đó (độ tương đồng vượt ngưỡng, không câu nào bị từ chối) để giảng viên xem và bỏ qua có chủ ý.
 */
return new class extends Migration
{
    public function up(): void
    {
        KiemTraTrungLap::with(['cauHoi:maCauHoi,loaiCauHoi,trangThaiDuyet', 'cauHoiTrung:maCauHoi,loaiCauHoi,trangThaiDuyet'])
            ->where('trangThaiCanhBao', 'Đã xử lý')->get()
            ->each(function ($kt) {
                $nguong = (float) ($kt->nguongApDung ?? config('rag.nguong_trung_lap'));
                if ($kt->cauHoi && $kt->cauHoiTrung
                    && $kt->cauHoi->loaiCauHoi === $kt->cauHoiTrung->loaiCauHoi
                    && $kt->cauHoi->trangThaiDuyet !== 'Từ chối' && $kt->cauHoiTrung->trangThaiDuyet !== 'Từ chối'
                    && (float) $kt->doTuongDong > $nguong) {
                    $kt->update(['trangThaiCanhBao' => 'Cảnh báo trùng lặp']);
                }
            });
    }

    public function down(): void
    {
        // Không hoàn tác được: không biết cảnh báo nào từng là "Đã xử lý" do duyệt.
    }
};
