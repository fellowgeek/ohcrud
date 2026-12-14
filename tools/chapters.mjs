import { readFileSync } from 'node:fs';

export const repository = 'https://github.com/fellowgeek/ohcrud';
export const site = (process.env.SITE_URL || 'https://fellowgeek.github.io/ohcrud').replace(/\/$/, '');

// Keep document order, deep links, search summaries and the agent index together.
export const groups = [
    ['Getting started', 'rocket', {
        index: 'Choose a learning path and find your way around the framework.',
        installation: 'Install PHP dependencies, set up SQLite and create the first administrator.',
        development: 'Start the local server, edit a view and check the results.',
        compose: 'Run Nginx, PHP-FPM and MariaDB locally with a trusted certificate.',
        configuration: 'Set database credentials, secrets, storage, cookies and CMS defaults.',
        upgrade: 'Review the 3.0.0 release and upgrade an existing 2.6 application.'
    }, 'index'],
    ['CMS and admin', 'panels-top-left', {
        publish: 'Publish a Markdown schedule from draft to public page.',
        pages: 'Choose file or database content, set visibility and embed pages.',
        admin: 'Browse tables, manage accounts and control site settings.',
        components: 'Build a reusable PHP component with a local template, metadata and assets.',
        themes: 'Design a layout with CMS placeholders and manage its assets.',
        media: 'Upload files and request resized images.'
    }, 'publish'],
    ['Application code', 'code-xml', {
        quickstart: 'Build a greeting endpoint and a file-backed PHP page.',
        architecture: 'Trace a request through the bootstrap, router, controller and CMS.',
        routing: 'Declare endpoint permissions, HTTP methods and request policies.',
        migrations: 'Apply ordered SQL and PHP changes and recover from partial changes.',
        models: 'Create a Notes table, model and public and protected endpoints.',
        notebook: 'Reuse the Notes model in a styled component on a CMS page.',
        authentication: 'Manage sessions, permission levels, tokens, TOTP and passkeys.',
        clients: 'Send browser requests with fetch, JSON and session CSRF tokens.'
    }, 'quickstart'],
    ['Deployment', 'server', {
        deployment: 'Set up a production host, verify a release and recover safely.',
        testing: 'Check code with PHP, JavaScript, migrations and disposable Hurl fixtures.',
        troubleshooting: 'Diagnose configuration, routing, storage and rendering problems.'
    }, 'deployment'],
    ['Reference', 'book-open', {
        api: 'Look up all 41 built-in and example endpoints by path, verb and access.',
        'admin-api': 'Find fields for administrative requests and pagination.',
        core: 'Use output, errors, sessions, escaping, logs and caching.',
        database: 'Look up PDO CRUD methods, return values, audit fields and failure behavior.',
        style: 'Follow the project’s naming, layout and control-flow conventions.'
    }, 'api'],
    ['For agents', 'bot', {
        agents: 'Plan a feature, select source files and verify the result with a coding agent.'
    }, 'agents']
];

// Source Markdown is also the public machine-readable edition.
export const chapters = groups.flatMap(([group, icon, entries, topic]) =>
    Object.entries(entries).map(([slug, description]) => {
        const source = readFileSync(`guide/${slug}.md`, 'utf8');
        const title = source.split('\n', 1)[0].slice(2);
        return {slug, title, description, source, group, icon, topic};
    })
);

export function titleFor(slug) {
    return slug === 'index' ? 'Overview' : chapters.find(page => page.slug === slug).title;
}
