import { copyFileSync, mkdirSync, writeFileSync } from 'node:fs';
import { chapters, site, repository } from './chapters.mjs';
import { home } from './home.mjs';
import { documentation } from './layout.mjs';
import { renderArticle } from './markup.mjs';

// Serve the complete frontend locally, including fonts, licenses and search data.
mkdirSync('assets/fonts', {recursive: true});
mkdirSync('docs', {recursive: true});
for (const font of ['dm-sans', 'space-grotesk', 'jetbrains-mono']) {
    const source = 'node_modules/@fontsource-variable/' + font;
    copyFileSync(`${source}/files/${font}-latin-wght-normal.woff2`, `assets/fonts/${font}.woff2`);
    copyFileSync(source + '/LICENSE', `assets/fonts/${font}-license.txt`);
}
copyFileSync('node_modules/lucide-static/LICENSE', 'assets/icons-license.txt');

const entries = [];
const urls = [site + '/'];
const index = [
    '# ohCRUD 3.0.0',
    '',
    '> A PHP 8.2+ framework with an integrated CMS, admin tools, attribute routing and PDO storage.',
    '',
    `- [Full documentation in Markdown](${site}/llms-full.txt)`,
    `- [Coding agent guide](${site}/guide/agents.md)`,
    `- [Framework source](${repository})`
];
const bundle = ['# ohCRUD 3.0.0 manual', `Source: ${repository}\nDocumentation: ${site}/`];
let previousGroup = '';
writeFileSync('index.html', home());

for (const page of chapters) {
    const article = renderArticle(page);
    const path = `docs/${page.slug}.html`;
    writeFileSync(path, documentation(page, article));
    entries.push(...article.search);
    urls.push(site + '/' + path);
    if (page.group !== previousGroup) {
        index.push('', '## ' + page.group, '');
        previousGroup = page.group;
    }
    index.push(`- [${page.title}](${site}/guide/${page.slug}.md) — ${page.description}`);

    // Make links usable even when the entire manual is downloaded as a single file.
    const address = `${site}/guide/${page.slug}.md`;
    const absolute = page.source.replace(/\]\(((?:\.\.\/|#|[\w-]+\.md)[^)\s]*)\)/g,
        (_, target) => '](' + new URL(target, address).href + ')');
    bundle.push(absolute.trim());
}
writeFileSync('assets/search-index.js', 'window.ohcrudIndex = ' + JSON.stringify(entries) + ';\n');
writeFileSync('llms.txt', index.join('\n') + '\n');
writeFileSync('llms-full.txt', bundle.join('\n\n---\n\n') + '\n');
writeFileSync('sitemap.xml', `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${urls.map(url => '    <url><loc>' + url + '</loc></url>').join('\n')}
</urlset>
`);
console.log(`Built ${chapters.length} chapters and ${entries.length} searchable sections.`);
