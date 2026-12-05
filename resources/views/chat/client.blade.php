@extends('fe.master')

@section('content')
<style>
    .chat-page {
        min-height: calc(100vh - 80px);
        padding: 112px 16px 32px;
        background: #f3f6f9;
    }

    .chat-shell {
        max-width: 820px;
        height: min(720px, calc(100vh - 150px));
        min-height: 520px;
        margin: 0 auto;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        background: #ffffff;
        box-shadow: 0 18px 50px rgba(15, 23, 42, 0.10);
    }

    .chat-header {
        height: 76px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 18px;
        color: #ffffff;
        background: #1e293b;
    }

    .chat-avatar,
    .chat-avatar-fallback {
        width: 46px;
        height: 46px;
        flex: 0 0 46px;
        border-radius: 50%;
        object-fit: cover;
    }

    .chat-avatar-fallback {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #334155;
        color: #ffffff;
        font-size: 18px;
        font-weight: 800;
    }

    .chat-header-name {
        margin: 0 0 2px;
        color: #ffffff;
        font-size: 16px;
        font-weight: 800;
    }

    .chat-header-status {
        color: #bfe6ce;
        font-size: 12px;
    }

    .chat-messages {
        height: calc(100% - 76px - 82px);
        overflow-y: auto;
        padding: 22px 18px 12px;
        background: #eef3f7;
        scroll-behavior: smooth;
    }

    .chat-message-row {
        display: flex;
        width: 100%;
        margin-bottom: 12px;
    }

    .chat-message-row.sender {
        justify-content: flex-end;
    }

    .chat-message-row.receiver {
        justify-content: flex-start;
    }

    .chat-message-content {
        max-width: min(74%, 520px);
    }

    .chat-bubble {
        padding: 10px 13px;
        border-radius: 16px;
        font-size: 14px;
        line-height: 1.45;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .sender .chat-bubble {
        border-bottom-right-radius: 4px;
        background: #22c55e;
        color: #052e16;
    }

    .receiver .chat-bubble {
        border-bottom-left-radius: 4px;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #dfe6ee;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .chat-time {
        margin-top: 4px;
        color: #94a3b8;
        font-size: 10px;
    }

    .sender .chat-time {
        text-align: right;
    }

    .chat-compose {
        height: 82px;
        display: flex;
        align-items: flex-end;
        gap: 10px;
        padding: 12px 14px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
    }

    .chat-compose textarea {
        height: 58px;
        min-height: 58px;
        max-height: 58px;
        resize: none;
        border-radius: 12px;
    }

    .chat-send {
        height: 58px;
        min-width: 86px;
        border: 0;
        border-radius: 12px;
        background: #2563eb;
        color: #ffffff;
        font-weight: 800;
    }

    .chat-empty {
        max-width: 420px;
        margin: 90px auto 0;
        padding: 18px;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        color: #64748b;
        text-align: center;
    }

    @media (max-width: 767.98px) {
        .chat-page {
            min-height: 100dvh;
            padding: 74px 0 0;
            background: #eef3f7;
        }
        .chat-shell {
            width: 100%;
            height: calc(100dvh - 74px);
            min-height: 0;
            border: 0;
            border-radius: 0;
        }
        .chat-header {
            height: 68px;
            padding: 10px 12px;
        }
        .chat-messages {
            height: calc(100% - 68px - 74px);
            padding: 14px 10px 8px;
        }
        .chat-message-content {
            max-width: 84%;
        }
        .chat-compose {
            height: 74px;
            padding: 8px;
        }
        .chat-compose textarea {
            height: 58px;
        }
        .chat-send {
            height: 58px;
            min-width: 64px;
            padding: 0 12px;
        }
    }
</style>

<section class="chat-page">
    <div class="chat-shell">
        @if(!empty($chatTableMissing))
            <div class="alert alert-warning m-3">Tabel chat belum tersedia.</div>
        @endif

        <header class="chat-header">
            @if($conversation?->admin?->profile_photo_url)
                <img src="{{ $conversation->admin->profile_photo_url }}"
                     alt="{{ $conversation->admin->name }}"
                     class="chat-avatar">
            @else
                <span class="chat-avatar-fallback">
                    {{ strtoupper(substr($conversation?->admin?->name ?? 'A', 0, 1)) }}
                </span>
            @endif
            <div>
                <p class="chat-header-name">{{ $conversation?->admin?->name ?? 'Admin Raxy Garage' }}</p>
                <span class="chat-header-status">Admin bengkel</span>
            </div>
        </header>

        <main class="chat-messages" id="chatMessages">
            @forelse(($conversation?->messages ?? collect()) as $message)
                <div class="chat-message-row {{ $message->sender_role === 'customer' ? 'sender' : 'receiver' }}">
                    <div class="chat-message-content">
                        <div class="chat-bubble">{{ $message->message }}</div>
                        <div class="chat-time">{{ $message->created_at->format('d M Y H:i') }}</div>
                    </div>
                </div>
            @empty
                <div class="chat-empty">
                    Belum ada pesan. Mulai percakapan dengan admin bengkel.
                </div>
            @endforelse
        </main>

        <form method="POST"
              action="{{ route('client.chat.store') }}"
              class="chat-compose">
            @csrf
            <textarea name="message"
                      class="form-control"
                      placeholder="Tulis pesan..."
                      required></textarea>
            <button type="submit"
                    class="chat-send"
                    {{ !empty($chatTableMissing) ? 'disabled' : '' }}>
                Kirim
            </button>
        </form>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const messages = document.getElementById('chatMessages');
    if (messages) {
        messages.scrollTop = messages.scrollHeight;
    }
});
</script>
@endsection
