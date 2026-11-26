<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$bookId = trim((string) ($_GET['id'] ?? ''));
$books = read_json_file('books.json', []);
$bookIndex = null;
$book = null;

foreach ($books as $idx => $item) {
    if (($item['id'] ?? '') === $bookId) {
        $bookIndex = $idx;
        $book = $item;
        break;
    }
}

$currentUser = current_user();
$isOwnerOrAdmin = $book !== null && $currentUser !== null && (
    is_admin() || ($book['author_id'] ?? '') === $currentUser['id']
);

if ($book === null || (($book['status'] ?? 'published') !== 'published' && !$isOwnerOrAdmin)) {
    set_flash('error', 'Livro não encontrado ou indisponível no momento.');
    header('Location: index.php');
    exit;
}

// Download do arquivo .txt original
if (isset($_GET['download']) && $_GET['download'] === '1') {
    $rawTxt = read_book_text_file((string) $book['file_name']);
    $downloadName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $book['title']) ?: 'livro';
    header('Content-Type: text/plain; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . strtolower(trim($downloadName, '-')) . '.txt"');
    echo $rawTxt;
    exit;
}

// Incrementa contagem de leituras (uma vez por sessão por livro)
if (($book['status'] ?? 'published') === 'published') {
    $_SESSION['viewed_books'] = $_SESSION['viewed_books'] ?? [];
    if (!in_array($bookId, $_SESSION['viewed_books'], true)) {
        $_SESSION['viewed_books'][] = $bookId;
        $books[$bookIndex]['views'] = (int) ($books[$bookIndex]['views'] ?? 0) + 1;
        $book['views'] = $books[$bookIndex]['views'];
        write_json_file('books.json', $books);
    }
}

$rawContent = read_book_text_file((string) $book['file_name']);
$renderedHtml = sanitize_book_html($rawContent);
$pageTitle = (string) $book['title'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="reader-layout">
        <div class="reader-shell">
            <article class="reader-paper theme-light" id="readerPaper">
                <header class="reader-meta-header">
                    <span class="genre-badge"><?= e((string) ($book['genre'] ?? 'Outro')) ?></span>
                    <?php if (($book['status'] ?? 'published') !== 'published'): ?>
                        <span class="status-pill status-pending">Status: <?= e((string) $book['status']) ?></span>
                    <?php endif; ?>
                    <div class="reader-meta-info">
                        <span>Autor: <strong><?= e((string) ($book['author_name'] ?? 'Anônimo')) ?></strong></span>
                        <span>&bull;</span>
                        <span>Publicado em <?= e(date('d/m/Y', strtotime((string) ($book['created_at'] ?? 'now')))) ?></span>
                        <span>&bull;</span>
                        <span><?= (int) ($book['views'] ?? 0) ?> leituras</span>
                    </div>
                </header>

                <div class="book-content" id="bookContent">
                    <?php if ($renderedHtml !== ''): ?>
                        <?= $renderedHtml ?>
                    <?php else: ?>
                        <p><em>Este livro ainda não possui conteúdo.</em></p>
                    <?php endif; ?>
                </div>
            </article>
        </div>

        <aside class="reader-sidebar" aria-label="Configurações de leitura">
            <a href="index.php" class="btn btn-ghost btn-sm" style="width: 100%; margin-bottom: 16px;">&larr; Voltar ao catálogo</a>

            <div class="reader-sidebar-group">
                <span class="reader-sidebar-label">Tamanho da fonte</span>
                <div class="reader-sidebar-row">
                    <button type="button" id="fontDecrease" class="btn btn-ghost btn-sm" title="Diminuir fonte">A-</button>
                    <button type="button" id="fontIncrease" class="btn btn-ghost btn-sm" title="Aumentar fonte">A+</button>
                </div>
            </div>

            <div class="reader-sidebar-group">
                <span class="reader-sidebar-label">Tema da página</span>
                <div class="reader-sidebar-stack">
                    <button type="button" data-reader-theme="light" class="btn btn-ghost btn-sm">Claro</button>
                    <button type="button" data-reader-theme="sepia" class="btn btn-ghost btn-sm">Sépia</button>
                    <button type="button" data-reader-theme="dark" class="btn btn-ghost btn-sm">Noturno</button>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
