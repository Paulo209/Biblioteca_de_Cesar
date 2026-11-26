<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $res = attempt_login($username, $password);
        if ($res['ok']) {
            set_flash('success', 'Bem-vindo de volta!');
            header('Location: ' . (is_admin() ? 'admin.php' : 'index.php'));
            exit;
        }
        $error = $res['error'] ?? 'Não foi possível entrar.';
    }
}

$pageTitle = 'Entrar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="auth-wrapper card">
        <h1>Entrar na Biblioteca</h1>
        <p class="auth-subtitle">Acesse sua conta para publicar, editar seus livros ou administrar o site.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" style="margin-bottom: 16px;">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="username">Usuário</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    value="<?= e($username) ?>"
                    required
                    autofocus
                    placeholder="Seu nome de usuário"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Senha</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                    placeholder="Sua senha"
                >
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Entrar</button>
        </form>

        <p style="margin-top: 18px; text-align: center; font-size: 0.9rem; color: var(--text-muted);">
            Ainda não tem conta? <a href="cadastro.php">Criar conta gratuita</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
