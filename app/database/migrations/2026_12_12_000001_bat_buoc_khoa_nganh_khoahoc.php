<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chuỗi Khoa -> Bộ môn -> Ngành -> Chương trình đào tạo (kèm Khóa học) phải đầy đủ:
 *   bomon.maKhoa, nganh.maBoMon, chuongtrinhdaotao.maNganh, chuongtrinhdaotao.maKhoaHoc
 * chuyển từ "có thể rỗng" sang "bắt buộc" (NOT NULL) để khớp ERD.
 *
 * Chạy sau migration 2026_12_09_000001_tao_khoa_nganh_khoahoc (bước này đã chuyển dữ liệu cũ).
 * Nếu còn dòng đang để trống, migration dừng lại và liệt kê dòng cần sửa; chưa thay đổi gì trong database.
 */
return new class extends Migration
{
    public function up(): void
    {
        $loi = [];
        foreach ($this->kiemTra() as [$bang, $key, $cot, $ten]) {
            $ids = DB::table($bang)->whereNull($cot)->orderBy($key)->limit(20)->pluck($key)->all();
            if ($ids) {
                $tong = DB::table($bang)->whereNull($cot)->count();
                $loi[] = "- {$tong} {$ten} (bảng {$bang}, cột {$cot}); mã: ".implode(', ', $ids).($tong > count($ids) ? ', ...' : '');
            }
        }
        if ($loi) {
            throw new RuntimeException(
                "Không thể đặt NOT NULL vì còn dữ liệu chưa đầy đủ. Hãy gán khoa/bộ môn/ngành/khóa học cho các dòng sau rồi chạy lại migrate:\n".implode("\n", $loi)
            );
        }

        Schema::table('bomon', function (Blueprint $table) {
            $table->unsignedBigInteger('maKhoa')->nullable(false)->change();
        });
        Schema::table('nganh', function (Blueprint $table) {
            $table->unsignedBigInteger('maBoMon')->nullable(false)->change();
        });
        Schema::table('chuongtrinhdaotao', function (Blueprint $table) {
            $table->unsignedBigInteger('maNganh')->nullable(false)->change();
            $table->unsignedBigInteger('maKhoaHoc')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('chuongtrinhdaotao', function (Blueprint $table) {
            $table->unsignedBigInteger('maNganh')->nullable()->change();
            $table->unsignedBigInteger('maKhoaHoc')->nullable()->change();
        });
        Schema::table('nganh', function (Blueprint $table) {
            $table->unsignedBigInteger('maBoMon')->nullable()->change();
        });
        Schema::table('bomon', function (Blueprint $table) {
            $table->unsignedBigInteger('maKhoa')->nullable()->change();
        });
    }

    /** @return list<array{0:string,1:string,2:string,3:string}> */
    private function kiemTra(): array
    {
        return [
            ['bomon', 'maBoMon', 'maKhoa', 'bộ môn chưa có khoa'],
            ['nganh', 'maNganh', 'maBoMon', 'ngành chưa có bộ môn'],
            ['chuongtrinhdaotao', 'maChuongTrinhDaoTao', 'maNganh', 'chương trình đào tạo chưa có ngành'],
            ['chuongtrinhdaotao', 'maChuongTrinhDaoTao', 'maKhoaHoc', 'chương trình đào tạo chưa có khóa học'],
        ];
    }
};
