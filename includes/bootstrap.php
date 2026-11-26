<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/sanitizer.php';
require_once __DIR__ . '/auth.php';

/**
 * Escapa texto para saída HTML segura.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function safe_strtolower(string $value): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

function safe_strlen(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function safe_strpos(string $haystack, string $needle): int|false
{
    return function_exists('mb_strpos') ? mb_strpos($haystack, $needle) : strpos($haystack, $needle);
}

/**
 * Lista padrão de gêneros literários da biblioteca.
 *
 * @return string[]
 */
function book_genres(): array
{
    return [
        'Ficção',
        'Fantasia',
        'Romance',
        'Mistério & Suspense',
        'Ficção Científica',
        'Contos & Crônicas',
        'Poesia',
        'Aventura',
        'Terror',
        'Não-ficção & Ensaios',
        'Outro',
    ];
}

/**
 * Retorna as configurações do site.
 *
 * @return array<string, mixed>
 */
function get_site_settings(): array
{
    $defaults = [
        'site_name' => 'Biblioteca de César',
        'site_tagline' => 'Um refúgio verde para ler e compartilhar livros amadores escritos em texto e HTML.',
        'require_approval' => false,
        'allow_registration' => true,
    ];

    $settings = read_json_file('settings.json', $defaults);
    return array_merge($defaults, $settings);
}

/**
 * Garante a existência do usuário Admin padrão e de livros de exemplo iniciais.
 */
function initialize_application_data(): void
{
    ensure_storage_directories();

    // Configurações iniciais
    $settingsPath = DATA_PATH . DIRECTORY_SEPARATOR . 'settings.json';
    if (!file_exists($settingsPath)) {
        get_site_settings();
    }

    // Usuário Admin padrão: Admin / 2003@Pa
    $usersPath = DATA_PATH . DIRECTORY_SEPARATOR . 'users.json';
    $users = file_exists($usersPath) ? read_json_file('users.json', []) : [];
    $hasAdmin = false;
    foreach ($users as $u) {
        if (safe_strtolower((string) ($u['username'] ?? '')) === 'admin') {
            $hasAdmin = true;
            break;
        }
    }

    if (!$hasAdmin) {
        $adminUser = [
            'id' => 'usr_admin_default',
            'username' => 'Admin',
            'display_name' => 'Administrador',
            'email' => '',
            'password_hash' => password_hash('2003@Pa', PASSWORD_DEFAULT),
            'role' => 'admin',
            'status' => 'active',
            'created_at' => date('c'),
        ];
        array_unshift($users, $adminUser);
        write_json_file('users.json', $users);
    }

    // Livros iniciais de demonstração
    $booksPath = DATA_PATH . DIRECTORY_SEPARATOR . 'books.json';
    if (!file_exists($booksPath)) {
        $sample1File = 'book_jardim_das_folhas.txt';
        $sample1Content = <<<HTML
<h1>O Jardim das Folhas Silenciosas</h1>
<p><em>Uma breve fábula sobre calma, palavras e o tempo das coisas que crescem devagar.</em></p>
<hr>
<h2>Capítulo I — O Portão de Musgo</h2>
<p>No alto da colina onde a cidade parecia apenas um murmúrio distante, existia um jardim cercado por pedras antigas. Ninguém sabia ao certo quem havia plantado as primeiras mudas de alecrim e samambaia, mas todos os leitores do bairro conheciam o banco de madeira sob a figueira.</p>
<blockquote>“Um livro aberto é como uma janela voltada para dentro de um bosque tranquilo.”</blockquote>
<p>César costumava chegar antes do pôr do sol com um caderno gasto e uma caneta de tinta verde. Ele acreditava que histórias amadoras tinham algo raro: a sinceridade de quem escreve apenas pelo prazer de compartilhar um mundo.</p>
<h2>Capítulo II — O Caderno Aberto</h2>
<p>Naquela tarde, ele anotou três regras simples para quem quisesse escrever ali:</p>
<ul>
  <li><strong>Escreva com verdade:</strong> mesmo a menor crônica carrega um pedaço de quem a criou.</li>
  <li><strong>Respeite o ritmo:</strong> deixe os parágrafos respirarem como folhas ao vento.</li>
  <li><strong>Compartilhe sem medo:</strong> toda grande história começou como um rascunho.</li>
</ul>
<p>Quando fechou o caderno, a brisa moveu as copas das árvores, como se o próprio jardim aprovasse o final da página.</p>
HTML;

        $sample2File = 'book_guia_html_livros.txt';
        $sample2Content = <<<HTML
<h1>Guia Rápido de Formatação HTML para Autores</h1>
<p>Bem-vindo à <strong>Biblioteca de César</strong>! Aqui, cada livro é guardado como um arquivo <code>.txt</code> que aceita tags padrão de HTML para dar vida ao seu texto.</p>
<hr>
<h2>Estrutura de Capítulos</h2>
<p>Use <code>&lt;h1&gt;</code> para o título principal do livro e <code>&lt;h2&gt;</code> ou <code>&lt;h3&gt;</code> para capítulos e seções.</p>
<h2>Parágrafos e Destaques</h2>
<p>Envolva sua narrativa em tags <code>&lt;p&gt;...&lt;/p&gt;</code>. Você também pode destacar trechos com <strong>negrito</strong> (<code>&lt;strong&gt;</code>), <em>itálico</em> (<code>&lt;em&gt;</code>) ou <mark>marcação</mark> (<code>&lt;mark&gt;</code>).</p>
<blockquote>Você pode criar citações e diálogos marcantes usando <code>&lt;blockquote&gt;</code>.</blockquote>
<h2>Listas e Tabelas</h2>
<ol>
  <li>Crie listas numeradas com <code>&lt;ol&gt;</code> e <code>&lt;li&gt;</code>.</li>
  <li>Crie listas com marcadores usando <code>&lt;ul&gt;</code> e <code>&lt;li&gt;</code>.</li>
  <li>Adicione divisórias de cena com <code>&lt;hr&gt;</code>.</li>
</ol>
<p>Experimente publicar sua própria história clicando em <strong>Publicar Livro</strong> no menu superior!</p>
HTML;

        save_book_text_file($sample1File, $sample1Content);
        save_book_text_file($sample2File, $sample2Content);

        $sampleBooks = [
            [
                'id' => 'bk_sample_01',
                'title' => 'O Jardim das Folhas Silenciosas',
                'synopsis' => 'Uma fábula suave sobre um escritor que descobre a calma e a inspiração sob uma figueira antiga.',
                'genre' => 'Contos & Crônicas',
                'author_id' => 'usr_admin_default',
                'author_name' => 'Administrador',
                'file_name' => $sample1File,
                'status' => 'published',
                'featured' => true,
                'views' => 12,
                'created_at' => date('c', strtotime('-2 days')),
                'updated_at' => date('c', strtotime('-2 days')),
            ],
            [
                'id' => 'bk_sample_02',
                'title' => 'Guia Rápido de Formatação HTML para Autores',
                'synopsis' => 'Aprenda a usar tags HTML padrão no seu arquivo .txt para formatar capítulos, citações, listas e destaques.',
                'genre' => 'Não-ficção & Ensaios',
                'author_id' => 'usr_admin_default',
                'author_name' => 'Administrador',
                'file_name' => $sample2File,
                'status' => 'published',
                'featured' => false,
                'views' => 8,
                'created_at' => date('c', strtotime('-1 day')),
                'updated_at' => date('c', strtotime('-1 day')),
            ],
        ];

        write_json_file('books.json', $sampleBooks);
    }
}

initialize_application_data();
