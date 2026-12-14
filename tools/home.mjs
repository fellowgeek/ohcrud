import { readFileSync } from 'node:fs';
import { chapters, groups, titleFor } from './chapters.mjs';
import { escape, icon, codeBlock } from './markup.mjs';
import { layout } from './layout.mjs';

const drawing = readFileSync('tools/assembly.svg', 'utf8');
const features = [
    ['Routing', 'routing'], ['Database', 'database'], ['Authentication', 'authentication'],
    ['Content management', 'pages'], ['Components', 'components']
];
const previews = [
    ['editor', 'pen-line', 'Page editor', 'Write a page in Markdown, add a reusable component and choose a theme. Save a draft before publishing it.', 'Publish a page', 'publish', 'Studio hours in the Markdown editor'],
    ['tables', 'table-2', 'Table browser', 'Browse records, choose the columns you need and edit a row. The admin panel builds its controls from your database schema.', 'Explore admin tools', 'admin', 'The Pages table with example studio records'],
    ['settings', 'settings-2', 'Site settings', 'Manage logging, caching and asset minification. On an HTTPS site, you can also enable passkey sign-in.', 'Configure the site', 'admin#site-settings', 'Passkey and logging controls in the settings panel']
];

// Include all screenshots and links in the document for readers without JavaScript.
function tour() {
    return `<section class="wrap tour" data-topic="publish" id="admin" aria-labelledby="tour-title">
        <h2 id="tour-title">Inside the <span>admin panel</span></h2>
        <div class="tour-controls" role="group" aria-label="Admin examples">
            ${previews.map(([id, symbol, title], i) => `<button type="button" aria-controls="${id}" aria-pressed="${i === 0}">${icon(symbol)}${title}</button>`).join('\n')}
        </div>
        ${previews.map(([id, , title, text, action, path, alt]) => `<div class="tour-panel" id="${id}">
            <div>
                <h3>${title}</h3>
                <p>${text}</p>
                <a class="inline-link" href="docs/${path.replace(/(#|$)/, '.html$1')}">${action} ${icon('arrow-right')}</a>
            </div>
            <figure>
                <a href="assets/${id}.png" aria-label="Open full-size ${title} screenshot">
                    <img width="1060" height="650" loading="lazy" src="assets/${id}.png" alt="${alt}">
                </a>
                <figcaption>ohCRUD 3.0 · Sample installation</figcaption>
            </figure>
        </div>`).join('\n')}
    </section>`;
}

function quickStart() {
    const install = chapters.find(page => page.slug === 'installation');
    const snippets = [...install.source.matchAll(/^\x60{3}sh\n([\s\S]+?)\n\x60{3}/gm)];
    const commands = snippets[1][1] + '\n' + snippets[2][1];
    return `<section id="quick-start" class="quick" data-topic="index">
        <div class="wrap">
            <div>
                <h2>Run ohCRUD locally</h2>
                <p>Start a new SQLite project on macOS or Linux with PHP 8.2+, Composer, Git, Bash and OpenSSL. Check the <a href="docs/installation.html#prerequisites">required PHP extensions</a> first.</p>
                <p>Replace the example email. The installer prints a temporary password. Open <code>http://127.0.0.1:8000/login/</code> and change it after signing in.</p>
                <a class="inline-link" href="docs/installation.html">Full installation guide ${icon('arrow-right')}</a>
                <a class="inline-link" href="docs/compose.html">Use Docker Compose ${icon('arrow-right')}</a>
            </div>
            ${codeBlock(commands, 'sh', 'Terminal')}
        </div>
    </section>`;
}

function directory() {
    return `<section class="wrap directory" id="guides">
        <div>
            <h2>Framework guides</h2>
            <p>Follow a build from setup to deployment, or go straight to a method or setting.</p>
            <a class="inline-link" href="docs/index.html">Documentation overview ${icon('arrow-right')}</a>
        </div>
        <div class="guide-list">
            ${groups.map(([name, symbol, entries, topic], i) => `<details data-topic="${topic}"${i === 0 ? ' open' : ''}>
                <summary>${icon(symbol)} ${name} ${icon('chevron-down')}</summary>
                <div>${Object.keys(entries).map(key => `<a href="docs/${key}.html">${escape(titleFor(key))} ${icon('arrow-right')}</a>`).join('')}</div>
            </details>`).join('\n')}
        </div>
    </section>
    <section class="agents" data-topic="agents">
        <div class="wrap">
            <div>
                <h2>Working with a coding agent?</h2>
                <p>Give it the task guide, a single Markdown chapter or the full ohCRUD 3.0 manual.</p>
            </div>
            <div class="actions">
                <a class="button" href="docs/agents.html">Agent guide ${icon('arrow-right')}</a>
                <a class="button secondary" href="llms-full.txt" download>${icon('download')} Full text</a>
            </div>
        </div>
    </section>`;
}

export function home() {
    return layout({
        slug: 'home',
        title: 'ohCRUD 3.0 · A PHP framework with a CMS built in',
        description: 'Build database-backed websites, internal tools and APIs in PHP with a Markdown CMS, an admin panel, SQLite or MySQL, and session authentication.'
    }, `<main id="main">
        <section class="intro">
            <div class="wrap intro-grid">
                <div class="intro-copy">
                    <h1>A PHP framework<br>with a <strong>CMS</strong><br><span class="ribbon">built in.<svg aria-hidden="true" viewBox="0 0 300 26" fill="none" stroke-width="3.4" stroke-linecap="round">
                            <path stroke="var(--rose)" d="M3 8Q87 -2 167 5T297 4"/>
                            <path stroke="var(--peach)" d="M3 11Q87 1 167 8T297 7"/>
                            <path stroke="var(--lemon)" d="M3 14Q87 4 167 11T297 10"/>
                            <path stroke="var(--mint)" d="M3 17Q87 7 167 14T297 13"/>
                            <path stroke="var(--sky)" d="M3 20Q87 10 167 17T297 16"/>
                            <path stroke="var(--lilac)" d="M3 23Q87 13 167 20T297 19"/>
                        </svg></span></h1>
                    <p>Build your application in PHP. Give your team an admin panel to manage pages, files, and users from day one.</p>
                    <div class="actions">
                        <a class="button" href="#quick-start">Quick start ${icon('arrow-right')}</a>
                        <a class="button secondary" href="docs/index.html">${icon('book-open')} Read the docs</a>
                    </div>
                </div>
                ${drawing}
            </div>
        </section>
        <nav class="explore" aria-label="Explore the framework">
            <div class="wrap">
                <h2>Explore the framework</h2>
                ${features.map(([name, slug]) => `<a href="docs/${slug}.html">${name} ${icon('arrow-right')}</a>`).join('\n')}
            </div>
        </nav>
        ${tour()}
        ${quickStart()}
        ${directory()}
    </main>`);
}
