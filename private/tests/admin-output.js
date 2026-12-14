// Exercise real admin render functions with a minimal DOM adapter.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync('public/themes/admin/assets/js/admin.js', 'utf8');
function definition(name) {
    const start = source.indexOf('function ' + name + '(');
    const next = source.indexOf('\nfunction ', start + 1);
    return source.slice(start, next === -1 ? undefined : next);
}
const markup = {};
const dom = selector => ({empty() {}, html(value) { markup[selector] = value; }});
const preferences = new Map();
const localStorage = {
    getItem: key => preferences.get(key) ?? null,
    setItem: (key, value) => preferences.set(key, value),
};
const context = {$$: dom, columnDetails: {VALUE: {DETECTED_TYPE: 'string', NAME: 'VALUE'}}, localStorage};
vm.createContext(context);

// Table headers, cells and toggles share defaults without changing SQL query results.
vm.runInContext(['setColumnVisibility', 'isColumnVisible', 'isTableColumnVisible'].map(definition).join('\n'), context);
const visible = (name, table = 'Users') => context.isTableColumnVisible(table, {NAME: name});
for (const name of ['CUSER', 'MUSER', 'MDATE', 'HASH', 'PASSWORD', 'TOTP_SECRET']) {
    assert.equal(visible(name), false);
    assert.equal(context.isColumnVisible('query', name), true);
}
for (const name of ['USERNAME', 'CDATE', 'TOKEN', 'TOTP']) {
    assert.equal(visible(name), true);
}
assert.equal(context.isTableColumnVisible('Users', {NAME: 'HASH', PRIMARY_KEY: true}), true);
context.setColumnVisibility('Users', 'MDATE', true);
context.setColumnVisibility('Users', 'EMAIL', false);
assert.equal(visible('MDATE'), true);
assert.equal(visible('EMAIL'), false);
assert.equal(visible('HASH'), false);
assert.equal(visible('MDATE', 'Pages'), false);
context.setColumnVisibility('Users', 'MDATE', false);
assert.equal(visible('MDATE'), false);
console.log('Admin table column defaults and saved overrides passed.');

vm.runInContext([definition('escapeHtml'), definition('safeLocalURL'), definition('loadSQLQueryData')].join('\n'), context);
context.loadSQLQueryData('audit', [{VALUE: '<img src=x onerror="alert(1)">'}]);
assert.ok(markup['.tableBody'].includes('&lt;img'));
assert.ok(!markup['.tableBody'].includes('<img'));
assert.equal(context.safeLocalURL('//example.invalid'), '/');
assert.equal(context.escapeHtml('" onfocus="x'), '&quot; onfocus=&quot;x');
context.window = {location: {search: '?action=users&page=2'}};
context.URLSearchParams = URLSearchParams;
vm.runInContext(definition('getFromURL'), context);
assert.equal(context.getFromURL('action'), 'tables');
assert.equal(context.getFromURL('page'), '2');
console.log('Admin table escaping and local navigation passed.');

// Render log records and their details without any browser base64 helpers.
context.app = {popup: {open() {}}};
context.$$ = selector => ({...dom(selector), data() {}});
vm.runInContext(['logText', 'logDisplayRow', 'logTableRow', 'logLevelChip', 'hasLogData',
    'formatDatetime', 'logContextHTML', 'displayContextPopup'].map(definition).join('\n'), context);
const entry = context.logDisplayRow({
    msg: 'こんにちは <script>', severity: 'warn', logger: 'web', timestamp: 'unknown <time>',
    context: [null, {function: '<handler>', args: []}], extra: {name: '💬'},
    raw: '<img src=x>', request: '<a>',
});
const row = context.logTableRow(entry, 0);
assert.ok(row.includes('こんにちは &lt;script&gt;') && row.includes('color-orange'));
assert.ok(row.includes('unknown &lt;time&gt;') && row.includes('data-row-key-value="0"'));
context.displayContextPopup(0, entry);
assert.ok(markup['#logDetails'].includes('💬') && markup['#logDetails'].includes('&lt;handler&gt;'));
assert.ok(markup['#logDetails'].includes('&lt;img') && markup['#logDetails'].includes('&lt;a&gt;'));
assert.doesNotMatch(markup['#logDetails'], /<script>|<img|<handler>|<time>/);
const plain = context.logDisplayRow({message: 'plain 💬'});
assert.doesNotMatch(context.logTableRow(plain, 1), /NaN|undefined|1970|disabled/);
context.displayContextPopup(1, plain);
assert.ok(markup['#logDetails'].includes('plain 💬'));
assert.doesNotMatch(markup['#logDetails'], /Original line|Extra|Context/);
assert.equal(context.logDisplayRow({event: 'test'}).message, '{"event":"test"}');
assert.equal(context.logDisplayRow({message: {toString: 1}}).message, '{"toString":1}');
assert.match(context.formatDatetime('2026-12-12T12:00:00.123456+00:00'), /^2026-12-\d\d \d\d:\d\d:\d\d$/);
console.log('Log table and detail escaping, custom fields and Unicode passed.');
