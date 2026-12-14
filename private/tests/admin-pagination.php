<?php
// Exercise pagination against disposable rows and logs, including empty and deep pages.
$GLOBALS['OHCRUD'] = true;
define('__OHCRUD_PERMISSION_ALL__', -1);
define('__OHCRUD_ADMIN_ENABLE_SQL_EXECUTION__', true);
$originalSettings = file_get_contents(getenv('OHCRUD_TEST_ROOT') . '/settings.php');
file_put_contents(getenv('OHCRUD_TEST_ROOT') . '/settings.php', str_replace("define('__OHCRUD_ADMIN_ENABLE_SQL_EXECUTION__', false);", '', $originalSettings));
try {
    require __DIR__ . '/autoload.php';
} finally {
    file_put_contents(getenv('OHCRUD_TEST_ROOT') . '/settings.php', $originalSettings);
}
class PaginationAdmin extends \app\controllers\cAdmin {
    // Inspect results directly instead of sending response headers in this fixture.
    public function output() { return $this; }
}
$_SESSION['CSRF'] = 'pagination-fixture';
$admin = new PaginationAdmin;
$admin->db->exec('CREATE TABLE PaginationFixture (ID INTEGER PRIMARY KEY, VALUE TEXT)');
$insert = $admin->db->prepare('INSERT INTO PaginationFixture VALUES (?, ?)');
for ($i = 1; $i <= 251; $i++) {
    $insert->execute([$i, 'fixture']);
}
$request = (object) ['payload' => (object) ['TABLE' => 'PaginationFixture', 'PAGE' => 3, 'LIMIT' => 500, 'CSRF' => $_SESSION['CSRF']]];
$admin->getTableData($request);
if ($admin->success !== true || $admin->pagination['totalPages'] != 3 || count($admin->data) !== 51 || $admin->pagination['limit'] !== 100) {
    throw new RuntimeException('Table limit was not clamped before pagination.');
}
$request->payload->SQL = 'SELECT * FROM PaginationFixture';
$admin->runSQLQuery($request);
if ($admin->success !== true || $admin->pagination['totalPages'] != 3 || $admin->pagination['showing'] !== '201 - 251 of 251') {
    throw new RuntimeException('SQL pagination disagrees with table pagination.');
}
$admin->db->exec('DELETE FROM PaginationFixture');
$admin->getTableData($request);
if ($admin->pagination['currentPage'] !== 1 || $admin->pagination['showing'] !== '0 - 0 of 0' || count($admin->data) !== 0) {
    throw new RuntimeException('Empty pagination is invalid.');
}
$logPath = __OHCRUD_LOG_PATH__ . 'pagination.log';
$lines = [];
for ($i = 1; $i <= 251; $i++) {
    $lines[] = json_encode(['id' => $i, 'message' => str_repeat('x', 100)]);
}
file_put_contents($logPath, implode("\n", $lines));
$request->payload->LOG = 'pagination.log';
$admin->getLogData($request);
if ($admin->pagination['totalPages'] != 3 || count($admin->data) !== 51 || $admin->data[0]->id !== 51 || $admin->data[50]->id !== 1) {
    throw new RuntimeException('Deep reverse log pagination returned the wrong records.');
}
file_put_contents($logPath, "\n" . json_encode(['id' => 252]), FILE_APPEND);
$admin->getLogData($request);
if ($admin->pagination['totalRecords'] !== 252 || count($admin->data) !== 52) {
    throw new RuntimeException('Changed log reused a stale count.');
}
$admin->clearLog($request);
$admin->getLogData($request);
if ($admin->pagination['showing'] !== '0 - 0 of 0' || count($admin->data) !== 0) {
    throw new RuntimeException('Cleared log retained records.');
}
echo "Table, SQL, empty and deep log pagination passed.\n";

// All formats share the same reverse pagination, including a literal zero at the start of the file.
$longLine = '    ' . str_repeat('界', 1700);
$access = '192.0.2.1 - - [10/Oct/2000:13:55:36 -0700] "GET /test HTTP/1.1" 404 42 "-" "Fixture"';
$lines = [
    '0',
    '',
    $longLine,
    '{broken',
    '[12-Dec-2026 12:00:00 UTC] PHP Stack trace:',
    "invalid \xff byte",
    '{"id":4,"msg":"custom"}',
    '[12-Dec-2026 12:00:00 UTC] PHP Fatal error:  Example',
    '[Sat Dec 12 12:00:00.123456 2026] [core:error] [pid 42] Example',
    '2026/12/12 12:00:00 [warn] 12#0: Example',
    '::1 - - [12/Dec/2026:12:00:00 +0000] "POST / HTTP/1.1" 503 -',
    $access,
    '{"message":"Saved","level_name":"INFO","channel":"system","context":{"id":7},"extra":{},"datetime":"2026-12-12T12:00:00Z"}',
];
file_put_contents($logPath, implode("\r\n", $lines) . "\r\n");
$request->payload->PAGE = 1;
$request->payload->LIMIT = 6;
$admin->getLogData($request);
[$framework, $combined, $common, $nginx, $apache, $php] = $admin->data;
if ($admin->pagination['showing'] !== '1 - 6 of 12' || $framework->context->id !== 7 ||
    $combined->message !== '404 GET /test HTTP/1.1' || $combined->level_name !== 'WARNING' ||
    $combined->datetime !== '2000-10-10T13:55:36-07:00' || $combined->raw !== $access ||
    $combined->context['client'] !== '192.0.2.1' || $combined->context['bytes'] !== 42 ||
    $common->context['status'] !== 503 || $common->context['bytes'] !== null || $common->level_name !== 'ERROR') {
    throw new RuntimeException('Framework or access log entry lost data.');
}
if ($nginx->channel !== 'nginx' || $nginx->level_name !== 'WARNING' || $nginx->message !== '12#0: Example' ||
    $apache->channel !== 'apache' || $apache->level_name !== 'ERROR' || $apache->message !== '[pid 42] Example' ||
    $php->channel !== 'php' || $php->level_name !== 'ERROR' || $php->message !== 'Example') {
    throw new RuntimeException('Server error log was parsed incorrectly.');
}
$request->payload->PAGE = 2;
$admin->getLogData($request);
if ($admin->pagination['showing'] !== '7 - 12 of 12' || $admin->data[0]->id !== 4 ||
    json_encode($admin->data) === false || $admin->data[2]->message !== 'Stack trace:' ||
    $admin->data[2]->level_name !== null || $admin->data[2]->channel !== 'php' ||
    $admin->data[3]->message !== '{broken' || $admin->data[4]->message !== $longLine ||
    $admin->data[5]->message !== '0') {
    throw new RuntimeException('Mixed log pagination dropped or corrupted an entry.');
}
echo "Mixed log formats and text fallback passed.\n";

// Protect the migration ledger from accidental edits through the table browser.
$admin->db->exec('CREATE TABLE Migrations (NAME TEXT PRIMARY KEY)');
$admin->getTableList($request);
if (isset($admin->data->Migrations) == true || isset($admin->data->Pages) == false) {
    throw new RuntimeException('Internal table filtering failed.');
}
$request->payload->TABLE = 'migrations';
$admin->getTableData($request);
if ($admin->outputStatusCode !== 403) {
    throw new RuntimeException('Migration history was available through generic table access.');
}
