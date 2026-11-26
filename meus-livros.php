<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user = current_user();
$books = read_json_file('books.json', []);

// Exclusão de livro do próprio autor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verify_csrf()) {
        set_flash('error', 'Sessão expirada. Tente novamente.');
    } else {
        $targetId = (string) ($_POST['book_id'] ?? '');
        $updated = [];
        $deleted = false;
        foreach ($books as $item) {
            if (($item['id'] ?? '') === $targetId && (($item['author_id'] ?? '') === $user['id'] || is_admin())) {
                delete_book_text_file((string) $item['file_name']);
                $deleted = true;
                continue;
            }
            $updated[] = $item;
        }
        if ($deleted) {
            write_json_file('books.json', $updated);
            set_flash('success', 'Livro excluído com sucesso.');
        } else {
            set_flash('error', 'Não foi possível excluir o livro.');
        }
    }
    header('Location: meus-livros.php');
    exit;
}

$myBooks = array_values(array_filter($books, static function (array $b) use ($user): bool {
    return ($b['author_id'] ?? '') === $user['id'];
}));

usort($myBooks, static fn(array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

$pageTitle = 'Meus Livros';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="section-head">
        <h2>Meus Livros Publicados</h2>
        <a href="publicar.php" class="btn btn-primary btn-sm">+ Publicar Novo Livro</a>
    </div>

    <?php if (empty($myBooks)): ?>
        <div class="empty-state">
            <p>Você ainda não publicou nenhum livro na biblioteca.</p>
            <a href="publicar.php" class="btn btn-primary">Publicar meu primeiro livro</a>
        </div>
    <?php else: ?>
        <div class="card table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Gênero</th>
                        <th>Status</th>
                        <th>Leituras</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myBooks as $book): ?>
                        <?php $status = (string) ($book['status'] ?? 'published'); ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $book['title']) ?></strong><br>
                                <small style="color: var(--text-light);">
                                    Criado em <?= e(date('d/m/Y', strtotime((string) ($book['created_at'] ?? 'now')))) ?>
                                </small>
                            </td>
                            <td><?= e((string) ($book['genre'] ?? 'Outro')) ?></td>
                            <td>
                                <span class="status-pill status-<?= e($status) ?>">
                                    <?php
                                    echo match ($status) {
                                        'published' => 'Publicado',
                                        'pending' => 'Aguardando aprovação',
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
                                    <form method="post" action="meus-livros.php" onsubmit="return confirm('Tem certeza que deseja excluir este livro permanentemente?');" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="book_id" value="<?= e((string) $book['id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Excluir</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
