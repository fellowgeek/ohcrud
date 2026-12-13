<?php
// Keep existing credentials enabled and track changes separately from sign-in counters.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

return function ($db, $driver) {
    // MySQL can commit each ALTER independently. Resume a partially applied migration.
    $rows = $driver === 'sqlite'
        ? $db->query('PRAGMA table_info(Passkeys)')->fetchAll(PDO::FETCH_ASSOC)
        : $db->query('SHOW COLUMNS FROM Passkeys')->fetchAll(PDO::FETCH_ASSOC);
    $columns = array_column($rows, $driver === 'sqlite' ? 'name' : 'Field');
    if (in_array('ENABLED', $columns, true) == false) {
        $db->exec('ALTER TABLE Passkeys ADD COLUMN ENABLED INTEGER NOT NULL DEFAULT 1');
    }
    if (in_array('SESSION_VERSION', $columns, true) == false) {
        $db->exec('ALTER TABLE Passkeys ADD COLUMN SESSION_VERSION BIGINT NOT NULL DEFAULT 0');
    }
};
