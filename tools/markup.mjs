import { readFileSync } from 'node:fs';
import MarkdownIt from 'markdown-it';
import hljs from 'highlight.js/lib/core';
import bash from 'highlight.js/lib/languages/bash';
import php from 'highlight.js/lib/languages/php';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import xml from 'highlight.js/lib/languages/xml';
import css from 'highlight.js/lib/languages/css';
import sql from 'highlight.js/lib/languages/sql';

for (const [name, language] of Object.entries({bash, php, javascript, json, xml, css, sql})) {
    hljs.registerLanguage(name, language);
}

const md = new MarkdownIt({html: false});
export const escape = md.utils.escapeHtml;

// Inline the paths so the icons work over file:// and under a project subpath.
const icons = new Map();
export function icon(name) {
    if (icons.has(name) == false) {
        const svg = readFileSync(`node_modules/lucide-static/icons/${name}.svg`, 'utf8');
        icons.set(name, svg.slice(svg.indexOf('<svg')).replace('<svg', '<svg aria-hidden="true"').replace(/\s+/g, ' ').trim());
    }
    return icons.get(name);
}

export function codeBlock(code, lang, label) {
    const source = code.replace(/\n$/, '');
    const formatted = hljs.getLanguage(lang) !== undefined
        ? hljs.highlight(source, {language: lang}).value
        : escape(source);
    // Let a long clone URL wrap at a directory boundary without changing copied text.
    const display = label === 'Terminal' ? formatted.replace(/(https:\/\/[^\s]+?\/)/g, '$1<wbr>') : formatted;
    return `<div class="example">
        <div class="code-tools"><span>${escape(label || lang.toUpperCase())}</span>
            <button type="button" class="copy js-only" data-copy="code">${icon('copy')}<span>Copy</span></button>
        </div>
        <pre tabindex="0"><code>${display}</code></pre>
    </div>\n`;
}

md.renderer.rules.fence = (tokens, idx) => codeBlock(tokens[idx].content, tokens[idx].info);
md.renderer.rules.table_open = () => '<div class="table-wrap" tabindex="0"><table>\n';
md.renderer.rules.table_close = () => '</table></div>\n';

// Use HTML destinations for readers while keeping the source links in Markdown.
md.renderer.rules.link_open = (tokens, idx, options, env, self) => {
    const link = tokens[idx];
    const href = link.attrGet('href');
    link.attrSet('href', href.replace(/^([\w-]+)\.md(?=#|$)/, '$1.html'));
    return self.renderToken(tokens, idx, options);
};

function slugify(title) {
    return title.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-');
}

// Index the same sections the reader can navigate to, including code and table text.
export function renderArticle(page) {
    const tokens = md.parse(page.source.slice(page.source.indexOf('\n') + 1), {});
    const headings = [];
    const sections = [{title: page.title, id: '', body: page.description}];
    for (const [i, token] of tokens.entries()) {
        if (token.type === 'heading_open') {
            const title = tokens[i + 1].content;
            const id = slugify(title);
            token.attrSet('id', id);
            if (token.tag === 'h2') {
                headings.push({title, id});
            }
            sections.push({title, id, body: ''});
        } else if (token.type === 'inline' || token.type === 'fence') {
            if (tokens[i - 1]?.type === 'heading_open') {
                continue;
            }
            const value = token.children?.map(child => child.type === 'softbreak' ? ' ' : child.content).join('') ?? token.content;
            sections.at(-1).body += ' ' + value.replace(/\s+/g, ' ').trim();
        }
    }
    const html = md.renderer.render(tokens, md.options, {});
    const search = sections.map(({title, id, body}) => ({
        page: page.title,
        topic: page.topic,
        section: id === '' ? '' : title,
        href: page.slug + '.html' + (id === '' ? '' : '#' + id),
        text: body.trim()
    }));
    return {html, headings, search};
}
