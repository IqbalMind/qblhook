(function () {
    'use strict';

    const CFG = window.QBLHOOK_CONFIG || { basePath: '', baseUrl: window.location.origin, page: 'landing', hookId: null };
    const RECENT_STORAGE_KEY = 'qblhook_recent_v1';
    const THEME_STORAGE_KEY = 'qblhook_theme';

    /* ======================================================================
       Theme Controller (Light / Dark / System — CordDrop Style)
       ====================================================================== */
    const darkMedia = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function getThemePref() {
        try {
            return localStorage.getItem(THEME_STORAGE_KEY) || 'dark';
        } catch (_) {
            return 'dark';
        }
    }

    function applyTheme(pref) {
        const cleanPref = ['light', 'dark', 'system'].includes(pref) ? pref : 'dark';
        try {
            localStorage.setItem(THEME_STORAGE_KEY, cleanPref);
        } catch (_) {}

        const shouldBeDark = cleanPref === 'dark' || (cleanPref === 'system' && darkMedia && darkMedia.matches);
        document.documentElement.classList.toggle('dark', shouldBeDark);
        document.documentElement.dataset.themePref = cleanPref;

        document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
            const active = btn.getAttribute('data-theme-btn') === cleanPref;
            btn.classList.toggle('glow-btn', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-app-muted', !active);
        });
    }

    document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
        btn.addEventListener('click', () => applyTheme(btn.getAttribute('data-theme-btn')));
    });
    if (darkMedia && darkMedia.addEventListener) {
        darkMedia.addEventListener('change', () => {
            if (getThemePref() === 'system') applyTheme('system');
        });
    }
    applyTheme(getThemePref());

    /* ======================================================================
       Shared Utilities (Toast, Clipboard, Recent Hooks in Browser)
       ====================================================================== */
    function showToast(title, subtitle, tone = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const el = document.createElement('div');
        const iconHtml = tone === 'error'
            ? '<i class="fa-solid fa-circle-xmark text-red-500 mt-0.5"></i>'
            : '<i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>';

        el.className = 'pointer-events-auto glass-card px-4 py-3 flex items-start gap-2.5 max-w-xs shadow-xl animate-tahoe-enter';
        el.innerHTML = `
            ${iconHtml}
            <div class="min-w-0 flex-1">
                <div class="text-xs font-semibold text-app-text">${escapeHtml(title)}</div>
                ${subtitle ? `<div class="text-[11px] text-app-muted truncate mt-0.5">${escapeHtml(subtitle)}</div>` : ''}
            </div>
        `;
        container.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.2s ease';
            setTimeout(() => el.remove(), 220);
        }, 2800);
    }

    async function copyText(text, label = 'Copied to clipboard') {
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(text);
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            showToast(label, text.length > 64 ? text.slice(0, 64) + '…' : text);
        } catch (_) {
            showToast('Copy failed', 'Please copy manually', 'error');
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatBytes(bytes) {
        const n = Number(bytes) || 0;
        if (n < 1024) return `${n} B`;
        if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} KB`;
        return `${(n / (1024 * 1024)).toFixed(2)} MB`;
    }

    function formatShortTime(isoStr) {
        if (!isoStr) return '';
        try {
            const d = new Date(isoStr);
            return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        } catch (_) {
            return isoStr;
        }
    }

    function getRecentHooks() {
        try {
            const parsed = JSON.parse(localStorage.getItem(RECENT_STORAGE_KEY) || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (_) {
            return [];
        }
    }

    function saveRecentHook(entry) {
        try {
            const list = getRecentHooks().filter((item) => item && item.id !== entry.id);
            list.unshift({
                id: entry.id,
                label: entry.label || 'Webhook Endpoint',
                max_daily: entry.max_daily || 100,
                created_at: entry.created_at || new Date().toISOString(),
            });
            localStorage.setItem(RECENT_STORAGE_KEY, JSON.stringify(list.slice(0, 12)));
        } catch (_) {}
    }

    function removeRecentHook(id) {
        try {
            const list = getRecentHooks().filter((item) => item && item.id !== id);
            localStorage.setItem(RECENT_STORAGE_KEY, JSON.stringify(list));
        } catch (_) {}
    }

    /* ======================================================================
       Page 1: Landing Logic
       ====================================================================== */
    function initLandingPage() {
        const form = document.getElementById('createHookForm');
        const numInput = document.getElementById('maxDailyNumber');
        const rangeInput = document.getElementById('maxDailyRange');
        const errorBox = document.getElementById('createErrorBox');
        const submitBtn = document.getElementById('createHookBtn');

        function syncQuota(val) {
            const clamped = Math.max(1, Math.min(100, parseInt(val, 10) || 100));
            if (numInput) numInput.value = String(clamped);
            if (rangeInput) rangeInput.value = String(clamped);
            document.querySelectorAll('[data-quota-preset]').forEach((chip) => {
                const match = parseInt(chip.getAttribute('data-quota-preset'), 10) === clamped;
                chip.classList.toggle('border-primary/50', match);
                chip.classList.toggle('text-primary', match);
                chip.classList.toggle('dark:text-blue-400', match);
            });
        }

        if (rangeInput && numInput) {
            rangeInput.addEventListener('input', () => syncQuota(rangeInput.value));
            numInput.addEventListener('change', () => syncQuota(numInput.value));
            document.querySelectorAll('[data-quota-preset]').forEach((chip) => {
                chip.addEventListener('click', () => syncQuota(chip.getAttribute('data-quota-preset')));
            });
        }

        function renderRecentHooks() {
            const section = document.getElementById('recentHooksSection');
            const grid = document.getElementById('recentHooksGrid');
            if (!section || !grid) return;

            const hooks = getRecentHooks();
            if (hooks.length === 0) {
                section.classList.add('hidden');
                return;
            }
            section.classList.remove('hidden');
            grid.innerHTML = hooks.map((h) => {
                const inspectHref = `${CFG.basePath}/inspect/${encodeURIComponent(h.id)}`;
                const hookUrl = `${CFG.baseUrl}/hook/${encodeURIComponent(h.id)}`;
                return `
                    <div class="glass-card p-4 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-xs font-bold text-app-text">${escapeHtml(h.label || 'Webhook Endpoint')}</span>
                                <span class="rounded bg-primary/15 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-primary dark:text-blue-400 shrink-0">${Number(h.max_daily) || 100}/day</span>
                            </div>
                            <div class="mt-1 truncate font-mono text-[11px] text-app-muted">${escapeHtml(h.id)}</div>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <a href="${escapeHtml(inspectHref)}" class="glow-btn flex-1 rounded-lg py-1.5 text-center text-xs font-semibold">
                                Inspect
                            </a>
                            <button type="button" data-copy-hook="${escapeHtml(hookUrl)}" class="pill-btn px-2.5 py-1.5 text-xs font-medium" title="Copy Receiver URL">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            grid.querySelectorAll('[data-copy-hook]').forEach((btn) => {
                btn.addEventListener('click', () => copyText(btn.getAttribute('data-copy-hook'), 'Receiver URL copied'));
            });
        }

        const clearRecentBtn = document.getElementById('clearRecentListBtn');
        if (clearRecentBtn) {
            clearRecentBtn.addEventListener('click', () => {
                try { localStorage.removeItem(RECENT_STORAGE_KEY); } catch (_) {}
                renderRecentHooks();
            });
        }

        renderRecentHooks();

        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (errorBox) errorBox.classList.add('hidden');

                const label = (document.getElementById('hookLabel')?.value || '').trim();
                const maxDaily = Math.max(1, Math.min(100, parseInt(numInput?.value || '100', 10) || 100));
                const statusCode = parseInt(document.getElementById('defaultStatus')?.value || '200', 10) || 200;
                const contentType = document.getElementById('defaultContentType')?.value || 'application/json';

                if (submitBtn) submitBtn.disabled = true;

                try {
                    const res = await fetch(`${CFG.basePath}/api/hooks`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            label,
                            max_daily: maxDaily,
                            status_code: statusCode,
                            content_type: contentType,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.id) {
                        throw new Error(data.message || 'Could not create webhook endpoint.');
                    }

                    saveRecentHook({
                        id: data.id,
                        label: data.meta?.label || 'Webhook Endpoint',
                        max_daily: data.meta?.max_daily || maxDaily,
                        created_at: data.meta?.created_at,
                    });

                    // Navigate directly to the clean Inspector URL per user flow
                    window.location.href = `${CFG.basePath}/inspect/${encodeURIComponent(data.id)}`;
                } catch (err) {
                    if (errorBox) {
                        errorBox.textContent = err.message || 'Failed to create endpoint.';
                        errorBox.classList.remove('hidden');
                    }
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }
    }

    /* ======================================================================
       Page 2: CordDrop Inspector Workspace Logic
       ====================================================================== */
    function initInspectPage() {
        const hookId = CFG.hookId;
        if (!hookId || !CFG.initialHook) return;

        let hookMeta = CFG.initialHook;
        let requests = [];
        let selectedReqId = null;
        let activeNavTab = 'requests';
        let activeDetailTab = 'body';
        let isLivePolling = true;
        let latestCursorMs = null;
        let pollTimer = null;

        saveRecentHook({
            id: hookMeta.id,
            label: hookMeta.label || 'Webhook Endpoint',
            max_daily: hookMeta.max_daily || 100,
            created_at: hookMeta.created_at,
        });

        const hookUrl = `${CFG.baseUrl}/hook/${hookId}`;

        // Mobile Drawer
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('mobileSidebarBackdrop');
        function closeMobileDrawer() {
            sidebar?.classList.add('-translate-x-full');
            backdrop?.classList.add('hidden');
        }
        document.getElementById('mobileMenuBtn')?.addEventListener('click', () => {
            sidebar?.classList.remove('-translate-x-full');
            backdrop?.classList.remove('hidden');
        });
        backdrop?.addEventListener('click', closeMobileDrawer);

        // Navigation Tabs (Requests / Connection / Settings / About)
        function switchNavTab(tabName) {
            activeNavTab = tabName;
            ['requests', 'connection', 'settings', 'about'].forEach((t) => {
                const panel = document.getElementById(`tabPanel-${t}`);
                if (panel) panel.classList.toggle('hidden', t !== tabName);
            });
            document.querySelectorAll('.nav-pill-btn[data-nav-tab]').forEach((btn) => {
                if (!btn.closest('nav')) return;
                const active = btn.getAttribute('data-nav-tab') === tabName;
                btn.classList.toggle('glow-btn', active);
                btn.classList.toggle('font-semibold', active);
                btn.classList.toggle('text-app-text/85', !active);
            });
            closeMobileDrawer();
        }

        document.querySelectorAll('[data-nav-tab]').forEach((btn) => {
            btn.addEventListener('click', () => switchNavTab(btn.getAttribute('data-nav-tab')));
        });

        // Copy Receiver URL & Quick cURL
        document.getElementById('copyReceiverUrlBtn')?.addEventListener('click', () => {
            copyText(hookUrl, 'Receiver URL copied');
        });
        document.getElementById('copyQuickCurlBtn')?.addEventListener('click', () => {
            const code = document.getElementById('quickCurlCode')?.textContent || '';
            copyText(code, 'cURL command copied');
        });
        document.querySelectorAll('.copy-snippet-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-copy-target');
                const code = document.getElementById(targetId)?.textContent || '';
                copyText(code, 'Snippet copied');
            });
        });

        // Quota & Header UI Updater
        function renderHookMeta() {
            const used = Number(hookMeta.used_today) || 0;
            const max = Number(hookMeta.max_daily) || 100;
            const pct = Math.min(100, Math.round((used / Math.max(1, max)) * 100));

            const labelEl = document.getElementById('headerHookLabel');
            if (labelEl) labelEl.textContent = hookMeta.label || 'Webhook Endpoint';

            const quotaLabel = document.getElementById('quotaSummaryLabel');
            if (quotaLabel) quotaLabel.textContent = `${used} / ${max}`;

            const emptyMax = document.getElementById('emptyMaxDaily');
            if (emptyMax) emptyMax.textContent = String(max);

            const bar = document.getElementById('quotaProgressBar');
            if (bar) {
                bar.style.width = `${pct}%`;
                bar.className = pct >= 100
                    ? 'h-full rounded-full bg-red-500 transition-all duration-300'
                    : pct >= 80
                    ? 'h-full rounded-full bg-amber-500 transition-all duration-300'
                    : 'h-full rounded-full bg-gradient-to-r from-blue-500 to-sky-400 transition-all duration-300';
            }

            const exhaustedBanner = document.getElementById('quotaExhaustedBanner');
            if (exhaustedBanner) {
                exhaustedBanner.classList.toggle('hidden', used < max);
            }
        }

        function methodBadgeClass(method) {
            const m = String(method || 'GET').toUpperCase();
            return ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'].includes(m) ? `method-${m}` : 'method-OTHER';
        }

        // Sidebar Stream List
        function renderRequestStream() {
            const listEl = document.getElementById('requestStreamList');
            const countBadge = document.getElementById('sidebarReqCountBadge');
            const filterVal = (document.getElementById('requestFilterInput')?.value || '').trim().toLowerCase();

            if (countBadge) countBadge.textContent = String(requests.length);
            if (!listEl) return;

            const filtered = filterVal === ''
                ? requests
                : requests.filter((r) => {
                    const hay = `${r.method} ${r.subpath || '/'} ${r.ip || ''} ${r.id}`.toLowerCase();
                    return hay.includes(filterVal);
                });

            if (filtered.length === 0) {
                listEl.innerHTML = `
                    <div class="px-2 py-6 text-center text-[11px] text-app-muted">
                        ${requests.length === 0 ? 'No webhooks received yet.' : 'No matching requests.'}
                    </div>
                `;
            } else {
                listEl.innerHTML = filtered.map((r) => {
                    const active = r.id === selectedReqId;
                    const pathDisplay = r.subpath && r.subpath !== '' ? r.subpath : '/';
                    return `
                        <button
                            type="button"
                            data-req-item="${escapeHtml(r.id)}"
                            class="w-full rounded-xl px-2.5 py-2 text-left transition-all border ${
                                active
                                    ? 'border-primary/45 bg-primary/12 dark:bg-primary/20 shadow-xs'
                                    : 'border-transparent hover:bg-slate-200/55 dark:hover:bg-white/5'
                            }"
                        >
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="method-badge ${methodBadgeClass(r.method)}">${escapeHtml(r.method)}</span>
                                <span class="font-mono text-[10px] text-app-muted">${escapeHtml(formatShortTime(r.received_at))}</span>
                            </div>
                            <div class="mt-1 flex items-center justify-between gap-2">
                                <span class="truncate font-mono text-[11px] font-medium text-app-text">${escapeHtml(pathDisplay)}</span>
                                <span class="font-mono text-[10px] text-app-muted shrink-0">${escapeHtml(formatBytes(r.size_bytes))}</span>
                            </div>
                        </button>
                    `;
                }).join('');

                listEl.querySelectorAll('[data-req-item]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        selectedReqId = btn.getAttribute('data-req-item');
                        if (activeNavTab !== 'requests') switchNavTab('requests');
                        renderRequestStream();
                        renderSelectedRequest();
                    });
                });
            }

            const emptyCard = document.getElementById('emptyStateCard');
            const detailCard = document.getElementById('requestDetailCard');
            if (requests.length === 0) {
                emptyCard?.classList.remove('hidden');
                detailCard?.classList.add('hidden');
            } else {
                emptyCard?.classList.add('hidden');
                detailCard?.classList.remove('hidden');
            }
        }

        document.getElementById('requestFilterInput')?.addEventListener('input', renderRequestStream);

        // Detail Sub-tabs
        function switchDetailSubTab(subTab) {
            activeDetailTab = subTab;
            ['body', 'headers', 'query', 'raw'].forEach((t) => {
                document.getElementById(`detailSubPanel-${t}`)?.classList.toggle('hidden', t !== subTab);
            });
            document.querySelectorAll('[data-detail-tab]').forEach((btn) => {
                const active = btn.getAttribute('data-detail-tab') === subTab;
                btn.classList.toggle('border-primary', active);
                btn.classList.toggle('text-primary', active);
                btn.classList.toggle('dark:text-blue-400', active);
                btn.classList.toggle('font-semibold', active);
                btn.classList.toggle('border-transparent', !active);
                btn.classList.toggle('text-app-muted', !active);
            });
        }

        document.querySelectorAll('[data-detail-tab]').forEach((btn) => {
            btn.addEventListener('click', () => switchDetailSubTab(btn.getAttribute('data-detail-tab')));
        });

        function formatPayloadText(raw, pretty) {
            if (!raw) return { text: '', lang: 'plaintext' };
            if (pretty) {
                try {
                    const parsed = JSON.parse(raw);
                    return { text: JSON.stringify(parsed, null, 2), lang: 'json' };
                } catch (_) {}
            }
            const trimmed = raw.trim();
            if (trimmed.startsWith('{') || trimmed.startsWith('[')) return { text: raw, lang: 'json' };
            if (trimmed.startsWith('<')) return { text: raw, lang: 'xml' };
            return { text: raw, lang: 'plaintext' };
        }

        function renderKeyValueRows(obj) {
            const entries = Object.entries(obj || {});
            return entries.map(([k, v]) => {
                const valStr = typeof v === 'object' ? JSON.stringify(v) : String(v ?? '');
                return `
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 px-3.5 py-2.5 hover:bg-slate-200/35 dark:hover:bg-white/[0.03]">
                        <div class="sm:col-span-4 font-mono font-semibold text-app-text break-all">${escapeHtml(k)}</div>
                        <div class="sm:col-span-8 font-mono text-app-muted break-all">${escapeHtml(valStr)}</div>
                    </div>
                `;
            }).join('');
        }

        function renderSelectedRequest() {
            const req = requests.find((r) => r.id === selectedReqId) || requests[0];
            if (!req) return;
            selectedReqId = req.id;

            const badge = document.getElementById('detailMethodBadge');
            if (badge) {
                badge.className = `method-badge ${methodBadgeClass(req.method)}`;
                badge.textContent = req.method;
            }

            const uriEl = document.getElementById('detailFullUri');
            if (uriEl) uriEl.textContent = req.full_uri || `/hook/${hookId}${req.subpath || ''}`;

            const recEl = document.getElementById('detailReceivedAt');
            if (recEl) recEl.textContent = (req.received_at || '').replace('T', ' ').replace('Z', ' UTC');

            const ipEl = document.getElementById('detailClientIp');
            if (ipEl) ipEl.textContent = req.ip || '—';

            const sizeEl = document.getElementById('detailSizeBytes');
            if (sizeEl) sizeEl.textContent = formatBytes(req.size_bytes);

            const uuidEl = document.getElementById('detailReqUuid');
            if (uuidEl) {
                uuidEl.textContent = req.id;
                uuidEl.title = req.id;
            }

            // Body rendering with line numbers + Highlight.js
            const pretty = Boolean(document.getElementById('prettyFormatToggle')?.checked);
            const emptyBody = document.getElementById('emptyBodyPlaceholder');
            const codeWrapper = document.getElementById('bodyCodeWrapper');
            const codeEl = document.getElementById('bodyCodeElement');
            const gutterEl = document.getElementById('bodyLineGutter');
            const truncEl = document.getElementById('truncatedNotice');

            truncEl?.classList.toggle('hidden', !req.body_truncated);

            if (!req.body_raw || req.body_raw === '') {
                emptyBody?.classList.remove('hidden');
                codeWrapper?.classList.add('hidden');
            } else {
                emptyBody?.classList.add('hidden');
                codeWrapper?.classList.remove('hidden');
                const formatted = formatPayloadText(req.body_raw, pretty);
                const lineCount = formatted.text.split('\n').length;
                if (gutterEl) {
                    gutterEl.textContent = Array.from({ length: lineCount }, (_, i) => i + 1).join('\n');
                }
                if (codeEl) {
                    codeEl.className = `language-${formatted.lang}`;
                    codeEl.removeAttribute('data-highlighted');
                    codeEl.textContent = formatted.text;
                    if (window.hljs) {
                        try { window.hljs.highlightElement(codeEl); } catch (_) {}
                    }
                }
            }

            // Parsed form fields
            const formSec = document.getElementById('parsedFormSection');
            const formTable = document.getElementById('parsedFormTable');
            if (req.parsed_form && Object.keys(req.parsed_form).length > 0) {
                formSec?.classList.remove('hidden');
                if (formTable) formTable.innerHTML = renderKeyValueRows(req.parsed_form);
            } else {
                formSec?.classList.add('hidden');
            }

            // Headers
            const headersObj = req.headers || {};
            const headerCount = Object.keys(headersObj).length;
            const hCountEl = document.getElementById('detailHeadersCount');
            if (hCountEl) hCountEl.textContent = String(headerCount);
            const hTable = document.getElementById('headersTable');
            if (hTable) {
                hTable.innerHTML = headerCount > 0
                    ? renderKeyValueRows(headersObj)
                    : '<div class="py-6 text-center text-app-muted">No headers recorded.</div>';
            }

            // Query
            const queryObj = req.query || {};
            const queryCount = Object.keys(queryObj).length;
            const qCountEl = document.getElementById('detailQueryCount');
            if (qCountEl) qCountEl.textContent = String(queryCount);
            const qEmpty = document.getElementById('queryEmptyState');
            const qTable = document.getElementById('queryTable');
            if (queryCount > 0) {
                qEmpty?.classList.add('hidden');
                qTable?.classList.remove('hidden');
                if (qTable) qTable.innerHTML = renderKeyValueRows(queryObj);
            } else {
                qEmpty?.classList.remove('hidden');
                qTable?.classList.add('hidden');
            }

            // Raw HTTP Summary
            const rawEl = document.getElementById('rawHttpSummaryCode');
            if (rawEl) {
                const reqUri = req.full_uri || `/hook/${hookId}${req.subpath || ''}`;
                const headerLines = Object.entries(headersObj).map(([k, v]) => `${k}: ${v}`).join('\n');
                rawEl.textContent = `${req.method} ${reqUri} HTTP/1.1\n${headerLines}\n\n${req.body_raw || ''}`;
            }
        }

        document.getElementById('prettyFormatToggle')?.addEventListener('change', renderSelectedRequest);

        document.getElementById('copyBodyBtn')?.addEventListener('click', () => {
            const req = requests.find((r) => r.id === selectedReqId);
            if (!req) return;
            const pretty = Boolean(document.getElementById('prettyFormatToggle')?.checked);
            const formatted = formatPayloadText(req.body_raw || '', pretty);
            copyText(formatted.text, 'Payload copied');
        });

        document.getElementById('copyAsCurlBtn')?.addEventListener('click', () => {
            const req = requests.find((r) => r.id === selectedReqId);
            if (!req) return;
            const qs = req.query && Object.keys(req.query).length > 0
                ? '?' + new URLSearchParams(req.query).toString()
                : '';
            const target = `${CFG.baseUrl}/hook/${hookId}${req.subpath || ''}${qs}`;
            const parts = [`curl -X ${req.method} "${target}"`];
            Object.entries(req.headers || {}).forEach(([k, v]) => {
                const lower = k.toLowerCase();
                if (['host', 'content-length', 'connection'].includes(lower)) return;
                parts.push(`  -H "${k.replace(/"/g, '\\"')}: ${String(v).replace(/"/g, '\\"')}"`);
            });
            if (req.body_raw) {
                parts.push(`  --data-raw '${req.body_raw.replace(/'/g, "'\\''")}'`);
            }
            copyText(parts.join(' \\\n'), 'cURL replay copied');
        });

        // Delete single request
        document.getElementById('deleteSingleReqBtn')?.addEventListener('click', async () => {
            if (!selectedReqId) return;
            const targetId = selectedReqId;
            try {
                const res = await fetch(`${CFG.basePath}/api/hooks/${hookId}/requests/${targetId}`, { method: 'DELETE' });
                if (res.ok) {
                    requests = requests.filter((r) => r.id !== targetId);
                    selectedReqId = requests[0]?.id || null;
                    renderRequestStream();
                    renderSelectedRequest();
                    showToast('Request deleted');
                }
            } catch (_) {
                showToast('Delete failed', '', 'error');
            }
        });

        // Send Test Webhook
        async function triggerTestWebhook() {
            const btn = document.getElementById('sendTestWebhookBtn');
            if (btn) btn.disabled = true;
            try {
                const sample = {
                    event: 'qblhook.test_event',
                    delivery_id: (crypto.randomUUID ? crypto.randomUUID() : String(Date.now())),
                    sent_at: new Date().toISOString(),
                    data: {
                        environment: 'sandbox',
                        status: 'succeeded',
                        amount: 150000,
                        currency: 'IDR',
                    },
                };
                const res = await fetch(`${hookUrl}/test?source=inspector`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-QBLHook-Sample': 'true',
                    },
                    body: JSON.stringify(sample),
                });
                if (res.status === 429) {
                    showToast('Daily limit reached', 'Endpoint returned 429 Too Many Requests', 'error');
                } else {
                    showToast('Test webhook delivered', `Receiver responded HTTP ${res.status}`);
                }
                await pollRequests(false);
            } catch (err) {
                showToast('Test webhook failed', err.message || '', 'error');
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        document.getElementById('sendTestWebhookBtn')?.addEventListener('click', triggerTestWebhook);
        document.getElementById('emptySendTestLink')?.addEventListener('click', triggerTestWebhook);

        // Clear all captured requests
        async function clearAllRequests() {
            if (requests.length === 0) return;
            if (!window.confirm('Clear all captured webhook requests? (Note: today\'s daily quota count stays unchanged.)')) {
                return;
            }
            try {
                const res = await fetch(`${CFG.basePath}/api/hooks/${hookId}/clear`, { method: 'POST' });
                const data = await res.json();
                if (res.ok) {
                    requests = [];
                    selectedReqId = null;
                    if (data.hook) hookMeta = data.hook;
                    renderHookMeta();
                    renderRequestStream();
                    showToast('Captured requests cleared');
                }
            } catch (_) {
                showToast('Clear failed', '', 'error');
            }
        }

        document.getElementById('sidebarClearBtn')?.addEventListener('click', clearAllRequests);
        document.getElementById('dangerClearBtn')?.addEventListener('click', clearAllRequests);

        // Save Settings
        document.getElementById('settingsForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const saveBtn = document.getElementById('saveSettingsBtn');
            if (saveBtn) saveBtn.disabled = true;

            try {
                const payload = {
                    label: document.getElementById('settingsLabel')?.value || '',
                    max_daily: Math.max(1, Math.min(100, parseInt(document.getElementById('settingsMaxDaily')?.value || '100', 10) || 100)),
                    status_code: parseInt(document.getElementById('settingsStatusCode')?.value || '200', 10) || 200,
                    content_type: document.getElementById('settingsContentType')?.value || 'application/json',
                    body: document.getElementById('settingsBody')?.value ?? '',
                };
                const res = await fetch(`${CFG.basePath}/api/hooks/${hookId}/settings`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Save failed');

                hookMeta = data.hook;
                document.getElementById('settingsMaxDaily').value = String(hookMeta.max_daily);
                saveRecentHook({
                    id: hookMeta.id,
                    label: hookMeta.label || 'Webhook Endpoint',
                    max_daily: hookMeta.max_daily,
                    created_at: hookMeta.created_at,
                });
                renderHookMeta();
                showToast('Configuration saved', `Max ${hookMeta.max_daily}/day · HTTP ${hookMeta.response?.status_code}`);
            } catch (err) {
                showToast('Could not save settings', err.message || '', 'error');
            } finally {
                if (saveBtn) saveBtn.disabled = false;
            }
        });

        // Delete Endpoint Permanently
        document.getElementById('dangerDeleteHookBtn')?.addEventListener('click', async () => {
            if (!window.confirm('Permanently delete this webhook endpoint and all captured requests?')) {
                return;
            }
            try {
                const res = await fetch(`${CFG.basePath}/api/hooks/${hookId}`, { method: 'DELETE' });
                if (res.ok) {
                    removeRecentHook(hookId);
                    window.location.href = `${CFG.basePath || '/'}`;
                }
            } catch (_) {
                showToast('Failed to delete endpoint', '', 'error');
            }
        });

        // Live Polling
        async function pollRequests(incremental = true) {
            try {
                const qs = incremental && latestCursorMs !== null ? `?after=${encodeURIComponent(latestCursorMs)}` : '';
                const res = await fetch(`${CFG.basePath}/api/hooks/${hookId}${qs}`, { cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();

                if (data.hook) {
                    hookMeta = data.hook;
                    renderHookMeta();
                }

                const incoming = Array.isArray(data.requests) ? data.requests : [];
                if (!incremental || latestCursorMs === null) {
                    requests = incoming;
                    if (!selectedReqId && requests.length > 0) {
                        selectedReqId = requests[0].id;
                    }
                    if (requests.length > 0) {
                        latestCursorMs = Math.max(...requests.map((r) => Number(r.timestamp_ms) || 0));
                    } else {
                        latestCursorMs = 0;
                    }
                    renderRequestStream();
                    renderSelectedRequest();
                } else if (incoming.length > 0) {
                    const existingIds = new Set(requests.map((r) => r.id));
                    const fresh = incoming.filter((r) => !existingIds.has(r.id));
                    if (fresh.length > 0) {
                        const wasEmpty = requests.length === 0;
                        requests = [...fresh, ...requests].slice(0, 200);
                        latestCursorMs = Math.max(latestCursorMs, ...fresh.map((r) => Number(r.timestamp_ms) || 0));
                        if (wasEmpty || !selectedReqId) {
                            selectedReqId = requests[0].id;
                        }
                        renderRequestStream();
                        renderSelectedRequest();
                    }
                }
            } catch (_) {}
        }

        function updateLiveUI() {
            const dot = document.getElementById('liveDot');
            const text = document.getElementById('liveStatusText');
            const icon = document.getElementById('toggleLiveIcon');
            const label = document.getElementById('toggleLiveLabel');

            if (isLivePolling) {
                dot?.classList.remove('bg-slate-400');
                dot?.classList.add('bg-emerald-500', 'animate-pulse');
                if (text) text.textContent = 'Listening live';
                if (icon) icon.className = 'fa-solid fa-pause text-[10px]';
                if (label) label.textContent = 'Pause';
            } else {
                dot?.classList.remove('bg-emerald-500', 'animate-pulse');
                dot?.classList.add('bg-slate-400');
                if (text) text.textContent = 'Paused';
                if (icon) icon.className = 'fa-solid fa-play text-[10px]';
                if (label) label.textContent = 'Resume';
            }
        }

        document.getElementById('toggleLiveBtn')?.addEventListener('click', () => {
            isLivePolling = !isLivePolling;
            updateLiveUI();
            if (isLivePolling) pollRequests(true);
        });

        renderHookMeta();
        pollRequests(false);

        pollTimer = setInterval(() => {
            if (isLivePolling && document.visibilityState !== 'hidden') {
                pollRequests(true);
            }
        }, 2000);

        document.addEventListener('visibilitychange', () => {
            if (isLivePolling && document.visibilityState === 'visible') {
                pollRequests(true);
            }
        });
    }

    if (CFG.page === 'inspect') {
        initInspectPage();
    } else {
        initLandingPage();
    }
})();
