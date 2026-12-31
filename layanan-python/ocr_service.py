from concurrent.futures import ThreadPoolExecutor
import os
import re
import time
from typing import Dict, List, Tuple
import cv2
import numpy as np
import pypdfium2 as pdfium
import pytesseract
from pytesseract import Output
from fastapi import FastAPI, File, Form, HTTPException, Request, UploadFile
from fastapi.responses import JSONResponse

app = FastAPI(title="SINTESA OCR Microservice")

# Tanpa CORS: pemanggilnya server-side Laravel, bukan browser.
# Di Render endpoint ini publik, jadi wajib token bersama bila
# SERVICE_TOKEN terisi (sama dengan yang dipasang di .env Laravel).
SERVICE_TOKEN = (os.environ.get("SERVICE_TOKEN") or "").strip()


@app.middleware("http")
async def require_service_token(request: Request, call_next):
    if SERVICE_TOKEN and not request.url.path.endswith("/healthz"):
        if request.headers.get("x-service-token") != SERVICE_TOKEN:
            return JSONResponse({"status": "error", "pesan": "Token layanan tidak valid."}, status_code=401)
    return await call_next(request)

default_tesseract = r"C:\Program Files\Tesseract-OCR\tesseract.exe"
_tesseract_cmd = os.environ.get("TESSERACT_CMD") or (
    default_tesseract if os.path.exists(default_tesseract) else None
)
if _tesseract_cmd:
    pytesseract.pytesseract.tesseract_cmd = _tesseract_cmd


def tesseract_status() -> dict:
    """Cek biner Tesseract + bahasa ind tanpa menjalankan OCR."""
    try:
        version = str(pytesseract.get_tesseract_version())
    except Exception:
        return {"tesseract": "missing", "tesseract_version": None, "bahasa_ind": False}
    try:
        langs = pytesseract.get_languages(config="")
    except Exception:
        langs = []
    return {
        "tesseract": "ok",
        "tesseract_version": version,
        "bahasa_ind": "ind" in langs,
    }


def preprocess_and_ocr(task: Tuple[int, np.ndarray]) -> Tuple[int, str, float]:
    """Praproses citra & eksekusi Tesseract dengan perhitungan confidence score."""
    idx, bgr_img = task
    gray = cv2.cvtColor(bgr_img, cv2.COLOR_BGR2GRAY)
    _, binary = cv2.threshold(gray, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)

    try:
        data = pytesseract.image_to_data(
            binary, lang="ind", config="--oem 1 --psm 6", output_type=Output.DICT
        )
    except pytesseract.TesseractNotFoundError:
        raise
    except pytesseract.TesseractError:
        # Umumnya bahasa "ind" belum terpasang: coba bahasa bawaan.
        data = pytesseract.image_to_data(
            binary, config="--oem 1 --psm 6", output_type=Output.DICT
        )

    lines_dict: Dict[Tuple[int, int, int], List[str]] = {}
    confs: List[float] = []

    for i, raw_word in enumerate(data.get("text", [])):
        word = (raw_word or "").strip()
        try:
            conf = float(data["conf"][i])
        except (ValueError, TypeError):
            conf = -1.0

        if conf >= 0 and word:
            confs.append(conf)
        if word:
            key = (data["block_num"][i], data["par_num"][i], data["line_num"][i])
            lines_dict.setdefault(key, []).append(word)

    text = "\n".join(" ".join(words) for words in lines_dict.values())
    avg_conf = round(sum(confs) / len(confs), 1) if confs else 0.0
    return idx, text, avg_conf


def normalize_text(text: str) -> str:
    """Normalisasi huruf kecil dan spasi berlebih untuk pengindeksan Full-Text MySQL."""
    cleaned = re.sub(r"[^\w\s./\-:,()]", " ", text.lower())
    return " ".join(cleaned.split())


def beautify_text(text: str) -> str:
    """Rapikan teks OCR untuk ditampilkan: kapital & baris dipertahankan,
    spasi setelah tanda baca dan antara huruf-angka diperbaiki."""
    lines = []
    for raw in text.replace("\r", "").split("\n"):
        s = raw.strip()
        if not s:
            continue
        s = re.sub(r"([a-z])([A-Z])", r"\1 \2", s)
        s = re.sub(r"([A-Za-z])(\d)", r"\1 \2", s)
        s = re.sub(r"(\d)([A-Za-z])", r"\1 \2", s)
        s = re.sub(r"\s*([,;])\s*", r"\1 ", s)
        s = re.sub(r"\s*:\s*", ": ", s)
        s = re.sub(r"\.(?=[A-Za-z])", ". ", s)
        s = re.sub(r"\s+", " ", s).strip()
        s = re.sub(r"\s+([,.;:])", r"\1", s)
        lines.append(s)
    out = "\n".join(lines)
    return re.sub(r"(^|[.!?]\s+)([a-z])", lambda m: m.group(1) + m.group(2).upper(), out)


def detect_category(raw_text: str) -> str:
    """Mendeteksi kategori dokumen (Surat Masuk / Surat Keluar / Laporan) dari pola teks."""
    sample = raw_text[:2000].lower()

    laporan_patterns = [
        r"\blaporan\s+(?:kegiatan|tahunan|bulanan|pelaksanaan|pertanggungjawaban|akhir|kerja)\b",
        r"\bbab\s+i\b",
        r"\bpendahuluan\b.*\blatar\s+belakang\b",
        r"\bringkasan\s+eksekutif\b",
    ]
    for pat in laporan_patterns:
        if re.search(pat, sample, re.DOTALL):
            return "Laporan"

    surat_keluar_patterns = [
        r"\b(?:surat\s+tugas|surat\s+perintah|nota\s+dinas|surat\s+keterangan|surat\s+edaran)\b",
        r"\btembusan\s*:",
        r"\bkepala\s+dinas\s+perindustrian\b.*\bsemarang\b",
    ]
    for pat in surat_keluar_patterns:
        if re.search(pat, sample, re.DOTALL):
            return "Surat Keluar"

    surat_masuk_patterns = [
        r"\b(?:mengharap\s+kehadiran|permohonan|undangan|bersama\s+ini\s+kami|dengan\s+hormat)\b",
        r"\b(?:perihal|hal)\s*[:\-]",
    ]
    for pat in surat_masuk_patterns:
        if re.search(pat, sample):
            return "Surat Masuk"

    return ""


def extract_metadata_suggestions(raw_text: str) -> dict:
    """Mendeteksi pola Nomor Surat, Perihal, dan Kategori sebagai saran metadata otomatis."""
    # Nomor surat dinas sering diawali huruf (B/332/..., B-954/...) dan OCR
    # kadang menyisipkan tanda baca antara "Nomor" dan nilainya. Cari token
    # bersegmen "/" terdekat setelah kata Nomor, fallback token B/... pertama.
    head = raw_text[:2500]
    tokens = re.findall(r"[A-Za-z0-9]+(?:[./\-][A-Za-z0-9]+){2,}", head)
    nomor_surat = ""
    m = re.search(r"\bnomor\b|\bno\.?\b", head, re.IGNORECASE)
    if m:
        for t in tokens:
            if m.start() <= head.find(t) <= m.start() + 80 and any(c.isdigit() for c in t) and len(t) >= 8 and t.count("/") >= 2:
                nomor_surat = t
                break
    if not nomor_surat:
        for t in tokens:
            if re.match(r"(?i)b[/\-]\d", t) or re.search(r"/20\d\d$", t):
                nomor_surat = t
                break
    perihal_match = re.search(
        r"(?:perihal|hal)\s*[:\-]?\s*([^\n\r]{5,120})",
        raw_text,
        re.IGNORECASE,
    )
    return {
        "nomor_surat": nomor_surat,
        "saran_judul": perihal_match.group(1).strip().title() if perihal_match else "",
        "saran_kategori": detect_category(raw_text),
    }


@app.get("/healthz")
def healthz():
    return {"status": "ok", "service": "SINTESA OCR Microservice", **tesseract_status()}


@app.get("/")
def health_check():
    status = tesseract_status()
    return {
        "status": "online" if status["tesseract"] == "ok" else "degraded",
        "service": "SINTESA OCR Microservice",
        "port": 8002,
        **status,
    }


@app.post("/extract")
def extract_ocr(
    files: List[UploadFile] = File(...),
    max_pages: int = Form(0),
):
    if not files:
        raise HTTPException(status_code=400, detail="Minimal satu berkas wajib dikirim.")

    start_time = time.perf_counter()
    results_map: Dict[int, str] = {}
    conf_map: Dict[int, float] = {}
    ocr_tasks: List[Tuple[int, np.ndarray]] = []
    native_count = 0
    ocr_count = 0
    global_idx = 0

    for f in files:
        content = f.file.read()
        filename = (f.filename or "dokumen.pdf").lower()

        if filename.endswith(".pdf"):
            try:
                pdf = pdfium.PdfDocument(content)
            except Exception:
                raise HTTPException(status_code=422, detail=f"Berkas PDF tidak dapat dibaca: {f.filename}")
            limit = len(pdf) if max_pages <= 0 else min(len(pdf), max_pages)

            for page_idx in range(limit):
                page = pdf[page_idx]
                native_text = ""
                try:
                    textpage = page.get_textpage()
                    native_text = (textpage.get_text_bounded() or "").strip()
                except Exception:
                    native_text = ""

                if len(native_text) >= 20:
                    results_map[global_idx] = native_text
                    conf_map[global_idx] = 99.5
                    native_count += 1
                else:
                    bitmap = page.render(scale=150 / 72)
                    pil_image = bitmap.to_pil()
                    bgr = cv2.cvtColor(np.array(pil_image), cv2.COLOR_RGB2BGR)
                    ocr_tasks.append((global_idx, bgr))
                    ocr_count += 1

                global_idx += 1
        else:
            arr = np.frombuffer(content, np.uint8)
            bgr = cv2.imdecode(arr, cv2.IMREAD_COLOR)
            if bgr is None:
                raise HTTPException(status_code=422, detail=f"Berkas gambar tidak dapat dibaca: {f.filename}")
            ocr_tasks.append((global_idx, bgr))
            ocr_count += 1
            global_idx += 1

    if ocr_tasks:
        if tesseract_status()["tesseract"] != "ok":
            raise HTTPException(
                status_code=503,
                detail="Tesseract OCR tidak ditemukan. Pasang Tesseract + bahasa ind, "
                       "atau set TESSERACT_CMD di .env ke path tesseract.exe.",
            )
        try:
            with ThreadPoolExecutor(max_workers=max(1, min(4, int(os.environ.get("OCR_WORKERS", "4"))))) as executor:
                for idx, extracted_text, page_conf in executor.map(preprocess_and_ocr, ocr_tasks):
                    results_map[idx] = extracted_text
                    conf_map[idx] = page_conf
        except pytesseract.TesseractNotFoundError:
            raise HTTPException(
                status_code=503,
                detail="Tesseract OCR tidak ditemukan. Pasang Tesseract + bahasa ind, "
                       "atau set TESSERACT_CMD di .env ke path tesseract.exe.",
            )

    all_raw_texts = [results_map[i] for i in range(global_idx) if i in results_map]
    all_confs = [conf_map[i] for i in range(global_idx) if i in conf_map and conf_map[i] > 0]

    combined_raw = "\n".join(all_raw_texts)
    normalized = beautify_text(combined_raw)
    suggestions = extract_metadata_suggestions(combined_raw)
    elapsed = round(time.perf_counter() - start_time, 3)
    avg_confidence = round(sum(all_confs) / len(all_confs), 1) if all_confs else 0.0
    word_count = len(normalize_text(combined_raw).split()) if combined_raw else 0

    if native_count > 0 and ocr_count == 0:
        pipeline = "Native Digital PDF"
    elif ocr_count > 0 and native_count == 0:
        pipeline = "OpenCV + Tesseract LSTM"
    else:
        pipeline = "Hybrid (Native + Tesseract)"

    return {
        "status": "success",
        "total_halaman": global_idx,
        "waktu_proses_detik": elapsed,
        "confidence_score": avg_confidence,
        "pipeline": pipeline,
        "jumlah_kata": word_count,
        "saran_metadata": suggestions,
        "teks_mentah": combined_raw.strip(),
        "teks_terindeks": normalized,
    }


if __name__ == "__main__":
    import uvicorn

    uvicorn.run(app, host="127.0.0.1", port=8002)
