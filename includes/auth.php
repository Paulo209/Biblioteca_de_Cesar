<?php
declare(strict_types=1);

/**
 * Gera ou retorna o token CSRF da sessão atual.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

/**
 * Retorna um campo hidden HTML com o token CSRF.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Valida o token CSRF enviado via POST.
 */
function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals((string) $_SESSION['csrf_token'], $submitted);
}

/**
 * Define uma mensagem flash na sessão.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retorna e limpa as mensagens flash da sessão.
 *
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Busca um usuário pelo ID.
 *
 * @return array<string, mixed>|null
 */
function find_user_by_id(string $userId): ?array
{
    $users = read_json_file('users.json', []);
    foreach ($users as $user) {
        if (($user['id'] ?? '') === $userId) {
            return $user;
        }
    }
    return null;
}

/**
 * Busca um usuário pelo nome de usuário (case-insensitive).
 *
 * @return array<string, mixed>|null
 */
function find_user_by_username(string $username): ?array
{
    $needle = safe_strtolower(trim($username));
    $users = read_json_file('users.json', []);
    foreach ($users as $user) {
        if (safe_strtolower((string) ($user['username'] ?? '')) === $needle) {
            return $user;
        }
    }
    return null;
}

/**
 * Retorna os dados do usuário logado atualmente ou null.
 *
 * @return array<string, mixed>|null
 */
function current_user(): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_string($userId) || $userId === '') {
        return null;
    }

    $user = find_user_by_id($userId);
    if ($user === null || ($user['status'] ?? 'active') !== 'active') {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? 'author') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Faça login para acessar esta página.');
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        set_flash('error', 'Acesso restrito ao administrador do site.');
        header('Location: index.php');
        exit;
    }
}

/**
 * Realiza login de usuário e retorna ['ok' => bool, 'error' => string].
 *
 * @return array{ok: bool, error?: string}
 */
function attempt_login(string $username, string $password): array
{
    $user = find_user_by_username($username);
    if ($user === null || !password_verify($password, (string) ($user['password_hash'] ?? ''))) {
        return ['ok' => false, 'error' => 'Usuário ou senha inválidos.'];
    }

    if (($user['status'] ?? 'active') !== 'active') {
        return ['ok' => false, 'error' => 'Esta conta está suspensa pelo administrador.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    return ['ok' => true];
}

/**
 * Registra uma nova conta de autor/leitor.
 *
 * @return array{ok: bool, error?: string, user?: array<string, mixed>}
 */
function register_user(string $username, string $displayName, string $email, string $password): array
{
    $username = trim($username);
    $displayName = trim($displayName);
    $email = trim($email);

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
        return ['ok' => false, 'error' => 'O nome de usuário deve ter entre 3 e 30 caracteres (letras, números, ".", "_" ou "-").'];
    }

    if (safe_strlen($displayName) < 2 || safe_strlen($displayName) > 60) {
        return ['ok' => false, 'error' => 'O nome de exibição deve ter entre 2 e 60 caracteres.'];
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Informe um e-mail válido ou deixe o campo em branco.'];
    }

    if (strlen($password) < 6) {
        return ['ok' => false, 'error' => 'A senha deve ter pelo menos 6 caracteres.'];
    }

    if (find_user_by_username($username) !== null) {
        return ['ok' => false, 'error' => 'Este nome de usuário já está em uso.'];
    }

    $users = read_json_file('users.json', []);
    $newUser = [
        'id' => 'usr_' . bin2hex(random_bytes(6)),
        'username' => $username,
        'display_name' => $displayName,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'author',
        'status' => 'active',
        'created_at' => date('c'),
    ];

    $users[] = $newUser;
    if (!write_json_file('users.json', $users)) {
        return ['ok' => false, 'error' => 'Erro ao salvar cadastro. Tente novamente.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $newUser['id'];

    return ['ok' => true, 'user' => $newUser];
}
