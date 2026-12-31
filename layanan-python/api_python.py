from contextlib import asynccontextmanager
import sys
from fastapi import FastAPI, Form, File, Request, UploadFile
from fastapi.responses import JSONResponse
from telethon import TelegramClient
from telethon.sessions import StringSession
from telethon.errors import SessionPasswordNeededError
from telethon.tl.functions.contacts import ImportContactsRequest
from telethon.tl.types import InputPhoneContact
from telethon.errors import FloodWaitError
from dotenv import load_dotenv
import uvicorn
import os
import time
import asyncio
import tempfile

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
load_dotenv(os.path.join(BASE_DIR, '.env'))

SESSION_PATH = os.path.join(BASE_DIR, 'sesi_bot_saya')

# --- KREDENSIAL API DIAMBIL DARI FILE .ENV (tanpa fallback hardcoded) ---
_api_id_raw = (os.environ.get("TELEGRAM_API_ID") or "").strip()
API_HASH = (os.environ.get("TELEGRAM_API_HASH") or "").strip()
if not _api_id_raw or not API_HASH:
    print("ERROR: TELEGRAM_API_ID dan TELEGRAM_API_HASH belum diisi di .env. "
          "Isi dari https://my.telegram.org lalu jalankan ulang layanan Telebulk.", file=sys.stderr)
    raise SystemExit(2)
try:
    API_ID = int(_api_id_raw)
except ValueError:
    print("ERROR: TELEGRAM_API_ID di .env harus berupa angka.", file=sys.stderr)
    raise SystemExit(2)

# Sesi Telegram:
# - Lokal/VPS: file sesi_bot_saya.session di folder aplikasi (persisten).
# - Render gratis: filesystem ephemeral, file sesi HILANG saat spin-down/
#   restart/redeploy. Karena itu sesi bisa disimpan sebagai string di
#   environment TELEGRAM_SESSION_STRING (dashboard Render). Anggap string
#   ini seperti password: jangan dibagikan, jangan commit ke git.
#   TELEGRAM_USE_STRING_SESSION=1 memaksa mode string walau belum ada
#   string awal (login OTP lewat HTTP, lalu ambil string-nya untuk
#   dipasang sebagai TELEGRAM_SESSION_STRING agar awet).
SESSION_STRING = (os.environ.get("TELEGRAM_SESSION_STRING") or "").strip()
USE_STRING_SESSION = bool(SESSION_STRING) or \
    (os.environ.get("TELEGRAM_USE_STRING_SESSION") or "").strip() in ("1", "true", "True")
if USE_STRING_SESSION:
    client = TelegramClient(StringSession(SESSION_STRING or None), API_ID, API_HASH)
else:
    client = TelegramClient(SESSION_PATH, API_ID, API_HASH)

# Token bersama Laravel <-> layanan ini. Wajib di Render (endpoint publik);
# kosong di lokal berarti tanpa token seperti sebelumnya.
SERVICE_TOKEN = (os.environ.get("SERVICE_TOKEN") or "").strip()


def normalize_phone(raw):
    digits = ''.join(ch for ch in str(raw) if ch.isdigit())
    if digits.startswith('62'):
        return '+' + digits
    if digits.startswith('0'):
        return '+62' + digits[1:]
    return '+62' + digits


async def ensure_connected():
    if not client.is_connected():
        await client.connect()


@asynccontextmanager
async def lifespan(_app):
    await client.connect()
    print("Mesin Broadcast SINTESA (Token Bucket Engine) Siap Digunakan!")
    yield


app = FastAPI(lifespan=lifespan)


@app.middleware("http")
async def require_service_token(request: Request, call_next):
    # /healthz bebas token untuk health check Render; sisanya wajib token
    # bila SERVICE_TOKEN terisi (mode Render/publik).
    if SERVICE_TOKEN and not request.url.path.endswith("/healthz"):
        if request.headers.get("x-service-token") != SERVICE_TOKEN:
            return JSONResponse({"status": "error", "pesan": "Token layanan tidak valid."}, status_code=401)
    return await call_next(request)


@app.get("/healthz")
async def healthz():
    return {"status": "ok", "service": "SINTESA Telebulk"}


@app.post("/api-disconnect/")
async def api_disconnect():
    # Putuskan koneksi Telethon TANPA mematikan proses. Ini yang dipakai
    # mode eksternal (Render) untuk OTP/logout agar sesi tidak hilang
    # karena proses restart di filesystem ephemeral.
    try:
        await client.disconnect()
    except Exception:
        pass
    return {"status": "disconnected"}


@app.post("/login/send-code")
async def login_send_code(phone: str = Form(...)):
    # Pengganti login.py untuk hosting tanpa exec (InfinityFree):
    # Laravel meminta OTP lewat HTTP ke layanan ini.
    try:
        await ensure_connected()
        if await client.is_user_authorized():
            return {"status": "ALREADY_LOGGED_IN"}
        result = await client.send_code_request(normalize_phone(phone))
        return {"status": "CODE_SENT", "phone_code_hash": result.phone_code_hash}
    except Exception as e:
        return {"status": "ERROR", "pesan": str(e)}


@app.post("/login/verify-code")
async def login_verify_code(
    phone: str = Form(...),
    otp: str = Form(...),
    phone_code_hash: str = Form(...),
    password_2fa: str = Form(""),
):
    try:
        await ensure_connected()
        if await client.is_user_authorized():
            return {"status": "ALREADY_LOGGED_IN"}
        try:
            await client.sign_in(phone=normalize_phone(phone), code=otp,
                                 phone_code_hash=phone_code_hash)
        except SessionPasswordNeededError:
            if not password_2fa:
                return {"status": "2FA_REQUIRED"}
            try:
                await client.sign_in(password=password_2fa)
            except Exception:
                return {"status": "2FA_WRONG"}
        return {"status": "LOGIN_SUCCESS"}
    except Exception as e:
        return {"status": "ERROR", "pesan": str(e)}


@app.get("/login/session-string")
async def login_session_string():
    # Hanya bisa diakses dengan SERVICE_TOKEN (middleware di atas).
    # Dipakai sekali setelah login OTP di Render: salin hasilnya ke
    # environment TELEGRAM_SESSION_STRING di dashboard Render agar sesi
    # awet melewati spin-down/restart. Perlakukan seperti password.
    if not USE_STRING_SESSION:
        return {"status": "error", "pesan": "Layanan tidak dalam mode string session."}
    try:
        await ensure_connected()
        if not await client.is_user_authorized():
            return {"status": "error", "pesan": "Belum login Telegram."}
        return {"status": "ok", "session_string": client.session.save()}
    except Exception as e:
        return {"status": "error", "pesan": str(e)}


class TokenBucket:
    """
    Implementasi Algoritma Token Bucket untuk pengendalian laju (Rate Limiting)
    pengiriman pesan broadcast Telegram.
    - capacity (b): Kapasitas maksimum token dalam bucket (toleransi burst).
    - refill_rate (r): Kecepatan pengisian ulang token baru per detik.
    """
    def __init__(self, capacity: float, refill_rate: float):
        self.capacity = max(1.0, float(capacity))
        self.refill_rate = max(0.01, float(refill_rate))
        self.tokens = self.capacity
        self.last_refill = time.monotonic()
        self._lock = asyncio.Lock()

    def _refill(self):
        now = time.monotonic()
        elapsed = now - self.last_refill
        added_tokens = elapsed * self.refill_rate
        if added_tokens > 0:
            self.tokens = min(self.capacity, self.tokens + added_tokens)
            self.last_refill = now

    async def consume(self, tokens_needed: float = 1.0) -> dict:
        total_wait = 0.0
        async with self._lock:
            while True:
                self._refill()
                if self.tokens >= tokens_needed:
                    self.tokens -= tokens_needed
                    return {
                        "waktu_tunggu": round(total_wait, 3),
                        "sisa_token": round(self.tokens, 2)
                    }
                deficit = tokens_needed - self.tokens
                wait_time = deficit / self.refill_rate
                await asyncio.sleep(wait_time)
                total_wait += wait_time


# Bucket global: batas laju berlaku antar-request, bukan reset tiap broadcast.
# Bila parameter berubah, konfigurasi bucket yang sama diperbarui (token
# yang tersisa dipertahankan, dibatasi kapasitas baru).
_global_bucket = None


def get_bucket(capacity: float, refill_rate: float) -> TokenBucket:
    global _global_bucket
    capacity = min(100.0, max(1.0, float(capacity)))
    refill_rate = min(10.0, max(0.01, float(refill_rate)))
    if _global_bucket is None:
        _global_bucket = TokenBucket(capacity=capacity, refill_rate=refill_rate)
    else:
        _global_bucket._refill()
        _global_bucket.capacity = capacity
        _global_bucket.refill_rate = refill_rate
        _global_bucket.tokens = min(_global_bucket.tokens, capacity)
    return _global_bucket


@app.get("/api-status/")
async def api_status():
    try:
        await ensure_connected()
        if await client.is_user_authorized():
            me = await client.get_me()
            return {"status": "authenticated", "phone": me.phone}
        return {"status": "unauthenticated"}
    except Exception as e:
        return {"status": "error", "pesan": str(e)}


@app.post("/api-stop/")
async def api_stop():
    try:
        await client.disconnect()
    except Exception:
        pass
    # Selalu exit 0: di Linux layanan ini dijalankan systemd dengan
    # Restart=on-failure, jadi berhenti atas permintaan (OTP/logout)
    # tidak boleh memicu restart yang mengunci ulang file sesi.
    os._exit(0)


@app.post("/login/restore-session")
async def login_restore_session(session_string: str = Form(...)):
    # Laravel menyimpan session string terenkripsi di sisinya dan
    # mengirimnya kembali ke sini setelah service ini restart/spin-down
    # (filesystem Render ephemeral). Hanya bisa diakses dengan
    # SERVICE_TOKEN (middleware). String tidak pernah di-log.
    global client
    try:
        try:
            await client.disconnect()
        except Exception:
            pass
        client = TelegramClient(StringSession(session_string.strip()), API_ID, API_HASH)
        await client.connect()
        if await client.is_user_authorized():
            me = await client.get_me()
            return {"status": "authenticated", "phone": me.phone}
        return {"status": "unauthenticated",
                "pesan": "Session string tidak lagi valid; login OTP ulang."}
    except Exception as e:
        return {"status": "error", "pesan": str(e)}


@app.post("/api-kirim/")
async def api_kirim(
    target: str = Form(...),
    pesan: str = Form(""),
    mode: str = Form("token_bucket"),
    capacity: int = Form(3),
    refill_rate: float = Form(0.2),
    file: UploadFile = File(None)
):
    await ensure_connected()
    if not await client.is_user_authorized():
        return {"status": "error", "pesan": "Sesi Telegram tidak valid."}

    if mode not in ("token_bucket", "fixed_delay", "no_limit"):
        return {"status": "error", "pesan": f"Mode rate limit tidak dikenal: {mode}"}

    daftar_target = [t.strip() for t in target.replace('\n', ',').split(',') if t.strip()]
    laporan_pengiriman = []
    bucket = get_bucket(capacity=capacity, refill_rate=refill_rate)
    waktu_mulai_total = time.perf_counter()
    file_path = None

    try:
        if file:
            suffix = os.path.splitext(os.path.basename(file.filename or ""))[1][:10]
            with tempfile.NamedTemporaryFile(delete=False, suffix=suffix) as buffer:
                file_path = buffer.name
                buffer.write(await file.read())

        for index, nomor in enumerate(daftar_target):
            if not nomor.startswith('+'):
                nomor = '+' + nomor

            waktu_tunggu_token = 0.0
            sisa_token = 0.0

            # --- EKSEKUSI RATE LIMITING SEBELUM PENGIRIMAN ---
            if mode == "token_bucket":
                hasil_token = await bucket.consume(1.0)
                waktu_tunggu_token = hasil_token["waktu_tunggu"]
                sisa_token = hasil_token["sisa_token"]
            elif mode == "fixed_delay" and index > 0:
                jeda_statis = round(1.0 / max(0.01, refill_rate), 3)
                await asyncio.sleep(jeda_statis)
                waktu_tunggu_token = jeda_statis

            waktu_mulai_pesan = time.perf_counter()

            try:
                try:
                    entity = await client.get_entity(nomor)
                except ValueError:
                    contact = InputPhoneContact(client_id=0, phone=nomor, first_name="User", last_name="Target")
                    result = await client(ImportContactsRequest([contact]))
                    if result.users:
                        entity = result.users[0]
                    else:
                        durasi = round(time.perf_counter() - waktu_mulai_pesan, 3)
                        laporan_pengiriman.append({
                            "nomor": nomor,
                            "status": "Gagal (Bukan Telegram)",
                            "waktu_tunggu": waktu_tunggu_token,
                            "durasi_kirim": durasi,
                            "sisa_token": sisa_token
                        })
                        continue

                if file_path:
                    await client.send_file(entity, file_path, caption=pesan)
                else:
                    await client.send_message(entity, pesan)

                durasi = round(time.perf_counter() - waktu_mulai_pesan, 3)
                laporan_pengiriman.append({
                    "nomor": nomor,
                    "status": "Sukses",
                    "waktu_tunggu": waktu_tunggu_token,
                    "durasi_kirim": durasi,
                    "sisa_token": sisa_token
                })

            except FloodWaitError as e:
                durasi = round(time.perf_counter() - waktu_mulai_pesan, 3)
                laporan_pengiriman.append({
                    "nomor": nomor,
                    "status": f"Kena Limit (Tunggu {e.seconds} detik)",
                    "waktu_tunggu": waktu_tunggu_token,
                    "durasi_kirim": durasi,
                    "sisa_token": sisa_token
                })
                for sisa in daftar_target[index + 1:]:
                    laporan_pengiriman.append({
                        "nomor": sisa if sisa.startswith('+') else '+' + sisa,
                        "status": f"Tidak terkirim (kena limit, tunggu {e.seconds} detik)",
                        "waktu_tunggu": 0.0,
                        "durasi_kirim": 0.0,
                        "sisa_token": sisa_token
                    })
                break
            except Exception as e:
                durasi = round(time.perf_counter() - waktu_mulai_pesan, 3)
                laporan_pengiriman.append({
                    "nomor": nomor,
                    "status": f"Gagal ({str(e)})",
                    "waktu_tunggu": waktu_tunggu_token,
                    "durasi_kirim": durasi,
                    "sisa_token": sisa_token
                })

        total_durasi = round(time.perf_counter() - waktu_mulai_total, 3)
        sukses_count = sum(1 for item in laporan_pengiriman if item["status"] == "Sukses")

        return {
            "status": "selesai",
            "pesan": f"Selesai memproses {len(daftar_target)} nomor ({sukses_count} sukses) dalam {total_durasi} detik.",
            "metode": mode,
            "capacity": capacity,
            "refill_rate": refill_rate,
            "total_durasi": total_durasi,
            "rincian": laporan_pengiriman
        }
    except Exception as e:
        return {"status": "error", "pesan": str(e)}
    finally:
        if file_path and os.path.exists(file_path):
            os.remove(file_path)


if __name__ == "__main__":
    uvicorn.run(app, host="127.0.0.1", port=8001)
