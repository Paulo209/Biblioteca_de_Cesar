<?php
declare(strict_types=1);
$siteSettings = get_site_settings();
?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div class="footer-brand">
                <strong><?= e((string) $siteSettings['site_name']) ?></strong>
                <p><?= e((string) $siteSettings['site_tagline']) ?></p>
            </div>
            <div class="footer-links">
                <a href="index.php">Catálogo</a>
                <a href="publicar.php">Publicar Livro</a>
                <?php if (is_admin()): ?>
                    <a href="admin.php">Painel Admin</a>
                <?php elseif (!is_logged_in()): ?>
                    <a href="login.php">Entrar</a>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <script src="assets/js/app.js"></script>
</body>
</html>
