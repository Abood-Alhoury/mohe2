@extends('layouts.admin')
@section('title', 'المراسلات والمحادثات')

@section('content')

<!-- Compact Page Title -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2.5 gap-2">
    <div>
        <h5 class="mb-0.5" style="color: #0f172a; font-size: 1rem; font-weight: 500;">
            <i class="fa-regular fa-comments me-1.5" style="color: var(--mohe-primary); font-size: 0.92rem;"></i>
            المراسلات والمحادثات مع الجامعات
        </h5>
        <p class="text-muted mb-0" style="font-size: 0.76rem; font-weight: 400;">متابعة استفسارات الجامعات وتوجيه استكمال ملفات معاملات التعادل</p>
    </div>

    @if($unreadCount > 0)
        <span class="px-2.5 py-1 rounded border" style="background: #fef2f2; color: #991b1b; border-color: #fecaca !important; font-size: 0.74rem; font-weight: 500;">
            {{ $unreadCount }} رسالة واردة غير مقروءة
        </span>
    @endif
</div>

<!-- Official Clean Chat Window -->
<div class="mohe-chat-window">

    <!-- Right Sidebar: Applications & Filters -->
    <aside class="mohe-chat-sidebar">
        <div class="mohe-chat-sidebar-header">
            <div class="d-flex align-items-center justify-content-between mb-1.5">
                <span style="color: #334155; font-size: 0.8rem; font-weight: 500;">المحادثات</span>
                <span class="px-2 py-0.5 rounded border bg-white text-muted" style="font-size: 0.72rem; font-weight: 400;">
                    {{ $applicationsList->count() }} معاملة
                </span>
            </div>

            <form action="{{ route('admin.messages.index') }}" method="GET" data-server-search="true" class="d-flex flex-column gap-1.5" id="adminFilterForm">
                <div class="mohe-chat-search-wrap mt-0">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search"
                           name="search"
                           id="adminSearchInput"
                           autocomplete="off"
                           placeholder="بحث بالمرشح أو رقم المعاملة..."
                           value="{{ $search }}"
                           oninput="filterAdminConversationsLive()"
                           onkeyup="filterAdminConversationsLive()">
                </div>
                <select name="university_id" class="form-select form-select-sm" style="border-radius: 8px; font-size: 0.77rem; color: #334155; border-color: #cbd5e1;" onchange="this.form.submit()">
                    <option value="">جميع الجامعات</option>
                    @foreach($universities as $u)
                        <option value="{{ $u->id }}" {{ $uniFilter == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="mohe-chat-list" id="adminConversationsList" data-ajax-results="1">
            @forelse($applicationsList as $appItem)
                @php
                    $lastMsg = $appItem->messages->first();
                    $unreadCountApp = $appItem->messages->where('sender_id', '!=', Auth::id() ?? 1)->where('is_read', false)->count();
                    $isSelected = ($selectedApp && $selectedApp->id == $appItem->id);
                    $candidateName = optional($appItem->candidate)->full_name ?? 'مرشح غير محدد';
                    $uniName = optional($appItem->workUniversity)->name ?? 'الجامعة';
                    $appNo = $appItem->application_no ?? $appItem->id;
                @endphp
                <a href="{{ route('admin.messages.index', ['application_id' => $appItem->id, 'university_id' => $uniFilter, 'search' => $search]) }}"
                   class="mohe-chat-thread-item {{ $isSelected ? 'active' : '' }}"
                   data-search-term="{{ mb_strtolower($candidateName . ' ' . $appNo . ' ' . $uniName) }}">

                    <div class="mohe-chat-avatar avatar-admin">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>

                    <div class="mohe-chat-thread-info">
                        <div class="mohe-chat-thread-top">
                            <span class="mohe-chat-thread-name">{{ $candidateName }}</span>
                            <span class="mohe-chat-thread-time">
                                {{ $lastMsg && $lastMsg->created_at ? $lastMsg->created_at->format('m/d H:i') : '' }}
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-1 mb-0.5">
                            <span class="text-muted font-monospace" style="font-size: 0.7rem;">#{{ $appNo }}</span>
                            <span class="text-muted text-truncate" style="font-size: 0.7rem; max-width: 145px;">{{ $uniName }}</span>
                        </div>
                        <div class="mohe-chat-thread-sub">
                            <p class="mohe-chat-thread-msg">
                                @if($lastMsg && $lastMsg->sender_id == Auth::id())
                                    <i class="fa-solid fa-check-double text-muted me-1" style="font-size: 0.68rem;"></i>
                                @endif
                                {{ $lastMsg ? $lastMsg->message : 'لا توجد رسائل' }}
                            </p>
                            @if($unreadCountApp > 0)
                                <span class="mohe-chat-unread-badge">{{ $unreadCountApp }}</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fa-regular fa-comments mb-2 d-block" style="font-size: 1.6rem; color: #94a3b8;"></i>
                    <div class="mb-1" style="font-size: 0.84rem; font-weight: 500; color: #334155;">لا توجد محادثات</div>
                    <p class="mb-0" style="font-size: 0.75rem; color: #64748b; line-height: 1.6;">لا توجد محادثات مطابقة لخيارات البحث الحالية.</p>
                </div>
            @endforelse
        </div>
    </aside>

    <!-- Left Main Area: Chat Screen -->
    <main class="mohe-chat-main">
        @if($selectedApp)
            <header class="mohe-chat-header">
                <div class="mohe-chat-header-user">
                    <div class="mohe-chat-avatar avatar-admin">
                        <i class="fa-regular fa-user"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="mohe-chat-header-title d-flex align-items-center gap-2">
                            <span class="text-truncate">{{ optional($selectedApp->candidate)->full_name }}</span>
                            <span class="px-2 py-0.5 rounded border font-monospace" style="background: #f8fafc; border-color: #e2e8f0; color: #475569; font-size: 0.7rem; font-weight: 500;">#{{ $selectedApp->application_no }}</span>
                        </div>
                        <div class="mohe-chat-header-meta">
                            <span>{{ optional($selectedApp->workUniversity)->name }}</span>
                            <span>•</span>
                            <span>{{ $selectedApp->status }}</span>
                        </div>
                    </div>
                </div>

                <div class="mohe-chat-header-actions">
                    <a href="{{ route('admin.applications.edit', $selectedApp->id) }}" class="mohe-icon-btn" title="فتح وتدقيق الطلب" aria-label="فتح وتدقيق الطلب">
                        <i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i>
                    </a>
                    <a href="{{ route('admin.reports.show', $selectedApp->id) }}" target="_blank" class="mohe-icon-btn" title="مذكرة العرض" aria-label="مذكرة العرض">
                        <i class="fa-regular fa-file-pdf"></i>
                    </a>
                </div>
            </header>

            <div class="mohe-chat-canvas" id="adminChatScrollArea">
                @php
                    $lastDate = null;
                @endphp

                @forelse($selectedApp->messages as $msg)
                    @php
                        $msgDate = $msg->created_at ? $msg->created_at->format('Y-m-d') : null;
                        $isAdmin = ($msg->sender_id == Auth::id()
                                 || (optional($msg->sender)->user_type ?? '') == 'admin'
                                 || (optional($msg->sender)->role ?? '') == 'admin'
                                 || (optional($msg->sender)->role_id == 1));
                        $isOutgoing = $isAdmin;
                    @endphp

                    @if($msgDate && $msgDate !== $lastDate)
                        @php
                            $lastDate = $msgDate;
                            $todayStr = now()->format('Y-m-d');
                            $yesterdayStr = now()->subDay()->format('Y-m-d');
                            $dateDisplay = ($msgDate === $todayStr) ? 'اليوم' : (($msgDate === $yesterdayStr) ? 'أمس' : $msg->created_at->format('Y/m/d'));
                        @endphp
                        <div class="mohe-chat-date-pill">{{ $dateDisplay }}</div>
                    @endif

                    <div class="mohe-chat-row {{ $isOutgoing ? 'outgoing' : 'incoming' }}">
                        <div class="mohe-chat-bubble {{ $isOutgoing ? 'outgoing' : 'incoming' }}">
                            <div class="mohe-chat-bubble-sender">
                                @if($isOutgoing)
                                    <span>مجلس التعليم العالي</span>
                                @else
                                    <span>{{ optional($selectedApp->workUniversity)->name ?? 'الجامعة' }}</span>
                                @endif
                            </div>

                            <p class="mohe-chat-bubble-text">{{ $msg->message }}</p>

                            <div class="mohe-chat-bubble-meta">
                                <span>{{ $msg->created_at ? $msg->created_at->format('H:i') : '' }}</span>
                                @if($isOutgoing)
                                    <i class="fa-solid fa-check-double mohe-chat-tick" title="{{ $msg->is_read ? 'تمت القراءة' : 'تم الإرسال' }}"></i>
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

            @if($selectedApp->isArchived())
                <div class="mohe-chat-dock justify-content-center bg-light text-muted py-2.5 px-3 border-top">
                    <div class="d-flex align-items-center gap-2 text-secondary" style="font-size: 0.78rem; font-weight: 500;">
                        <i class="fa-solid fa-lock" style="font-size: 0.75rem;"></i>
                        <span>المعاملة مؤرشفة ومغلقة للاطلاع فقط</span>
                    </div>
                </div>
            @else
                <div class="mohe-chat-dock">
                    <form action="{{ route('admin.applications.send_message', $selectedApp->id) }}" method="POST" id="adminChatReplyForm" class="d-flex align-items-center w-100 gap-2 m-0">
                        @csrf
                        <textarea name="message"
                                  id="adminChatInputText"
                                  class="form-control mohe-chat-textarea"
                                  rows="1"
                                  placeholder="اكتب رسالتك للجامعة هنا..."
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
                    المراسلات والمحادثات مع الجامعات
                </h6>
                <p class="text-muted mb-0" style="max-width: 400px; font-size: 0.78rem; line-height: 1.65;">
                    اختر معاملة من القائمة الجانبية لعرض المحادثة مع الجامعة المعنية.
                </p>
            </div>
        @endif
    </main>
</div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var chatBox = document.getElementById('adminChatScrollArea');
        if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        var adminInput = document.getElementById('adminChatInputText');
        var adminForm = document.getElementById('adminChatReplyForm');

        if (adminInput && adminForm) {
            adminInput.focus();

            adminInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (adminInput.value.trim() !== '') {
                        adminForm.submit();
                    }
                }
            });

            adminInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (Math.min(this.scrollHeight, 100)) + 'px';
            });
        }
    });

    function filterAdminConversationsLive() {
        var query = document.getElementById('adminSearchInput').value.toLowerCase().trim();
        var items = document.querySelectorAll('#adminConversationsList .mohe-chat-thread-item');

        items.forEach(function(item) {
            var term = item.getAttribute('data-search-term') || '';
            item.style.display = term.includes(query) ? 'flex' : 'none';
        });
    }
</script>
@endpush
