"""Buat TELEGRAM_SESSION_STRING secara lokal (sekali saja).

Jalankan di komputer Anda sendiri, BUKAN di Render:

    pip install telethon
    python generate_session.py

Script meminta api_id/api_hash (dari my.telegram.org), nomor HP, kode
OTP, dan password 2FA bila ada, lalu mencetak session string.
Pasang hasilnya sebagai environment TELEGRAM_SESSION_STRING di dashboard
Render. String ini setara login Telegram Anda: perlakukan seperti
password, jangan dibagikan dan jangan commit ke git.
"""
import getpass
import os

from telethon.sync import TelegramClient
from telethon.sessions import StringSession


def main() -> None:
    api_id = int(os.environ.get("TELEGRAM_API_ID") or input("TELEGRAM_API_ID: ").strip())
    api_hash = (os.environ.get("TELEGRAM_API_HASH") or getpass.getpass("TELEGRAM_API_HASH: ")).strip()

    with TelegramClient(StringSession(), api_id, api_hash) as client:
        # start() menangani OTP + 2FA secara interaktif di terminal lokal.
        client.start()
        me = client.get_me()
        print(f"\nLogin sebagai: {me.first_name} (+{me.phone})")
        print("\nTELEGRAM_SESSION_STRING (salin ke dashboard Render, rahasiakan):")
        print(client.session.save())


if __name__ == "__main__":
    main()
