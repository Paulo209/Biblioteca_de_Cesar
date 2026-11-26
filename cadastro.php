<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$settings = get_site_settings();
if (empty($settings['allow_registration'])) {
    set_flash('warning', 'O cadastro de novas contas está temporariamente desativado pelo administrador.');
    header('Location: login.php');
    exit;
}

$error = '';
$username = '';
$displayName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if ($password !== $confirm) {
            $error = 'As senhas digitadas não coincidem.';
        } else {
            $res = register_user($username, $displayName, $email, $password);
            if ($res['ok']) {
                set_flash('success', 'Conta criada com sucesso! Você já pode publicar seus livros.');
                header('Location: publicar.php');
                exit;
            }
            $error = $res['error'] ?? 'Não foi possível criar a conta.';
        }
    }
}

$pageTitle = 'Criar Conta';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="auth-wrapper card">
        <h1>Criar Conta de Autor</h1>
        <p class="auth-subtitle">Crie sua conta gratuitamente para publicar seus livros em formato .txt com tags HTML.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" style="margin-bottom: 16px;">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="cadastro.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="username">Nome de usuário (login)</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    value="<?= e($username) ?>"
                    required
                    placeholder="ex: maria_silva"
                >
                <small class="form-hint">3 a 30 caracteres (letras, números, ponto, traço ou underline).</small>
            </div>

            <div class="form-group">
                <label class="form-label" for="display_name">Nome de autor (exibido nos livros)</label>
                <input
                    type="text"
                    id="display_name"
                    name="display_name"
                    class="form-control"
                    value="<?= e($displayName) ?>"
                    required
                    placeholder="ex: Maria Silva"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="email">E-mail (opcional)</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="<?= e($email) ?>"
                    placeholder="voce@exemplo.com"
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
                    minlength="6"
                    placeholder="Mínimo 6 caracteres"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirm">Confirmar senha</label>
                <input
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    class="form-control"
                    required
                    minlength="6"
                    placeholder="Repita a senha"
                >
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Criar Conta</button>
        </form>

        <p style="margin-top: 18px; text-align: center; font-size: 0.9rem; color: var(--text-muted);">
            Já tem conta? <a href="login.php">Entrar</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
