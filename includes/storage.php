<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('DATA_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'data');
define('BOOKS_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'books');

/**
 * Garante que os diretórios de dados e livros existam e estejam protegidos.
 */
function ensure_storage_directories(): void
{
    foreach ([DATA_PATH, BOOKS_PATH] as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    $htaccessContent = "Require all denied\nDeny from all\n";
    foreach ([DATA_PATH . DIRECTORY_SEPARATOR . '.htaccess', BOOKS_PATH . DIRECTORY_SEPARATOR . '.htaccess'] as $htaccess) {
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, $htaccessContent);
        }
    }
}

/**
 * Lê um arquivo JSON com segurança usando lock compartilhado.
 *
 * @return array<int|string, mixed>
 */
function read_json_file(string $filename, array $default = []): array
{
    ensure_storage_directories();
    $path = DATA_PATH . DIRECTORY_SEPARATOR . $filename;

    if (!file_exists($path)) {
        write_json_file($filename, $default);
        return $default;
    }

    $handle = fopen($path, 'rb');
    if ($handle === false) {
        return $default;
    }

    flock($handle, LOCK_SH);
    $content = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    if ($content === false || trim($content) === '') {
        return $default;
    }

    $decoded = json_decode($content, true);
    return is_array($decoded) ? $decoded : $default;
}

/**
 * Escreve um array em arquivo JSON com lock exclusivo.
 */
function write_json_file(string $filename, array $data): bool
{
    ensure_storage_directories();
    $path = DATA_PATH . DIRECTORY_SEPARATOR . $filename;

    $handle = fopen($path, 'cb+');
    if ($handle === false) {
        return false;
    }

    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return false;
    }

    ftruncate($handle, 0);
    rewind($handle);
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $ok = $encoded !== false && fwrite($handle, $encoded) !== false;
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    return $ok;
}

/**
 * Salva o conteúdo .txt de um livro no disco.
 */
function save_book_text_file(string $fileName, string $content): bool
{
    ensure_storage_directories();
    $safeName = basename($fileName);
    $path = BOOKS_PATH . DIRECTORY_SEPARATOR . $safeName;
    return file_put_contents($path, $content, LOCK_EX) !== false;
}

/**
 * Lê o conteúdo .txt de um livro do disco.
 */
function read_book_text_file(string $fileName): string
{
    $safeName = basename($fileName);
    $path = BOOKS_PATH . DIRECTORY_SEPARATOR . $safeName;
    if (!file_exists($path)) {
        return '';
    }
    $content = file_get_contents($path);
    return $content !== false ? $content : '';
}

/**
 * Remove o arquivo .txt de um livro do disco.
 */
function delete_book_text_file(string $fileName): void
{
    $safeName = basename($fileName);
    $path = BOOKS_PATH . DIRECTORY_SEPARATOR . $safeName;
    if (file_exists($path)) {
        @unlink($path);
    }
}
