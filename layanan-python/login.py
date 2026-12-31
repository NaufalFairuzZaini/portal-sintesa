import sys
import os
from dotenv import load_dotenv
load_dotenv(os.path.join(os.path.dirname(os.path.abspath(__file__)), '.env'))
import asyncio
from telethon.sync import TelegramClient
from telethon.errors import SessionPasswordNeededError

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
SESSION_PATH = os.path.join(BASE_DIR, 'sesi_bot_saya')

# --- KREDENSIAL DARI .ENV (tanpa fallback hardcoded) ---
_api_id_raw = (os.environ.get("TELEGRAM_API_ID") or "").strip()
API_HASH = (os.environ.get("TELEGRAM_API_HASH") or "").strip()
if not _api_id_raw or not API_HASH:
    print("ERROR|TELEGRAM_API_ID dan TELEGRAM_API_HASH belum diisi di .env")
    sys.exit(2)
try:
    API_ID = int(_api_id_raw)
except ValueError:
    print("ERROR|TELEGRAM_API_ID di .env harus berupa angka")
    sys.exit(2)
# ----------------------


def normalize_phone(raw):
    """Ubah nomor Indonesia ke format internasional +62... untuk Telethon.

    Form web menampilkan awalan +62 dan pengguna mengetik 812..., tetapi
    Telethon/Telegram butuh nomor internasional lengkap. Terima juga
    0812..., 62812..., dan +62812... agar tidak gagal hanya karena format.
    """
    digits = ''.join(ch for ch in str(raw) if ch.isdigit())
    if digits.startswith('62'):
        return '+' + digits
    if digits.startswith('0'):
        return '+62' + digits[1:]
    return '+62' + digits


if len(sys.argv) < 3:
    print("ERROR|Argumen tidak lengkap")
    sys.exit(1)

action = sys.argv[1]
phone = normalize_phone(sys.argv[2])

async def main():
    client = TelegramClient(SESSION_PATH, API_ID, API_HASH)
    await client.connect()

    try:
        if action == "send_code":
            if not await client.is_user_authorized():
                result = await client.send_code_request(phone)
                print(f"CODE_SENT|{result.phone_code_hash}")
            else:
                print("ALREADY_LOGGED_IN|")

        elif action == "verify_code":
            if len(sys.argv) < 5:
                print("ERROR|OTP atau Hash Kunci tidak disertakan.")
                return

            otp = sys.argv[3]
            phone_code_hash = sys.argv[4]
            # Password 2FA dikirim lewat environment oleh controller,
            # bukan argumen command line, agar tidak tampil di daftar proses.
            password_2fa = os.environ.get("TELEGRAM_2FA_PASSWORD") or ""

            if not await client.is_user_authorized():
                try:
                    await client.sign_in(phone=phone, code=otp, phone_code_hash=phone_code_hash)
                    print("LOGIN_SUCCESS|")
                except SessionPasswordNeededError:
                    if not password_2fa:
                        print("2FA_REQUIRED|")
                        return
                    try:
                        await client.sign_in(password=password_2fa)
                        print("LOGIN_SUCCESS|")
                    except Exception:
                        print("2FA_WRONG|Password verifikasi dua langkah (2FA) salah.")
                except Exception as e:
                    print(f"ERROR|{str(e)}")
            else:
                print("ALREADY_LOGGED_IN|")
    finally:
        await client.disconnect()

if __name__ == "__main__":
    # Menghindari peringatan event loop pada Windows
    if sys.platform == 'win32':
        asyncio.set_event_loop_policy(asyncio.WindowsSelectorEventLoopPolicy())
    asyncio.run(main())
