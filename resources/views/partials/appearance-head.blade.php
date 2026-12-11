@php
    $appearance = app(\App\Modules\System\Services\CompanyAppearance::class);
@endphp
<link rel="icon" href="{{ $theme['logo_hash'] ? route('appearance.logo', $theme['logo_hash']) : asset('favicon.ico') }}">
<link rel="apple-touch-icon" href="{{ $theme['logo_hash'] ? route('appearance.logo', $theme['logo_hash']) : asset('img/LogoProserge.png') }}">
<style>
    :root {
        --appearance-light: {{ $theme['acento_claro'] }};
        --appearance-dark: {{ $theme['acento_oscuro'] }};
        --appearance-on-light: {{ $appearance->foreground($theme['acento_claro']) }};
        --appearance-on-dark: {{ $appearance->foreground($theme['acento_oscuro']) }};
        --color-sidebar-start: {{ $theme['barra'] }};
        --color-sidebar-end: {{ $theme['barra'] }};
        --color-text-sidebar: {{ $appearance->foreground($theme['barra']) }};
        --color-text-sidebar-hover: var(--color-text-sidebar);
        --color-primary: var(--appearance-light);
        --color-primary-dark: var(--appearance-light);
        --color-primary-light: var(--appearance-light);
        --appearance-on-accent: var(--appearance-on-light);
        --appearance-border: #dbe2ea;
        --appearance-control: #f8fafc;
    }
    :root[data-theme="dark"] {
        color-scheme: dark;
        --color-primary: var(--appearance-dark);
        --color-primary-dark: var(--appearance-dark);
        --color-primary-light: var(--appearance-dark);
        --appearance-on-accent: var(--appearance-on-dark);
        --color-bg-body: #101824;
        --color-bg-card: #1b2737;
        --color-text: #edf2f8;
        --color-text-secondary: #c2d0df;
        --color-text-muted: #a8bbce;
        --appearance-border: #405267;
        --appearance-control: #172232;
    }
    .appearance-toggle {
        color: var(--color-text, #243143);
        background: var(--color-bg-card, #ffffff);
        border: 1px solid var(--appearance-border);
        border-radius: 8px;
        padding: 6px 9px;
        font: inherit;
        cursor: pointer;
    }
    .appearance-toggle[aria-pressed="true"] { background: var(--color-primary); color: var(--appearance-on-accent); }
    .appearance-toggle:focus-visible { outline: 2px solid var(--color-text, #243143); outline-offset: 2px; }
    .appearance-logo { width: 100%; height: 100%; border-radius: inherit; object-fit: contain; }
    .btn.btn-primary, .login-card .btn-primary, .login-logo { background: var(--color-primary); color: var(--appearance-on-accent); }
    .login-logo svg { color: var(--appearance-on-accent); }
    :root[data-theme="dark"] :is(.app-header, .mobile-bottom-nav, .card, .modal-content, .mob-page, .mob-card, .login-card, .public-ficha-card) {
        background: var(--color-bg-card);
        color: var(--color-text);
        border-color: var(--appearance-border);
    }
    :root[data-theme="dark"] :is(.login-title, .form-label, .mob-record-time, .page-title) { color: var(--color-text); }
    :root[data-theme="dark"] :is(.login-subtitle, .page-subtitle, .form-help, .mob-rec-sub) { color: var(--color-text-secondary); }
    :root[data-theme="dark"] :is(.form-control, .form-input, .form-select, .mob-filter input, .mob-filter select) {
        background: var(--appearance-control);
        color: var(--color-text);
        border-color: var(--appearance-border);
    }
    :root[data-theme="dark"] :is(.table, .data-table) :is(thead, tr, th, td) {
        background: var(--color-bg-card);
        color: var(--color-text);
        border-color: var(--appearance-border);
    }
    :root[data-theme="dark"] body { background-color: var(--color-bg-body); color: var(--color-text); }
    @media print {
        :root[data-theme="dark"] { color-scheme: light; --color-bg-body: #fff; --color-bg-card: #fff; --color-text: #000; --color-text-secondary: #334155; --appearance-border: #cbd5e1; }
        .appearance-toggle { display: none; }
    }
</style>
<script>
    (function () {
        const themeKey = 'proserge-theme';
        const preferred = window.matchMedia('(prefers-color-scheme: dark)');
        let setting;
        try { setting = localStorage.getItem(themeKey); } catch (_) {}

        function renderTheme() {
            const dark = setting === 'dark' || (setting !== 'light' && preferred.matches);
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.querySelectorAll('[data-appearance-toggle]').forEach(button => button.setAttribute('aria-pressed', String(dark)));
        }

        renderTheme();
        preferred.addEventListener('change', renderTheme);
        document.addEventListener('DOMContentLoaded', renderTheme);
        document.addEventListener('click', event => {
            if (!event.target.closest('[data-appearance-toggle]')) return;
            setting = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            try { localStorage.setItem(themeKey, setting); } catch (_) {}
            renderTheme();
        });
    })();
</script>
