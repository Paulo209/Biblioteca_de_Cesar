<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Catálogo';
$siteSettings = get_site_settings();
$allBooks = read_json_file('books.json', []);

// Apenas livros publicados aparecem para leitura pública
$publishedBooks = array_values(array_filter($allBooks, static function (array $book): bool {
    return ($book['status'] ?? 'published') === 'published';
}));

$search = trim((string) ($_GET['q'] ?? ''));
$genreFilter = trim((string) ($_GET['genre'] ?? ''));

$filteredBooks = array_values(array_filter($publishedBooks, static function (array $book) use ($search, $genreFilter): bool {
    if ($genreFilter !== '' && ($book['genre'] ?? '') !== $genreFilter) {
        return false;
    }
    if ($search !== '') {
        $needle = safe_strtolower($search);
        $haystack = safe_strtolower(
            ($book['title'] ?? '') . ' ' . ($book['synopsis'] ?? '') . ' ' . ($book['author_name'] ?? '')
        );
        if (safe_strpos($haystack, $needle) === false) {
            return false;
        }
    }
    return true;
}));

// Ordena: destaques primeiro, depois mais recentes
usort($filteredBooks, static function (array $a, array $b): int {
    $featA = !empty($a['featured']) ? 1 : 0;
    $featB = !empty($b['featured']) ? 1 : 0;
    if ($featA !== $featB) {
        return $featB <=> $featA;
    }
    return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
});

$totalBooks = count($publishedBooks);
$totalViews = array_sum(array_map(static fn(array $b): int => (int) ($b['views'] ?? 0), $publishedBooks));

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <form method="get" action="index.php" class="filter-bar" id="catalogo">
        <div class="search-input">
            <input
                type="search"
                name="q"
                class="form-control"
                placeholder="Buscar por título, autor ou sinopse..."
                value="<?= e($search) ?>"
                aria-label="Buscar livros"
            >
        </div>
        <div class="genre-select">
            <select name="genre" class="form-control" aria-label="Filtrar por gênero">
                <option value="">Todos os gêneros</option>
                <?php foreach (book_genres() as $g): ?>
                    <option value="<?= e($g) ?>" <?= $genreFilter === $g ? 'selected' : '' ?>>
                        <?= e($g) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <?php if ($search !== '' || $genreFilter !== ''): ?>
            <a href="index.php" class="btn btn-ghost">Limpar</a>
        <?php endif; ?>
    </form>

    <div class="section-head">
        <h2>
            <?php if ($search !== '' || $genreFilter !== ''): ?>
                Resultados da busca (<?= count($filteredBooks) ?>)
            <?php else: ?>
                Livros Publicados
            <?php endif; ?>
        </h2>
    </div>

    <?php if (empty($filteredBooks)): ?>
        <div class="empty-state">
            <p>Nenhum livro encontrado com esses filtros.</p>
            <?php if (is_logged_in()): ?>
                <a href="publicar.php" class="btn btn-primary">Seja o primeiro a publicar!</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="books-grid">
            <?php foreach ($filteredBooks as $book): ?>
                <article class="book-card">
                    <div>
                        <div class="book-card-top">
                            <span class="genre-badge"><?= e((string) ($book['genre'] ?? 'Outro')) ?></span>
                            <?php if (!empty($book['featured'])): ?>
                                <span class="featured-badge">Destaque</span>
                            <?php endif; ?>
                        </div>
                        <h3>
                            <a href="ler.php?id=<?= urlencode((string) $book['id']) ?>">
                                <?= e((string) $book['title']) ?>
                            </a>
                        </h3>
                        <p class="book-synopsis">
                            <?= e((string) ($book['synopsis'] ?: 'Sem sinopse informada. Clique para abrir e ler a obra completa.')) ?>
                        </p>
                    </div>
                    <div>
                        <div class="book-card-footer">
                            <span>Por <strong><?= e((string) ($book['author_name'] ?? 'Anônimo')) ?></strong></span>
                            <span><?= (int) ($book['views'] ?? 0) ?> leituras</span>
                        </div>
                        <div style="margin-top: 12px;">
                            <a href="ler.php?id=<?= urlencode((string) $book['id']) ?>" class="btn btn-secondary btn-sm" style="width: 100%;">
                                Ler Livro
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
