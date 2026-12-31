@extends('layouts.app')
@section('title', 'Pengaduan Chat')

@section('content')
<style>
  /* Telegram Background & Container Style */
  .tg-chat-wrapper {
    max-width: 920px;
    margin: 0 auto;
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04);
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }

  /* Telegram Header */
  .tg-header {
    background: #ffffff;
    padding: 14px 24px;
    border-bottom: 1px solid #f0f2f5;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .tg-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #549cdd;
    /* Telegram Blue */
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1.1rem;
  }

  .tg-status {
    font-size: 0.8rem;
    color: #3390ec;
    /* Telegram Light Blue */
    font-weight: 500;
  }

  /* Telegram Chat Area & Background */
  .tg-body {
    height: 58vh;
    overflow-y: auto;
    background-color: #f1f5f9;
    /* Khas Telegram Light Theme */
    padding: 24px 30px;
  }

  /* Telegram Message Bubbles */
  .tg-msg-row {
    display: block;
    clear: both;
    overflow: hidden;
    /* Kunci utama agar elemen float tidak menyatu */
  }

  .tg-bubble {
    max-width: 68%;
    padding: 8px 14px;
    border-radius: 12px;
    font-size: 0.92rem;
    line-height: 1.4;
    position: relative;
    box-shadow: 0 1px 2px rgba(16, 31, 52, 0.05);
    word-wrap: break-word;
    margin-bottom: 14px;
    /* Memberikan jarak (space) antar chat */
  }

  /* Bubble Masuk (Kiri - Putih) */
  .tg-bubble-other {
    background: #ffffff;
    color: #000000;
    float: left;
    border-bottom-left-radius: 4px;
  }

  /* Bubble Keluar (Kanan - Biru Muda Lembut) */
  .tg-bubble-me {
    background: #e2f0ff;
    color: #212121;
    float: right;
    border-bottom-right-radius: 4px;
  }

  /* Meta Info di Dalam Bubble */
  .tg-meta {
    display: inline-block;
    float: right;
    margin-top: 4px;
    margin-left: 10px;
    font-size: 0.7rem;
    color: #a8b6c4;
    user-select: none;
  }

  .tg-bubble-me .tg-meta {
    color: #7da5ca;
  }

  .tg-sender-name {
    font-size: 0.8rem;
    font-weight: 600;
    color: #3390ec;
    margin-bottom: 2px;
    display: block;
  }

  /* Telegram Footer Input Bar */
  .tg-footer {
    background: #ffffff;
    padding: 16px 24px;
    border-top: 1px solid #f0f2f5;
  }

  .tg-input-pill {
    background: #f1f5f9;
    border-radius: 24px;
    padding: 4px 8px 4px 20px;
    display: flex;
    align-items: center;
  }

  .tg-input-pill .form-control {
    background: transparent;
    border: none;
    box-shadow: none;
    padding: 8px 0;
    font-size: 0.95rem;
  }

  .tg-input-pill .form-control::placeholder {
    color: #9cb4c6;
  }

  .tg-send-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: transparent;
    color: #3390ec;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    transition: background 0.2s;
  }

  .tg-send-btn:hover {
    background: rgba(51, 144, 236, 0.08);
  }
</style>

<div class="mb-3">
  <a href="{{ url('/pengaduan') }}" class="text-decoration-none text-secondary fw-semibold small">
    <i class="bi bi-arrow-left me-1"></i> KEMBALI
  </a>
</div>

<div class="tg-chat-wrapper">
  <div class="tg-header">
    <div class="d-flex align-items-center gap-3">
      <div class="tg-avatar">
        @if(auth()->user()->role === 'ikm')
        <i class="bi bi-headset" style="font-size: 1.15rem;"></i>
        @else
        <i class="bi bi-building" style="font-size: 1.15rem;"></i>
        @endif
      </div>
      <div>
        <h6 class="fw-bold m-0 text-dark" style="font-size: 0.95rem;">{{ $pengaduan->judul_pengaduan }}</h6>
        @if(auth()->user()->role !== 'ikm')
        <span class="tg-status">dari {{ $pengaduan->user->name }}</span>
        @else
        <span class="tg-status">menghubungi Bidang {{ $pengaduan->tujuan_bidang }}</span>
        @endif
      </div>
    </div>

    <div>
      @if($pengaduan->status === 'Terbuka')
      @if(auth()->user()->role === 'superadmin' || (auth()->user()->role === 'admin' && auth()->user()->bidang === $pengaduan->tujuan_bidang))
      <form action="{{ url('/pengaduan/'.$pengaduan->id.'/selesai') }}" method="POST" onsubmit="return confirm('Selesaikan tiket pengaduan ini?');">
        @csrf @method('PUT')
        <button type="submit" class="btn btn-sm btn-light border text-danger fw-bold rounded-pill px-3" style="font-size: 0.75rem;">
          TENTUKAN SELESAI
        </button>
      </form>
      @else
      <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-10 rounded-pill px-3">Mencari Solusi</span>
      @endif
      @else
      <span class="badge bg-light text-secondary border rounded-pill px-3"><i class="bi bi-lock-fill me-1"></i> Sesi Diarsipkan</span>
      @endif
    </div>
  </div>

  <div class="tg-body" id="tgChatBox">
    @foreach($chats as $chat)
    <div class="tg-msg-row">
      @if($chat->sender_id === auth()->id())
      <div class="tg-bubble tg-bubble-me">
        @if($chat->file_path)
        <div class="mb-2">
          @if(in_array(pathinfo($chat->file_path, PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png']))
          <a href="{{ asset('storage/'.$chat->file_path) }}" target="_blank">
            <img src="{{ asset('storage/'.$chat->file_path) }}" alt="Lampiran" class="img-fluid rounded" style="max-width: 220px;">
          </a>
          @else
          <a href="{{ asset('storage/'.$chat->file_path) }}" target="_blank" class="btn btn-sm btn-light border w-100 text-start shadow-sm" style="font-size: 0.8rem;">
            <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Buka Dokumen PDF
          </a>
          @endif
        </div>
        @endif

        @if($chat->pesan)
        <div class="text-break">{{ $chat->pesan }}</div>
        @endif
        <span class="tg-meta">
          {{ $chat->created_at->format('H:i') }}
          <i class="bi bi-check2 ms-1 text-primary"></i>
        </span>
      </div>
      @else
      <div class="tg-bubble tg-bubble-other">
        <span class="tg-sender-name">{{ $chat->sender->name }}</span>

        @if($chat->file_path)
        <div class="mb-2 mt-1">
          @if(in_array(pathinfo($chat->file_path, PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png']))
          <a href="{{ asset('storage/'.$chat->file_path) }}" target="_blank">
            <img src="{{ asset('storage/'.$chat->file_path) }}" alt="Lampiran" class="img-fluid rounded" style="max-width: 220px;">
          </a>
          @else
          <a href="{{ asset('storage/'.$chat->file_path) }}" target="_blank" class="btn btn-sm btn-light border w-100 text-start shadow-sm" style="font-size: 0.8rem;">
            <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Buka Dokumen PDF
          </a>
          @endif
        </div>
        @endif

        @if($chat->pesan)
        <div class="text-break">{{ $chat->pesan }}</div>
        @endif
        <span class="tg-meta">{{ $chat->created_at->format('H:i') }}</span>
      </div>
      @endif
    </div>
    @endforeach
  </div>

  <div class="tg-footer">
    @if($pengaduan->status === 'Terbuka')
    @if(auth()->user()->role === 'superadmin' || auth()->user()->role === 'ikm' || (auth()->user()->role === 'admin' && auth()->user()->bidang === $pengaduan->tujuan_bidang))
    <form action="{{ url('/pengaduan/'.$pengaduan->id.'/balas') }}" method="POST" class="m-0" enctype="multipart/form-data">
      @csrf
      <div class="tg-input-pill position-relative">

        <label for="file_upload" class="text-secondary ms-2 me-2 mb-0" style="cursor: pointer; font-size: 1.3rem;">
          <i class="bi bi-paperclip hover-primary"></i>
        </label>
        <input type="file" name="file_lampiran" id="file_upload" class="d-none" accept=".jpg,.jpeg,.png,.pdf" onchange="previewFileName()">

        <input type="text" name="pesan" class="form-control" placeholder="Tulis pesan atau kirim file..." autocomplete="off" autofocus>
        <button class="tg-send-btn" type="submit">
          <i class="bi bi-send"></i>
        </button>
      </div>

      <div id="file-preview" class="small text-primary mt-2 ms-4 d-none fw-bold">
        <i class="bi bi-file-earmark-check me-1"></i> <span id="file-name"></span>
        <span class="text-danger ms-2" style="cursor:pointer;" onclick="cancelFile()">Batalkan File</span>
      </div>
    </form>
    @else
    <div class="text-center text-muted small py-2 fw-semibold">
      <i class="bi bi-exclamation-circle me-1"></i> Anda tidak memiliki otoritas membalas bidang ini.
    </div>
    @endif
    @else
    <div class="text-center text-muted small py-2 fw-semibold">
      <i class="bi bi-chat-square-lock me-1"></i> Percakapan telah ditutup dan dirapikan ke dalam arsip.
    </div>
    @endif
  </div>

  @push('scripts')
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      var box = document.getElementById("tgChatBox");
      if (box) {
        box.scrollTop = box.scrollHeight;
      }
    });

    function previewFileName() {
      var file = document.getElementById("file_upload").files[0];
      if (file) {
        document.getElementById("file-name").innerText = file.name;
        document.getElementById("file-preview").classList.remove("d-none");
      }
    }

    function cancelFile() {
      document.getElementById("file_upload").value = "";
      document.getElementById("file-preview").classList.add("d-none");
    }
  </script>
  @endpush
  @endsection