<?php
declare(strict_types=1);

$pageTitle = !empty($isNotFoundPage)
    ? '404 Not Found — QBLHook'
    : 'QBLHook — Instant Webhook Receiver & Inspector';
$pageType = 'landing';
$basePath = qbl_base_path();
$baseUrl = qbl_base_url();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="corddrop-canvas min-h-screen font-sans text-app-text selection:bg-primary/25">

    <!-- Top Frosted Header -->
    <header class="sticky top-0 z-30 border-b border-slate-200/75 bg-white/70 backdrop-blur-2xl dark:border-white/10 dark:bg-slate-950/45">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="<?= htmlspecialchars($basePath ?: '/', ENT_QUOTES, 'UTF-8') ?>" class="flex items-center gap-3 group">
                <img
                    src="https://code.iqbalmind.id/uploads/favicon-qbl/favicon-96x96.png"
                    alt="QBLHook"
                    class="h-9 w-9 rounded-xl object-contain shadow-md ring-1 ring-black/5 dark:ring-white/15 transition-transform group-hover:scale-105"
                >
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-bold tracking-tight text-app-text">QBLHook</span>
                        <span class="rounded-md bg-primary/15 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-primary dark:text-blue-400">OPEN SOURCE</span>
                    </div>
                    <p class="text-[11px] text-app-muted leading-none mt-0.5">Self-Hosted Webhook Testing Platform</p>
                </div>
            </a>

            <div class="flex items-center gap-2.5">
                <a
                    href="https://github.com/iqbalmind/qblhook"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="pill-btn hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold"
                    title="View QBLHook on GitHub"
                >
                    <i class="fa-brands fa-github text-sm"></i>
                    <span>GitHub</span>
                </a>

                <!-- Theme Segmented Control (Light / Dark / System) -->
                <div class="glass-subtle flex items-center gap-0.5 p-1" role="group" aria-label="Theme Mode">
                    <button type="button" data-theme-btn="light" class="theme-switch-btn rounded-lg px-2.5 py-1.5 text-xs font-medium text-app-muted transition-all hover:text-app-text" title="Light Mode">
                        <i class="fa-solid fa-sun mr-1"></i><span class="hidden sm:inline">Light</span>
                    </button>
                    <button type="button" data-theme-btn="dark" class="theme-switch-btn rounded-lg px-2.5 py-1.5 text-xs font-medium text-app-muted transition-all hover:text-app-text" title="Dark Mode">
                        <i class="fa-solid fa-moon mr-1"></i><span class="hidden sm:inline">Dark</span>
                    </button>
                    <button type="button" data-theme-btn="system" class="theme-switch-btn rounded-lg px-2.5 py-1.5 text-xs font-medium text-app-muted transition-all hover:text-app-text" title="System Preference">
                        <i class="fa-solid fa-desktop mr-1"></i><span class="hidden sm:inline">Auto</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">

        <?php if (!empty($isNotFoundPage)): ?>
            <div class="mb-8 glass-card border-amber-400/40 p-4 flex items-center justify-between gap-4 animate-tahoe-enter">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-500">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-app-text">Page or endpoint not found</p>
                        <p class="text-xs text-app-muted">That URL doesn't exist or was deleted. Create a fresh UUIDv4 webhook endpoint below.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- CordDrop-Inspired Asymmetric Split Hero -->
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start animate-tahoe-enter">

            <!-- Left Column: Product Pitch + 3-Step Flow -->
            <div class="lg:col-span-5 lg:pt-2">
                <div class="inline-flex items-center gap-2 rounded-full border border-primary/25 bg-primary/10 px-3 py-1 text-xs font-medium text-primary dark:text-blue-400">
                    <span class="h-2 w-2 rounded-full bg-primary animate-pulse"></span>
                    Open-Source Webhook Testing Platform · MIT
                </div>

                <h1 class="mt-4 text-3xl font-bold tracking-tight text-app-text sm:text-4xl leading-[1.15]">
                    Your webhooks.<br>
                    <span class="bg-gradient-to-r from-blue-500 to-sky-400 bg-clip-text text-transparent">On infrastructure you own.</span>
                </h1>

                <p class="mt-3.5 text-sm leading-relaxed text-app-muted">
                    Test, capture, and inspect live HTTP webhooks without third-party sandboxes getting blocked by corporate firewalls. Spin up a private UUIDv4 receiver here — or self-host QBLHook on your own domain in 30 seconds.
                </p>

                <!-- CordDrop Checklist Card Pattern -->
                <div class="glass-card mt-6 p-5">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-app-muted">
                        HOW QBLHOOK WORKS
                    </div>
                    <ol class="mt-3.5 space-y-3 text-xs sm:text-sm">
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 font-mono text-xs font-bold text-primary dark:text-blue-400">1</span>
                            <span class="text-app-text/90">Set your <strong>Max Daily Requests</strong> (up to <code class="font-mono text-xs text-primary dark:text-blue-400">100/day</code>) and generate a unique UUIDv4 URL.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 font-mono text-xs font-bold text-primary dark:text-blue-400">2</span>
                            <span class="text-app-text/90">Open the <strong>Live Inspector</strong> workspace to watch incoming HTTP calls as they arrive.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 font-mono text-xs font-bold text-primary dark:text-blue-400">3</span>
                            <span class="text-app-text/90">Copy <code class="font-mono text-xs text-primary dark:text-blue-400">/hook/{uuid4}</code> into Stripe, GitHub, Slack, or cURL to start receiving.</span>
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Right Column: Endpoint Creator Card -->
            <div class="lg:col-span-7">
                <div class="glass-card p-6 sm:p-8">
                    <div class="flex items-center gap-3.5 border-b border-slate-200/75 pb-5 dark:border-white/10">
                        <div class="glow-btn flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl">
                            <i class="fa-solid fa-satellite-dish text-base"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold tracking-tight text-app-text">Create Unique Webhook URL</h2>
                            <p class="text-xs text-app-muted">Generates a private UUIDv4 receiver &amp; inspector workspace.</p>
                        </div>
                    </div>

                    <form id="createHookForm" class="mt-6 space-y-5">
                        <!-- Optional Label -->
                        <div>
                            <label for="hookLabel" class="block text-xs font-semibold uppercase tracking-wider text-app-muted">
                                Endpoint Label <span class="font-normal lowercase text-app-muted/70">(optional)</span>
                            </label>
                            <input
                                type="text"
                                id="hookLabel"
                                name="label"
                                maxlength="80"
                                placeholder="e.g. Stripe Checkout Callback, GitHub Push..."
                                class="cord-input mt-2 w-full px-3.5 py-2.5 text-sm"
                            >
                        </div>

                        <!-- Max Daily Requests (1..100/day) -->
                        <div class="glass-subtle p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label for="maxDailyNumber" class="block text-xs font-semibold uppercase tracking-wider text-app-text">
                                        Max Daily Requests
                                    </label>
                                    <p class="text-[11px] text-app-muted mt-0.5">Automatic UTC daily quota protection (1 – 100 requests/day).</p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="number"
                                        id="maxDailyNumber"
                                        name="max_daily"
                                        min="1"
                                        max="100"
                                        value="100"
                                        required
                                        class="cord-input w-20 px-2.5 py-1.5 text-center font-mono text-sm font-bold"
                                    >
                                    <span class="text-xs font-medium text-app-muted">/ day</span>
                                </div>
                            </div>

                            <input
                                type="range"
                                id="maxDailyRange"
                                min="1"
                                max="100"
                                value="100"
                                class="cord-range mt-3.5 w-full"
                            >

                            <div class="mt-3 flex items-center justify-between gap-2">
                                <span class="text-[11px] text-app-muted">Quick presets:</span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" data-quota-preset="10" class="pill-btn px-2.5 py-1 font-mono text-[11px] font-medium">10/d</button>
                                    <button type="button" data-quota-preset="25" class="pill-btn px-2.5 py-1 font-mono text-[11px] font-medium">25/d</button>
                                    <button type="button" data-quota-preset="50" class="pill-btn px-2.5 py-1 font-mono text-[11px] font-medium">50/d</button>
                                    <button type="button" data-quota-preset="100" class="pill-btn px-2.5 py-1 font-mono text-[11px] font-semibold border-primary/50 text-primary dark:text-blue-400">Max 100/d</button>
                                </div>
                            </div>
                        </div>

                        <!-- Collapsible Default Response Options -->
                        <details class="group glass-subtle px-4 py-3">
                            <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-semibold text-app-muted hover:text-app-text">
                                <span class="flex items-center gap-2">
                                    <i class="fa-solid fa-sliders text-primary dark:text-blue-400"></i>
                                    Custom Default HTTP Response (200 JSON)
                                </span>
                                <i class="fa-solid fa-chevron-down text-[10px] transition-transform group-open:rotate-180"></i>
                            </summary>
                            <div class="mt-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2 border-t border-slate-200/70 pt-3.5 dark:border-white/10">
                                <div>
                                    <label for="defaultStatus" class="block text-[11px] font-medium text-app-muted">HTTP Status Code</label>
                                    <select id="defaultStatus" class="cord-input mt-1 w-full px-3 py-2 text-xs font-mono">
                                        <option value="200" selected>200 OK</option>
                                        <option value="201">201 Created</option>
                                        <option value="202">202 Accepted</option>
                                        <option value="204">204 No Content</option>
                                        <option value="400">400 Bad Request</option>
                                        <option value="500">500 Server Error</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="defaultContentType" class="block text-[11px] font-medium text-app-muted">Content-Type</label>
                                    <select id="defaultContentType" class="cord-input mt-1 w-full px-3 py-2 text-xs font-mono">
                                        <option value="application/json" selected>application/json</option>
                                        <option value="text/plain">text/plain</option>
                                        <option value="text/html">text/html</option>
                                    </select>
                                </div>
                            </div>
                        </details>

                        <div id="createErrorBox" class="hidden rounded-xl border border-red-500/30 bg-red-500/10 px-3.5 py-2.5 text-xs text-red-500"></div>

                        <!-- Primary Action -->
                        <button
                            type="submit"
                            id="createHookBtn"
                            class="glow-btn flex w-full items-center justify-center gap-2.5 rounded-xl px-5 py-3 text-sm font-semibold"
                        >
                            <i class="fa-solid fa-bolt"></i>
                            <span>Generate Unique URL &amp; Open Inspector</span>
                            <i class="fa-solid fa-arrow-right text-xs opacity-85"></i>
                        </button>
                    </form>

                    <!-- Instant Created Confirmation Banner (if user stays or opens in new tab) -->
                    <div id="createdResultCard" class="hidden mt-5 rounded-xl border border-emerald-500/35 bg-emerald-500/10 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                <i class="fa-solid fa-circle-check mr-1"></i> Unique UUIDv4 Webhook Ready
                            </span>
                            <a id="createdInspectLink" href="#" class="glow-btn rounded-lg px-3 py-1.5 text-xs font-semibold">
                                Open Inspector <i class="fa-solid fa-arrow-up-right-from-square ml-1 text-[10px]"></i>
                            </a>
                        </div>
                        <div class="mt-2.5 flex items-center gap-2">
                            <input id="createdHookUrlInput" type="text" readonly class="cord-input flex-1 px-3 py-1.5 font-mono text-xs">
                            <button type="button" id="createdCopyBtn" class="pill-btn px-3 py-1.5 text-xs font-semibold">
                                <i class="fa-regular fa-copy mr-1"></i> Copy
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Endpoints Saved in This Browser -->
        <section id="recentHooksSection" class="mt-12 hidden animate-tahoe-enter">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold tracking-tight text-app-text">Recent Endpoints on This Browser</h3>
                    <p class="text-xs text-app-muted">Jump right back into inspecting or copy your receiver URL.</p>
                </div>
                <button type="button" id="clearRecentListBtn" class="text-xs text-app-muted hover:text-app-text">
                    Clear list
                </button>
            </div>
            <div id="recentHooksGrid" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"></div>
        </section>

        <!-- Why Self-Host QBLHook Pillars -->
        <section class="mt-14 grid grid-cols-1 gap-4 sm:grid-cols-3 animate-tahoe-enter">
            <div class="glass-card p-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/15 text-primary dark:text-blue-400">
                    <i class="fa-solid fa-server text-sm"></i>
                </div>
                <h3 class="mt-3.5 text-sm font-bold text-app-text">Bypass Egress Blocks</h3>
                <p class="mt-1 text-xs leading-relaxed text-app-muted">
                    Drop QBLHook onto your own staging server, internal VPC, or whitelisted domain when corporate firewalls block public webhook bins.
                </p>
            </div>

            <div class="glass-card p-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/15 text-primary dark:text-blue-400">
                    <i class="fa-solid fa-shield-halved text-sm"></i>
                </div>
                <h3 class="mt-3.5 text-sm font-bold text-app-text">Locked File-Based NoSQL</h3>
                <p class="mt-1 text-xs leading-relaxed text-app-muted">
                    Zero external DB setup. Payloads are stored as sharded UUIDv4 documents on disk with strict <code class="font-mono">403</code> lockdown on all <code class="font-mono">.json</code> paths.
                </p>
            </div>

            <div class="glass-card p-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/15 text-primary dark:text-blue-400">
                    <i class="fa-solid fa-gauge-high text-sm"></i>
                </div>
                <h3 class="mt-3.5 text-sm font-bold text-app-text">Daily Quota Guardrails</h3>
                <p class="mt-1 text-xs leading-relaxed text-app-muted">
                    Atomic <code class="font-mono">flock</code> rate protection (<code class="font-mono">1–100/day</code> per endpoint) keeps both shared sandboxes and self-hosted servers safe from runaway loops.
                </p>
            </div>
        </section>

        <!-- Open Source Footer -->
        <footer class="mt-12 border-t border-slate-200/70 pt-6 pb-4 dark:border-white/10 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-app-muted">
            <div class="flex items-center gap-2">
                <span class="font-semibold text-app-text">QBLHook</span>
                <span>·</span>
                <span>Open-Source Webhook Testing Platform (MIT License)</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="https://github.com/iqbalmind/qblhook" target="_blank" rel="noopener noreferrer" class="hover:text-app-text transition-colors">
                    <i class="fa-brands fa-github mr-1"></i>Self-Host on GitHub
                </a>
            </div>
        </footer>

    </main>

    <!-- Toast Notification -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    <script src="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/assets/app.js"></script>
</body>
</html>
