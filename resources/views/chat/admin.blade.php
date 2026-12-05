@extends('be.master')

@section('Chat')
<style>
    .admin-chat-shell {
        height: calc(100vh - 150px);
        min-height: 520px;
        overflow: hidden;
        border: 1px solid #dfe6ee;
        border-radius: 16px;
        background: #ffffff;
        box-shadow: 0 12px 34px rgba(15, 23, 42, 0.08);
    }

    .admin-chat-sidebar,
    .admin-chat-main {
        height: 100%;
        min-height: 0;
    }

    .admin-chat-sidebar {
        border-right: 1px solid #e2e8f0;
        background: #ffffff;
    }

    .admin-chat-sidebar-header {
        height: 74px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 12px 16px;
        border-bottom: 1px solid #e2e8f0;
    }

    .admin-chat-list {
        height: calc(100% - 74px);
        overflow-y: auto;
    }

    .admin-chat-list-item {
        display: block;
        color: inherit;
        text-decoration: none;
        padding: 13px 14px;
        border-bottom: 1px solid #edf2f7;
        background: #ffffff;
    }

    .admin-chat-list-item:hover,
    .admin-chat-list-item.active {
        color: inherit;
        text-decoration: none;
        background: #eff6ff;
    }

    .admin-chat-person {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .admin-chat-avatar,
    .admin-chat-avatar-fallback {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        border-radius: 50%;
        object-fit: cover;
    }

    .admin-chat-avatar-fallback {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #dbeafe;
        color: #1d4ed8;
        font-weight: 800;
    }

    .admin-chat-person-meta,
    .admin-chat-person-meta > div {
        min-width: 0;
    }

    .admin-chat-person-name {
        overflow: hidden;
        color: #0f172a;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .admin-chat-person-email,
    .admin-chat-preview {
        overflow: hidden;
        color: #64748b;
        font-size: 12px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .admin-chat-main {
        display: flex;
        flex-direction: column;
    }

    .admin-chat-header {
        height: 74px;
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 0 0 74px;
        padding: 12px 16px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
    }

    .admin-chat-messages {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        padding: 20px;
        background: #eef3f7;
    }

    .admin-chat-row {
        display: flex;
        width: 100%;
        margin-bottom: 12px;
    }

    .admin-chat-row.sender {
        justify-content: flex-end;
    }

    .admin-chat-row.receiver {
        justify-content: flex-start;
    }

    .admin-chat-message {
        max-width: min(68%, 560px);
    }

    .admin-chat-bubble {
        padding: 10px 13px;
        border-radius: 16px;
        font-size: 14px;
        line-height: 1.45;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .sender .admin-chat-bubble {
        border-bottom-right-radius: 4px;
        background: #2563eb;
        color: #ffffff;
    }

    .receiver .admin-chat-bubble {
        border-bottom-left-radius: 4px;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #dfe6ee;
    }

    .admin-chat-time {
        margin-top: 4px;
        color: #94a3b8;
        font-size: 10px;
    }

    .sender .admin-chat-time {
        text-align: right;
    }

    .admin-chat-form {
        flex: 0 0 82px;
        display: flex;
        align-items: flex-end;
        gap: 10px;
        padding: 12px 14px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
    }

    .admin-chat-form textarea {
        height: 58px;
        min-height: 58px;
        max-height: 58px;
        resize: none;
        border-radius: 12px;
    }

    .admin-chat-send {
        height: 58px;
        min-width: 86px;
        border: 0;
        border-radius: 12px;
        background: #2563eb;
        color: #ffffff;
        font-weight: 800;
    }

    .admin-chat-empty {
        display: flex;
        height: 100%;
        align-items: center;
        justify-content: center;
        color: #64748b;
        text-align: center;
    }

    @media (max-width: 991.98px) {
        .admin-chat-shell {
            height: calc(100dvh - 130px);
            min-height: 520px;
        }
        .admin-chat-sidebar {
            height: 220px;
            border-right: 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .admin-chat-list {
            height: 146px;
            display: flex;
            overflow-x: auto;
            overflow-y: hidden;
        }
        .admin-chat-list-item {
            min-width: 260px;
            border-right: 1px solid #edf2f7;
            border-bottom: 0;
        }
        .admin-chat-main {
            height: calc(100% - 220px);
        }
        .admin-chat-messages {
            padding: 14px 10px;
        }
        .admin-chat-message {
            max-width: 84%;
        }
    }

    @media (max-width: 575.98px) {
        .admin-chat-shell {
            height: calc(100dvh - 118px);
            min-height: 480px;
            border-radius: 10px;
        }
        .admin-chat-header,
        .admin-chat-sidebar-header {
            height: 64px;
        }
        .admin-chat-sidebar {
            height: 190px;
        }
        .admin-chat-list {
            height: 126px;
        }
        .admin-chat-main {
            height: calc(100% - 190px);
        }
        .admin-chat-header {
            flex: 0 0 64px;
        }
        .admin-chat-form {
            flex: 0 0 70px;
            height: 70px;
            gap: 6px;
            padding: 6px;
        }
        .admin-chat-form textarea,
        .admin-chat-send {
            height: 58px;
        }
        .admin-chat-send {
            min-width: 62px;
            padding: 0 10px;
        }
    }
</style>

<div class="container-fluid px-2 px-lg-4">
    <div class="page-inner">
        @if(!empty($chatTableMissing))
            <div class="alert alert-warning">Tabel chat belum tersedia.</div>
        @endif

        <div class="admin-chat-shell">
            <div class="row g-0 h-100">
                <div class="col-lg-4 admin-chat-sidebar">
                    <div class="admin-chat-sidebar-header">
                        <h4 class="fw-bold mb-0">Inbox Client</h4>
                        <small class="text-muted">Percakapan customer</small>
                    </div>
                    <div class="admin-chat-list">
                        @forelse($conversations as $conversation)
                            @php($lastMessage = $conversation->messages->first())
                            <a href="{{ backend_route('admin.chat.index', ['conversation' => $conversation->id]) }}"
                               class="admin-chat-list-item {{ $selectedConversation?->id === $conversation->id ? 'active' : '' }}">
                                <div class="admin-chat-person">
                                    @if($conversation->customer->profile_photo_url)
                                        <img src="{{ $conversation->customer->profile_photo_url }}"
                                             alt="{{ $conversation->customer->name }}"
                                             class="admin-chat-avatar">
                                    @else
                                        <span class="admin-chat-avatar-fallback">
                                            {{ strtoupper(substr($conversation->customer->name, 0, 1)) }}
                                        </span>
                                    @endif
                                    <div class="admin-chat-person-meta flex-grow-1">
                                        <div class="d-flex justify-content-between gap-2">
                                            <div class="admin-chat-person-name">
                                                {{ $conversation->customer->name }}
                                            </div>
                                            <small class="text-muted text-nowrap">
                                                {{ optional($conversation->last_message_at)->diffForHumans() }}
                                            </small>
                                        </div>
                                        <div class="admin-chat-preview">
                                            {{ $lastMessage?->message ?? 'Belum ada pesan.' }}
                                        </div>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="p-4 text-muted">Belum ada percakapan dari client.</div>
                        @endforelse
                    </div>
                </div>

                <div class="col-lg-8 admin-chat-main">
                    @if($selectedConversation)
                        <header class="admin-chat-header">
                            @if($selectedConversation->customer->profile_photo_url)
                                <img src="{{ $selectedConversation->customer->profile_photo_url }}"
                                     alt="{{ $selectedConversation->customer->name }}"
                                     class="admin-chat-avatar">
                            @else
                                <span class="admin-chat-avatar-fallback">
                                    {{ strtoupper(substr($selectedConversation->customer->name, 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <strong class="d-block text-truncate">
                                    {{ $selectedConversation->customer->name }}
                                </strong>
                                <small class="text-muted d-block text-truncate">
                                    {{ $selectedConversation->customer->email }}
                                </small>
                            </div>
                        </header>

                        <main class="admin-chat-messages" id="adminChatMessages">
                            @forelse($selectedConversation->messages as $message)
                                <div class="admin-chat-row {{ $message->sender_role === 'customer' ? 'receiver' : 'sender' }}">
                                    <div class="admin-chat-message">
                                        <div class="admin-chat-bubble">{{ $message->message }}</div>
                                        <div class="admin-chat-time">
                                            {{ $message->created_at->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="admin-chat-empty">Belum ada pesan.</div>
                            @endforelse
                        </main>

                        <form method="POST"
                              action="{{ backend_route('admin.chat.store') }}"
                              class="admin-chat-form">
                            @csrf
                            <input type="hidden"
                                   name="conversation_id"
                                   value="{{ $selectedConversation->id }}">
                            <textarea name="message"
                                      class="form-control"
                                      placeholder="Tulis balasan..."
                                      required></textarea>
                            <button type="submit" class="admin-chat-send">Kirim</button>
                        </form>
                    @else
                        <div class="admin-chat-empty">
                            Pilih percakapan untuk mulai membalas pesan.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const messages = document.getElementById('adminChatMessages');
    if (messages) {
        messages.scrollTop = messages.scrollHeight;
    }
});
</script>
@endsection
