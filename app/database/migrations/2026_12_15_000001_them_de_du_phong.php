<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thêm "đề dự phòng" cho ca thi: một đề thứ hai (khác đề chính thức) được chọn dự
 * phòng cho cùng một ca thi, dùng khi đề chính thức gặp sự cố (lộ đề, in hỏng...).
 * Mỗi mã đề trắc nghiệm được gắn nhãn "Chính thức"/"Dự phòng" để phân biệt khi xuất file.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sudungdethi', function (Blueprint $table) {
            $table->unsignedBigInteger('maDeDuPhong')->nullable()->after('maDeThi');
            $table->foreign('maDeDuPhong')->references('maDeThi')->on('dethi');
        });

        Schema::table('madetracnghiem', function (Blueprint $table) {
            $table->string('loai', 15)->default('Chính thức')->after('kyHieuMa');
        });
    }

    public function down(): void
    {
        Schema::table('sudungdethi', function (Blueprint $table) {
            $table->dropForeign(['maDeDuPhong']);
            $table->dropColumn('maDeDuPhong');
        });

        Schema::table('madetracnghiem', function (Blueprint $table) {
            $table->dropColumn('loai');
        });
    }
};
