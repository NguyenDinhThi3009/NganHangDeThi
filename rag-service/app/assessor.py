"""Thẩm định câu hỏi bằng LLM: gán nhãn Bloom, ước lượng độ khó và độ phân hóa (FR-06, FR-07)."""
import json
import time

from .config import settings
from .generator import _ask_llm
from .schemas import AssessItem, AssessRequest, AssessResponse, AssessResult

BLOOM = {"Remember", "Understand", "Apply", "Analyze", "Evaluate", "Create"}
CHUA_XAC_DINH = "Chưa xác định"
DO_KHO = {"dễ": "Dễ", "trung bình": "Trung bình", "khó": "Khó"}

SYSTEM_PROMPT_ASSESS = (
    "Bạn là chuyên gia khảo thí đại học, thành thạo thang nhận thức Bloom (bản sửa đổi 2001) và đo lường giáo dục. "
    "Nhiệm vụ: thẩm định từng câu hỏi thi do người dùng đưa, dựa trên nội dung câu hỏi, đáp án và chuẩn đầu ra học phần (CLO). "
    "Với mỗi câu, xác định cấp độ Bloom phù hợp (Remember, Understand, Apply, Analyze, Evaluate, Create) theo động từ và yêu cầu tư duy thực sự "
    "của câu hỏi; nếu không đủ thông tin để phân loại thì trả về \"Chưa xác định\". "
    "Ước lượng độ khó (Dễ, Trung bình hoặc Khó) và độ phân hóa là số thực từ 0 đến 1 "
    "(càng gần 1 càng phân biệt tốt sinh viên giỏi với sinh viên yếu; câu quá dễ hoặc nhập nhằng thì thấp). "
    "Giải thích ngắn gọn bằng tiếng Việt (tối đa 2 câu). "
    "Luôn trả lời bằng MỘT đối tượng JSON hợp lệ, không kèm markdown."
)

FORMAT = (
    '{"danh_gia": [{"ma_cau_hoi": <số nguyên đúng như đầu vào>, "bloom": "Remember|Understand|Apply|Analyze|Evaluate|Create|Chưa xác định", '
    '"do_kho": "Dễ|Trung bình|Khó", "do_phan_hoa": <số từ 0 đến 1>, "ly_do": "<giải thích ngắn>"}]}'
)


def _mo_ta_cau(i: int, it: AssessItem) -> str:
    dong = [f"### Câu hỏi {i} (ma_cau_hoi = {it.ma_cau_hoi}) - loại: {it.loai_cau_hoi}", f"Nội dung: {it.noi_dung}"]
    if it.phuong_an:
        dung = set(it.dap_an_dung)
        for k, pa in enumerate(it.phuong_an, 1):
            dong.append(f"  {chr(64 + k)}. {pa}" + ("  (đáp án đúng)" if k in dung else ""))
    if it.y_dap_an:
        dong.append("Các ý đáp án: " + "; ".join(it.y_dap_an))
    if it.clo_ky_hieu or it.clo_mo_ta:
        dong.append(f"CLO liên quan: {it.clo_ky_hieu} - {it.clo_mo_ta}".strip())
    if it.do_kho_hien_tai:
        dong.append(f"(Tác giả dự kiến độ khó: {it.do_kho_hien_tai}; hãy đánh giá độc lập)")
    return "\n".join(dong)


def build_user_prompt(req: AssessRequest) -> str:
    phan_dau = f"Học phần: {req.hoc_phan}\n\n" if req.hoc_phan else ""
    cac_cau = "\n\n".join(_mo_ta_cau(i, it) for i, it in enumerate(req.items, 1))
    return (
        f"{phan_dau}Hãy thẩm định {len(req.items)} câu hỏi sau.\n\n{cac_cau}\n\n"
        f"Trả về JSON đúng định dạng sau, đủ một mục cho mỗi câu:\n{FORMAT}"
    )


def _chuan_hoa(item: AssessItem, raw: dict | None, canh_bao: list[str]) -> AssessResult:
    if not raw:
        canh_bao.append(f"Câu #{item.ma_cau_hoi}: mô hình không trả kết quả thẩm định.")
        return AssessResult(ma_cau_hoi=item.ma_cau_hoi, bloom=CHUA_XAC_DINH, ly_do="Mô hình không trả kết quả cho câu này.")

    bloom = str(raw.get("bloom", "")).strip().capitalize()
    if bloom not in BLOOM:
        bloom = CHUA_XAC_DINH

    do_kho = DO_KHO.get(str(raw.get("do_kho", "")).strip().lower())

    phan_hoa = None
    try:
        v = float(str(raw.get("do_phan_hoa")).replace(",", "."))
        if 0 <= v <= 1:
            phan_hoa = round(v, 2)
        else:
            canh_bao.append(f"Câu #{item.ma_cau_hoi}: độ phân hóa {v:g} nằm ngoài khoảng 0-1, đã bỏ qua.")
    except (TypeError, ValueError):
        pass

    return AssessResult(
        ma_cau_hoi=item.ma_cau_hoi,
        bloom=bloom,
        do_kho=do_kho,
        do_phan_hoa=phan_hoa,
        ly_do=str(raw.get("ly_do", "")).strip()[:1000],
    )


def assess_questions(req: AssessRequest) -> AssessResponse:
    deadline = time.monotonic() + settings.llm_total_timeout
    data, tokens_in, tokens_out, canh_bao, model_used = _ask_llm(
        [
            {"role": "system", "content": (req.system_prompt or "").strip() or SYSTEM_PROMPT_ASSESS},
            {"role": "user", "content": build_user_prompt(req)},
        ],
        deadline,
    )

    ds = data.get("danh_gia")
    if not isinstance(ds, list):
        ds = []
    theo_ma: dict[int, dict] = {}
    for d in ds:
        try:
            theo_ma[int(d.get("ma_cau_hoi"))] = d
        except (AttributeError, TypeError, ValueError):
            continue

    results = [_chuan_hoa(it, theo_ma.get(it.ma_cau_hoi), canh_bao) for it in req.items]
    return AssessResponse(results=results, ten_model=model_used or settings.llm_model, so_token_vao=tokens_in, so_token_ra=tokens_out, canh_bao=canh_bao)
