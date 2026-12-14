<?php
// Provision disabled passkey settings and credentials on existing and fresh installations.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

return function ($db, $driver) {
    $engine = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $db->exec('CREATE TABLE IF NOT EXISTS PasskeySettings (
        ID INTEGER NOT NULL PRIMARY KEY,
        ENABLED INTEGER NOT NULL DEFAULT 0,
        VERSION BIGINT NOT NULL DEFAULT 0
    )' . $engine);

    $userId = $driver === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
    $index = $driver === 'sqlite' ? '' : ', INDEX idx_Passkeys_USER_ID (USER_ID)';
    $db->exec("CREATE TABLE IF NOT EXISTS Passkeys (
        ID CHAR(64) NOT NULL PRIMARY KEY,
        USER_ID $userId NOT NULL,
        RP_ID VARCHAR(253) NOT NULL,
        LABEL VARCHAR(80) NOT NULL,
        CREDENTIAL TEXT NOT NULL,
        REVISION BIGINT NOT NULL DEFAULT 0,
        CREATED_AT BIGINT NOT NULL,
        LAST_USED_AT BIGINT,
        FOREIGN KEY (USER_ID) REFERENCES Users (ID) ON DELETE CASCADE
        $index
    )" . $engine);
    if ($driver === 'sqlite') {
        $db->exec('CREATE INDEX IF NOT EXISTS idx_Passkeys_USER_ID ON Passkeys (USER_ID)');
        // Older SQLite connections may have foreign key enforcement disabled.
        $db->exec('CREATE TRIGGER IF NOT EXISTS delete_user_passkeys AFTER DELETE ON Users
            BEGIN DELETE FROM Passkeys WHERE USER_ID = OLD.ID; END');
    }

    // Make the policy available only after credential storage has been provisioned.
    $insert = $driver === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
    $db->exec($insert . ' INTO PasskeySettings (ID) VALUES (1)');
};
