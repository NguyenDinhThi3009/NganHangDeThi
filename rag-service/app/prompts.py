"""Prompt mẫu. Về sau sẽ chuyển sang bảng mauPrompt trong MySQL để quản trị viên chỉnh sửa."""

SYSTEM_PROMPT = (
    "Bạn là giảng viên đại học giàu kinh nghiệm, chuyên biên soạn câu hỏi thi bằng tiếng Việt. "
    "Bạn CHỈ được dùng thông tin có trong phần NGỮ CẢNH do người dùng cung cấp, tuyệt đối không bịa thêm kiến thức ngoài ngữ cảnh. "
    "Nếu ngữ cảnh không đủ để ra câu hỏi, hãy trả về danh sách rỗng. "
    "Luôn trả lời bằng MỘT đối tượng JSON hợp lệ, không kèm giải thích hay định dạng markdown."
)


def build_user_prompt(req, context_chunks: list[dict]) -> str:
    ngu_canh = "\n\n".join(f"[{i}] {c['text']}" for i, c in enumerate(context_chunks, start=1))

    if req.loai_cau_hoi.lower().startswith("trắc"):
        dinh_dang = (
            '{"cau_hoi": [{"noi_dung": "...", "giai_thich": "...", "nguon": [1],\n'
            '  "dap_an": [{"noi_dung": "...", "dung": true}, {"noi_dung": "...", "dung": false}, '
            '{"noi_dung": "...", "dung": false}, {"noi_dung": "...", "dung": false}]}]}'
        )
        yeu_cau_loai = (
            "Mỗi câu có đúng 4 phương án, chỉ 1 phương án đúng. Các phương án sai phải hợp lý nhưng chắc chắn sai theo NGỮ CẢNH, "
            "không được có phương án nào có thể bị coi là đúng một phần. Bốn phương án có độ dài và mức chi tiết tương đương nhau "
            "(không để phương án đúng luôn dài nhất); diễn đạt lại bằng lời khác, không chép nguyên văn câu trong ngữ cảnh."
        )
    else:
        dinh_dang = (
            '{"cau_hoi": [{"noi_dung": "...", "giai_thich": "...", "nguon": [1],\n'
            '  "y_dap_an": [{"noi_dung": "...", "diem": 0.5}, {"noi_dung": "...", "diem": 0.5}, '
            '{"noi_dung": "...", "diem": 0.5}, {"noi_dung": "...", "diem": 0.5}]}]}'
        )
        yeu_cau_loai = (
            "Đáp án của mỗi câu chia thành nhiều ý nhỏ. MỖI Ý TỐI ĐA 0,5 ĐIỂM (quy định của trường); "
            f"tổng điểm các ý của một câu bằng đúng {req.diem_cau:g} điểm (ví dụ cần ít nhất {int(-(-req.diem_cau // 0.5))} ý)."
        )
        if req.loai_cau_hoi.lower().startswith("vấn"):
            yeu_cau_loai = (
                "Đây là câu hỏi VẤN ĐÁP (thí sinh chuẩn bị rồi trình bày miệng trước giảng viên): câu hỏi ngắn gọn, rõ ràng, "
                "một ý hỏi chính (ví dụ: trình bày, giải thích, so sánh, nêu ví dụ, phân tích tình huống), không dùng dạng chọn đáp án, "
                "không yêu cầu viết dài hay tính toán quá nhiều bước. Đáp án là dàn ý các ý chính mà giảng viên mong thí sinh nêu được, "
                "mỗi ý một câu ngắn. "
            ) + yeu_cau_loai

    return (
        f"Học phần: {req.hoc_phan}\n"
        f"Chuẩn đầu ra học phần ({req.clo_ky_hieu}): {req.clo_mo_ta}\n"
        f"Loại câu hỏi: {req.loai_cau_hoi}\n"
        f"Mức độ Bloom: {req.muc_do_bloom}\n"
        f"Độ khó: {req.do_kho}\n"
        f"Số câu cần sinh: {req.so_luong}\n\n"
        f"NGỮ CẢNH (trích từ tài liệu học phần, đánh số):\n{ngu_canh}\n\n"
        "YÊU CẦU:\n"
        f"- Sinh đúng {req.so_luong} câu hỏi đo mức đạt của chuẩn đầu ra trên, đúng mức Bloom và độ khó đã nêu.\n"
        f"- {yeu_cau_loai}\n"
        "- Mỗi câu phải trả lời được hoàn toàn từ NGỮ CẢNH; ghi số thứ tự các đoạn đã dùng vào trường \"nguon\".\n"
        "- Các câu hỏi không được trùng ý nhau.\n"
        "- Chỉ ghi số thứ tự đoạn vào trường \"nguon\"; tuyệt đối không nhắc \"đoạn 1\", \"theo ngữ cảnh\"... trong noi_dung hay giai_thich.\n"
        "- Đáp án chỉ gồm những ý mà câu hỏi thực sự yêu cầu, không thêm ý ngoài yêu cầu của đề.\n"
        "- Trường giai_thich chỉ 1-2 câu ngắn gọn.\n"
        "- Mọi khẳng định trong đáp án đúng phải được NGỮ CẢNH nêu rõ; nếu ngữ cảnh chỉ nói \"thường\", \"có thể\" thì không biến thành khẳng định tuyệt đối (\"bắt buộc\", \"luôn\").\n"
        "- Mỗi phương án sai phải mâu thuẫn trực tiếp với một thông tin trong NGỮ CẢNH, không được là điều có thể đúng trong thực tế.\n"
        "- Câu hỏi và đáp án phải đúng mức Bloom đã chọn: với Phân tích/Đánh giá, yêu cầu so sánh, giải thích nguyên nhân - hệ quả hoặc đưa ra kết luận từ tình huống, không chỉ liệt kê lại thông tin.\n"
        "- Không dùng dấu ngoặc kép (\") bên trong nội dung văn bản, nếu cần trích dẫn hãy dùng dấu nháy đơn (') để JSON luôn hợp lệ.\n\n"
        f"ĐỊNH DẠNG JSON (chỉ trả về JSON này):\n{dinh_dang}"
    )