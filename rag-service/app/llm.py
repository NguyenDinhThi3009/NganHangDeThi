"""Gọi LLM qua API tương thích OpenAI (Gemini, OpenAI, Groq, Ollama...). Cấu hình bằng biến môi trường."""
import logging
import time

import httpx

from .config import settings

log = logging.getLogger("uvicorn.error")


class LLMError(Exception):
    pass


def chat(
    messages: list[dict],
    temperature: float = 0.4,
    max_tokens: int | None = None,
    deadline: float | None = None,
) -> tuple[str, dict]:
    """Gọi LLM. `deadline` là mốc time.monotonic() không được vượt qua (kể cả thời gian thử lại);
    mặc định là llm_total_timeout giây kể từ lúc gọi. Hết thời gian thì báo lỗi rõ ràng thay vì treo."""
    if not (settings.llm_base_url and settings.llm_api_key and settings.llm_model):
        raise LLMError("Chưa cấu hình LLM_BASE_URL / LLM_API_KEY / LLM_MODEL trong rag-service/.env")

    if deadline is None:
        deadline = time.monotonic() + settings.llm_total_timeout

    url = settings.llm_base_url.rstrip("/") + "/chat/completions"
    headers = {"Authorization": f"Bearer {settings.llm_api_key}"}
    models = [settings.llm_model] + [m.strip() for m in settings.llm_fallback_models.split(",") if m.strip() and m.strip() != settings.llm_model]
    payload = {
        "model": settings.llm_model,
        "messages": messages,
        "temperature": temperature,
        "max_tokens": max_tokens or settings.llm_max_tokens,
    }
    if settings.llm_reasoning_effort:
        payload["reasoning_effort"] = settings.llm_reasoning_effort

    last_status = None
    for attempt in range(1, 13):
        con_lai = deadline - time.monotonic()
        if con_lai < 5:
            raise LLMError(
                f"Hết thời gian chờ LLM (tối đa {settings.llm_total_timeout}s cho một yêu cầu). "
                f"Lần cuối: {last_status or 'chưa có phản hồi'}. "
                "Hãy thử model nhanh hơn, đặt LLM_REASONING_EFFORT=low, hoặc giảm số câu/số đoạn ngữ cảnh."
            )
        model = models[(attempt - 1) % len(models)]  # nhiều model: dùng xen kẽ khi một model quá tải
        payload["model"] = model
        doc = min(settings.llm_timeout, con_lai)
        timeout = httpx.Timeout(connect=settings.llm_connect_timeout, read=doc, write=30, pool=10)
        t0 = time.monotonic()
        log.info("LLM %s: lần %d, chờ tối đa %.0fs", model, attempt, doc)
        try:
            r = httpx.post(url, headers=headers, json=payload, timeout=timeout)
        except httpx.ReadTimeout:
            if len(models) > 1:
                # Có model dự phòng: model này quá chậm thì chuyển sang model khác thay vì báo lỗi ngay
                last_status = f"'{model}' không trả lời trong {doc:.0f}s"
                log.info("LLM %s quá chậm, thử model khác", model)
                continue
            # Mô hình quá chậm: thử lại cùng yêu cầu gần như chắc chắn chậm tiếp, nên báo lỗi ngay
            raise LLMError(
                f"LLM '{model}' không trả lời trong {doc:.0f} giây. "
                "Hãy đặt LLM_REASONING_EFFORT=low, giảm LLM_MAX_TOKENS hoặc giảm số câu mỗi lần sinh."
            )
        except httpx.ConnectError as exc:
            raise LLMError(f"Không kết nối được tới LLM_BASE_URL ({settings.llm_base_url}): {exc}. Kiểm tra mạng/proxy/VPN.")
        except httpx.HTTPError as exc:
            last_status = f"lỗi kết nối: {exc!r}"
            time.sleep(min(2 * attempt, max(0, deadline - time.monotonic() - 5)))
            continue

        log.info("LLM trả về %s sau %.1fs", r.status_code, time.monotonic() - t0)
        if r.status_code in (429, 500, 502, 503, 504):  # hết hạn mức hoặc lỗi tạm thời -> thử lại
            last_status = f"HTTP {r.status_code}: {r.text[:150]}"
            try:
                cho = float(r.headers.get("retry-after", ""))
            except ValueError:
                # Quá tải kéo dài thường kéo dài vài phút: chờ tăng dần (3, 6, 12, 20, 20... giây);
                # có model dự phòng thì chuyển sang model đó gần như ngay
                cho = 2 if (len(models) > 1 and r.status_code in (503, 429)) else min(3 * (2 ** (attempt - 1)), 20)
            time.sleep(min(cho, 30, max(0, deadline - time.monotonic() - 5)))
            continue
        if r.status_code != 200:
            raise LLMError(f"LLM trả về {r.status_code}: {r.text[:300]}")
        data = r.json()
        try:
            choice = data["choices"][0]
            content = choice["message"]["content"] or ""
        except (KeyError, IndexError):
            raise LLMError(f"Phản hồi LLM không đúng định dạng: {str(data)[:300]}")
        usage = dict(data.get("usage", {}) or {})
        usage["finish_reason"] = choice.get("finish_reason")
        usage["model"] = model  # "length" = bị cắt do hết max_tokens
        return content, usage

    raise LLMError(f"LLM không phản hồi sau nhiều lần thử (lần cuối: {last_status}). Nếu là lỗi 503 \"high demand\" thì Google đang quá tải, hãy thử lại sau ít phút hoặc đặt LLM_FALLBACK_MODELS.")