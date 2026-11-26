<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user = current_user();
$settings = get_site_settings();
$books = read_json_file('books.json', []);

$editId = trim((string) ($_GET['edit'] ?? ''));
$editingBook = null;
$editingIndex = null;

if ($editId !== '') {
    foreach ($books as $idx => $item) {
        if (($item['id'] ?? '') === $editId) {
            if (!is_admin() && ($item['author_id'] ?? '') !== $user['id']) {
                set_flash('error', 'Você não tem permissão para editar este livro.');
                header('Location: meus-livros.php');
                exit;
            }
            $editingBook = $item;
            $editingIndex = $idx;
            break;
        }
    }
    if ($editingBook === null) {
        set_flash('error', 'Livro não encontrado.');
        header('Location: meus-livros.php');
        exit;
    }
}

$title = (string) ($editingBook['title'] ?? '');
$synopsis = (string) ($editingBook['synopsis'] ?? '');
$genre = (string) ($editingBook['genre'] ?? 'Ficção');
$content = $editingBook !== null
    ? read_book_text_file((string) $editingBook['file_name'])
    : "<h1>Título do Meu Livro</h1>\n<p>\nAqui vai a narrativa que vai virar um parágrafo.\n</p>";
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $synopsis = trim((string) ($_POST['synopsis'] ?? ''));
        $genre = trim((string) ($_POST['genre'] ?? 'Outro'));
        $content = (string) ($_POST['content'] ?? '');

        // Se um arquivo .txt foi enviado no formulário e o editor está vazio ou o usuário enviou um arquivo novo
        if (isset($_FILES['txt_file']) && ($_FILES['txt_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $uploadedName = (string) ($_FILES['txt_file']['name'] ?? '');
            $ext = strtolower(pathinfo($uploadedName, PATHINFO_EXTENSION));
            $size = (int) ($_FILES['txt_file']['size'] ?? 0);

            if ($ext !== 'txt') {
                $error = 'O arquivo enviado deve ter extensão .txt.';
            } elseif ($size > 2 * 1024 * 1024) {
                $error = 'O arquivo .txt deve ter no máximo 2 MB.';
            } elseif (trim($content) === '') {
                $fileData = file_get_contents((string) $_FILES['txt_file']['tmp_name']);
                if ($fileData !== false) {
                    $content = $fileData;
                }
            }
        }

        if ($error === '') {
            if (safe_strlen($title) < 2 || safe_strlen($title) > 120) {
                $error = 'O título deve ter entre 2 e 120 caracteres.';
            } elseif (!in_array($genre, book_genres(), true)) {
                $error = 'Selecione um gênero válido.';
            } elseif (trim($content) === '') {
                $error = 'O conteúdo do livro não pode estar vazio.';
            } else {
                if ($editingBook !== null && $editingIndex !== null) {
                    $fileName = (string) $editingBook['file_name'];
                    if (!save_book_text_file($fileName, $content)) {
                        $error = 'Erro ao salvar o arquivo .txt do livro.';
                    } else {
                        $books[$editingIndex]['title'] = $title;
                        $books[$editingIndex]['synopsis'] = $synopsis;
                        $books[$editingIndex]['genre'] = $genre;
                        $books[$editingIndex]['updated_at'] = date('c');
                        write_json_file('books.json', $books);

                        set_flash('success', 'Livro atualizado com sucesso!');
                        header('Location: ler.php?id=' . urlencode((string) $editingBook['id']));
                        exit;
                    }
                } else {
                    $bookId = 'bk_' . bin2hex(random_bytes(6));
                    $fileName = $bookId . '.txt';
                    $needsApproval = !empty($settings['require_approval']) && !is_admin();
                    $status = $needsApproval ? 'pending' : 'published';

                    if (!save_book_text_file($fileName, $content)) {
                        $error = 'Erro ao gravar o arquivo .txt do livro.';
                    } else {
                        $newBook = [
                            'id' => $bookId,
                            'title' => $title,
                            'synopsis' => $synopsis,
                            'genre' => $genre,
                            'author_id' => $user['id'],
                            'author_name' => $user['display_name'],
                            'file_name' => $fileName,
                            'status' => $status,
                            'featured' => false,
                            'views' => 0,
                            'created_at' => date('c'),
                            'updated_at' => date('c'),
                        ];
                        $books[] = $newBook;
                        write_json_file('books.json', $books);

                        if ($needsApproval) {
                            set_flash('warning', 'Livro enviado! Ele aguarda aprovação do administrador para aparecer no catálogo.');
                            header('Location: meus-livros.php');
                        } else {
                            set_flash('success', 'Livro publicado na biblioteca!');
                            header('Location: ler.php?id=' . urlencode($bookId));
                        }
                        exit;
                    }
                }
            }
        }
    }
}

$pageTitle = $editingBook !== null ? 'Editar Livro' : 'Publicar Livro';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="section-head">
        <h2><?= $editingBook !== null ? 'Editar Livro' : 'Publicar Novo Livro' ?></h2>
        <a href="meus-livros.php" class="btn btn-ghost btn-sm">Meus Livros</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" style="margin-bottom: 18px;">
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="publicar.php<?= $editingBook !== null ? '?edit=' . urlencode((string) $editingBook['id']) : '' ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="publish-grid">
            <div class="card">
                <div class="form-group">
                    <label class="form-label" for="title">Título do Livro</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        value="<?= e($title) ?>"
                        required
                        maxlength="120"
                        placeholder="Ex: Crônicas da Floresta Verde"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="genre">Gênero</label>
                    <select id="genre" name="genre" class="form-control">
                        <?php foreach (book_genres() as $g): ?>
                            <option value="<?= e($g) ?>" <?= $genre === $g ? 'selected' : '' ?>>
                                <?= e($g) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="synopsis">Sinopse (opcional)</label>
                    <textarea
                        id="synopsis"
                        name="synopsis"
                        class="form-control"
                        rows="2"
                        maxlength="320"
                        placeholder="Um resumo curto para despertar a curiosidade dos leitores..."
                    ><?= e($synopsis) ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="txtFileInput">Importar arquivo .txt (opcional)</label>
                    <input
                        type="file"
                        id="txtFileInput"
                        name="txt_file"
                        accept=".txt,text/plain"
                        class="form-control"
                    >
                    <small class="form-hint">Ao selecionar um arquivo .txt, o conteúdo será carregado no editor abaixo para revisão.</small>
                </div>

                <div class="form-group">
                    <label class="form-label" for="bookContentEditor">Conteúdo do Livro (texto com tags HTML)</label>
                    <div class="tag-chips" aria-label="Inserir tags HTML">
                        <button type="button" class="tag-chip" data-insert-tag="<h1>Título</h1>&#10;">&lt;h1&gt;</button>
                        <button type="button" class="tag-chip" data-insert-tag="<h2>Capítulo</h2>&#10;">&lt;h2&gt;</button>
                        <button type="button" class="tag-chip" data-insert-tag="<p>&#10;Escreva seu parágrafo aqui.&#10;</p>&#10;">&lt;p&gt;</button>
                        <button type="button" class="tag-chip" data-insert-tag="<strong>negrito</strong>">&lt;strong&gt;</button>
                        <button type="button" class="tag-chip" data-insert-tag="<em>itálico</em>">&lt;em&gt;</button>
                        <button type="button" class="tag-chip" data-insert-tag="<blockquote>Citação</blockquote>&#10;">&lt;blockquote&gt;</button>
                        <button type="button" class="tag-chip" data-insert-tag="<ul>&#10;  <li>Item 1</li>&#10;  <li>Item 2</li>&#10;</ul>&#10;">&lt;ul&gt;</button>
                        <button type="button" class="tag-chip" data-insert-tag="<hr>&#10;">&lt;hr&gt;</button>
                    </div>
                    <textarea
                        id="bookContentEditor"
                        name="content"
                        class="form-control form-control-mono"
                        rows="15"
                        required
                    ><?= e($content) ?></textarea>
                    <small class="form-hint">Aceita tags HTML padrão (<code>&lt;h1&gt;</code>, <code>&lt;p&gt;</code>, <code>&lt;strong&gt;</code>, <code>&lt;em&gt;</code>, <code>&lt;blockquote&gt;</code>, <code>&lt;ul&gt;</code>, <code>&lt;table&gt;</code>, <code>&lt;img&gt;</code>, etc.). Scripts são bloqueados por segurança.</small>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <?= $editingBook !== null ? 'Salvar Alterações' : 'Publicar Livro (.txt)' ?>
                </button>
            </div>

            <div>
                <div class="card">
                    <h3 style="margin-top: 0; font-family: var(--font-serif);">Pré-visualização ao vivo</h3>
                    <div class="preview-box book-content" id="livePreview"></div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
