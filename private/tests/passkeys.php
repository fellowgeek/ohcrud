<?php
// Exercise per-credential controls against the migration runner's disposable SQLite or MySQL database.
if (PHP_SAPI !== 'cli' || getenv('OHCRUD_MIGRATION_TEST_CONFIG') === false) { exit(1); }
$GLOBALS['OHCRUD'] = true;
$_SERVER['HTTP_HOST'] = 'ohcrud.test';
$_SERVER['HTTPS'] = 'on';
require __DIR__ . '/autoload.php';

function check($condition, $message) {
    if ($condition !== true) {
        throw new RuntimeException($message);
    }
}

// Create two credentials for this site and a third for a different relying party.
$passkeys = new \ohCRUD\Passkeys;
$db = $passkeys->db;
$userId = (int) $db->query("SELECT ID FROM Users WHERE USERNAME = 'inactive'")->fetchColumn();
$first = hash('sha256', 'first');
$second = hash('sha256', 'second');
$other = hash('sha256', 'other');
$insert = $db->prepare("INSERT INTO Passkeys (ID, USER_ID, RP_ID, LABEL, CREDENTIAL, CREATED_AT)
    VALUES (:id, :user, :rp, 'Laptop', 'private fixture', 1)");
foreach ([$first, $second, $other] as $id) {
    $insert->execute([':id' => $id, ':user' => $userId, ':rp' => $id === $other ? 'other.test' : 'ohcrud.test']);
}

// An account owner cannot grant access to a disabled key or use the admin path to skip reauthentication.
$_SESSION['User'] = (object) ['ID' => $userId + 1, 'PERMISSIONS' => 2];
check($passkeys->listForUser($userId) === [], 'Non-admin could list another account.');
$_SESSION['User']->ID = $userId;
check($passkeys->manageUserPasskey($userId, $first, 'delete') === false, 'Non-admin could delete a credential.');
$_SESSION['User'] = (object) ['ID' => $userId + 1, 'PERMISSIONS' => 1];
$keys = $passkeys->listForUser($userId);
check(count($keys) === 2 && (int) $keys[0]->ENABLED === 1, 'Wrong initial credential list.');
check(property_exists($keys[0], 'CREDENTIAL') === false, 'Credential record exposed.');
check($passkeys->manageUserPasskey($userId + 1, $first, 'disable') === false, 'Wrong account accepted.');
check($passkeys->manageUserPasskey($userId, $other, 'delete') === false, 'Wrong site accepted.');
check($passkeys->manageUserPasskey($userId, $first, 'invalid') === false, 'Unknown action accepted.');
check($passkeys->manageUserPasskey($userId, [], 'delete') === false, 'Invalid ID accepted.');

// Only sessions for the affected key end. Toggling the key back on must not revive them.
$settingsFile = __SELF__ . 'settings.php';
$original = file_get_contents($settingsFile);
check($passkeys->setEnabled(true), 'Could not enable site policy.');
$enabledSource = str_replace("define('__OHCRUD_PASSKEY_ENABLED__', false)", "define('__OHCRUD_PASSKEY_ENABLED__', true)", $original);
check($original !== $enabledSource && file_get_contents($settingsFile) === $enabledSource, 'Unexpected settings edit.');
$version = (int) $passkeys->settings()->VERSION;
$active = function ($id, $sessionVersion) use ($db, $userId, $version) {
    $session = (object) ['id' => $id, 'version' => $version, 'sessionVersion' => $sessionVersion];
    return \ohCRUD\Passkeys::sessionCredentialIsActive($db, $userId, $session);
};
check($active($first, 0), 'Fresh session rejected.');
check($passkeys->manageUserPasskey($userId, $first, 'disable'), 'Disable failed.');
check($active($first, 0) === false && $active($second, 0) === true, 'Disable affected the wrong sessions.');
check($passkeys->manageUserPasskey($userId, $first, 'enable'), 'Enable failed.');
check($active($first, 0) === false && $active($first, 2) === true, 'Session restored after re-enable.');
check($passkeys->manageUserPasskey($userId, $first, 'delete'), 'Delete failed.');
check($active($first, 2) === false && count($passkeys->listForUser($userId)) === 1, 'Deleted credential retained.');
check($passkeys->setEnabled(false) && $active($second, 0) === false, 'Site-wide setting ignored.');
check($passkeys->manageUserPasskey($userId, $second, 'disable'), 'Admin blocked while site policy is off.');
check(file_get_contents($settingsFile) === $original, 'Disabling passkeys did not restore the file.');

// A manual configuration change must supersede the database mirror on the next request.
$db->exec('UPDATE PasskeySettings SET ENABLED = 1 WHERE ID = 1');
$policy = $passkeys->settings();
check((int) $policy->ENABLED === 0 && (int) $policy->VERSION === $version + 2, 'File policy ignored.');
check($active($second, 0) === false, 'Old session revived after a policy change.');

// A computed setting cannot be safely rewritten. Leave the entire batch unchanged.
$computed = str_replace("define('__OHCRUD_DEBUG_MODE__', false)", "define('__OHCRUD_DEBUG_MODE__', (bool) 0)", $original);
file_put_contents($settingsFile, $computed);
check(\ohCRUD\SiteSettings::save($db, ['PASSKEY_ENABLED' => true, 'DEBUG_MODE' => true]) === false, 'Computed value accepted.');
check(file_get_contents($settingsFile) === $computed && $passkeys->enabled() === false, 'Failed save changed policy.');
file_put_contents($settingsFile, $original);
echo "Passkey permissions, credential scope, status changes and session invalidation passed.\n";
