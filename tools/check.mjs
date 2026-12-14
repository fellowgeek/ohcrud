import { existsSync, readFileSync, readdirSync } from 'node:fs';
import { posix } from 'node:path';
import { strict as assert } from 'node:assert';
import { chapters, site } from './chapters.mjs';
import { home } from './home.mjs';
import { renderArticle } from './markup.mjs';
import { documentation } from './layout.mjs';

const read = path => readFileSync(path, 'utf8');
const files = ['index.html', ...chapters.map(page => `docs/${page.slug}.html`)];
const index = read('llms.txt');
const bundle = read('llms-full.txt');
const sitemap = read('sitemap.xml');
const data = read('assets/search-index.js');
const entries = JSON.parse(data.replace(/^window\.ohcrudIndex = /, '').replace(/;\s*$/, ''));
const targets = new Map();
const errors = [];
let checked = 0;

assert.ok(existsSync('.nojekyll'));
assert.ok(read('index.html') === home(), 'Rebuild the homepage');
assert.deepEqual(readdirSync('guide').filter(f => f.endsWith('.md')).sort(), chapters.map(page => page.slug + '.md').sort());
assert.deepEqual(readdirSync('docs').filter(f => f.endsWith('.html')).sort(), files.slice(1).map(f => f.slice(5)).sort());

for (const file of files) {
    const html = read(file);
    const ids = [...html.matchAll(/\sid="([^"]+)"/g)].map(match => match[1]);
    assert.equal(ids.length, new Set(ids).size, 'Duplicate IDs in ' + file);
    assert.equal(html.match(/<h1>/g)?.length, 1, file);
    assert.equal(/<img\b(?![^>]*\balt=)/.test(html), false, 'Missing alt in ' + file);
    targets.set(file, new Set(ids));
}

// Validate fragments too. A root-relative URL would break a project Pages deployment.
function check(file, href) {
    if (href.startsWith('https://') === true) {
        return;
    }
    const [path, id] = href.split('#');
    const target = path === '' ? file : posix.join(posix.dirname(file), path);
    if (href.startsWith('/') === true || target.startsWith('../') === true || existsSync(target) === false ||
        (id !== undefined && targets.get(target)?.has(id) !== true)) {
        errors.push(file + ' → ' + href);
    }
    checked++;
}

for (const file of files) {
    for (const ref of read(file).matchAll(/\s(?:href|src|data-file)="([^"]+)"/g)) {
        check(file, ref[1]);
    }
}
for (const item of entries) {
    check('index.html', 'docs/' + item.href);
}
for (const ref of read('assets/site.css').matchAll(/url\("([^"]+)"\)/g)) {
    check('assets/site.css', ref[1]);
}

const expected = [];
for (const chapter of chapters) {
    const page = renderArticle(chapter);
    const path = `docs/${chapter.slug}.html`;
    expected.push(...page.search);
    assert.ok(read(path) === documentation(chapter, page), 'Rebuild ' + path);
    assert.ok(index.includes(`${site}/guide/${chapter.slug}.md`), 'Missing index entry for ' + path);
    assert.ok(bundle.includes('# ' + chapter.title + '\n'), 'Missing full text for ' + path);
    assert.ok(sitemap.includes(site + '/' + path), 'Missing sitemap entry for ' + path);
}
assert.deepEqual(entries, expected, 'Rebuild the search index');
assert.equal(errors.length, 0, errors.join('\n'));
console.log(`Checked ${files.length} HTML pages, ${checked} local references, search and agent downloads.`);
