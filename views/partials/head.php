<?php
declare(strict_types=1);

$basePath = qbl_base_path();
$baseUrl = qbl_base_url();
$pageTitle = $pageTitle ?? 'QBLHook — Instant Webhook Receiver & Inspector';
$pageType = $pageType ?? 'landing';
$clientConfig = [
    'basePath' => $basePath,
    'baseUrl' => $baseUrl,
    'page' => $pageType,
    'hookId' => $hookId ?? null,
    'initialHook' => $initialHook ?? null,
];
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
<meta name="description" content="Create a clean UUIDv4 webhook URL, configure max daily requests, and inspect live HTTP payloads in real time.">

<!-- QBL Brand Favicons (from qbldev reference) -->
<link rel="icon" type="image/x-icon" href="https://code.iqbalmind.id/uploads/favicon-qbl/favicon.ico">
<link rel="icon" type="image/svg+xml" href="https://code.iqbalmind.id/uploads/favicon-qbl/favicon.svg">
<link rel="icon" type="image/png" sizes="96x96" href="https://code.iqbalmind.id/uploads/favicon-qbl/favicon-96x96.png">
<link rel="icon" type="image/png" sizes="192x192" href="https://code.iqbalmind.id/uploads/favicon-qbl/web-app-manifest-192x192.png">
<link rel="apple-touch-icon" href="https://code.iqbalmind.id/uploads/favicon-qbl/apple-touch-icon.png">
<meta name="msapplication-TileImage" content="https://code.iqbalmind.id/uploads/favicon-qbl/web-app-manifest-192x192.png">

<!-- Zero-FOUC Theme Boot (Light / Dark / System) -->
<script>
(function () {
    try {
        var saved = localStorage.getItem('qblhook_theme') || 'dark';
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        var isDark = saved === 'dark' || (saved === 'system' && prefersDark);
        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.dataset.themePref = saved;
    } catch (e) {
        document.documentElement.classList.add('dark');
    }
})();
</script>

<!-- Typography & Icons -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<!-- Highlight.js -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>

<!-- Tailwind CSS CDN configured to CordDrop semantic tokens -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                primary: {
                    DEFAULT: '#2563EB',
                    hover: '#1D4ED8',
                    light: '#3B82F6',
                },
                app: {
                    bg: 'var(--color-bg)',
                    surface: 'var(--color-surface)',
                    text: 'var(--color-text)',
                    muted: 'var(--color-text-secondary)',
                    border: 'var(--color-border)',
                    success: '#16A34A',
                    error: '#DC2626',
                }
            },
            fontFamily: {
                sans: [
                    '"Plus Jakarta Sans"',
                    '-apple-system',
                    'BlinkMacSystemFont',
                    '"SF Pro Text"',
                    '"SF Pro Display"',
                    '"Helvetica Neue"',
                    'sans-serif'
                ],
                mono: [
                    '"JetBrains Mono"',
                    'ui-monospace',
                    'SFMono-Regular',
                    'Menlo',
                    'Monaco',
                    'Consolas',
                    'monospace'
                ]
            }
        }
    }
};
</script>

<link rel="stylesheet" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/assets/styles.css">

<script>
window.QBLHOOK_CONFIG = <?= json_encode($clientConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
