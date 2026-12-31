# Portal SINTESA — Render free web service (512 MB RAM, satu port $PORT)
FROM python:3.12-slim

ENV PYTHONUNBUFFERED=1 \
    PIP_NO_CACHE_DIR=1 \
    TELEGRAM_USE_STRING_SESSION=1 \
    OCR_WORKERS=1 \
    OMP_THREAD_LIMIT=1 \
    OPENBLAS_NUM_THREADS=1 \
    MKL_NUM_THREADS=1

# Tesseract + bahasa Indonesia untuk OCR; libGL/glib untuk OpenCV headless.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        tesseract-ocr tesseract-ocr-ind libgl1 libglib2.0-0 \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

COPY main.py api_python.py ocr_service.py login.py generate_session.py ./

# Jalan sebagai user non-root. Filesystem Render gratis ephemeral:
# file sesi Telegram tidak awet di sini, pakai TELEGRAM_SESSION_STRING.
RUN useradd --system --home-dir /app sintesa && chown -R sintesa:sintesa /app
USER sintesa

# Render menyuntikkan $PORT; bind 0.0.0.0 agar bisa dijangkau platform.
CMD ["sh", "-c", "exec uvicorn main:app --host 0.0.0.0 --port ${PORT:-10000} --workers 1"]
