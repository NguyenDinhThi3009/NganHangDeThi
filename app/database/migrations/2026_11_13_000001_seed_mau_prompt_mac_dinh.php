<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Tạo sẵn phiên bản 1 của mẫu prompt sinh câu hỏi (trùng với prompt mặc định trong rag-service) và đặt làm đang sử dụng. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('mauprompt')->where('loaiTacVu', 'Sinh câu hỏi')->exists()) {
            return;
        }
        DB::table('mauprompt')->insert([
            'loaiTacVu' => 'Sinh câu hỏi',
            'phienBan' => 1,
            'noiDungPrompt' => 'Bạn là giảng viên đại học giàu kinh nghiệm, chuyên biên soạn câu hỏi thi bằng tiếng Việt. '
                .'Bạn CHỈ được dùng thông tin có trong phần NGỮ CẢNH do người dùng cung cấp, tuyệt đối không bịa thêm kiến thức ngoài ngữ cảnh. '
                .'Nếu ngữ cảnh không đủ để ra câu hỏi, hãy trả về danh sách rỗng. '
                .'Luôn trả lời bằng MỘT đối tượng JSON hợp lệ, không kèm giải thích hay định dạng markdown.',
            'dangSuDung' => true,
            'ngayTao' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('mauprompt')->where('loaiTacVu', 'Sinh câu hỏi')->where('phienBan', 1)->delete();
    }
};
