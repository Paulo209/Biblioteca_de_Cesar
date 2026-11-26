<?php
declare(strict_types=1);

$siteSettings = get_site_settings();
$user = current_user();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$pageTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' — ' . $siteSettings['site_name']
    : $siteSettings['site_name'];
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('bdc_site_theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Lora:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php if ($currentPage === 'ler.php'): ?>
        <div class="reading-progress-bar" id="readingProgressBar" aria-hidden="true"></div>
    <?php endif; ?>

    <header class="site-header">
        <div class="container header-inner">
            <a href="index.php" class="brand" aria-label="<?= e((string) $siteSettings['site_name']) ?>">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                        <path d="M8 7h8"/>
                        <path d="M8 11h6"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong><?= e((string) $siteSettings['site_name']) ?></strong>
                    <small>Leitura Livre &amp; Autores Amadores</small>
                </span>
            </a>

            <button class="nav-toggle" id="navToggle" type="button" aria-label="Abrir menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>

            <nav class="main-nav" id="mainNav" aria-label="Navegação principal">
                <button type="button" id="themeToggle" class="theme-toggle-btn" aria-label="Alternar modo escuro" title="Alternar modo escuro">
                    <svg class="theme-icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2"></path>
                        <path d="M12 20v2"></path>
                        <path d="m4.93 4.93 1.41 1.41"></path>
                        <path d="m17.66 17.66 1.41 1.41"></path>
                        <path d="M2 12h2"></path>
                        <path d="M20 12h2"></path>
                        <path d="m6.34 17.66-1.41 1.41"></path>
                        <path d="m19.07 4.93-1.41 1.41"></path>
                    </svg>
                    <svg class="theme-icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                    </svg>
                </button>
                <a href="index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Catálogo</a>
                <?php if ($user !== null): ?>
                    <a href="publicar.php" class="nav-link <?= $currentPage === 'publicar.php' ? 'active' : '' ?>">Publicar Livro</a>
                    <a href="meus-livros.php" class="nav-link <?= $currentPage === 'meus-livros.php' ? 'active' : '' ?>">Meus Livros</a>
                    <?php if (is_admin()): ?>
                        <a href="admin.php" class="nav-link nav-link-admin <?= $currentPage === 'admin.php' ? 'active' : '' ?>">
                            <span class="badge-dot" aria-hidden="true"></span>Admin
                        </a>
                    <?php endif; ?>
                    <div class="nav-user">
                        <span class="user-pill" title="Conectado como <?= e((string) $user['username']) ?>">
                            <?= e((string) $user['display_name']) ?>
                        </span>
                        <a href="logout.php" class="btn btn-ghost btn-sm">Sair</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="nav-link <?= $currentPage === 'login.php' ? 'active' : '' ?>">Entrar</a>
                    <?php if (!empty($siteSettings['allow_registration'])): ?>
                        <a href="cadastro.php" class="btn btn-primary btn-sm">Criar Conta</a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="site-main">
        <?php if (!empty($flashes)): ?>
            <div class="container flash-stack" aria-live="polite">
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> animate-fade-in">
                        <span><?= e($flash['message']) ?></span>
                        <button type="button" class="alert-close" aria-label="Fechar aviso">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
