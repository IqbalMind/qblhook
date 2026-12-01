<?php
declare(strict_types=1);

$basePath = qbl_base_path();
$baseUrl = qbl_base_url();
$pageType = 'inspect';
$hookExists = is_array($initialHook ?? null);
$displayLabel = $hookExists && ($initialHook['label'] ?? '') !== ''
    ? (string) $initialHook['label']
    : 'Webhook Endpoint';
$pageTitle = $hookExists
    ? ($displayLabel . ' — QBLHook Inspector')
    : 'Endpoint Not Found — QBLHook';
$hookUrl = $hookExists ? ($baseUrl . '/hook/' . $initialHook['id']) : '';
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="corddrop-canvas h-screen w-screen overflow-hidden font-sans text-app-text selection:bg-primary/25">

<?php if (!$hookExists): ?>
    <!-- 404 Missing Endpoint State -->
    <div class="flex h-full w-full flex-col items-center justify-center p-6">
        <div class="glass-card max-w-md w-full p-7 text-center animate-tahoe-enter">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-red-500/15 text-red-500">
                <i class="fa-solid fa-link-slash text-lg"></i>
            </div>
            <h1 class="mt-4 text-lg font-bold text-app-text">Endpoint Not Found</h1>
            <p class="mt-1.5 text-xs leading-relaxed text-app-muted">
                This UUIDv4 webhook endpoint doesn't exist or was permanently deleted.
            </p>
            <div class="mt-6 flex items-center justify-center gap-3">
                <a href="<?= htmlspecialchars($basePath ?: '/', ENT_QUOTES, 'UTF-8') ?>" class="glow-btn rounded-xl px-4 py-2.5 text-xs font-semibold">
                    <i class="fa-solid fa-plus mr-1.5"></i> Create New Webhook URL
                </a>
            </div>
        </div>
    </div>
<?php else: ?>

    <!-- CordDrop macOS Tahoe App Workspace -->
    <div class="relative flex h-full w-full overflow-hidden">

        <!-- Mobile Drawer Backdrop -->
        <div id="mobileSidebarBackdrop" class="fixed inset-0 z-30 hidden bg-black/50 backdrop-blur-xs md:hidden"></div>

        <!-- Left Frosted Sidebar (CordDrop Reference Layout) -->
        <aside id="appSidebar" class="glass-sidebar fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col px-3.5 py-4 transition-transform duration-200 md:static md:translate-x-0 shrink-0">

            <!-- Brand Header -->
            <div class="mb-4 flex items-center justify-between px-1.5">
                <a href="<?= htmlspecialchars($basePath ?: '/', ENT_QUOTES, 'UTF-8') ?>" class="flex items-center gap-2.5 group min-w-0">
                    <img
                        src="https://code.iqbalmind.id/uploads/favicon-qbl/favicon-96x96.png"
                        alt="QBLHook"
                        class="h-9 w-9 shrink-0 rounded-xl object-contain shadow-sm ring-1 ring-black/5 dark:ring-white/15"
                    >
                    <div class="min-w-0">
                        <div class="truncate text-sm font-bold tracking-tight text-app-text">QBLHook</div>
                        <div class="truncate text-[11px] text-app-muted">One clean webhook</div>
                    </div>
                </a>
                <a
                    href="<?= htmlspecialchars($basePath ?: '/', ENT_QUOTES, 'UTF-8') ?>"
                    class="pill-btn flex h-8 w-8 items-center justify-center text-xs"
                    title="Create New Webhook URL"
                >
                    <i class="fa-solid fa-plus"></i>
                </a>
            </div>

            <!-- Primary CordDrop Navigation Pills -->
            <nav class="space-y-1" aria-label="Workspace Navigation">
                <button type="button" data-nav-tab="requests" class="nav-pill-btn glow-btn flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-semibold">
                    <i class="fa-solid fa-inbox w-4 text-center"></i>
                    <span class="flex-1">Requests</span>
                    <span id="sidebarReqCountBadge" class="rounded-full bg-white/20 px-2 py-0.5 font-mono text-[10px] font-bold tabular-nums text-white">0</span>
                </button>
                <button type="button" data-nav-tab="connection" class="nav-pill-btn flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium text-app-text/85 transition-all hover:bg-slate-200/60 dark:hover:bg-white/10">
                    <i class="fa-solid fa-plug w-4 text-center"></i>
                    <span class="flex-1">Connection &amp; cURL</span>
                </button>
                <button type="button" data-nav-tab="settings" class="nav-pill-btn flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium text-app-text/85 transition-all hover:bg-slate-200/60 dark:hover:bg-white/10">
                    <i class="fa-solid fa-sliders w-4 text-center"></i>
                    <span class="flex-1">Response &amp; Quota</span>
                </button>
                <button type="button" data-nav-tab="about" class="nav-pill-btn flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium text-app-text/85 transition-all hover:bg-slate-200/60 dark:hover:bg-white/10">
                    <i class="fa-solid fa-circle-info w-4 text-center"></i>
                    <span class="flex-1">About QBLHook</span>
                </button>
            </nav>

            <!-- Live Captured Requests Stream in Sidebar -->
            <div class="mt-4 flex min-h-0 flex-1 flex-col border-t border-slate-200/75 pt-3.5 dark:border-white/10">
                <div class="flex items-center justify-between px-1 mb-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-app-muted">Captured Stream</span>
                    <button type="button" id="sidebarClearBtn" class="text-[10px] font-medium text-app-muted hover:text-red-500 transition-colors" title="Clear stored requests">
                        Clear
                    </button>
                </div>

                <!-- Search / Filter -->
                <div class="relative mb-2.5">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-app-muted"></i>
                    <input
                        type="text"
                        id="requestFilterInput"
                        placeholder="Filter method, path, IP..."
                        class="cord-input w-full py-1.5 pl-7 pr-2.5 text-xs"
                    >
                </div>

                <!-- Scrollable Request Items -->
                <div id="requestStreamList" class="flex-1 space-y-1 overflow-y-auto pr-0.5">
                    <!-- Populated dynamically by app.js -->
                </div>
            </div>

            <!-- Bottom CordDrop Status & Daily Quota Card -->
            <div class="glass-subtle mt-3 p-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span id="liveDot" class="h-2 w-2 shrink-0 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span id="liveStatusText" class="truncate text-[11px] font-semibold text-app-text">Listening live</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" data-theme-btn="light" class="theme-switch-btn rounded p-1 text-[11px] text-app-muted hover:text-app-text" title="Light Mode">
                            <i class="fa-solid fa-sun"></i>
                        </button>
                        <button type="button" data-theme-btn="dark" class="theme-switch-btn rounded p-1 text-[11px] text-app-muted hover:text-app-text" title="Dark Mode">
                            <i class="fa-solid fa-moon"></i>
                        </button>
                        <button type="button" data-theme-btn="system" class="theme-switch-btn rounded p-1 text-[11px] text-app-muted hover:text-app-text" title="System Mode">
                            <i class="fa-solid fa-desktop"></i>
                        </button>
                    </div>
                </div>

                <!-- Daily Quota Meter -->
                <div class="mt-2.5">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-app-muted">Daily Quota</span>
                        <span id="quotaSummaryLabel" class="font-mono font-semibold text-app-text">
                            <?= (int) ($initialHook['used_today'] ?? 0) ?> / <?= (int) ($initialHook['max_daily'] ?? 100) ?>
                        </span>
                    </div>
                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-300/70 dark:bg-white/10">
                        <div id="quotaProgressBar" class="h-full rounded-full bg-gradient-to-r from-blue-500 to-sky-400 transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Workspace Canvas -->
        <main class="flex min-w-0 flex-1 flex-col overflow-hidden">

            <!-- Top Workspace Bar: Endpoint Title + Copyable Receiver Link + Test / Refresh -->
            <header class="border-b border-slate-200/75 bg-white/55 px-4 py-3.5 backdrop-blur-xl dark:border-white/10 dark:bg-slate-950/30 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button" id="mobileMenuBtn" class="pill-btn flex h-9 w-9 items-center justify-center md:hidden" aria-label="Open Sidebar">
                            <i class="fa-solid fa-bars text-xs"></i>
                        </button>
                        <div class="glow-btn hidden sm:flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl">
                            <i class="fa-solid fa-satellite-dish text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h1 id="headerHookLabel" class="truncate text-base font-bold tracking-tight text-app-text">
                                    <?= htmlspecialchars($displayLabel, ENT_QUOTES, 'UTF-8') ?>
                                </h1>
                                <span class="hidden lg:inline-block rounded-md bg-slate-200/80 dark:bg-white/10 px-2 py-0.5 font-mono text-[10px] text-app-muted">
                                    <?= htmlspecialchars($initialHook['id'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <p class="truncate text-xs text-app-muted">Copy receiver URL below to capture any HTTP webhook.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" id="sendTestWebhookBtn" class="pill-btn flex items-center gap-1.5 px-3 py-2 text-xs font-semibold" title="Send a sample JSON POST webhook to this URL">
                            <i class="fa-solid fa-paper-plane text-primary dark:text-blue-400"></i>
                            <span>Send Test</span>
                        </button>
                        <button type="button" id="toggleLiveBtn" class="pill-btn flex items-center gap-1.5 px-3 py-2 text-xs font-semibold" title="Pause or resume auto-polling">
                            <i id="toggleLiveIcon" class="fa-solid fa-pause text-[10px]"></i>
                            <span id="toggleLiveLabel">Pause</span>
                        </button>
                    </div>
                </div>

                <!-- Receiver URL Copy Bar -->
                <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="cord-input flex flex-1 items-center gap-2 px-3 py-2 min-w-0">
                        <span class="rounded bg-primary/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-primary dark:text-blue-400 shrink-0">ANY</span>
                        <input
                            id="receiverUrlInput"
                            type="text"
                            readonly
                            value="<?= htmlspecialchars($hookUrl, ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full bg-transparent font-mono text-xs text-app-text focus:outline-none min-w-0"
                        >
                    </div>
                    <button type="button" id="copyReceiverUrlBtn" class="glow-btn flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold shrink-0">
                        <i class="fa-regular fa-copy"></i>
                        <span>Copy Receiver URL</span>
                    </button>
                </div>
            </header>

            <!-- Quota Reached Alert Banner -->
            <div id="quotaExhaustedBanner" class="hidden border-b border-amber-500/30 bg-amber-500/15 px-6 py-2.5 text-xs text-amber-700 dark:text-amber-300 flex items-center justify-between gap-3">
                <span>
                    <i class="fa-solid fa-circle-exclamation mr-1.5"></i>
                    <strong>Daily request limit reached.</strong> Incoming webhooks now receive <code class="font-mono">429 Too Many Requests</code> until UTC midnight (or raise your cap up to 100/day in Response &amp; Quota).
                </span>
                <button type="button" data-nav-tab="settings" class="nav-pill-btn underline font-semibold shrink-0">Adjust Limit</button>
            </div>

            <!-- View 1: Requests Inspector Tab -->
            <section id="tabPanel-requests" class="flex-1 overflow-y-auto p-4 sm:p-6">

                <!-- Empty State (Modeled Directly After CordDrop "Waiting for USB-C" Card) -->
                <div id="emptyStateCard" class="mx-auto max-w-2xl mt-4 glass-card p-6 sm:p-7 animate-tahoe-enter">
                    <div class="flex items-start gap-3.5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/15 text-primary dark:text-blue-400">
                            <i class="fa-solid fa-satellite-dish"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-app-text">Waiting for first webhook</h2>
                                <span class="rounded-md bg-slate-200/80 dark:bg-white/10 px-2 py-0.5 font-mono text-[10px] font-semibold text-app-muted">
                                    MAX <span id="emptyMaxDaily"><?= (int) ($initialHook['max_daily'] ?? 100) ?></span>/DAY
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-app-muted">
                                Copy your unique receiver URL above and send any HTTP request (POST, GET, PUT, PATCH, DELETE). It will appear here automatically.
                            </p>
                        </div>
                    </div>

                    <div class="my-5 border-t border-slate-200/75 dark:border-white/10"></div>

                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-app-muted">QUICKSTART CHECKLIST</span>
                        <button type="button" id="emptySendTestLink" class="text-xs font-semibold text-primary dark:text-blue-400 hover:underline">
                            Trigger sample webhook now →
                        </button>
                    </div>

                    <ol class="mt-3.5 space-y-2.5 text-xs sm:text-sm">
                        <li class="flex items-start gap-3">
                            <span class="font-mono text-xs font-bold text-primary dark:text-blue-400 mt-0.5">1</span>
                            <span class="text-app-text/90">Click <strong>Copy Receiver URL</strong> in the top bar to copy your clean endpoint link.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="font-mono text-xs font-bold text-primary dark:text-blue-400 mt-0.5">2</span>
                            <span class="text-app-text/90">Paste it into your webhook provider's callback settings — or run the cURL command below.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="font-mono text-xs font-bold text-primary dark:text-blue-400 mt-0.5">3</span>
                            <span class="text-app-text/90">Inspect full headers, query parameters, and syntax-highlighted payloads live.</span>
                        </li>
                    </ol>

                    <div class="mt-5">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="font-mono text-[11px] text-app-muted">Terminal cURL test</span>
                            <button type="button" id="copyQuickCurlBtn" class="text-[11px] font-semibold text-primary dark:text-blue-400 hover:underline">
                                <i class="fa-regular fa-copy mr-1"></i>Copy cURL
                            </button>
                        </div>
                        <div class="code-viewer-box">
                            <pre class="code-body-pre text-xs text-slate-200"><code id="quickCurlCode">curl -X POST "<?= htmlspecialchars($hookUrl, ENT_QUOTES, 'UTF-8') ?>" \
  -H "Content-Type: application/json" \
  -d '{"event":"order.paid","amount":125000,"currency":"IDR"}'</code></pre>
                        </div>
                    </div>
                </div>

                <!-- Selected Request Detail Inspector -->
                <div id="requestDetailCard" class="hidden space-y-4 animate-tahoe-enter">
                    <!-- Metadata Summary Card -->
                    <div class="glass-card p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span id="detailMethodBadge" class="method-badge method-POST">POST</span>
                                <code id="detailFullUri" class="truncate font-mono text-xs sm:text-sm font-semibold text-app-text"></code>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" id="copyAsCurlBtn" class="pill-btn px-3 py-1.5 text-xs font-semibold" title="Copy this request as a cURL command">
                                    <i class="fa-solid fa-terminal mr-1 text-primary dark:text-blue-400"></i> Copy as cURL
                                </button>
                                <button type="button" id="deleteSingleReqBtn" class="pill-btn px-2.5 py-1.5 text-xs text-red-500 hover:border-red-500/50" title="Delete this request">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mt-3.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4 text-xs">
                            <div class="glass-subtle px-3 py-2">
                                <div class="text-[10px] uppercase tracking-wider text-app-muted">Received (UTC)</div>
                                <div id="detailReceivedAt" class="mt-0.5 font-mono font-medium text-app-text truncate">—</div>
                            </div>
                            <div class="glass-subtle px-3 py-2">
                                <div class="text-[10px] uppercase tracking-wider text-app-muted">Sender IP</div>
                                <div id="detailClientIp" class="mt-0.5 font-mono font-medium text-app-text truncate">—</div>
                            </div>
                            <div class="glass-subtle px-3 py-2">
                                <div class="text-[10px] uppercase tracking-wider text-app-muted">Size</div>
                                <div id="detailSizeBytes" class="mt-0.5 font-mono font-medium text-app-text truncate">—</div>
                            </div>
                            <div class="glass-subtle px-3 py-2">
                                <div class="text-[10px] uppercase tracking-wider text-app-muted">Request UUIDv4</div>
                                <div id="detailReqUuid" class="mt-0.5 font-mono text-[11px] font-medium text-app-text truncate" title="">—</div>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Sub-Tabs: Payload, Headers, Query, Raw -->
                    <div class="glass-card overflow-hidden">
                        <div class="flex items-center justify-between border-b border-slate-200/75 px-4 dark:border-white/10 overflow-x-auto">
                            <div class="flex items-center gap-1">
                                <button type="button" data-detail-tab="body" class="detail-tab-btn border-b-2 border-primary px-3.5 py-3 text-xs font-semibold text-primary dark:text-blue-400 whitespace-nowrap">
                                    Payload / Body
                                </button>
                                <button type="button" data-detail-tab="headers" class="detail-tab-btn border-b-2 border-transparent px-3.5 py-3 text-xs font-medium text-app-muted hover:text-app-text whitespace-nowrap">
                                    Headers <span id="detailHeadersCount" class="ml-1 rounded bg-slate-200/70 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[10px]">0</span>
                                </button>
                                <button type="button" data-detail-tab="query" class="detail-tab-btn border-b-2 border-transparent px-3.5 py-3 text-xs font-medium text-app-muted hover:text-app-text whitespace-nowrap">
                                    Query Params <span id="detailQueryCount" class="ml-1 rounded bg-slate-200/70 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[10px]">0</span>
                                </button>
                                <button type="button" data-detail-tab="raw" class="detail-tab-btn border-b-2 border-transparent px-3.5 py-3 text-xs font-medium text-app-muted hover:text-app-text whitespace-nowrap">
                                    Raw Summary
                                </button>
                            </div>
                            <div class="flex items-center gap-2 py-2">
                                <label class="flex items-center gap-1.5 text-[11px] text-app-muted cursor-pointer select-none">
                                    <input type="checkbox" id="prettyFormatToggle" checked class="accent-blue-600 rounded">
                                    Pretty JSON
                                </label>
                                <button type="button" id="copyBodyBtn" class="pill-btn px-2.5 py-1 text-[11px] font-semibold">
                                    <i class="fa-regular fa-copy mr-1"></i>Copy Body
                                </button>
                            </div>
                        </div>

                        <div class="p-4 sm:p-5">
                            <!-- Body Panel -->
                            <div id="detailSubPanel-body">
                                <div id="truncatedNotice" class="hidden mb-3 rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-xs text-amber-600 dark:text-amber-300">
                                    Payload exceeded 256 KB and was safely truncated for storage.
                                </div>
                                <div id="emptyBodyPlaceholder" class="hidden glass-subtle py-8 text-center text-xs text-app-muted">
                                    No request body sent with this HTTP call.
                                </div>
                                <div id="bodyCodeWrapper" class="code-viewer-box max-h-[52vh]">
                                    <div id="bodyLineGutter" class="code-line-gutter">1</div>
                                    <pre class="code-body-pre"><code id="bodyCodeElement" class="language-json"></code></pre>
                                </div>

                                <!-- Parsed Form Fields (if application/x-www-form-urlencoded or multipart) -->
                                <div id="parsedFormSection" class="hidden mt-4">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-app-muted mb-2">Parsed Form Fields</h4>
                                    <div id="parsedFormTable" class="glass-subtle overflow-hidden divide-y divide-slate-200/70 dark:divide-white/10 text-xs"></div>
                                </div>
                            </div>

                            <!-- Headers Panel -->
                            <div id="detailSubPanel-headers" class="hidden">
                                <div id="headersTable" class="glass-subtle overflow-hidden divide-y divide-slate-200/70 dark:divide-white/10 text-xs"></div>
                            </div>

                            <!-- Query Panel -->
                            <div id="detailSubPanel-query" class="hidden">
                                <div id="queryEmptyState" class="glass-subtle py-8 text-center text-xs text-app-muted">
                                    No URL query parameters on this request.
                                </div>
                                <div id="queryTable" class="hidden glass-subtle overflow-hidden divide-y divide-slate-200/70 dark:divide-white/10 text-xs"></div>
                            </div>

                            <!-- Raw HTTP Summary Panel -->
                            <div id="detailSubPanel-raw" class="hidden">
                                <div class="code-viewer-box max-h-[52vh]">
                                    <pre class="code-body-pre text-xs text-slate-200"><code id="rawHttpSummaryCode"></code></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- View 2: Connection & cURL Snippets Tab -->
            <section id="tabPanel-connection" class="hidden flex-1 overflow-y-auto p-4 sm:p-6">
                <div class="mx-auto max-w-3xl space-y-5 animate-tahoe-enter">
                    <div class="glass-card p-6">
                        <h2 class="text-base font-bold text-app-text">Receiver Endpoint &amp; Subpaths</h2>
                        <p class="mt-1 text-xs text-app-muted">
                            Your UUIDv4 endpoint accepts any HTTP method (GET, POST, PUT, PATCH, DELETE) and optional subpaths (e.g. <code class="font-mono text-primary dark:text-blue-400">/hook/<?= htmlspecialchars($initialHook['id'], ENT_QUOTES, 'UTF-8') ?>/stripe/webhook</code>).
                        </p>

                        <div class="mt-5 space-y-4">
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-xs font-semibold text-app-text">cURL</span>
                                    <button type="button" data-copy-target="snippetCurl" class="copy-snippet-btn text-xs font-semibold text-primary dark:text-blue-400 hover:underline">Copy</button>
                                </div>
                                <div class="code-viewer-box">
                                    <pre class="code-body-pre text-xs text-slate-200"><code id="snippetCurl">curl -X POST "<?= htmlspecialchars($hookUrl, ENT_QUOTES, 'UTF-8') ?>" \
  -H "Content-Type: application/json" \
  -d '{"event":"user.created","user_id":"u_9812"}'</code></pre>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-xs font-semibold text-app-text">JavaScript (fetch)</span>
                                    <button type="button" data-copy-target="snippetJs" class="copy-snippet-btn text-xs font-semibold text-primary dark:text-blue-400 hover:underline">Copy</button>
                                </div>
                                <div class="code-viewer-box">
                                    <pre class="code-body-pre text-xs text-slate-200"><code id="snippetJs">await fetch("<?= htmlspecialchars($hookUrl, ENT_QUOTES, 'UTF-8') ?>", {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify({ event: "ping", timestamp: Date.now() })
});</code></pre>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-xs font-semibold text-app-text">Native PHP (cURL)</span>
                                    <button type="button" data-copy-target="snippetPhp" class="copy-snippet-btn text-xs font-semibold text-primary dark:text-blue-400 hover:underline">Copy</button>
                                </div>
                                <div class="code-viewer-box">
                                    <pre class="code-body-pre text-xs text-slate-200"><code id="snippetPhp">$ch = curl_init("<?= htmlspecialchars($hookUrl, ENT_QUOTES, 'UTF-8') ?>");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_POSTFIELDS => json_encode(["status" => "settled"]),
    CURLOPT_RETURNTRANSFER => true,
]);
$response = curl_exec($ch);</code></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- View 3: Response & Daily Quota Settings Tab -->
            <section id="tabPanel-settings" class="hidden flex-1 overflow-y-auto p-4 sm:p-6">
                <div class="mx-auto max-w-2xl space-y-5 animate-tahoe-enter">
                    <form id="settingsForm" class="glass-card p-6 space-y-5">
                        <div>
                            <h2 class="text-base font-bold text-app-text">Response &amp; Daily Quota Settings</h2>
                            <p class="mt-0.5 text-xs text-app-muted">Customize your daily request limit (max 100/day) and the HTTP response returned to webhook senders.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="settingsLabel" class="block text-xs font-semibold text-app-muted">Endpoint Label</label>
                                <input
                                    type="text"
                                    id="settingsLabel"
                                    maxlength="80"
                                    value="<?= htmlspecialchars((string) ($initialHook['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    placeholder="Webhook Endpoint"
                                    class="cord-input mt-1.5 w-full px-3 py-2 text-sm"
                                >
                            </div>
                            <div>
                                <label for="settingsMaxDaily" class="block text-xs font-semibold text-app-muted">Max Daily Requests (1 – 100)</label>
                                <input
                                    type="number"
                                    id="settingsMaxDaily"
                                    min="1"
                                    max="100"
                                    value="<?= (int) ($initialHook['max_daily'] ?? 100) ?>"
                                    class="cord-input mt-1.5 w-full px-3 py-2 font-mono text-sm font-semibold"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="settingsStatusCode" class="block text-xs font-semibold text-app-muted">Response HTTP Status Code</label>
                                <input
                                    type="number"
                                    id="settingsStatusCode"
                                    min="100"
                                    max="599"
                                    value="<?= (int) ($initialHook['response']['status_code'] ?? 200) ?>"
                                    class="cord-input mt-1.5 w-full px-3 py-2 font-mono text-sm"
                                >
                            </div>
                            <div>
                                <label for="settingsContentType" class="block text-xs font-semibold text-app-muted">Response Content-Type</label>
                                <input
                                    type="text"
                                    id="settingsContentType"
                                    maxlength="120"
                                    value="<?= htmlspecialchars((string) ($initialHook['response']['content_type'] ?? 'application/json'), ENT_QUOTES, 'UTF-8') ?>"
                                    class="cord-input mt-1.5 w-full px-3 py-2 font-mono text-sm"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="settingsBody" class="block text-xs font-semibold text-app-muted">Custom Response Body</label>
                            <textarea
                                id="settingsBody"
                                rows="4"
                                class="cord-input mt-1.5 w-full px-3.5 py-2.5 font-mono text-xs"
                            ><?= htmlspecialchars((string) ($initialHook['response']['body'] ?? '{"ok":true,"received_by":"QBLHook"}'), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" id="saveSettingsBtn" class="glow-btn rounded-xl px-5 py-2.5 text-xs font-semibold">
                                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Configuration
                            </button>
                        </div>
                    </form>

                    <!-- Danger Zone -->
                    <div class="glass-card border-red-500/25 p-6">
                        <h3 class="text-sm font-bold text-red-600 dark:text-red-400">Danger Zone</h3>
                        <p class="mt-1 text-xs text-app-muted">
                            Clearing request history deletes stored webhook payloads (note: today's daily quota count stays intact until UTC midnight). Deleting the endpoint permanently destroys this UUIDv4 URL.
                        </p>
                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <button type="button" id="dangerClearBtn" class="pill-btn px-4 py-2 text-xs font-semibold text-amber-600 dark:text-amber-400">
                                <i class="fa-solid fa-broom mr-1.5"></i> Clear Captured Requests
                            </button>
                            <button type="button" id="dangerDeleteHookBtn" class="pill-btn border-red-500/35 px-4 py-2 text-xs font-semibold text-red-600 dark:text-red-400 hover:bg-red-500/10">
                                <i class="fa-regular fa-trash-can mr-1.5"></i> Delete Endpoint Permanently
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- View 4: About & Self-Hosting Tab (CordDrop Style) -->
            <section id="tabPanel-about" class="hidden flex-1 overflow-y-auto p-4 sm:p-6">
                <div class="mx-auto max-w-2xl space-y-5 animate-tahoe-enter">
                    <div class="glass-card p-6 sm:p-7">
                        <div class="flex items-center gap-3.5">
                            <img
                                src="https://code.iqbalmind.id/uploads/favicon-qbl/favicon-96x96.png"
                                alt="QBLHook"
                                class="h-12 w-12 rounded-2xl object-contain shadow-md ring-1 ring-black/5 dark:ring-white/15"
                            >
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-lg font-bold text-app-text">QBLHook</h2>
                                    <span class="rounded-md bg-primary/15 px-2 py-0.5 font-mono text-[10px] font-semibold text-primary dark:text-blue-400">MIT OPEN SOURCE</span>
                                </div>
                                <p class="text-xs text-app-muted mt-0.5">Self-Hosted Webhook Testing &amp; Live Inspection Platform</p>
                            </div>
                        </div>

                        <p class="mt-4 text-xs sm:text-sm leading-relaxed text-app-muted">
                            QBLHook is an open-source, zero-dependency native PHP webhook sandbox designed so engineering and QA teams can inspect live HTTP webhooks on their own whitelisted domains, staging servers, or local machines whenever public webhook bins are blocked by egress firewalls.
                        </p>

                        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                            <div class="glass-subtle p-3.5">
                                <div class="font-semibold text-app-text">Zero External Infrastructure</div>
                                <div class="mt-1 text-app-muted">Pure PHP 8+ with sharded file-based NoSQL storage and atomic <code class="font-mono">flock</code> daily quotas.</div>
                            </div>
                            <div class="glass-subtle p-3.5">
                                <div class="font-semibold text-app-text">Private by Default</div>
                                <div class="mt-1 text-app-muted">UUIDv4 capability endpoints with strict <code class="font-mono">403 Forbidden</code> protection on all <code class="font-mono">.json</code> storage files.</div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-semibold text-app-text">Self-Host in 30 Seconds</span>
                                <button type="button" data-copy-target="snippetSelfHost" class="copy-snippet-btn text-xs font-semibold text-primary dark:text-blue-400 hover:underline">Copy</button>
                            </div>
                            <div class="code-viewer-box">
                                <pre class="code-body-pre text-xs text-slate-200"><code id="snippetSelfHost">git clone https://github.com/iqbalmind/qblhook.git
cd qblhook
php -S 127.0.0.1:8090 router.php</code></pre>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200/75 pt-4 dark:border-white/10">
                            <span class="text-xs text-app-muted">Crafted by <strong class="text-app-text">@iqbalmind</strong></span>
                            <a
                                href="https://github.com/iqbalmind/qblhook"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="glow-btn inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold"
                            >
                                <i class="fa-brands fa-github"></i>
                                <span>Star &amp; Fork on GitHub</span>
                            </a>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>

<?php endif; ?>

    <div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    <script src="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/assets/app.js"></script>
</body>
</html>
