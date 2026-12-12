@extends('layouts.university')

@section('title', 'إدارة المسودات والمعاملات المحفوظة - بوابة الجامعات')

@push('styles')
<style>
    .drafts-official-wrap {
        color: #1e293b;
    }

    /* رأس الصفحة الرسمي */
    .drafts-header-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 18px 22px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .drafts-header-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .drafts-header-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: var(--mohe-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.98rem;
        flex-shrink: 0;
    }

    .drafts-header-title h1 {
        font-size: 1.08rem;
        font-weight: 600;
        color: #0f172a;
        margin: 0 0 2px;
    }

    .drafts-header-title p {
        font-size: 0.8rem;
        font-weight: 400;
        color: #64748b;
        margin: 0;
    }

    .drafts-new-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: var(--mohe-primary);
        color: #ffffff !important;
        border: 1px solid var(--mohe-primary);
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 0.84rem;
        font-weight: 500;
        text-decoration: none !important;
        transition: background-color 0.16s ease, border-color 0.16s ease;
        white-space: nowrap;
    }

    .drafts-new-btn:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
        color: #ffffff !important;
    }

    /* شريط البحث والتصفية */
    .drafts-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-bottom: 0;
        border-radius: 10px 10px 0 0;
        padding: 13px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .drafts-count-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.84rem;
        color: #475569;
        font-weight: 500;
    }

    .drafts-count-chip strong {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        height: 24px;
        padding: 0 8px;
        border-radius: 6px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #0f172a;
        font-size: 0.82rem;
        font-weight: 600;
    }

    .drafts-search-box {
        position: relative;
        width: 340px;
        max-width: 100%;
    }

    .drafts-search-box input {
        width: 100%;
        height: 36px;
        padding: 0 36px 0 32px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.83rem;
        font-weight: 400;
        color: #0f172a;
        background: #f8fafc;
        outline: none;
        transition: border-color 0.16s ease, background-color 0.16s ease;
    }

    .drafts-search-box input:focus {
        background: #ffffff;
        border-color: var(--mohe-primary);
        box-shadow: 0 0 0 3px rgba(15, 42, 36, 0.08);
    }

    .drafts-search-box .search-icon {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
        pointer-events: none;
    }

    .drafts-search-box .clear-icon {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        background: none;
        border: none;
        padding: 0;
        cursor: pointer;
        font-size: 0.82rem;
        display: none;
    }

    .drafts-search-box .clear-icon:hover {
        color: #475569;
    }

    /* جدول المسودات الرسمي */
    .drafts-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0 0 10px 10px;
        overflow: hidden;
    }

    .drafts-official-table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
    }

    .drafts-official-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 11px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        text-align: right;
    }

    .drafts-official-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 0.84rem;
        color: #1e293b;
    }

    .drafts-official-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .drafts-official-table tbody tr:hover {
        background-color: #fafbfc;
    }

    .draft-ref-cell {
        white-space: nowrap;
    }

    .draft-ref-no {
        font-family: 'IBM Plex Sans Arabic', monospace;
        font-size: 0.8rem;
        font-weight: 500;
        color: #0f172a;
        letter-spacing: 0.01em;
    }

    .draft-ref-id {
        font-size: 0.74rem;
        color: #94a3b8;
        margin-right: 5px;
    }

    .draft-candidate-name {
        font-weight: 500;
        color: #0f172a;
        font-size: 0.86rem;
        white-space: nowrap;
    }

    .draft-candidate-nid {
        font-size: 0.76rem;
        color: #64748b;
        font-family: monospace;
        margin-top: 2px;
    }

    .draft-track-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 0.77rem;
        font-weight: 500;
        white-space: nowrap;
    }

    .draft-track-tag i {
        color: #64748b;
        font-size: 0.72rem;
    }

    .draft-faculty-text {
        font-size: 0.81rem;
        color: #475569;
        max-width: 240px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .draft-progress-cell {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
    }

    .draft-progress-bar {
        width: 58px;
        height: 5px;
        border-radius: 99px;
        background: #e2e8f0;
        overflow: hidden;
    }

    .draft-progress-fill {
        height: 100%;
        background: var(--mohe-primary);
        border-radius: 99px;
        opacity: 0.85;
    }

    .draft-progress-pct {
        font-size: 0.76rem;
        font-weight: 500;
        color: #475569;
        min-width: 30px;
    }

    .draft-date-cell {
        font-size: 0.78rem;
        color: #64748b;
        white-space: nowrap;
        direction: ltr;
        text-align: right;
    }

    .draft-actions-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        white-space: nowrap;
    }

    .btn-draft-resume {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 32px;
        padding: 0 12px;
        border-radius: 7px;
        background: var(--mohe-primary);
        border: 1px solid var(--mohe-primary);
        color: #ffffff !important;
        font-size: 0.79rem;
        font-weight: 500;
        text-decoration: none !important;
        transition: background-color 0.15s ease;
    }

    .btn-draft-resume:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
        color: #ffffff !important;
    }

    .btn-draft-trash {
        width: 32px;
        height: 32px;
        border-radius: 7px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .btn-draft-trash:hover {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    /* الحالة الفارغة */
    .drafts-empty-state {
        padding: 48px 24px;
        text-align: center;
        background: #ffffff;
    }

    .drafts-empty-icon {
        width: 54px;
        height: 54px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 1.35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
    }

    .drafts-empty-title {
        font-size: 0.98rem;
        font-weight: 600;
        color: #0f172a;
        margin-bottom: 6px;
    }

    .drafts-empty-desc {
        font-size: 0.82rem;
        color: #64748b;
        max-width: 440px;
        margin: 0 auto 16px;
        line-height: 1.65;
    }

    .drafts-lock-alert {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-right: 3px solid #991b1b;
        color: #7f1d1d;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.84rem;
    }
</style>
@endpush

@section('content')
<div class="drafts-official-wrap">

    {{-- شريط العنوان الرسمي --}}
    <div class="drafts-header-bar">
        <div class="drafts-header-title">
            <div class="drafts-header-icon">
                <i class="fa-regular fa-folder-open"></i>
            </div>
            <div>
                <h1>المسودات والمعاملات المحفوظة</h1>
                <p>المعاملات قيد الإعداد والمحفوظة مؤقتاً لاستكمال بياناتها ومرفقاتها قبل إرسالها لمجلس التعليم العالي.</p>
            </div>
        </div>
        <div>
            @if(!empty($siteLocked) && $siteLocked)
                <button type="button" class="drafts-new-btn opacity-50" style="cursor: not-allowed;" title="تقديم الطلبات الجديدة مغلق حالياً بقرار الإدارة" disabled>
                    <i class="fa-solid fa-lock"></i> التقديم مغلق حالياً
                </button>
            @else
                <a href="{{ route('university.apply.options') }}" class="drafts-new-btn">
                    <i class="fa-solid fa-plus"></i> تقديم طلب جديد
                </a>
            @endif
        </div>
    </div>

    {{-- تنبيه إغلاق التقديم --}}
    @if(!empty($siteLocked) && $siteLocked)
    <div class="drafts-lock-alert" role="alert">
        <i class="fa-solid fa-lock"></i>
        <div>
            <strong class="d-block mb-1">تقديم الطلبات الجديدة مغلق حالياً بقرار الإدارة</strong>
            <span>{{ $siteNotice ?: 'يمكنك تصفح واستكمال المسودات السابقة بشكل طبيعي.' }}</span>
        </div>
    </div>
    @endif

    {{-- شريط الإجمالي والبحث اللحظي --}}
    <div class="drafts-toolbar">
        <div class="drafts-count-chip">
            <span>إجمالي المسودات</span>
            <strong id="drafts-total-count">{{ number_format($draftsCount) }}</strong>
        </div>

        <div class="drafts-search-box">
            <i class="fa-solid fa-magnifying-glass search-icon" id="drafts-spinner"></i>
            <input type="text"
                   id="drafts-search-input"
                   value="{{ $search ?? '' }}"
                   placeholder="بحث بالاسم، الرقم الوطني، رقم المعاملة، الكلية..."
                   autocomplete="off"
                   onkeyup="filterDraftsRows()">
            <button type="button" id="drafts-clear-btn" class="clear-icon" title="مسح البحث">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    {{-- جدول المسودات --}}
    <div class="drafts-table-card" id="drafts-table-wrapper">
        @include('university.drafts.partials._table')
    </div>

</div>
@endsection

@push('scripts')
<script>
    function filterDraftsRows() {
        const input = document.getElementById('drafts-search-input');
        const query = (input?.value || '').toLowerCase().trim();
        const clearBtn = document.getElementById('drafts-clear-btn');
        const rows = document.querySelectorAll('.draft-table-row');

        if (clearBtn) {
            clearBtn.style.display = query ? 'inline-block' : 'none';
        }

        let visibleCount = 0;
        rows.forEach(row => {
            const text = (row.getAttribute('data-search-text') || row.innerText).toLowerCase();
            const matches = text.includes(query);
            row.style.display = matches ? '' : 'none';
            if (matches) visibleCount++;
        });

        let clientEmptyRow = document.getElementById('client-empty-filter-row');
        const tbody = document.getElementById('drafts-table-body');
        if (visibleCount === 0 && query && tbody) {
            if (!clientEmptyRow) {
                clientEmptyRow = document.createElement('tr');
                clientEmptyRow.id = 'client-empty-filter-row';
                clientEmptyRow.innerHTML = `
                    <td colspan="7" class="text-center py-4 text-muted" style="font-size: 0.84rem;">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>
                        لا توجد مسودات مطابقة لعبارة البحث: "<strong>${query.replace(/</g, '&lt;')}</strong>"
                    </td>
                `;
                tbody.appendChild(clientEmptyRow);
            }
        } else if (clientEmptyRow) {
            clientEmptyRow.remove();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('drafts-search-input');
        const clearBtn = document.getElementById('drafts-clear-btn');
        const spinnerIcon = document.getElementById('drafts-spinner');
        const tableWrapper = document.getElementById('drafts-table-wrapper');

        let debounceTimer = null;
        let abortController = null;

        function executeServerSearch(term) {
            if (!tableWrapper) return;

            if (abortController) abortController.abort();
            abortController = new AbortController();

            if (spinnerIcon) {
                spinnerIcon.className = 'fa-solid fa-circle-notch fa-spin search-icon';
                spinnerIcon.style.color = 'var(--mohe-primary)';
            }

            const fetchUrl = new URL("{{ route('university.drafts.index') }}", window.location.origin);
            if (term) {
                fetchUrl.searchParams.set('search', term);
            }
            fetchUrl.searchParams.set('ajax', '1');

            fetch(fetchUrl.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                },
                signal: abortController.signal
            })
            .then(res => {
                if (!res.ok) throw new Error('Search failed');
                return res.text();
            })
            .then(html => {
                tableWrapper.innerHTML = html;
                filterDraftsRows();

                const newUrl = new URL(window.location.href);
                if (term) {
                    newUrl.searchParams.set('search', term);
                } else {
                    newUrl.searchParams.delete('search');
                }
                window.history.replaceState({}, '', newUrl.toString());
            })
            .catch(err => {
                if (err.name !== 'AbortError') console.error(err);
            })
            .finally(() => {
                if (spinnerIcon) {
                    spinnerIcon.className = 'fa-solid fa-magnifying-glass search-icon';
                    spinnerIcon.style.color = '#94a3b8';
                }
            });
        }

        if (searchInput) {
            const handleDraftSearch = function() {
                filterDraftsRows();

                clearTimeout(debounceTimer);
                const term = searchInput.value.trim();
                debounceTimer = setTimeout(() => {
                    executeServerSearch(term);
                }, term === '' ? 0 : 220);
            };
            searchInput.addEventListener('input', handleDraftSearch);
            searchInput.addEventListener('search', handleDraftSearch);
        }

        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', function() {
                searchInput.value = '';
                clearBtn.style.display = 'none';
                filterDraftsRows();
                executeServerSearch('');
                searchInput.focus();
            });
        }
    });
</script>
@endpush
