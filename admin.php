<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$currentAdmin = current_user();
$tab = (string) ($_GET['tab'] ?? 'books');
if (!in_array($tab, ['books', 'users', 'settings'], true)) {
    $tab = 'books';
}

$books = read_json_file('books.json', []);
$users = read_json_file('users.json', []);
$settings = get_site_settings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sessão expirada. Tente novamente.');
        header('Location: admin.php?tab=' . urlencode($tab));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    // Ações em livros
    if (in_array($action, ['book_status', 'book_featured', 'book_delete'], true)) {
        $bookId = (string) ($_POST['book_id'] ?? '');
        $newBooks = [];
        $changed = false;

        foreach ($books as $item) {
            if (($item['id'] ?? '') === $bookId) {
                $changed = true;
                if ($action === 'book_delete') {
                    delete_book_text_file((string) $item['file_name']);
                    continue;
                }
                if ($action === 'book_status') {
                    $newStatus = (string) ($_POST['status'] ?? 'published');
                    if (in_array($newStatus, ['published', 'pending', 'hidden'], true)) {
                        $item['status'] = $newStatus;
                    }
                }
                if ($action === 'book_featured') {
                    $item['featured'] = empty($item['featured']);
                }
            }
            $newBooks[] = $item;
        }

        if ($changed) {
            write_json_file('books.json', $newBooks);
            set_flash('success', 'Ação aplicada ao livro com sucesso.');
        }
        header('Location: admin.php?tab=books');
        exit;
    }

    // Ações em usuários
    if (in_array($action, ['user_status', 'user_role', 'user_delete'], true)) {
        $targetUserId = (string) ($_POST['user_id'] ?? '');
        if ($targetUserId === $currentAdmin['id']) {
            set_flash('warning', 'Você não pode alterar ou excluir a própria conta logada.');
            header('Location: admin.php?tab=users');
            exit;
        }

        $newUsers = [];
        $changed = false;
        foreach ($users as $u) {
            if (($u['id'] ?? '') === $targetUserId) {
                $changed = true;
                if ($action === 'user_delete') {
                    continue;
                }
                if ($action === 'user_status') {
                    $u['status'] = (($u['status'] ?? 'active') === 'active') ? 'suspended' : 'active';
                }
                if ($action === 'user_role') {
                    $u['role'] = (($u['role'] ?? 'author') === 'admin') ? 'author' : 'admin';
                }
            }
            $newUsers[] = $u;
        }

        if ($changed) {
            write_json_file('users.json', $newUsers);
            set_flash('success', 'Usuário atualizado com sucesso.');
        }
        header('Location: admin.php?tab=users');
        exit;
    }

    // Configurações do site
    if ($action === 'save_settings') {
        $siteName = trim((string) ($_POST['site_name'] ?? 'Biblioteca de César'));
        $siteTagline = trim((string) ($_POST['site_tagline'] ?? ''));
        $requireApproval = isset($_POST['require_approval']);
        $allowRegistration = isset($_POST['allow_registration']);

        if ($siteName === '') {
            $siteName = 'Biblioteca de César';
        }

        $newSettings = [
            'site_name' => $siteName,
            'site_tagline' => $siteTagline,
            'require_approval' => $requireApproval,
            'allow_registration' => $allowRegistration,
        ];
        write_json_file('settings.json', $newSettings);
        set_flash('success', 'Configurações do site atualizadas!');
        header('Location: admin.php?tab=settings');
        exit;
    }
}

$totalBooks = count($books);
$publishedCount = count(array_filter($books, static fn(array $b): bool => ($b['status'] ?? 'published') === 'published'));
$pendingCount = count(array_filter($books, static fn(array $b): bool => ($b['status'] ?? 'published') === 'pending'));
$totalUsers = count($users);
$totalViews = array_sum(array_map(static fn(array $b): int => (int) ($b['views'] ?? 0), $books));

usort($books, static fn(array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

$pageTitle = 'Painel Admin';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="section-head">
        <h2>Painel de Administração</h2>
        <span class="user-pill">Admin: <?= e((string) $currentAdmin['username']) ?></span>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <span>Total de Livros</span>
            <strong><?= $totalBooks ?></strong>
        </div>
        <div class="stat-card">
            <span>Publicados</span>
            <strong><?= $publishedCount ?></strong>
        </div>
        <div class="stat-card">
            <span>Aguardando Aprovação</span>
            <strong><?= $pendingCount ?></strong>
        </div>
        <div class="stat-card">
            <span>Usuários</span>
            <strong><?= $totalUsers ?></strong>
        </div>
        <div class="stat-card">
            <span>Total de Leituras</span>
            <strong><?= $totalViews ?></strong>
        </div>
    </div>

    <nav class="tabs-nav" aria-label="Seções do painel">
        <a href="admin.php?tab=books" class="tab-link <?= $tab === 'books' ? 'active' : '' ?>">Gerenciar Livros</a>
        <a href="admin.php?tab=users" class="tab-link <?= $tab === 'users' ? 'active' : '' ?>">Gerenciar Usuários</a>
        <a href="admin.php?tab=settings" class="tab-link <?= $tab === 'settings' ? 'active' : '' ?>">Configurações do Site</a>
    </nav>

    <?php if ($tab === 'books'): ?>
        <div class="card table-responsive">
            <?php if (empty($books)): ?>
                <p>Nenhum livro cadastrado ainda.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Livro</th>
                            <th>Autor</th>
                            <th>Status</th>
                            <th>Leituras</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                            <?php $status = (string) ($book['status'] ?? 'published'); ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $book['title']) ?></strong>
                                    <?php if (!empty($book['featured'])): ?>
                                        <span class="featured-badge">Destaque</span>
                                    <?php endif; ?>
                                    <br>
                                    <small style="color: var(--text-light);">
                                        <?= e((string) ($book['genre'] ?? 'Outro')) ?> &bull; <?= e((string) $book['file_name']) ?>
                                    </small>
                                </td>
                                <td><?= e((string) ($book['author_name'] ?? 'Anônimo')) ?></td>
                                <td>
                                    <span class="status-pill status-<?= e($status) ?>">
                                        <?php
                                        echo match ($status) {
                                            'published' => 'Publicado',
                                            'pending' => 'Pendente',
                                            'hidden' => 'Oculto',
                                            default => $status,
                                        };
                                        ?>
                                    </span>
                                </td>
                                <td><?= (int) ($book['views'] ?? 0) ?></td>
                                <td>
                                    <div class="inline-actions">
                                        <a href="ler.php?id=<?= urlencode((string) $book['id']) ?>" class="btn btn-ghost btn-sm">Ler</a>
                                        <a href="publicar.php?edit=<?= urlencode((string) $book['id']) ?>" class="btn btn-secondary btn-sm">Editar</a>

                                        <?php if ($status !== 'published'): ?>
                                            <form method="post" action="admin.php?tab=books" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="book_status">
                                                <input type="hidden" name="book_id" value="<?= e((string) $book['id']) ?>">
                                                <input type="hidden" name="status" value="published">
                                                <button type="submit" class="btn btn-primary btn-sm">Publicar</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="admin.php?tab=books" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="book_status">
                                                <input type="hidden" name="book_id" value="<?= e((string) $book['id']) ?>">
                                                <input type="hidden" name="status" value="hidden">
                                                <button type="submit" class="btn btn-ghost btn-sm">Ocultar</button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="post" action="admin.php?tab=books" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="book_featured">
                                            <input type="hidden" name="book_id" value="<?= e((string) $book['id']) ?>">
                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                <?= !empty($book['featured']) ? 'Remover Destaque' : 'Destacar' ?>
                                            </button>
                                        </form>

                                        <form method="post" action="admin.php?tab=books" onsubmit="return confirm('Excluir este livro e seu arquivo .txt permanentemente?');" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="book_delete">
                                            <input type="hidden" name="book_id" value="<?= e((string) $book['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    <?php elseif ($tab === 'users'): ?>
        <div class="card table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Usuário</th>
                        <th>Nome de Exibição</th>
                        <th>Papel</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php
                        $uStatus = (string) ($u['status'] ?? 'active');
                        $uRole = (string) ($u['role'] ?? 'author');
                        $isSelf = ($u['id'] ?? '') === $currentAdmin['id'];
                        ?>
                        <tr>
                            <td><strong><?= e((string) $u['username']) ?></strong></td>
                            <td><?= e((string) $u['display_name']) ?></td>
                            <td><?= $uRole === 'admin' ? 'Administrador' : 'Autor' ?></td>
                            <td>
                                <span class="status-pill status-<?= e($uStatus) ?>">
                                    <?= $uStatus === 'active' ? 'Ativo' : 'Suspenso' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isSelf): ?>
                                    <small style="color: var(--text-light);">Conta atual</small>
                                <?php else: ?>
                                    <div class="inline-actions">
                                        <form method="post" action="admin.php?tab=users" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="user_status">
                                            <input type="hidden" name="user_id" value="<?= e((string) $u['id']) ?>">
                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                <?= $uStatus === 'active' ? 'Suspender' : 'Ativar' ?>
                                            </button>
                                        </form>

                                        <form method="post" action="admin.php?tab=users" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="user_role">
                                            <input type="hidden" name="user_id" value="<?= e((string) $u['id']) ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm">
                                                <?= $uRole === 'admin' ? 'Tornar Autor' : 'Tornar Admin' ?>
                                            </button>
                                        </form>

                                        <form method="post" action="admin.php?tab=users" onsubmit="return confirm('Excluir este usuário?');" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="user_delete">
                                            <input type="hidden" name="user_id" value="<?= e((string) $u['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Excluir</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <div class="card" style="max-width: 680px;">
            <form method="post" action="admin.php?tab=settings">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_settings">

                <div class="form-group">
                    <label class="form-label" for="site_name">Nome da Biblioteca</label>
                    <input
                        type="text"
                        id="site_name"
                        name="site_name"
                        class="form-control"
                        value="<?= e((string) $settings['site_name']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="site_tagline">Descrição / Slogan</label>
                    <textarea
                        id="site_tagline"
                        name="site_tagline"
                        class="form-control"
                        rows="2"
                    ><?= e((string) $settings['site_tagline']) ?></textarea>
                </div>

                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                        <input type="checkbox" name="require_approval" <?= !empty($settings['require_approval']) ? 'checked' : '' ?>>
                        <span>Exigir aprovação do Admin antes de publicar novos livros no catálogo</span>
                    </label>
                </div>

                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                        <input type="checkbox" name="allow_registration" <?= !empty($settings['allow_registration']) ? 'checked' : '' ?>>
                        <span>Permitir que novos usuários criem contas</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">Salvar Configurações</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
