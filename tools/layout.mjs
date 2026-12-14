import { groups, chapters, titleFor, repository } from './chapters.mjs';
import { icon, escape } from './markup.mjs';

function brand(base) {
    return `<a class="brand" href="${base}index.html" aria-label="ohCRUD 3.0 home">
        <img src="${base}assets/logo.svg" width="40" height="40" alt="">ohCRUD <span>3.0</span>
    </a>`;
}

function header(base, current) {
    const links = [
        ['Documentation', base + 'docs/index.html', 'index'],
        ['Guides', base + 'index.html#guides', 'guides'],
        ['API reference', base + 'docs/api.html', 'api'],
        ['For agents', base + 'docs/agents.html', 'agents'],
        ['GitHub', repository, 'github']
    ].map(([name, link, slug]) =>
        `<a href="${link}"${current === slug ? ' aria-current="page"' : ''}>${name}${slug === 'github' ? icon('arrow-up-right') : ''}</a>`
    ).join('\n');
    return `<a href="#main" class="skip">Skip to content</a>
    <header class="mast">
        <div class="wrap mast-inner">
            ${brand(base)}
            <nav class="full-nav" aria-label="Main">${links}</nav>
            <button type="button" class="search-trigger js-only" aria-label="Search documentation" aria-haspopup="dialog">
                ${icon('search')}<span>Search docs</span><kbd>Ctrl K</kbd>
            </button>
            <details class="compact-nav">
                <summary aria-label="Site navigation">${icon('menu')}</summary>
                <nav aria-label="Main">${links}</nav>
            </details>
        </div>
    </header>`;
}

function searchDialog() {
    return `<dialog class="search-box" aria-label="Search documentation">
        <div class="search-row">
            ${icon('search')}
            <input type="search" id="query" aria-label="Search documentation" placeholder="Search guides, methods and routes" autocomplete="off" autofocus>
            <button type="button" class="close-search" aria-label="Close search">${icon('x')}</button>
        </div>
        <p class="result-status" role="status"></p>
        <ul id="results"></ul>
        <div class="search-help"><kbd>↑</kbd><kbd>↓</kbd> Navigate <kbd>Enter</kbd> Open <kbd>Esc</kbd> Close</div>
    </dialog>`;
}

function footer(base) {
    return `<footer class="site-footer">
        <div class="wrap">
            ${brand(base)}
            <nav aria-label="Footer">
                <a href="${base}docs/upgrade.html">Release notes</a>
                <a href="${base}docs/agents.html">Agent guide</a>
                <a href="${base}llms.txt">llms.txt</a>
                <a href="${repository}/blob/master/LICENSE">MIT license</a>
                <a href="${repository}">GitHub ${icon('arrow-up-right')}</a>
            </nav>
        </div>
    </footer>`;
}

export function layout({slug, title, description, topic = 'home'}, content) {
    const base = slug === 'home' ? '' : '../';
    const headline = base === '' ? title : title + ' · ohCRUD 3.0';
    return `<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>${escape(headline)}</title>
    <meta name="description" content="${escape(description)}">
    <meta name="theme-color" content="#fffcf6">
    <meta property="og:title" content="${escape(headline)}">
    <meta property="og:description" content="${escape(description)}">
    <link rel="icon" href="${base}assets/logo.svg" type="image/svg+xml">
    <link rel="preload" href="${base}assets/fonts/space-grotesk.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="${base}assets/fonts/dm-sans.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="${base}assets/site.css">
    <link rel="alternate" type="text/markdown" href="${base}${base === '' ? 'llms.txt' : 'guide/' + slug + '.md'}">
    <script src="${base}assets/search-index.js" defer></script>
    <script src="${base}assets/site.js" defer></script>
</head>
<body class="${base === '' ? 'landing' : 'docs'}" data-base="${base}" data-topic="${topic}">
    ${header(base, slug)}
    ${content}
    ${footer(base)}
    ${searchDialog()}
    <div id="notice" role="status"></div>
</body>
</html>
`;
}

// Use ordinary links so every guide and section works without client-side routing.
function sidebar(page) {
    return `<details class="chapters" open>
        <summary>${icon('book-open')} Documentation ${icon('chevron-down')}</summary>
        <nav aria-label="Chapters">
            ${groups.map(([name, symbol, entries, topic]) => `<section data-topic="${topic}">
                <h2>${icon(symbol)}${name}</h2>
                ${Object.keys(entries).map(slug => `<a href="${slug}.html"${slug === page.slug ? ' aria-current="page"' : ''}>${escape(titleFor(slug))}</a>`).join('\n')}
            </section>`).join('\n')}
            <a class="bundle" href="../llms-full.txt" download>${icon('download')} All guides as text</a>
        </nav>
    </details>`;
}

function neighbors(page) {
    const index = chapters.indexOf(page);
    return `<nav class="neighbors" aria-label="Adjacent chapters">
        ${[chapters[index - 1], chapters[index + 1]].map((item, i) => item === undefined ? '' :
            `<a href="${item.slug}.html"><span>${i === 0 ? 'Previous' : 'Next'}</span>
                <b>${i === 0 ? icon('arrow-left') : ''}${escape(titleFor(item.slug))}${i === 1 ? icon('arrow-right') : ''}</b></a>`).filter(link => link !== '').join('\n')}
    </nav>`;
}

export function documentation(page, {html, headings}) {
    const links = headings.map(({title, id}) => `<a href="#${id}">${escape(title)}</a>`).join('\n');
    const mdPath = '../guide/' + page.slug + '.md';
    return layout(page, `<div class="doc-frame">
        ${sidebar(page)}
        <main id="main" class="article">
            <div class="page-tools">
                <a href="${mdPath}" download>${icon('file-down')} Markdown</a>
                <button type="button" class="copy js-only" data-copy="page" data-file="${mdPath}">${icon('copy')}<span>Copy page</span></button>
            </div>
            <h1><span>${escape(page.title)}</span></h1>
            <details class="compact-sections">
                <summary>On this page ${icon('chevron-down')}</summary>
                <nav aria-label="In this article">${links}</nav>
            </details>
            <article>${html}</article>
            ${neighbors(page)}
        </main>
        <aside class="outline">
            <nav aria-label="On this page">
                <h2>On this page</h2>
                ${links}
            </nav>
            <a href="#main" class="to-top">${icon('arrow-up')} Back to top</a>
        </aside>
    </div>`);
}
