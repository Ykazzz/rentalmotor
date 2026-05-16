<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/auth.php';

$user = current_user();
$GLOBALS['__pegi_layout_has_shell'] = (bool)$user;
$path = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
$queryStr = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
$queryParams = [];
if ($queryStr !== '') {
    parse_str($queryStr, $queryParams);
}

function nav_is_active_href(string $href, string $currentPath, array $currentQuery): bool
{
    $hrefPath = (string)parse_url($href, PHP_URL_PATH);
    if ($hrefPath === '') {
        $hrefPath = $href;
    }
    if ($hrefPath !== $currentPath) {
        return false;
    }

    $hrefQueryStr = (string)parse_url($href, PHP_URL_QUERY);
    if ($hrefQueryStr === '') {
        if (array_key_exists('view', $currentQuery)) {
            return false;
        }
        return true;
    }

    $hrefQuery = [];
    parse_str($hrefQueryStr, $hrefQuery);
    foreach ($hrefQuery as $k => $v) {
        if (!array_key_exists($k, $currentQuery)) {
            return false;
        }
        if ((string)$currentQuery[$k] !== (string)$v) {
            return false;
        }
    }
    return true;
}
$lainnyaPaths = [
    '/pegi/user/transactions.php',
    '/pegi/admin/transaction_detail.php',
    '/pegi/admin/customer_report.php',
    '/pegi/admin/total_tunggakan.php',
    '/pegi/admin/maintenance_expenses.php',
    '/pegi/admin/washing_expenses.php',
    '/pegi/admin/cashflow/harian.php',
    '/pegi/admin/cashflow/bulanan.php',
    '/pegi/admin/cashflow/tahunan.php',
    '/pegi/admin/users.php',
];
$isLainnya = in_array($path, $lainnyaPaths, true);
$isDashboardAdmin = $path === '/pegi/admin/dashboard.php';
$isAuthPage = in_array($path, ['/pegi/login.php', '/pegi/register.php'], true);
$isAuthLogin = $path === '/pegi/login.php';
$isAuthRegister = $path === '/pegi/register.php';
$isEmployeeArea = $user && (($user['role'] ?? '') === 'employee') && str_starts_with($path, '/pegi/user/');
$bodyClasses = ['bg-light'];
if ($isLainnya) {
    $bodyClasses[] = 'lainnya-ui';
}
if ($isDashboardAdmin) {
    $bodyClasses[] = 'dashboard-ui';
}
if ($isAuthLogin) {
    $bodyClasses[] = 'auth-login';
}
if ($isAuthRegister) {
    $bodyClasses[] = 'auth-register';
}
if ($isEmployeeArea) {
    $bodyClasses[] = 'employee-ui';
}
if ($user) {
    $bodyClasses[] = 'premium-mobility';
}

if ($isAuthPage && !headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php if ($isAuthPage): ?>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <?php if ($isAuthPage): ?>
        <?php
            $authCssVer = (int)@filemtime(__DIR__ . '/../assets/css/auth-rebuild.css');
            if ($authCssVer <= 0) {
                $authCssVer = 1;
            }
        ?>
        <link href="/pegi/assets/css/auth-rebuild.css?v=<?= $authCssVer ?>" rel="stylesheet">
    <?php endif; ?>
    <script>
    (() => {
      sessionStorage.removeItem('pegi:scroll:restore');
      const path = window.location.pathname;
      const targetKey = 'pegi:scrollTarget:' + path;
      const targetId = sessionStorage.getItem(targetKey);
      if (targetId) {
        if ('scrollRestoration' in history) {
          history.scrollRestoration = 'manual';
        }
        document.documentElement.style.visibility = 'hidden';
        const restoreToTarget = () => {
          const el = document.getElementById(targetId);
          if (el) {
            el.scrollIntoView({ block: 'start' });
          }
          document.documentElement.style.visibility = '';
          sessionStorage.removeItem(targetKey);
          sessionStorage.removeItem('pegi:scrollY:' + path);
        };
        document.addEventListener('DOMContentLoaded', restoreToTarget, { once: true });
        window.addEventListener('load', restoreToTarget, { once: true });
        return;
      }

      const key = 'pegi:scrollY:' + path;
      const raw = sessionStorage.getItem(key);
      if (!raw) return;
      const y = Number(raw);
      if (!Number.isFinite(y)) {
        sessionStorage.removeItem(key);
        return;
      }
      if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
      }
      document.documentElement.style.visibility = 'hidden';
      const target = Math.max(0, y);
      window.scrollTo(0, target);
      requestAnimationFrame(() => {
        window.scrollTo(0, target);
        document.documentElement.style.visibility = '';
        sessionStorage.removeItem(key);
      });
    })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        html {
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        a, button {
            touch-action: manipulation;
        }

        .premium-mobility {
            font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            --pm-navy: #0F172A;
            --pm-navy-2: #1E293B;
            --pm-gold: #B8860B;
            --pm-gold-hover: #A07600;
            --pm-bg: #F8F8F8;
            --pm-border: #E5E7EB;
            --pm-text: #0F172A;
            --bs-primary: var(--pm-gold);
            --bs-primary-rgb: 184, 134, 11;
            --bs-link-color: var(--pm-gold);
            --bs-link-hover-color: var(--pm-gold-hover);
            --bs-focus-ring-color: rgba(184, 134, 11, 0.25);
            background: var(--pm-bg) !important;
            color: var(--pm-text);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
            font-kerning: normal;
            font-feature-settings: "kern" 1, "liga" 1, "calt" 1;
        }

        .premium-mobility input,
        .premium-mobility select,
        .premium-mobility textarea,
        .premium-mobility button {
            font-family: inherit;
            -webkit-font-smoothing: inherit;
            -moz-osx-font-smoothing: inherit;
        }

        .premium-mobility .app-shell {
            background: var(--pm-bg);
        }

        .premium-mobility .sidebar {
            background: var(--pm-navy) !important;
            color: #fff;
        }

        .premium-mobility .topbar {
            background: var(--pm-bg) !important;
            color: var(--pm-text) !important;
        }

        .premium-mobility .topbar.border-bottom {
            border-bottom: 1px solid var(--pm-border) !important;
        }

        .premium-mobility .sidebar .nav-link,
        .premium-mobility .offcanvas .nav-link {
            color: rgba(255, 255, 255, 0.86);
            border-radius: 12px;
            padding: 0.65rem 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: background-color 160ms ease, color 160ms ease, transform 160ms ease;
        }

        .premium-mobility .sidebar .nav-link:hover,
        .premium-mobility .offcanvas .nav-link:hover {
            background: var(--pm-navy-2);
            color: #fff;
            transform: translateY(-1px);
        }

        .premium-mobility .sidebar .nav-link.active,
        .premium-mobility .offcanvas .nav-link.active {
            background: var(--pm-gold);
            color: var(--pm-navy);
            font-weight: 700;
        }

        .premium-mobility .sidebar .nav-link.active .nav-ico,
        .premium-mobility .offcanvas .nav-link.active .nav-ico {
            color: var(--pm-navy);
            opacity: 1;
        }

        .premium-mobility .nav-ico {
            width: 18px;
            height: 18px;
            flex: 0 0 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            opacity: 0.95;
        }

        .premium-mobility .nav-ico svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .premium-mobility main.container-fluid {
            background: var(--pm-bg);
        }

        .premium-mobility .bg-white.border.rounded-3,
        .premium-mobility .border.rounded-3 {
            background: #FFFFFF !important;
            border: 1px solid var(--pm-border) !important;
            border-radius: 16px !important;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 6px 18px rgba(16, 24, 40, 0.06);
        }

        .premium-mobility .text-muted {
            color: rgba(31, 41, 55, 0.62) !important;
        }

        .premium-mobility .ui-section-title {
            color: #111827 !important;
        }

        .premium-mobility .ui-subtle {
            color: rgba(31, 41, 55, 0.62) !important;
        }

        .premium-mobility .btn {
            border-radius: 10px;
            transition: transform 140ms ease, box-shadow 140ms ease, background-color 140ms ease, border-color 140ms ease;
        }

        .premium-mobility .btn:hover {
            transform: translateY(-1px);
        }

        .premium-mobility .btn:active {
            transform: translateY(0);
        }

        .premium-mobility .btn-primary {
            background: var(--pm-gold);
            border-color: var(--pm-gold);
            color: var(--pm-navy);
            box-shadow: 0 10px 20px rgba(214, 177, 107, 0.22);
        }

        .premium-mobility .btn-primary:hover {
            background: var(--pm-gold-hover);
            border-color: var(--pm-gold-hover);
        }

        .premium-mobility .btn-outline-primary {
            border-color: var(--pm-gold);
            color: var(--pm-gold);
        }

        .premium-mobility .btn-outline-primary:hover {
            background: rgba(214, 177, 107, 0.10);
            border-color: var(--pm-gold-hover);
            color: var(--pm-gold-hover);
        }

        .premium-mobility .btn-link:not(.btn-primary),
        .premium-mobility .link-primary:not(.btn-primary),
        .premium-mobility a.text-primary:not(.btn-primary),
        .premium-mobility .text-primary:not(.btn-primary):not(button):not(.btn) {
            color: #000000 !important;
        }

        .premium-mobility .btn-link:hover:not(.btn-primary),
        .premium-mobility .link-primary:hover:not(.btn-primary),
        .premium-mobility a.text-primary:hover:not(.btn-primary) {
            color: #000000 !important;
        }

        .premium-mobility .bg-primary {
            background-color: var(--pm-gold) !important;
            color: var(--pm-navy) !important;
        }

        .premium-mobility .text-bg-primary,
        .premium-mobility .badge.bg-primary {
            background-color: var(--pm-gold) !important;
            color: var(--pm-navy) !important;
        }

        .premium-mobility .border-primary {
            border-color: rgba(214, 177, 107, 0.55) !important;
        }

        .premium-mobility .alert-primary,
        .premium-mobility .alert-info {
            background: rgba(214, 177, 107, 0.14);
            border-color: rgba(214, 177, 107, 0.28);
            color: var(--pm-navy);
        }

        .premium-mobility .btn-outline-secondary {
            border-color: #E5E7EB;
            color: #374151;
        }

        .premium-mobility .btn-outline-secondary:hover {
            background: #F3F4F6;
            border-color: #D1D5DB;
            color: #1F2937;
        }

        .premium-mobility .pm-menu-toggle {
            box-shadow: 0 10px 20px rgba(214, 177, 107, 0.22);
            font-weight: 700;
        }

        .premium-mobility .form-control,
        .premium-mobility .form-select {
            border-radius: 12px;
            border-color: var(--pm-border);
            min-height: 44px;
            padding: 0.55rem 0.95rem;
            line-height: 1.25;
        }

        .premium-mobility .form-control:focus,
        .premium-mobility .form-select:focus {
            border-color: rgba(214, 177, 107, 0.70);
            box-shadow: 0 0 0 0.2rem rgba(214, 177, 107, 0.18);
        }

        .premium-mobility label.form-label,
        .premium-mobility .form-floating > label {
            background: transparent !important;
            border: 0 !important;
            box-shadow: none !important;
            color: rgba(15, 23, 42, 0.72) !important;
            display: block !important;
            font-size: 12px !important;
            font-weight: 650 !important;
            letter-spacing: 0.2px;
            line-height: 1.2;
            margin: 0 0 6px 2px !important;
            padding: 0 !important;
            pointer-events: none;
            position: static !important;
            transform: none !important;
            opacity: 1 !important;
            height: auto !important;
            inset: auto !important;
        }

        .premium-mobility .form-floating {
            position: static;
        }

        .premium-mobility .form-floating > .form-control,
        .premium-mobility .form-floating > .form-select {
            height: auto;
            min-height: 44px;
            padding: 0.55rem 0.95rem;
        }

        .premium-mobility .form-select {
            padding-right: 2.65rem;
        }

        .premium-mobility input[type="date"].form-control {
            padding-right: 2.65rem;
        }

        .premium-mobility .form-control.form-control-sm,
        .premium-mobility .form-select.form-select-sm {
            min-height: 34px;
            padding: 0.35rem 0.55rem;
            border-radius: 10px;
            font-size: 0.85rem;
        }

        .premium-mobility .form-select.form-select-sm {
            padding-right: 2.05rem;
        }

        .premium-mobility form .mb-3 {
            margin-bottom: 12px !important;
        }

        .premium-mobility .table thead th {
            background: #F9FAFB;
            color: #374151;
            border-color: var(--pm-border);
            font-weight: 700;
        }

        .premium-mobility .table td,
        .premium-mobility .table th {
            border-color: var(--pm-border);
            text-align: center !important;
            vertical-align: middle;
            font-variant-numeric: tabular-nums;
        }

        .premium-mobility .table tbody tr:hover {
            background: #F9FAFB;
        }

        .premium-mobility.dashboard-ui {
            background: var(--pm-bg) !important;
        }

        .premium-mobility .offcanvas.bg-dark {
            background: #0F172A !important;
        }

        .premium-mobility .pm-stat-card .h3 {
            letter-spacing: -0.3px;
            color: #000 !important;
        }
        .premium-mobility .pm-stat-card .text-muted,
        .premium-mobility .pm-stat-card .fw-semibold,
        .premium-mobility .pm-stat-card h2,
        .premium-mobility .pm-stat-card h3,
        .premium-mobility .pm-stat-card h5,
        .premium-mobility .pm-stat-card h6 {
            color: #000 !important;
        }
        .premium-mobility .fw-semibold:not(.pm-stat-card .fw-semibold),
        .premium-mobility h2:not(.pm-stat-card h2),
        .premium-mobility h3:not(.pm-stat-card h3),
        .premium-mobility h5:not(.pm-stat-card h5),
        .premium-mobility h6:not(.pm-stat-card h6),
        .premium-mobility .bg-success > div:first-child,
        .premium-mobility .bg-danger > div:first-child,
        .premium-mobility .bg-success,
        .premium-mobility .bg-danger {
            color: #000000 !important;
            background-color: #ffffff !important;
            border-color: var(--pm-border) !important;
        }
        .premium-mobility .bg-success .h4,
        .premium-mobility .bg-danger .h4,
        .premium-mobility .bg-success h4,
        .premium-mobility .bg-danger h4,
        .premium-mobility .bg-success .small,
        .premium-mobility .bg-danger .small,
        .premium-mobility .bg-success small,
        .premium-mobility .bg-danger small {
            color: #0F172A !important;
        }

        .premium-mobility .pm-stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 40px;
            border: 1px solid var(--pm-border);
            background: #F9FAFB;
            color: #000;
        }

        .premium-mobility .pm-stat-icon svg {
            width: 20px;
            height: 20px;
            display: block;
        }

        .premium-mobility .pm-stat-icon.pm-stat-icon-blue {
            background: rgba(214, 177, 107, 0.12);
            border-color: rgba(214, 177, 107, 0.22);
            color: #000;
        }

        .premium-mobility .pm-stat-icon.pm-stat-icon-green {
            background: rgba(22, 163, 74, 0.10);
            border-color: rgba(22, 163, 74, 0.18);
            color: #000;
        }

        .premium-mobility .pm-stat-icon.pm-stat-icon-red {
            background: rgba(239, 68, 68, 0.10);
            border-color: rgba(239, 68, 68, 0.18);
            color: #000;
        }

        .premium-mobility .pm-stat-icon.pm-stat-icon-orange {
            background: rgba(245, 158, 11, 0.12);
            border-color: rgba(245, 158, 11, 0.22);
            color: #000;
        }

        @media (max-width: 991.98px) {
            .premium-mobility .pm-stat-card {
                overflow: hidden;
            }

            .premium-mobility .pm-stat-card > .d-flex {
                min-width: 0;
            }

            .premium-mobility .pm-stat-card > .d-flex > div:first-child {
                min-width: 0;
                flex: 1 1 auto;
            }

            .premium-mobility .pm-stat-card .h3 {
                line-height: 1.15;
                word-break: break-word;
            }
        }

        @media (max-width: 991.98px) and (orientation: landscape) {
            .premium-mobility .pm-stat-icon {
                width: 36px;
                height: 36px;
                flex: 0 0 36px;
                border-radius: 12px;
            }

            .premium-mobility .pm-stat-icon svg {
                width: 18px;
                height: 18px;
            }
        }

        @media (min-width: 992px) and (max-width: 1199.98px) and (orientation: landscape) {
            .premium-mobility .pm-stat-card {
                overflow: hidden;
            }

            .premium-mobility .pm-stat-card > .d-flex {
                min-width: 0;
            }

            .premium-mobility .pm-stat-card > .d-flex > div:first-child {
                min-width: 0;
                flex: 1 1 auto;
            }

            .premium-mobility .pm-stat-icon {
                width: 34px;
                height: 34px;
                flex: 0 0 34px;
            }

            .premium-mobility .pm-stat-icon svg {
                width: 18px;
                height: 18px;
            }
        }

        .premium-mobility .pm-page-title {
            font-size: 26px;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.3px;
            line-height: 1.2;
        }

        .premium-mobility .pm-page-subtitle {
            color: #64748B;
            font-size: 14px;
            margin-top: 6px;
        }

        @media (max-width: 575.98px) {
            .premium-mobility .pm-page-title {
                font-size: 22px;
            }
        }

        .premium-mobility .pm-table-card {
            border-radius: 20px !important;
            border: 1px solid #E2E8F0 !important;
            box-shadow: 0 10px 30px rgba(15,23,42,0.06);
        }

        .premium-mobility .pm-field-label {
            color: #334155;
        }

        .premium-mobility .pm-search-wrap {
            width: 100%;
        }

        .premium-mobility .pm-search-input,
        .premium-mobility .pm-filter-select {
            height: 44px;
            border-radius: 14px;
            border: 1px solid #E2E8F0;
            background: #FFFFFF;
            padding-left: 14px;
            padding-right: 44px;
            font-weight: 500;
            color: #0F172A;
        }

        .premium-mobility .pm-filter-select {
            padding-right: 14px;
        }

        .premium-mobility .pm-search-input::placeholder {
            color: #94A3B8;
        }

        .premium-mobility .pm-search-ico {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: #94A3B8;
            pointer-events: none;
        }

        .premium-mobility .pm-search-ico svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .premium-mobility .pm-filter-btn {
            height: 44px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
        }

        .premium-mobility .pm-filter-btn .pm-btn-ico {
            width: 18px;
            height: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .premium-mobility .pm-filter-btn .pm-btn-ico svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .premium-mobility .pm-filter-btn:hover {
            box-shadow: 0 10px 20px rgba(15,23,42,0.08);
        }

        .premium-mobility .pm-rental-table thead th {
            background: #FFFFFF;
            color: #334155;
            text-transform: uppercase;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #E2E8F0;
            padding: 16px 16px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .premium-mobility .pm-rental-table tbody tr {
            background: #FFFFFF;
            transition: background-color 250ms ease;
        }

        .premium-mobility .pm-rental-table tbody tr:hover {
            background: #F8FAFC;
        }

        .premium-mobility .pm-rental-table tbody td {
            border-bottom: 1px solid #EEF2F7;
            padding: 22px 16px;
            font-size: 14px;
            color: #0F172A;
            vertical-align: middle;
        }

        .premium-mobility .pm-motor-text {
            font-size: 0.82rem;
            line-height: 1.2;
        }

        .premium-mobility .pm-motor-text .btn-link {
            font-size: inherit;
            line-height: inherit;
        }

        .premium-mobility .pm-motor-box {
            background: transparent;
            border: none;
            border-radius: 12px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .premium-mobility .pm-motor-box--center {
            display: block;
            width: min(220px, 100%);
            margin: 0 auto;
        }

        .premium-mobility .pm-motor-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 10px;
            border-radius: 12px;
            border: 1px solid #E2E8F0;
            background: #F8FAFC;
            color: #000000 !important;
            width: 100%;
            box-sizing: border-box;
            justify-content: center;
            text-align: center;
            transition: background-color 180ms ease, transform 180ms ease;
        }

        .premium-mobility .pm-motor-btn:hover {
            background: #F1F5F9;
            transform: translateY(-1px);
        }

        .premium-mobility .pm-motor-btn:focus,
        .premium-mobility .pm-motor-btn:focus-visible,
        .premium-mobility .pm-motor-btn:active,
        .premium-mobility .pm-motor-btn:active:focus,
        .premium-mobility .pm-motor-btn:active:focus-visible {
            outline: none !important;
            box-shadow: none !important;
        }

        .premium-mobility .pm-motor-btn a,
        .premium-mobility .pm-motor-btn .link-primary,
        .premium-mobility .pm-motor-btn .text-primary,
        .premium-mobility .pm-motor-btn.btn-link,
        .premium-mobility .pm-motor-btn .btn-link {
            color: #000000 !important;
        }

        .premium-mobility .pm-motor-dot {
            width: 12px;
            height: 12px;
            border-radius: 999px;
            flex: 0 0 12px;
            box-shadow: 0 6px 14px rgba(15,23,42,0.12);
            border: 1.5px solid rgba(15, 23, 42, 0.85);
        }

        .premium-mobility .pm-motor-lines {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
            align-items: center;
            text-align: center;
        }

        .premium-mobility .pm-motor-plate {
            font-weight: 800;
            font-size: 14px;
            letter-spacing: -0.2px;
            line-height: 1.15;
            color: #0F172A;
            display: block;
            width: 100%;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .premium-mobility .pm-motor-model {
            font-size: 12px;
            line-height: 1.2;
            color: #64748B;
            display: block;
            width: 100%;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .premium-mobility .pm-motor-lines:not(:has(.pm-motor-model)) {
            gap: 0;
        }

        .premium-mobility .pm-timeline {
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 13px;
        }

        .premium-mobility .pm-timeline-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .premium-mobility .pm-timeline-ico {
            width: 16px;
            height: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 16px;
        }

        .premium-mobility .pm-timeline-ico svg {
            width: 16px;
            height: 16px;
            display: block;
        }

        .premium-mobility .pm-timeline-ico--start {
            color: #2563EB;
        }

        .premium-mobility .pm-timeline-ico--end {
            color: #DC2626;
        }

        .premium-mobility .pm-timeline-text {
            color: #64748B;
            display: inline-flex;
            align-items: baseline;
            gap: 8px;
            min-width: 0;
            white-space: nowrap;
        }

        .premium-mobility .pm-timeline--mobile {
            gap: 10px;
        }

        .premium-mobility .pm-timeline--mobile .pm-timeline-row {
            align-items: flex-start;
        }

        .premium-mobility .pm-timeline--mobile .pm-timeline-text {
            white-space: normal;
            flex-wrap: wrap;
            row-gap: 2px;
            column-gap: 6px;
        }

        @media (max-width: 360px) {
            .premium-mobility .pm-timeline--mobile {
                font-size: 12px;
            }

            .premium-mobility .pm-timeline--mobile .pm-timeline-sep {
                display: none;
            }

            .premium-mobility .pm-timeline--mobile .pm-timeline-time {
                display: block;
                width: 100%;
            }
        }

        .premium-mobility .pm-timeline-date {
            color: #334155;
            font-weight: 600;
        }

        .premium-mobility .pm-timeline-sep {
            color: #CBD5E1;
            font-weight: 700;
        }

        .premium-mobility .pm-timeline-time {
            color: #64748B;
            font-weight: 600;
        }

        .premium-mobility .pm-outstanding-ico {
            width: 14px;
            height: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 6px;
        }

        .premium-mobility .pm-outstanding-ico svg {
            width: 14px;
            height: 14px;
            display: block;
        }

        .premium-mobility .pm-rental-table.table > :not(caption) > * > * {
            box-shadow: none;
        }

        .premium-mobility .pm-remaining-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 10px 10px;
            min-width: 110px;
            text-align: center;
        }

        .premium-mobility .pm-remaining-value {
            font-weight: 700;
            color: #0F172A;
        }

        .premium-mobility .pm-outstanding {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            padding: 8px 12px;
            min-width: 170px;
            font-weight: 600;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            transition: transform 160ms ease, filter 160ms ease;
        }

        .premium-mobility .pm-outstanding:hover {
            transform: translateY(-1px);
            filter: brightness(1.02);
        }

        .premium-mobility .pm-outstanding--paid {
            background: #F6FEF9;
            color: #027A48;
            border: 1px solid rgba(2, 122, 72, 0.10);
        }

        .premium-mobility .pm-outstanding--unpaid {
            background: #FEF3F2;
            color: #B42318;
            border: 1px solid rgba(180, 35, 24, 0.14);
        }

        .premium-mobility .pm-outstanding--due {
            background: linear-gradient(90deg, #EF4444, #DC2626);
            color: #FFFFFF;
            border: 1px solid rgba(239, 68, 68, 0.22);
        }

        @media (max-width: 420px) {
            .premium-mobility .pm-outstanding {
                min-width: 0;
                white-space: normal;
            }
        }

        .premium-mobility .pm-status-select {
            width: 150px;
            border-radius: 12px;
            border: 1px solid #E2E8F0;
            font-weight: 700;
            padding-left: 24px;
            padding-right: 24px;
            height: 36px;
            font-size: 12px;
            display: block;
            margin: 0 auto;
            text-align: center;
            text-align-last: center;
            -moz-text-align-last: center;
            transition: transform 160ms ease, box-shadow 160ms ease;
            background-repeat: no-repeat;
            background-position: 10px 50%;
            background-size: 8px 8px;
        }

        .premium-mobility .pm-status-select.pm-status--active {
            background-color: #ECFDF3;
            color: #067647;
            border-color: rgba(6, 118, 71, 0.14);
            background-image: radial-gradient(circle, #12B76A 0 4px, transparent 5px);
        }

        .premium-mobility .pm-status-select.pm-status--inactive {
            background-color: #FEF3F2;
            color: #B42318;
            border-color: rgba(180, 35, 24, 0.14);
            background-image: radial-gradient(circle, #F04438 0 4px, transparent 5px);
        }

        .premium-mobility .pm-service-alert {
            border-radius: 20px !important;
            border: 1px solid #E2E8F0 !important;
            box-shadow: 0 10px 30px rgba(15,23,42,0.06);
            overflow: hidden;
        }

        .premium-mobility .pm-service-alert-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-bottom: 1px solid #EEF2F7;
            background: #FFFFFF;
        }

        .premium-mobility .pm-service-alert-title {
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.2px;
        }

        .premium-mobility .pm-service-alert-sub {
            color: rgba(31, 41, 55, 0.62);
            font-size: 12px;
            margin-top: 2px;
        }

        .premium-mobility .pm-service-alert-body {
            padding: 12px 16px;
            background: #FFFFFF;
        }

        .premium-mobility .pm-service-cols {
            display: grid;
            grid-template-columns: 56px 140px minmax(220px, 1fr) 220px;
            gap: 12px;
            align-items: center;
            padding: 6px 0 10px;
            color: rgba(31, 41, 55, 0.62);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: none;
        }
        .premium-mobility .pm-service-item {
            display: grid;
            grid-template-columns: 56px 140px minmax(220px, 1fr) 220px;
            gap: 12px;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px dashed #EEF2F7;
        }

        .premium-mobility .pm-service-item:last-child {
            border-bottom: 0;
        }

        .premium-mobility .pm-service-item--link {
            color: inherit;
        }

        .premium-mobility .pm-service-item--link:hover {
            background: rgba(15, 23, 42, 0.02);
        }

        .premium-mobility .pm-service-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #E2E8F0;
        }

        .premium-mobility .pm-service-icon svg {
            width: 18px;
            height: 18px;
            display: block;
        }

        .premium-mobility .pm-service-icon--warn {
            background: #FFFAEB;
            color: #F59E0B;
            border-color: rgba(245, 158, 11, 0.22);
        }

        .premium-mobility .pm-service-icon--danger {
            background: #FEF3F2;
            color: #B42318;
            border-color: rgba(180, 35, 24, 0.18);
        }

        .premium-mobility .pm-service-date {
            font-weight: 800;
            color: #0F172A;
            line-height: 1.2;
        }

        .premium-mobility .pm-service-date-sub {
            margin-top: 2px;
            font-weight: 700;
            color: rgba(31, 41, 55, 0.62);
            font-size: 12px;
            white-space: nowrap;
        }

        .premium-mobility .pm-service-motor {
            display: flex;
            justify-content: center;
        }

        .premium-mobility .pm-service-ket {
            font-weight: 800;
            letter-spacing: -0.1px;
            text-align: left;
        }

        .premium-mobility .pm-service-ket--warn {
            color: #F59E0B;
        }

        .premium-mobility .pm-service-ket--danger {
            color: #B42318;
        }

        .premium-mobility .pm-service-sev {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 6px 10px;
            border-radius: 999px;
            font-weight: 800;
            font-size: 12px;
            line-height: 1.1;
            white-space: nowrap;
        }

        .premium-mobility .pm-service-sev svg {
            width: 14px;
            height: 14px;
            display: block;
        }

        .premium-mobility .pm-service-sev--warn {
            background: #FFFAEB;
            color: #F59E0B;
            border: 1px solid rgba(245, 158, 11, 0.18);
        }

        .premium-mobility .pm-service-sev--danger {
            background: #FEF3F2;
            color: #B42318;
            border: 1px solid rgba(180, 35, 24, 0.14);
        }

        .premium-mobility .pm-status-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 6px 12px 6px 10px;
            border-radius: 999px;
            border: 1px solid #E2E8F0;
            font-weight: 800;
            font-size: 12px;
            line-height: 1.1;
            white-space: nowrap;
            min-width: 110px;
        }

        .premium-mobility .pm-status-pill::before {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 999px;
            flex: 0 0 8px;
        }

        .premium-mobility .pm-status-pill--active {
            background-color: #ECFDF3;
            color: #067647;
            border-color: rgba(6, 118, 71, 0.14);
        }

        .premium-mobility .pm-status-pill--active::before {
            background: #12B76A;
        }

        .premium-mobility .pm-status-pill--inactive {
            background-color: #FEF3F2;
            color: #B42318;
            border-color: rgba(180, 35, 24, 0.14);
        }

        .premium-mobility .pm-status-pill--inactive::before {
            background: #F04438;
        }

        .premium-mobility .pm-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid transparent;
            font-weight: 800;
            font-size: 12px;
            line-height: 1.1;
            min-width: 110px;
            white-space: nowrap;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .premium-mobility .pm-pill--success {
            background: #ECFDF3;
            color: #067647;
            border-color: rgba(6, 118, 71, 0.14);
        }

        .premium-mobility .pm-pill--danger {
            background: #FEF3F2;
            color: #B42318;
            border-color: rgba(180, 35, 24, 0.14);
        }

        .premium-mobility .pm-pill--lg {
            padding: 10px 16px;
            font-size: 14px;
            min-width: 170px;
        }

        .premium-mobility .pm-status-select:hover {
            transform: translateY(-1px);
        }

        .premium-mobility .topbar .text-white-50 {
            color: rgba(31, 41, 55, 0.62) !important;
        }

        .lainnya-ui {
            --ui-border: 1px solid rgba(15, 23, 42, 0.10);
            --ui-radius: 16px;
            --ui-shadow: 0 10px 26px rgba(16, 24, 40, 0.08);
        }

        .lainnya-ui,
        .employee-ui {
            background:
                radial-gradient(900px 500px at 20% 0%, rgba(99, 102, 241, 0.08), transparent 55%),
                radial-gradient(900px 500px at 95% 10%, rgba(16, 185, 129, 0.06), transparent 55%),
                linear-gradient(180deg, #f7f8fc, #f1f5f9 60%, #eef2f7) !important;
        }

        .lainnya-ui .bg-white.border.rounded-3,
        .lainnya-ui .border.rounded-3 {
            border: var(--ui-border) !important;
            border-radius: var(--ui-radius) !important;
            box-shadow: var(--ui-shadow);
        }

        .dashboard-ui {
            background:
                radial-gradient(900px 500px at 15% 0%, rgba(59, 130, 246, 0.10), transparent 55%),
                radial-gradient(900px 500px at 95% 10%, rgba(16, 185, 129, 0.10), transparent 55%),
                linear-gradient(180deg, #f7f8fc, #f1f5f9 60%, #eef2f7) !important;
        }

        .lainnya-ui label.form-label {
            background: #F3F4F6;
            color: #000000 !important;
            border: 1px solid rgba(15, 23, 42, 0.12);
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 0.2px;
            margin-bottom: 0.35rem;
        }

        .lainnya-ui .bg-white.border.rounded-3 > h2,
        .lainnya-ui .bg-white.border.rounded-3 > h3 {
            background: #F3F4F6;
            color: #000000 !important;
            border: 1px solid rgba(15, 23, 42, 0.12);
            padding: 0.35rem 0.65rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            font-weight: 700;
            letter-spacing: 0.2px;
        }

        .lainnya-ui .form-control,
        .lainnya-ui .form-select {
            border-radius: 12px;
            padding-top: 0.55rem;
            padding-bottom: 0.55rem;
        }

        .lainnya-ui .form-control:focus,
        .lainnya-ui .form-select:focus {
            border-color: rgba(214, 177, 107, 0.70);
            box-shadow: 0 0 0 0.2rem rgba(214, 177, 107, 0.18);
        }

        .lainnya-ui .btn {
            border-radius: 12px;
            font-weight: 600;
        }

        .lainnya-ui .table {
            border-color: #E5E7EB;
        }

        .lainnya-ui .table thead th {
            vertical-align: middle;
        }

        .lainnya-ui .table tbody tr:hover {
            background: #F9FAFB;
        }

        .dashboard-ui .border.rounded-3 {
            border: 1px solid rgba(15, 23, 42, 0.10) !important;
            border-radius: 16px !important;
            box-shadow: 0 10px 26px rgba(16, 24, 40, 0.08);
        }

        .dashboard-ui .bg-white.border.rounded-3 {
            border: 1px solid rgba(15, 23, 42, 0.10) !important;
            border-radius: 16px !important;
            box-shadow: 0 10px 26px rgba(16, 24, 40, 0.08);
        }

        .dashboard-ui .bg-white.border.rounded-3,
        .dashboard-ui .border.rounded-3,
        .lainnya-ui .bg-white.border.rounded-3,
        .lainnya-ui .border.rounded-3,
        .employee-ui .bg-white.border.rounded-3,
        .employee-ui .border.rounded-3 {
            transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease;
        }

        .dashboard-ui a.text-decoration-none:hover .bg-white.border.rounded-3,
        .dashboard-ui a.text-decoration-none:focus .bg-white.border.rounded-3 {
            border-color: rgba(15, 23, 42, 0.18) !important;
            box-shadow: 0 18px 46px rgba(16, 24, 40, 0.12);
            transform: translateY(-1px);
        }

        .dashboard-ui .border-dark {
            border-color: rgba(15, 23, 42, 0.12) !important;
        }

        .dashboard-ui .border-2 {
            border-width: 1px !important;
        }

        .dashboard-ui .ui-link-card .ui-icon,
        .ui-link-card .ui-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 44px;
            background: rgba(214, 177, 107, 0.12);
            color: var(--pm-gold);
        }

        .dashboard-ui .ui-link-card .ui-icon.ui-icon-primary,
        .dashboard-ui .ui-link-card .ui-icon.ui-icon-success,
        .dashboard-ui .ui-link-card .ui-icon.ui-icon-warning,
        .ui-link-card .ui-icon.ui-icon-primary,
        .ui-link-card .ui-icon.ui-icon-success,
        .ui-link-card .ui-icon.ui-icon-warning {
            background: rgba(214, 177, 107, 0.12);
            color: var(--pm-gold);
        }

        .dashboard-ui .ui-link-card .fw-bold,
        .ui-link-card .fw-bold,
        .ui-link-card .fs-5 {
            color: var(--pm-gold);
        }

        .dashboard-ui .ui-link-card .ui-chevron,
        .ui-link-card .ui-chevron {
            width: 18px;
            height: 18px;
            opacity: 0.8;
            flex: 0 0 18px;
            color: var(--pm-gold);
        }

        .dashboard-ui .ui-link-card .ui-icon svg,
        .dashboard-ui .ui-link-card .ui-chevron svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .dashboard-ui .ui-section-title,
        .dashboard-ui h2.h6 {
            font-weight: 800;
            letter-spacing: 0.2px;
            color: var(--pm-gold);
        }

        .dashboard-ui .ui-subtle {
            color: rgba(15, 23, 42, 0.65) !important;
        }

        .app-shell {
            min-height: 100vh;
        }

        .sidebar {
            width: 260px;
            flex: 0 0 260px;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1030;
        }

        .app-shell > .flex-grow-1 {
            min-width: 0;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            border-radius: 12px;
            padding: 0.6rem 0.75rem;
        }

        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.10);
            color: #fff;
        }

        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.18);
            color: #fff;
            font-weight: 700;
        }

        .offcanvas .nav-link {
            color: rgba(255,255,255,0.85);
            border-radius: 12px;
            padding: 0.6rem 0.75rem;
        }

        .offcanvas .nav-link:hover {
            background: rgba(255,255,255,0.10);
            color: #fff;
        }

        .offcanvas .nav-link.active {
            background: rgba(255,255,255,0.18);
            color: #fff;
            font-weight: 700;
        }

        .topbar.bg-dark.border-bottom {
            border-bottom-color: #000 !important;
            border-bottom-width: 2px !important;
        }

        .sidebar .nav-section {
            margin-top: 1rem;
            padding-top: 0.75rem;
            border-top: 1px solid rgba(255,255,255,0.15);
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .pm-print-only {
            display: none;
        }

        @media print {
            .sidebar, .topbar { display: none !important; }
            body { background: #fff !important; }
            @page { size: A4 portrait; margin: 12mm 10mm 16mm; }
            html, body { max-width: 100% !important; overflow: visible !important; }
            body {
                font-family: Arial, Helvetica, sans-serif !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .app-shell { min-height: 0 !important; }
            main { padding: 0 !important; max-width: 100% !important; width: 100% !important; padding-bottom: 0 !important; }

            .pm-recap-screen { display: none !important; }
            .pm-print-only { display: block !important; }
            html[data-pm-print-tab] .pm-print-only[data-pm-tab] { display: none !important; }
            html[data-pm-print-tab="harian"] .pm-print-only[data-pm-tab="harian"] { display: block !important; }
            html[data-pm-print-tab="bulanan"] .pm-print-only[data-pm-tab="bulanan"] { display: block !important; }
            html[data-pm-print-tab="tahunan"] .pm-print-only[data-pm-tab="tahunan"] { display: block !important; }

            .pm-pdf-recap { color: #0f172a !important; }
            .pm-pdf-top { display: flex; justify-content: flex-end; }
            .pm-pdf-top .right { text-align: right; }
            .pm-pdf-title { font-weight: 900; font-size: 18px; letter-spacing: 0.02em; text-transform: uppercase; line-height: 1.15; }
            .pm-pdf-badge {
                display: inline-block;
                margin-top: 8px;
                padding: 7px 14px;
                border-radius: 6px;
                background: #0b214a;
                color: #fff !important;
                font-size: 12px;
                font-weight: 900;
                text-transform: uppercase;
                letter-spacing: 0.04em;
            }
            .pm-pdf-divider { border-top: 2px solid #0f172a; margin: 14px 0 12px; }
            .pm-pdf-grid { display: flex; align-items: flex-start; justify-content: space-between; gap: 28px; margin-bottom: 14px; }
            .pm-pdf-info { flex: 1 1 auto; min-width: 0; }
            .pm-pdf-h { font-size: 12px; font-weight: 900; margin-bottom: 10px; color: #0f172a !important; }
            .pm-pdf-kv { display: grid; grid-template-columns: 140px 1fr; gap: 6px 10px; font-size: 11px; color: #0f172a !important; }
            .pm-pdf-kv .k { font-weight: 800; }
            .pm-pdf-total {
                flex: 0 0 78mm;
                background: #eef2ff;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                padding: 14px;
                text-align: center;
            }
            .pm-pdf-total .k { font-size: 11px; font-weight: 900; letter-spacing: 0.04em; text-transform: uppercase; color: #0f172a !important; }
            .pm-pdf-total .v { margin-top: 6px; font-size: 20px; font-weight: 900; color: #0f172a !important; }
            .pm-pdf-section-title { margin-top: 16px; margin-bottom: 8px; font-size: 12px; font-weight: 900; text-transform: uppercase; color: #0f172a !important; }
            .pm-pdf-table { width: 100%; border-collapse: collapse; font-size: 11px; }
            .pm-pdf-table thead th {
                background: #e8f1ff !important;
                border: 1px solid #cbd5e1 !important;
                padding: 7px 10px !important;
                font-size: 10px !important;
                font-weight: 900 !important;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: #0f172a !important;
            }
            .pm-pdf-table tbody td {
                border: 1px solid #cbd5e1 !important;
                padding: 12px 10px !important;
                vertical-align: middle;
                color: #0f172a !important;
            }
            .pm-pdf-table td.num, .pm-pdf-table th.num { text-align: right; white-space: nowrap; }
            .pm-pdf-table td.empty { text-align: center; color: #64748b !important; padding: 16px 10px !important; }
            .pm-pdf-table tr { page-break-inside: avoid; }
            .pm-pdf-table tr.pm-pdf-subrow td {
                background: #f1f5f9 !important;
                font-weight: 900 !important;
                padding: 9px 10px !important;
            }
            .pm-pdf-motor { display: flex; align-items: center; gap: 10px; }
            .pm-pdf-dot { width: 10px; height: 10px; border-radius: 999px; flex: 0 0 10px; }
            .pm-pdf-motor .plate { font-weight: 900; }
            .pm-pdf-motor .model { margin-top: 1px; font-size: 10px; font-weight: 700; color: #475569 !important; }
            .pm-pdf-photo-wrap { margin-top: 16px; }
            .pm-pdf-photo-title { margin-bottom: 8px; font-size: 12px; font-weight: 900; text-transform: uppercase; color: #0f172a !important; }
            .pm-pdf-photo {
                width: 100%;
                max-width: 90mm;
                height: auto;
                border: 1px solid #cbd5e1 !important;
                border-radius: 10px;
                display: block;
            }
            .pm-pdf-photo-empty {
                width: 100%;
                max-width: 90mm;
                border: 1px solid #cbd5e1 !important;
                border-radius: 10px;
                padding: 18px 14px;
                color: #64748b !important;
                font-size: 11px;
                text-align: center;
            }
            .pm-pdf-footer {
                position: fixed;
                left: auto;
                right: 10mm;
                bottom: 6mm;
                padding-top: 0;
                border-top: 0;
                font-size: 10px;
                color: #64748b !important;
                display: flex;
                justify-content: flex-end;
                gap: 10px;
                background: transparent;
            }
            .pm-pdf-footer > :first-child { display: none !important; }
            .pm-pdf-page::after { content: "Halaman " counter(page); }
        }

        .employee-ui {
            --ui-border: 1px solid rgba(15, 23, 42, 0.10);
            --ui-radius: 16px;
            --ui-shadow: 0 10px 26px rgba(16, 24, 40, 0.08);
        }

        .employee-ui .bg-white.border.rounded-3,
        .employee-ui .border.rounded-3 {
            border: var(--ui-border) !important;
            border-radius: var(--ui-radius) !important;
            box-shadow: var(--ui-shadow);
        }

        .employee-ui label.form-label {
            background: #0F172A;
            color: #fff;
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.2px;
            margin-bottom: 0.35rem;
        }

        .employee-ui .bg-white.border.rounded-3 > h2,
        .employee-ui .bg-white.border.rounded-3 > h3 {
            background: #0F172A;
            color: #fff;
            padding: 0.35rem 0.65rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            font-weight: 800;
            letter-spacing: 0.2px;
        }

        .employee-ui .form-control,
        .employee-ui .form-select {
            border-radius: 12px;
            padding-top: 0.55rem;
            padding-bottom: 0.55rem;
        }

        .employee-ui .form-control:focus,
        .employee-ui .form-select:focus {
            border-color: rgba(214, 177, 107, 0.70);
            box-shadow: 0 0 0 0.2rem rgba(214, 177, 107, 0.18);
        }

        .employee-ui .btn {
            border-radius: 12px;
            font-weight: 700;
        }

        .employee-ui .table {
            border-color: #0F172A;
        }

        .employee-ui .table thead th {
            background: #0F172A;
            color: #fff;
            vertical-align: middle;
        }

        .employee-ui .table tbody tr:hover {
            background: rgba(0,0,0,0.03);
        }

        .employee-ui .filter-bar {
            border-color: rgba(255,255,255,0.35) !important;
        }

        .employee-ui .filter-bar label.form-label {
            background: transparent;
            color: #fff;
            padding: 0;
            border-radius: 0;
            display: block;
            font-weight: 800;
            margin-bottom: 0.35rem;
        }

        .employee-ui .bg-dark.border.rounded-3 {
            border-color: rgba(255,255,255,0.35) !important;
        }

        .ktp-photo {
            width: 100%;
            height: 520px;
            object-fit: contain;
            background: #f8f9fa;
            display: block;
        }

        @media (max-width: 991.98px) {
            .topbar .container-fluid {
                justify-content: space-between !important;
            }
        }

        @media (max-width: 575.98px) {
            .form-control,
            .form-select {
                font-size: 16px;
            }

            .app-shell main.container-fluid {
                padding-top: 0.9rem !important;
                padding-bottom: 0.9rem !important;
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }

            .app-shell h1.h4 {
                font-size: 1.05rem;
            }

            .app-shell h2.h6 {
                font-size: 0.95rem;
            }

            .btn {
                min-height: 44px;
            }

            .row.g-2.align-items-end .d-flex.gap-2 {
                flex-direction: column;
            }

            .row.g-2.align-items-end .d-flex.gap-2 .btn,
            .row.g-2.align-items-end .d-flex.gap-2 a.btn {
                width: 100%;
            }

            .ktp-photo {
                height: 320px;
            }
        }

        @media (min-width: 576px) and (max-width: 991.98px) {
            .ktp-photo {
                height: 420px;
            }
        }

        .premium-mobility.lainnya-ui,
        .premium-mobility.employee-ui {
            background: #F8FAFC !important;
        }

        .premium-mobility.lainnya-ui label.form-label,
        .premium-mobility.employee-ui label.form-label {
            background: transparent !important;
            color: #374151 !important;
            padding: 0 !important;
            border-radius: 0 !important;
            display: block !important;
            font-weight: 600 !important;
            letter-spacing: 0 !important;
        }

        .premium-mobility.lainnya-ui .bg-white.border.rounded-3,
        .premium-mobility.lainnya-ui .border.rounded-3,
        .premium-mobility.employee-ui .bg-white.border.rounded-3,
        .premium-mobility.employee-ui .border.rounded-3 {
            background: #FFFFFF !important;
            border: 1px solid #E5E7EB !important;
            border-radius: 16px !important;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 6px 18px rgba(16, 24, 40, 0.06);
        }

    </style>
</head>
<body class="<?= htmlspecialchars(implode(' ', $bodyClasses)) ?>">
<?php if ($user): ?>
<?php
    $role = (string)($user['role'] ?? '');
    $navLinks = [];
    if ($role === 'admin') {
        $navLinks[] = ['/pegi/admin/dashboard.php?view=master_board', 'Master Board', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7l8-4 8 4-8 4-8-4Z" stroke="currentColor" stroke-width="1.9"/><path d="M4 7v10l8 4 8-4V7" stroke="currentColor" stroke-width="1.9"/></svg>'];
        $navLinks[] = ['/pegi/admin/dashboard.php', 'Dashboard', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 13.2V21h6v-6h4v6h6v-7.8a2 2 0 0 0-.7-1.5l-7-6a2 2 0 0 0-2.6 0l-7 6a2 2 0 0 0-.7 1.5Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>'];
        $navLinks[] = ['/pegi/admin/dashboard.php?view=detail', 'Detail', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.9"/><path d="M8 8h8M8 12h8M8 16h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>'];
        $navLinks = array_merge($navLinks, [
            ['/pegi/admin/dashboard.php?view=pengeluaran', 'Pengeluaran', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2v20" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M17 6H9.8a3.2 3.2 0 0 0 0 6.4H14.2a3.2 3.2 0 0 1 0 6.4H7" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>'],
            ['/pegi/admin/cashflow/harian.php', 'Cashflow', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 19V5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M4 19h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M8 15l3-4 3 2 4-6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>'],
            ['/pegi/admin/users.php', 'Manajemen User', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="1.9"/><path d="M22 21v-2a4 4 0 0 0-3-3.85" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>'],
        ]);
    } elseif ($role === 'employee') {
        $navLinks[] = ['/pegi/user/transactions.php', 'Transaksi', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.9"/><path d="M8 8h8M8 12h8M8 16h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>'];
        $navLinks[] = ['/pegi/user/rentals.php', 'Monitoring Sewa', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 21s8-4 8-10V5l-8-3-8 3v6c0 6 8 10 8 10Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M9 12l2 2 4-5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>'];
        $navLinks[] = ['/pegi/admin/transaction_detail.php', 'Data Konsumen', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.9"/><path d="M8 8h8M8 12h8M8 16h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>'];
        $navLinks[] = ['/pegi/admin/washing_expenses.php', 'Operasional', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 1v22" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M17 5H9.8a3.2 3.2 0 0 0 0 6.4H14.2a3.2 3.2 0 0 1 0 6.4H7" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>'];
        $navLinks[] = ['/pegi/user/motors.php', 'Data Motor', '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 16l1.5-6A3 3 0 0 1 9.4 8h5.2a3 3 0 0 1 2.9 2L19 16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM17 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z" stroke="currentColor" stroke-width="1.9"/></svg>'];
    }
?>
<div class="d-flex app-shell">
    <aside class="sidebar bg-dark text-white p-3 d-none d-lg-block">
        <div class="fw-bold mb-3"><?= htmlspecialchars(APP_NAME) ?></div>
        <nav class="nav flex-column">
            <?php foreach ($navLinks as $item): ?>
                <?php
                    $navHref = (string)($item[0] ?? '');
                    $navLabel = (string)($item[1] ?? '');
                    $navIcon = (string)($item[2] ?? '');
                ?>
                <a class="nav-link <?= nav_is_active_href($navHref, $path, $queryParams) ? 'active' : '' ?>" href="<?= htmlspecialchars($navHref) ?>">
                    <span class="nav-ico"><?= $navIcon ?></span>
                    <span><?= htmlspecialchars($navLabel) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="offcanvas offcanvas-start bg-dark text-white d-lg-none" tabindex="-1" id="pegiSidebarOffcanvas" aria-labelledby="pegiSidebarOffcanvasLabel">
        <div class="offcanvas-header">
            <div class="fw-bold" id="pegiSidebarOffcanvasLabel"><?= htmlspecialchars(APP_NAME) ?></div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body pt-0">
            <nav class="nav flex-column">
                <?php foreach ($navLinks as $item): ?>
                    <?php
                        $navHref = (string)($item[0] ?? '');
                        $navLabel = (string)($item[1] ?? '');
                        $navIcon = (string)($item[2] ?? '');
                    ?>
                    <a class="nav-link <?= nav_is_active_href($navHref, $path, $queryParams) ? 'active' : '' ?>" href="<?= htmlspecialchars($navHref) ?>">
                        <span class="nav-ico"><?= $navIcon ?></span>
                        <span><?= htmlspecialchars($navLabel) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>

    <div class="flex-grow-1 d-flex flex-column">
        <div class="topbar border-bottom">
            <div class="container-fluid py-2 d-flex align-items-center justify-content-end">
                <div class="d-flex align-items-center gap-2 me-auto d-lg-none">
                    <button class="btn btn-sm btn-primary pm-menu-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#pegiSidebarOffcanvas" aria-controls="pegiSidebarOffcanvas">Menu</button>
                    <span class="fw-bold"><?= htmlspecialchars(APP_NAME) ?></span>
                </div>
                <span class="text-white-50 small me-3"><?= htmlspecialchars(($user['name'] ?? '-') . ' (' . ($user['role'] ?? '-') . ')') ?></span>
                <a class="btn btn-sm btn-outline-secondary" href="/pegi/logout.php">Logout</a>
            </div>
        </div>
        <main class="container-fluid py-4 flex-grow-1">
            <div>
<?php else: ?>
<main class="<?= $isAuthPage ? 'container-fluid p-0' : 'container py-4' ?>">
    <div>
<?php endif; ?>
