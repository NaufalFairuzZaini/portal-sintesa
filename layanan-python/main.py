"""Portal SINTESA — satu service Render untuk Telebulk + OCR.

Render gratis hanya memberi satu port publik ($PORT) dan 512 MB RAM,
jadi dua layanan Python digabung dalam satu proses FastAPI:

    /healthz            health check Render (tanpa token)
    /telebulk/...       api_python.py  (broadcast, OTP, status)
    /ocr/...            ocr_service.py (extract, health)

Di Laravel (InfinityFree) isi:
    TELEBULK_SERVICE_URL=https://<service>.onrender.com/telebulk
    OCR_SERVICE_URL=https://<service>.onrender.com/ocr
    SERVICE_TOKEN=<nilai yang sama dengan environment Render>
"""
import os

from fastapi import FastAPI
from fastapi.responses import JSONResponse

app = FastAPI(title="SINTESA Bot + OCR")


@app.get("/healthz")
def healthz():
    return {"status": "ok", "service": "SINTESA Bot + OCR"}


@app.get("/")
def root():
    return {
        "status": "ok",
        "service": "SINTESA Bot + OCR",
        "telebulk": "/telebulk/healthz",
        "ocr": "/ocr/healthz",
    }


# --- OCR selalu bisa jalan, walau kredensial Telegram belum diisi. ---
try:
    from ocr_service import app as ocr_app

    app.mount("/ocr", ocr_app)
except Exception as exc:  # pragma: no cover - hanya bila dependensi rusak
    print(f"PERINGATAN: layanan OCR gagal dimuat: {exc}")

    @app.api_route("/ocr/{path:path}", methods=["GET", "POST"])
    def ocr_unavailable(path: str):
        return JSONResponse(
            {"status": "error", "pesan": "Layanan OCR gagal dimuat di server."},
            status_code=503,
        )


# --- Telebulk butuh TELEGRAM_API_ID/HASH. Bila belum diisi di dashboard
# Render, jangan matikan seluruh service: OCR tetap jalan dan endpoint
# Telebulk menjawab 503 dengan pesan yang jelas. ---
try:
    from api_python import app as telebulk_app

    app.mount("/telebulk", telebulk_app)
except SystemExit:
    print("PERINGATAN: TELEGRAM_API_ID/HASH belum diisi; endpoint /telebulk menjawab 503.")

    @app.api_route("/telebulk/{path:path}", methods=["GET", "POST"])
    def telebulk_unavailable(path: str):
        return JSONResponse(
            {
                "status": "error",
                "pesan": "TELEGRAM_API_ID dan TELEGRAM_API_HASH belum diisi "
                         "di environment Render.",
            },
            status_code=503,
        )


# --- Manifest PWA disajikan dari Render (tanpa proteksi bot InfinityFree)
# agar Chrome mau menawarkan prompt install di sintesa.rf.gd. ---
from fastapi.responses import FileResponse

_PWA_MANIFEST = {
    "name": "Portal SINTESA - Disperin Kota Semarang",
    "short_name": "SINTESA",
    "description": "Sistem Integrasi Tata Kelola Administrasi & Kearsipan Digital OCR Disperin Kota Semarang",
    "start_url": "https://sintesa.rf.gd/",
    "scope": "https://sintesa.rf.gd/",
    "display": "standalone",
    "background_color": "#f8fafc",
    "theme_color": "#0d6efd",
    "lang": "id",
    "prefer_related_applications": False,
    "icons": [
        {"src": "https://bot-telebulk-sintesa.onrender.com/pwa-icon-192.png",
         "sizes": "192x192", "type": "image/png", "purpose": "any"},
        {"src": "https://bot-telebulk-sintesa.onrender.com/pwa-icon-512.png",
         "sizes": "512x512", "type": "image/png", "purpose": "any maskable"},
    ],
}


@app.get("/pwa-manifest.webmanifest")
def pwa_manifest():
    return JSONResponse(
        _PWA_MANIFEST,
        media_type="application/manifest+json",
        headers={"Access-Control-Allow-Origin": "*"},
    )


@app.get("/pwa-icon-192.png")
def pwa_icon_192():
    return FileResponse("pwa-icon-192.png", media_type="image/png",
                        headers={"Access-Control-Allow-Origin": "*"})


@app.get("/pwa-icon-512.png")
def pwa_icon_512():
    return FileResponse("pwa-icon-512.png", media_type="image/png",
                        headers={"Access-Control-Allow-Origin": "*"})
