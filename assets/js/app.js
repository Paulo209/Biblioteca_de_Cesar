document.addEventListener('DOMContentLoaded', () => {
    // Alternância de Modo Escuro / Claro com persistência
    const themeToggle = document.getElementById('themeToggle');
    const applySiteTheme = (theme) => {
        if (theme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        if (themeToggle) {
            themeToggle.setAttribute(
                'title',
                theme === 'dark' ? 'Mudar para modo claro' : 'Mudar para modo escuro'
            );
        }
    };

    const currentSiteTheme = localStorage.getItem('bdc_site_theme') === 'dark' ? 'dark' : 'light';
    applySiteTheme(currentSiteTheme);

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const nextTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            localStorage.setItem('bdc_site_theme', nextTheme);
            applySiteTheme(nextTheme);
        });
    }

    // Menu mobile
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Fechar alertas
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (alert) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-4px)';
                setTimeout(() => alert.remove(), 200);
            }
        });
    });

    // Animação escalonada nos cartões de livros
    document.querySelectorAll('.book-card').forEach((card, index) => {
        card.style.animationDelay = `${Math.min(index * 45, 360)}ms`;
    });

    // Barra de progresso e controles do leitor (ler.php)
    const progressBar = document.getElementById('readingProgressBar');
    const readerPaper = document.getElementById('readerPaper');
    const bookContent = document.getElementById('bookContent');

    if (progressBar) {
        const updateProgress = () => {
            const scrollTop = window.scrollY || document.documentElement.scrollTop;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            const percent = docHeight > 0 ? Math.min(100, Math.max(0, (scrollTop / docHeight) * 100)) : 0;
            progressBar.style.width = `${percent}%`;
        };
        window.addEventListener('scroll', updateProgress, { passive: true });
        updateProgress();
    }

    if (readerPaper && bookContent) {
        let fontSize = Number(localStorage.getItem('bdc_font_size')) || 18;
        const applyFontSize = () => {
            bookContent.style.fontSize = `${fontSize}px`;
            localStorage.setItem('bdc_font_size', String(fontSize));
        };
        applyFontSize();

        const btnDec = document.getElementById('fontDecrease');
        const btnInc = document.getElementById('fontIncrease');
        if (btnDec) {
            btnDec.addEventListener('click', () => {
                fontSize = Math.max(14, fontSize - 2);
                applyFontSize();
            });
        }
        if (btnInc) {
            btnInc.addEventListener('click', () => {
                fontSize = Math.min(28, fontSize + 2);
                applyFontSize();
            });
        }

        const savedTheme = localStorage.getItem('bdc_reader_theme')
            || (localStorage.getItem('bdc_site_theme') === 'dark' ? 'dark' : 'light');
        const setTheme = (theme, persist = false) => {
            readerPaper.classList.remove('theme-light', 'theme-sepia', 'theme-dark');
            readerPaper.classList.add(`theme-${theme}`);
            if (persist) {
                localStorage.setItem('bdc_reader_theme', theme);
            }
            document.querySelectorAll('[data-reader-theme]').forEach((b) => {
                b.classList.toggle('btn-primary', b.getAttribute('data-reader-theme') === theme);
                b.classList.toggle('btn-ghost', b.getAttribute('data-reader-theme') !== theme);
            });
        };
        setTheme(savedTheme, false);

        document.querySelectorAll('[data-reader-theme]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const theme = btn.getAttribute('data-reader-theme') || 'light';
                setTheme(theme, true);
            });
        });
    }

    // Editor & Pré-visualização ao vivo (publicar.php)
    const contentEditor = document.getElementById('bookContentEditor');
    const previewPane = document.getElementById('livePreview');
    const txtInput = document.getElementById('txtFileInput');

    if (contentEditor && previewPane) {
        const updatePreview = () => {
            const raw = contentEditor.value;
            if (!raw.trim()) {
                previewPane.innerHTML = '<p style="color: var(--text-light);">A pré-visualização do seu livro aparecerá aqui conforme você escreve ou carrega um arquivo .txt.</p>';
                return;
            }
            // Remove tags <script> na pré-visualização local
            const sanitized = raw
                .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
                .replace(/\son\w+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '');
            previewPane.innerHTML = sanitized;
        };

        contentEditor.addEventListener('input', updatePreview);
        updatePreview();

        // Carregar arquivo .txt direto no editor para facilitar edição e pré-visualização
        if (txtInput) {
            txtInput.addEventListener('change', (e) => {
                const file = e.target.files && e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (ev) => {
                    if (typeof ev.target?.result === 'string') {
                        contentEditor.value = ev.target.result;
                        updatePreview();
                    }
                };
                reader.readAsText(file, 'UTF-8');
            });
        }

        // Botões rápidos de inserção de tags HTML
        document.querySelectorAll('[data-insert-tag]').forEach((chip) => {
            chip.addEventListener('click', () => {
                const snippet = chip.getAttribute('data-insert-tag') || '';
                const start = contentEditor.selectionStart;
                const end = contentEditor.selectionEnd;
                const before = contentEditor.value.substring(0, start);
                const after = contentEditor.value.substring(end);
                contentEditor.value = before + snippet + after;
                contentEditor.focus();
                contentEditor.selectionStart = contentEditor.selectionEnd = start + snippet.length;
                updatePreview();
            });
        });
    }
});
