@extends('layouts.university')

@section('title', 'المراسلات والمحادثات')

@section('content')

@php
    $groupedConversations = $messages->groupBy('application_id');
    $activeAppId = request()->query('application_id', $groupedConversations->keys()->first());
    $activeConversation = $activeAppId ? \App\Models\ApplicationMessage::where('application_id', $activeAppId)->with('sender.role')->orderBy('created_at', 'asc')->get() : collect();
    $activeApp = $activeAppId ? \App\Models\Application::with(['candidate', 'workUniversity'])->find($activeAppId) : null;
@endphp

<!-- Compact Page Title -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2.5 gap-2">
    <div>
        <h5 class="mb-0.5" style="color: #0f172a; font-size: 1rem; font-weight: 500;">
            <i class="fa-regular fa-comments me-1.5" style="color: var(--mohe-primary); font-size: 0.92rem;"></i>
            المراسلات والمحادثات
        </h5>
        <p class="text-muted mb-0" style="font-size: 0.76rem; font-weight: 400;">التراسل المباشر مع مجلس التعليم العالي لمتابعة المعاملات واستكمال الأوراق</p>
    </div>
</div>

<!-- Official Clean Chat Window -->
<div class="mohe-chat-window">

    <!-- Right Sidebar: Conversations Threads List -->
    <aside class="mohe-chat-sidebar">
        <div class="mohe-chat-sidebar-header">
            <div class="d-flex align-items-center justify-content-between">
                <span style="color: #334155; font-size: 0.8rem; font-weight: 500;">المحادثات</span>
                <span class="px-2 py-0.5 rounded border bg-white text-muted" style="font-size: 0.72rem; font-weight: 400;">
                    {{ $groupedConversations->count() }} معاملة
                </span>
            </div>

            <div class="mohe-chat-search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="threadSearchInput" placeholder="بحث بالمرشح أو رقم المعاملة..." onkeyup="filterConversations()">
            </div>
        </div>

        <div class="mohe-chat-list" id="conversationsList">
            @forelse($groupedConversations as $appId => $msgs)
                @php
                    $appInfo = $msgs->first()->application;
                    $latestMsg = $msgs->sortByDesc('created_at')->first();
                    $unreadCount = $msgs->where('is_read', false)->where('sender_id', '!=', Auth::id())->count();
                    $isActive = ($activeAppId == $appId);
                    $candidateName = optional($appInfo->candidate)->full_name ?? 'مرشح غير محدد';
                    $appNo = $appInfo->application_no ?? $appInfo->id;
                @endphp
                <a href="{{ route('university.messages', ['application_id' => $appId]) }}"
                   class="mohe-chat-thread-item {{ $isActive ? 'active' : '' }}"
                   data-search-term="{{ mb_strtolower($candidateName . ' ' . $appNo) }}">

                    <div class="mohe-chat-avatar avatar-university">
                        <i class="fa-regular fa-user"></i>
                    </div>

                    <div class="mohe-chat-thread-info">
                        <div class="mohe-chat-thread-top">
                            <span class="mohe-chat-thread-name">{{ $candidateName }}</span>
                            <span class="mohe-chat-thread-time">
                                {{ $latestMsg && $latestMsg->created_at ? $latestMsg->created_at->format('m/d H:i') : '' }}
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                            <span class="text-muted font-monospace" style="font-size: 0.7rem;">#{{ $appNo }}</span>
                            <span class="text-muted" style="font-size: 0.7rem;">{{ $appInfo->status }}</span>
                        </div>
                        <div class="mohe-chat-thread-sub">
                            <p class="mohe-chat-thread-msg">
                                @if($latestMsg && $latestMsg->sender_id == Auth::id())
                                    <i class="fa-solid fa-check-double text-muted me-1" style="font-size: 0.68rem;"></i>
                                @endif
                                {{ $latestMsg ? $latestMsg->message : 'لا توجد رسائل' }}
                            </p>
                            @if($unreadCount > 0)
                                <span class="mohe-chat-unread-badge">{{ $unreadCount }}</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fa-regular fa-comments mb-2 d-block" style="font-size: 1.6rem; color: #94a3b8;"></i>
                    <div class="mb-1" style="font-size: 0.84rem; font-weight: 500; color: #334155;">لا توجد محادثات جارية</div>
                    <p class="mb-0" style="font-size: 0.75rem; color: #64748b; line-height: 1.6;">ستظهر هنا الرسائل المتبادلة مع مجلس التعليم العالي حول معاملاتكم.</p>
                </div>
            @endforelse
        </div>
    </aside>

    <!-- Left Main Area: Chat Screen -->
    <main class="mohe-chat-main">
        @if($activeApp)
            <header class="mohe-chat-header">
                <div class="mohe-chat-header-user">
                    <div class="mohe-chat-avatar avatar-university">
                        <i class="fa-regular fa-user"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="mohe-chat-header-title d-flex align-items-center gap-2">
                            <span class="text-truncate">{{ optional($activeApp->candidate)->full_name }}</span>
                            <span class="px-2 py-0.5 rounded border font-monospace" style="background: #f8fafc; border-color: #e2e8f0; color: #475569; font-size: 0.7rem; font-weight: 500;">#{{ $activeApp->application_no }}</span>
                        </div>
                        <div class="mohe-chat-header-meta">
                            <span>{{ $activeApp->status }}</span>
                            <span>•</span>
                            <span>{{ optional($activeApp->workUniversity)->name }}</span>
                        </div>
                    </div>
                </div>

                <div class="mohe-chat-header-actions">
                    <a href="{{ route('university.applications.show', $activeApp->id) }}" target="_blank" class="mohe-icon-btn" title="عرض تفاصيل المعاملة" aria-label="عرض تفاصيل المعاملة">
                        <i class="fa-regular fa-folder-open"></i>
                    </a>
                </div>
            </header>

            <div class="mohe-chat-canvas" id="chatScrollArea">
                @php
                    $lastDate = null;
                @endphp

                @forelse($activeConversation as $chat)
                    @php
                        $msgDate = $chat->created_at ? $chat->created_at->format('Y-m-d') : null;
                        $isAdminSender = ($chat->sender && $chat->sender->role && $chat->sender->role->name === 'admin')
                                      || (optional($chat->sender)->user_type === 'admin')
                                      || ($chat->sender_id != Auth::id() && optional($chat->sender)->role_id == 1);
                        $isOutgoing = !$isAdminSender;
                    @endphp

                    @if($msgDate && $msgDate !== $lastDate)
                        @php
                            $lastDate = $msgDate;
                            $todayStr = now()->format('Y-m-d');
                            $yesterdayStr = now()->subDay()->format('Y-m-d');
                            $dateDisplay = ($msgDate === $todayStr) ? 'اليوم' : (($msgDate === $yesterdayStr) ? 'أمس' : $chat->created_at->format('Y/m/d'));
                        @endphp
                        <div class="mohe-chat-date-pill">{{ $dateDisplay }}</div>
                    @endif

                    <div class="mohe-chat-row {{ $isOutgoing ? 'outgoing' : 'incoming' }}">
                        <div class="mohe-chat-bubble {{ $isOutgoing ? 'outgoing' : 'incoming' }}">
                            <div class="mohe-chat-bubble-sender">
                                @if($isOutgoing)
                                    <span>الجامعة</span>
                                @else
                                    <span>مجلس التعليم العالي</span>
                                @endif
                            </div>

                            <p class="mohe-chat-bubble-text">{{ $chat->message }}</p>

                            <div class="mohe-chat-bubble-meta">
                                <span>{{ $chat->created_at ? $chat->created_at->format('H:i') : '' }}</span>
                                @if($isOutgoing)
                                    <i class="fa-solid fa-check-double mohe-chat-tick" title="{{ $chat->is_read ? 'تمت القراءة' : 'تم الإرسال' }}"></i>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5 my-auto text-muted">
                        <i class="fa-regular fa-envelope-open mb-2 d-block" style="font-size: 1.5rem; color: #94a3b8;"></i>
                        <p class="mb-0" style="font-size: 0.78rem;">لا توجد رسائل سابقة لهذه المعاملة.</p>
                    </div>
                @endforelse
            </div>

            @if($activeApp->isArchived())
                <div class="mohe-chat-dock justify-content-center bg-light text-muted py-2.5 px-3 border-top">
                    <div class="d-flex align-items-center gap-2 text-secondary" style="font-size: 0.78rem; font-weight: 500;">
                        <i class="fa-solid fa-lock" style="font-size: 0.75rem;"></i>
                        <span>المعاملة مؤرشفة ومغلقة للاطلاع فقط</span>
                    </div>
                </div>
            @else
                <div class="mohe-chat-dock">
                    <form action="{{ route('university.applications.reply', $activeApp->id) }}" method="POST" id="chatReplyForm" class="d-flex align-items-center w-100 gap-2 m-0">
                        @csrf
                        <textarea name="message"
                                  id="chatInputText"
                                  class="form-control mohe-chat-textarea"
                                  rows="1"
                                  placeholder="اكتب رسالتك هنا..."
                                  required></textarea>

                        <button type="submit" class="mohe-chat-send-btn" title="إرسال">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            @endif
        @else
            <div class="mohe-chat-empty-state">
                <div class="mohe-chat-empty-icon">
                    <i class="fa-regular fa-comments"></i>
                </div>
                <h6 class="mb-1.5" style="color: #0f172a; font-size: 0.94rem; font-weight: 500;">
                    المراسلات والمحادثات
                </h6>
                <p class="text-muted mb-0" style="max-width: 400px; font-size: 0.78rem; line-height: 1.65;">
                    اختر معاملة من القائمة الجانبية لاستعراض سجل المحادثة مع مجلس التعليم العالي.
                </p>
            </div>
        @endif
    </main>
</div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const chatCanvas = document.getElementById('chatScrollArea');
        if (chatCanvas) {
            chatCanvas.scrollTop = chatCanvas.scrollHeight;
        }

        const chatInput = document.getElementById('chatInputText');
        const chatForm = document.getElementById('chatReplyForm');

        if (chatInput && chatForm) {
            chatInput.focus();

            chatInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (chatInput.value.trim() !== '') {
                        chatForm.submit();
                    }
                }
            });

            chatInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (Math.min(this.scrollHeight, 100)) + 'px';
            });
        }
    });

    function filterConversations() {
        const query = document.getElementById('threadSearchInput').value.toLowerCase().trim();
        const items = document.querySelectorAll('#conversationsList .mohe-chat-thread-item');

        items.forEach(function(item) {
            const term = item.getAttribute('data-search-term') || '';
            item.style.display = term.includes(query) ? 'flex' : 'none';
        });
    }
</script>
@endpush
