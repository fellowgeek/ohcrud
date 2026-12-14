<?php
namespace app\controllers;

// Prevent direct access to this class.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

// Controller cAdmin - admin controller used by the CMS admin interface.

#[\ohCRUD\Permission(1)]
class cAdmin extends \ohCRUD\DB {

    public ?array $pagination = null;

    // Clear published cache entries and generated asset bundles, even when caching is currently off.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function clearCache($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false) {
            return $this->error('Missing or invalid CSRF token.')->output();
        }

        // Match only the filenames produced by Core and cCMS. Leave in-progress writes alone.
        $locations = [
            [rtrim(__OHCRUD_CACHE_PATH__, '/'), '/^[a-f0-9]{32}\.cache$/D'],
            [__SELF__ . 'global/minified', '/^[a-f0-9]{40}\.min\.(css|js)$/D'],
        ];
        $cleared = 0;
        $failed = false;
        foreach ($locations as [$directory, $pattern]) {
            if ($directory === '' || is_link($directory) == true) {
                $failed = true;
                continue;
            }
            if (file_exists($directory) == false) {
                continue;
            }
            try {
                foreach (new \FilesystemIterator($directory) as $file) {
                    if (preg_match($pattern, $file->getFilename()) !== 1 || $file->isLink() == true || $file->isFile() == false) {
                        continue;
                    }
                    if (@unlink($file->getPathname()) == true) {
                        $cleared++;
                    } elseif (file_exists($file->getPathname()) == true) {
                        $failed = true;
                    }
                }
            } catch (\RuntimeException | \ErrorException $exception) {
                $failed = true;
            }
        }

        $this->data = ['cleared' => $cleared];
        if ($failed == true) {
            return $this->error('Some cache files could not be cleared. Check the cache directories and permissions.', 500)->output();
        }
        return $this->output();
    }

    // Save only the changed site switches from the current administrator session.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function saveSettings($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false) {
            return $this->error('Missing or invalid CSRF token.')->output();
        }
        $changes = $request->payload->SETTINGS ?? null;
        if (is_object($changes) == false || \ohCRUD\SiteSettings::save($this->db, (array) $changes) == false) {
            return $this->error('Unable to save settings. Reload the page and check the configuration and file permissions.', 403)->output();
        }
        $this->log('info', 'Site settings saved.', ['user' => $_SESSION['User']->ID, 'changes' => $changes]);
        $this->data = ['signedOut' => ($changes->PASSKEY_ENABLED ?? null) === false && isset($_SESSION['authentication']->passkey)];
        return $this->output();
    }

    // Update the installation-wide passkey policy from the current administrator session.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function setPasskeyPolicy($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false) {
            return $this->error('Missing or invalid CSRF token.')->output();
        }
        $passkeys = new \ohCRUD\Passkeys;
        if ($passkeys->setEnabled($request->payload->ENABLED ?? null) === false) {
            return $this->error('Unable to change passkey policy. Check the setting and HTTPS configuration.', 403)->output();
        }
        $this->data = true;
        return $this->output();
    }

    // Load only the information needed by the user editor.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function getUserPasskeys($request) {
        return $this->userPasskeyResponse($request, false);
    }

    // Enable, disable or delete one of the selected user's credentials.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function manageUserPasskey($request) {
        return $this->userPasskeyResponse($request, true);
    }

    // Refresh the list after a change without saving other edits to the user.
    private function userPasskeyResponse($request, $change) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);
        $payload = $request->payload ?? null;
        if ($this->checkCSRF($payload->CSRF ?? '') === false) {
            return $this->error('Missing or invalid CSRF token.')->output();
        }
        $userId = $payload->USER_ID ?? null;
        if (is_int($userId) == false || $userId < 1) {
            return $this->error('Invalid user ID.')->output();
        }

        $passkeys = new \ohCRUD\Passkeys;
        $policy = $passkeys->settings();
        if (\ohCRUD\Passkeys::relyingPartyId() === null || $policy === null) {
            return $this->error('Configure passkeys under Server → Settings first.', 403)->output();
        }
        if ($change == true && $passkeys->manageUserPasskey($userId, $payload->ID ?? null, $payload->ACTION ?? null) === false) {
            return $this->error('Unable to change this passkey. Reopen the user to refresh the list.', 409)->output();
        }
        $this->data = (object) [
            'enabled' => (int) $policy->ENABLED === 1,
            'credentials' => $passkeys->listForUser($userId),
            'signedOut' => $change == true && ($_SESSION['authentication']->passkey->id ?? null) === $payload->ID,
        ];
        return $this->output();
    }

    // Reserve authentication state and passkey data for dedicated security operations.
    private function isInternalSecurityTable($table) {
        return in_array(strtolower($table), ['authstate', 'passkeysettings', 'passkeys'], true);
    }

    // This function returns a list of all the tables in the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function getTableList($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        $this->data = $this->details();
        unset($this->data->AuthState, $this->data->PasskeySettings, $this->data->Passkeys);
        unset($this->pagination);

        $this->output();
    }

    // This function returns information about the table(s) in the database and their columns.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function getTableDetails($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        if (isset($request->payload) == true && isset($request->payload->TABLE) == true) {
            // Cleanup the input data
            $table = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->TABLE);
            if ($this->isInternalSecurityTable($table) == true) {
                return $this->error('This table requires its dedicated security operations.', 403)->output();
            }
            // Get column details for the given table
            $this->data = $this->details($table, isset($request->payload->COLUMNS) ? true : false);
        } else {
            // Get column details for all tables
            $this->data = $this->details('', isset($request->payload->COLUMNS) ? true : false);
        }
        unset($this->pagination);

        unset($this->data->AuthState, $this->data->PasskeySettings, $this->data->Passkeys);

        // Update the COLUMNS details and add ICON based on detected data types.
        foreach($this->data as $outerIndex => $outerValue) {
            if (isset($outerValue->COLUMNS) == false) {
                continue;
            }

            $columns = $this->data->{$outerIndex}->COLUMNS;
            foreach ($columns as $innerIndex => $innerValue) {
                $this->data->{$outerIndex}->COLUMNS[$innerIndex]->ICON = $this->getFAIconForDetectedType(
                    $this->data->{$outerIndex}->COLUMNS[$innerIndex]->TYPE,
                    $this->data->{$outerIndex}->COLUMNS[$innerIndex]->DETECTED_TYPE,
                    $innerValue->NAME
                );
            }
        }

        $this->output();
    }

    // This function returns the data for a given table in the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function getTableData($request) {

        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->TABLE) == true ||
            empty($request->payload->PAGE) == true ||
            empty($request->payload->LIMIT) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->TABLE);
        if ($this->isInternalSecurityTable($table) == true) {
            return $this->error('This table requires its dedicated security operations.', 403)->output();
        }

        // Whitelist validation for ORDER and ORDER_BY clauses
        $tableColumns = [];
        $tableDetails = $this->details($table, true);
        $tableObject = null;
        if(is_object($tableDetails) && !empty(get_object_vars($tableDetails))) {
            $tableName = array_keys(get_object_vars($tableDetails))[0];
            $tableObject = $tableDetails->$tableName;
        }

        if(isset($tableObject->COLUMNS)) {
            foreach($tableObject->COLUMNS as $column) {
                $tableColumns[] = $column->NAME;
            }
        }

        // Default values for optional parameters.
        $page = (int) $request->payload->PAGE<= 0 ? 1 : (int) $request->payload->PAGE;
        $limit = (int) $request->payload->LIMIT <= 0 ? 10 : min(100, (int) $request->payload->LIMIT);

        $order = $request->payload->ORDER ??  'DESC';
        if (strtoupper($order) !== 'ASC' && strtoupper($order) !== 'DESC') {
            $order = 'DESC';
        }

        $orderBy = $request->payload->ORDER_BY ?? $this->getPrimaryKeyColumn($table);
        if ($orderBy != false && (empty($tableColumns) || in_array($orderBy, $tableColumns) == false)) {
            $orderBy = $this->getPrimaryKeyColumn($table);
        }

        // Get total records
        $totalRecords = $this->run("SELECT COUNT(*) AS `COUNT` FROM " . $table, [], false)->first()->COUNT;
        $totalPages = ceil($totalRecords / $limit);

        // Clamp the page after calculating totals with the effective limit.
        if ($page > $totalPages) $page = max(1, (int) $totalPages);
        $offset = ($page - 1) * $limit;
        if ($offset <= 0) $offset = 0;

        // Build the SQL query
        $SQL = "SELECT * FROM " . $table . "\n";
        if ($orderBy != false) {
            $SQL .= "ORDER BY " . $orderBy . " " . $order . "\n";
        }
        $SQL .= "LIMIT ". $limit . " OFFSET " . $offset . ";";
        $this->data = $this->run($SQL)->data;

        // Stop if there are errors
        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the data and shorten long results and obfuscate ohCRUD secrets
        foreach ($this->data as $index => $value) {

            // Obfuscate secrets
            if (strtolower($table) === 'users') {
                $this->data[$index]->PASSWORD = '**********';
                $this->data[$index]->TOKEN = '**********';
                $this->data[$index]->TOTP_SECRET = '**********';
            }
            // Shorten long results
            foreach ($value as $key => $value) {
                if (gettype($value) === 'string') {
                    $this->data[$index]->{$key} = $this->shortenString($value, 100);
                }
            }
        }

        // Get pagination meta data
        $hasNextPage = $page < $totalPages;
        $hasPreviousPage = $page > 1;
        $showingRangeFrom = $totalRecords > 0 ? ($offset + 1) : 0;
        $showingRangeTo = ($offset + $limit);
        if ($showingRangeTo > $totalRecords) $showingRangeTo = $totalRecords;

        $showing = $showingRangeFrom . ' - ' . $showingRangeTo . ' of ' . $totalRecords;

        $this->pagination = [
            'totalRecords' => $totalRecords,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'limit' => $limit,
            'hasNextPage' => $hasNextPage,
            'hasPreviousPage' => $hasPreviousPage,
            'showing' => $showing
        ];

        $this->output();
    }

    // This function inserts a new row into a given table in the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function createTableRow($request) {

        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->TABLE) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->TABLE);
        if ($this->isInternalSecurityTable($table) == true || strtolower($table) === 'users') {
            return $this->error('This table requires its dedicated security operations.', 403)->output();
        }

        // Remove unwanted data from the payload
        unset($request->payload->CSRF);
        unset($request->payload->TABLE);

        // Remove ohCRUD stamp from the payload
        unset($request->payload->CDATE);
        unset($request->payload->MDATE);
        unset($request->payload->CUSER);
        unset($request->payload->MUSER);

        // Update the row in the database
        $this->create(
            $table,
            (array) $request->payload
        );

        $this->data = new \stdClass();
        $this->output();
    }

    // This function returns the data for a given table row in the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function readTableRow($request) {

        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->TABLE) == true ||
            empty($request->payload->KEY_COLUMN) == true ||
            empty($request->payload->KEY_VALUE) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->TABLE);
        if ($this->isInternalSecurityTable($table) == true) {
            return $this->error('This table requires its dedicated security operations.', 403)->output();
        }
        $keyColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->KEY_COLUMN);

        // Read the row from the database
        $this->data = $this->read(
            $table,
            $keyColumn . " = :KEY_VALUE",
            [
                'KEY_VALUE' => $request->payload->KEY_VALUE
            ]
        )->first();

        // Obfuscate secrets
        if (strtolower($table) === 'users') {
            $this->data->PASSWORD = '**********';
            $this->data->TOKEN = '**********';
            $this->data->TOTP_SECRET = '**********';
        }

        $this->output();
    }

    // This function updates a row in a given table in the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function updateTableRow($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->TABLE) == true ||
            empty($request->payload->KEY_COLUMN) == true ||
            empty($request->payload->KEY_VALUE) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->TABLE);
        if ($this->isInternalSecurityTable($table) == true || strtolower($table) === 'users') {
            return $this->error('This table requires its dedicated security operations.', 403)->output();
        }
        $keyColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->KEY_COLUMN);
        $keyValue = $request->payload->KEY_VALUE;

        // Remove unwanted data from the payload
        unset($request->payload->CSRF);
        unset($request->payload->TABLE);
        unset($request->payload->KEY_COLUMN);
        unset($request->payload->{$keyColumn});
        unset($request->payload->KEY_VALUE);

        // Remove ohCRUD stamp from the payload
        unset($request->payload->CDATE);
        unset($request->payload->MDATE);
        unset($request->payload->CUSER);
        unset($request->payload->MUSER);

        // Update the row in the database
        $this->update(
            $table,
            (array) $request->payload,
            $keyColumn . " = :KEY_VALUE",
            [
                'KEY_VALUE' => $keyValue
            ],
        );

        $this->data = new \stdClass();
        $this->output();
    }

    // This function creates a new user row in the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function createUserRow($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->USERNAME) == true ||
            empty($request->payload->EMAIL) == true ||
            empty($request->payload->NAME) == true ||
            empty($request->payload->GROUP) == true ||
            empty($request->payload->PERMISSIONS) == true ||
            empty($request->payload->PASSWORD) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Remove unwanted data from the payload
        unset($request->payload->CSRF);
        unset($request->payload->HASH);
        unset($request->payload->TOKEN);
        unset($request->payload->TOTP_SECRET);

        // Remove ohCRUD stamp from the payload
        unset($request->payload->CDATE);
        unset($request->payload->MDATE);
        unset($request->payload->CUSER);
        unset($request->payload->MUSER);

        // Prepare the data : USERNAME
        if (isset($request->payload->USERNAME) == true) {
            $request->payload->USERNAME = trim(strtolower($request->payload->USERNAME));
            if (strlen($request->payload->USERNAME) < 3) {
                $this->error('Username must be at least 3 characters long.');
            }
            if (strlen($request->payload->USERNAME) > 32) {
                $this->error('Username must be at most 32 characters long.');
            }
            if (preg_match('/^[a-z0-9]+$/', $request->payload->USERNAME) == false) {
                $this->error('Invalid username.');
            }
        }

        // Prepare the data : EMAIL
        if (isset($request->payload->EMAIL) == true) {
            $request->payload->EMAIL = trim(strtolower($request->payload->EMAIL));
            if (filter_var($request->payload->EMAIL, FILTER_VALIDATE_EMAIL) == true) {
                $request->payload->HASH = hash('sha1', $request->payload->EMAIL);
            } else {
                $this->error('Invalid email address.');
            }
        }
        // Prepare the data : NAME
        if (isset($request->payload->NAME) == true) {
            $request->payload->NAME = trim($request->payload->NAME);
            if (strlen($request->payload->NAME) > 32) {
                $this->error('Name must be at most 32 characters long.');
            }
            if (preg_match('/^[ a-zA-Z0-9]+$/', $request->payload->NAME) == false) {
                $this->error('Invalid name.');
            }
        }

        // Prepare the data : GROUP
        if (isset($request->payload->GROUP) == true) {
            if (is_numeric($request->payload->GROUP) == false) {
                $this->error('Invalid group.');
            } else {
                $request->payload->GROUP = (int) $request->payload->GROUP;
                if ($request->payload->GROUP  < 1) {
                    $this->error('Invalid group.');
                }
            }
        }

        // Prepare the data : PERMISSIONS
        if (isset($request->payload->PERMISSIONS) == true) {
            if (is_numeric($request->payload->PERMISSIONS) == false) {
                $this->error('Invalid permissions.');
            } else {
                $request->payload->PERMISSIONS = (int) $request->payload->PERMISSIONS;
                if ($request->payload->PERMISSIONS < 1) {
                    $this->error('Invalid permissions.');
                }
            }
        }

        // Prepare the data : STATUS
        if (isset($request->payload->STATUS) == true) {
            $request->payload->STATUS = (int) $request->payload->STATUS;
            if ($request->payload->STATUS != $this::ACTIVE && $request->payload->STATUS != $this::INACTIVE) {
                $this->error('Invalid status.');
            }
        }

        // Prepare the data : PASSWORD
        if (isset($request->payload->PASSWORD) == true && $request->payload->PASSWORD !== '**********') {
            $checkPasswordSecurity = \ohCRUD\Users::checkPasswordSecurity($request->payload->PASSWORD);
            if ($checkPasswordSecurity === 'secure') {
                $request->payload->PASSWORD = password_hash(
                    $request->payload->PASSWORD . __OHCRUD_SECRET__,
                    PASSWORD_BCRYPT,
                    [
                        'cost' => 14
                    ]
                );
            } else {
                $this->error($checkPasswordSecurity);
            }
        }

        // Factor state can only change through proof-of-possession endpoints.
        $existingTOTP = 0;
        if (isset($request->payload->TOTP) == true && (int) $request->payload->TOTP !== $existingTOTP) {
            return $this->error('Use the account security page to change TOTP.', 403)->output();
        }

        // Prepare the data : TOTP
        if (isset($request->payload->TOTP) == true) {
            $request->payload->TOTP = (int) $request->payload->TOTP;
            if ($request->payload->TOTP != $this::ACTIVE && $request->payload->TOTP != $this::INACTIVE) {
                $this->error('Invalid TOTP status.');
            }
        }

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Update the row in the database
        $this->create(
            'Users',
            (array) $request->payload
        );

        $this->data = new \stdClass();
        $this->output();
    }

    // This function update a user row in the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function updateUserRow($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->ID) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $id = (int) $request->payload->ID;

        // Remove unwanted data from the payload
        unset($request->payload->CSRF);
        unset($request->payload->HASH);
        unset($request->payload->TOKEN);
        unset($request->payload->TOTP_SECRET);

        // Remove ohCRUD stamp from the payload
        unset($request->payload->CDATE);
        unset($request->payload->MDATE);
        unset($request->payload->CUSER);
        unset($request->payload->MUSER);

        // Prepare the data : USERNAME
        if (isset($request->payload->USERNAME) == true) {
            $request->payload->USERNAME = trim(strtolower($request->payload->USERNAME));
            if (strlen($request->payload->USERNAME) < 3) {
                $this->error('Username must be at least 3 characters long.');
            }
            if (strlen($request->payload->USERNAME) > 32) {
                $this->error('Username must be at most 32 characters long.');
            }
            if (preg_match('/^[a-z0-9]+$/', $request->payload->USERNAME) == false) {
                $this->error('Invalid username.');
            }
        }

        // Prepare the data : EMAIL
        if (isset($request->payload->EMAIL) == true) {
            $request->payload->EMAIL = trim(strtolower($request->payload->EMAIL));
            if (filter_var($request->payload->EMAIL, FILTER_VALIDATE_EMAIL) == true) {
                $request->payload->HASH = hash('sha1', $request->payload->EMAIL);
            } else {
                $this->error('Invalid email address.');
            }
        }

        // Prepare the data : NAME
        if (isset($request->payload->NAME) == true) {
            $request->payload->NAME = trim($request->payload->NAME);
            if (strlen($request->payload->NAME) > 32) {
                $this->error('Name must be at most 32 characters long.');
            }
            if (preg_match('/^[ a-zA-Z0-9]+$/', $request->payload->NAME) == false) {
                $this->error('Invalid name.');
            }
        }

        // Prepare the data : GROUP
        if (isset($request->payload->GROUP) == true) {
            if (is_numeric($request->payload->GROUP) == false) {
                $this->error('Invalid group.');
            } else {
                $request->payload->GROUP = (int) $request->payload->GROUP;
                if ($request->payload->GROUP  < 1) {
                    $this->error('Invalid group.');
                }
            }
        }

        // Prepare the data : PERMISSIONS
        if (isset($request->payload->PERMISSIONS) == true) {
            if (is_numeric($request->payload->PERMISSIONS) == false) {
                $this->error('Invalid permissions.');
            } else {
                $request->payload->PERMISSIONS = (int) $request->payload->PERMISSIONS;
                if ($request->payload->PERMISSIONS < 1) {
                    $this->error('Invalid permissions.');
                }
            }
        }

        // Prepare the data : STATUS
        if (isset($request->payload->STATUS) == true) {
            $request->payload->STATUS = (int) $request->payload->STATUS;
            if ($request->payload->STATUS != $this::ACTIVE && $request->payload->STATUS != $this::INACTIVE) {
                $this->error('Invalid status.');
            }
        }

        // Prepare the data : PASSWORD
        if (isset($request->payload->PASSWORD) == true && $request->payload->PASSWORD !== '**********') {
            $checkPasswordSecurity = \ohCRUD\Users::checkPasswordSecurity($request->payload->PASSWORD);
            if ($checkPasswordSecurity === 'secure') {
                $request->payload->PASSWORD = password_hash(
                    $request->payload->PASSWORD . __OHCRUD_SECRET__,
                    PASSWORD_BCRYPT,
                    [
                        'cost' => 14
                    ]
                );
            } else {
                $this->error($checkPasswordSecurity);
            }
        } else {
            unset($request->payload->PASSWORD);
        }

        // Factor state can only change through proof-of-possession endpoints.
        $existingTOTP = (int) ((new \ohCRUD\Users)->read('Users', 'ID = :ID', [':ID' => $id])->first()->TOTP ?? 0);
        if (isset($request->payload->TOTP) == true && (int) $request->payload->TOTP !== $existingTOTP) {
            return $this->error('Use the account security page to change TOTP.', 403)->output();
        }

        // Prepare the data : TOTP
        if (isset($request->payload->TOTP) == true) {
            $request->payload->TOTP = (int) $request->payload->TOTP;
            if ($request->payload->TOTP != $this::ACTIVE && $request->payload->TOTP != $this::INACTIVE) {
                $this->error('Invalid TOTP status.');
            }
        }

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Update the row in the database
        $this->update(
            'Users',
            (array) $request->payload,
            "ID = :ID",
            [
                ':ID' => $id
            ],
        );

        $this->data = new \stdClass();
        $this->output();
    }

    // This function deletes a row from a given table in the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function deleteTableRow($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->TABLE) == true ||
            empty($request->payload->KEY_COLUMN) == true ||
            empty($request->payload->KEY_VALUE) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->TABLE);
        if ($this->isInternalSecurityTable($table) == true) {
            return $this->error('This table requires its dedicated security operations.', 403)->output();
        }
        $keyColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $request->payload->KEY_COLUMN);

        // Check for super admins if we are deleting records from the Users table
        if (strtolower($table) === 'users') {
            $user = $this->read(
                $table,
                $keyColumn . " = :KEY_VALUE",
                [
                'KEY_VALUE' => $request->payload->KEY_VALUE
                ]
            )->first();

            // Check if the user is a super admin
            if ($user != false && (int) $user->STATUS === 1 && (int) $user->PERMISSIONS === 1) {

                // Get the number of super admins
                $superAdmins = $this->run(
                    "SELECT
                        COUNT(ID) AS `COUNT`
                    FROM
                        `Users`
                    WHERE
                        `PERMISSIONS` = 1 AND
                        `STATUS` = 1
                    "
                )->first();

                // Check if this is the last super admin
                if ((int) $superAdmins->COUNT === 1) {
                    $this->error('You can\'t delete the only existing superuser.' , 403);
                    $this->data = new \stdClass();
                    $this->output();
                    return $this;
                }
            }
        }

        // Delete the file if we are deleting records from the Files table
        if (strtolower($table) === 'files') {
            $file = $this->read(
                $table,
                $keyColumn . " = :KEY_VALUE",
                [
                    'KEY_VALUE' => $request->payload->KEY_VALUE
                ]
            )->first();

            if ($file != false) {
                // Resolve stored paths before unlinking: database edits cannot escape uploads.
                $uploadRoot = realpath(__SELF__ . 'global/files');
                $filePath = realpath(__SELF__ . $file->PATH);
                if ($filePath !== false && ($uploadRoot === false ||
                    strpos($filePath, $uploadRoot . DIRECTORY_SEPARATOR) !== 0)) {
                    return $this->error('Invalid upload path.', 403)->output();
                }
                $fileInfo = pathinfo($file->PATH);
                $filesFound = [];
                if ($uploadRoot !== false && preg_match('/^[a-f0-9]{32}$/D', $fileInfo['filename']) === 1 &&
                    preg_match('/^[a-z0-9]+$/D', $fileInfo['extension'] ?? '') === 1) {
                    $filesFound = glob($uploadRoot . '/' . $fileInfo['filename'] . '_*.' . $fileInfo['extension']);
                }
                if ($filePath !== false && is_file($filePath) == true) {
                    unlink($filePath);
                }
                // Delete all resized versions of the file
                if (is_array($filesFound) == true) {
                    foreach ($filesFound as $foundFile) {
                        $absoluteFilePath = $foundFile;
                        if (file_exists($absoluteFilePath) == true) {
                            unlink($absoluteFilePath);
                        }
                    }
                }
            }
        }

        // Delete the row from the database
        $this->delete(
            $table,
            $keyColumn . " = :KEY_VALUE",
            [
                'KEY_VALUE' => $request->payload->KEY_VALUE
            ]
        );

        $this->data = new \stdClass();
        $this->output();
    }

    // This function returns the secrets for a given user.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function getUserSecrets($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->ID) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $id = (int) $request->payload->ID;

        // Read the user secrets from the database
        $user = $this->data = $this->read(
            'Users',
            'ID = :ID',
            [
                ':ID' => $id
            ],
            'USERNAME, HASH ,TOKEN, TOTP_SECRET'
        )->first();

        if ($user == false) {
            $this->error('User not found.', 404);
            $this->output();
            return $this;
        }

        // Process HASH
        if (empty($user->HASH) == true) {
            $this->data->HASH = false;
        } else {
            $this->data->HASH = $user->HASH;
        }

        // Process TOKEN
        if (empty($user->HASH) == true || empty($user->TOKEN) == true) {
            $this->data->TOKEN = false;
        } else {
            $this->data->TOKEN = $user->HASH . $this->decryptText($user->TOKEN);
        }

        // Enrolled authenticators are never redisplayed or returned through admin APIs.
        $this->data->TOTP_SECRET = false;
        $this->data->QR_CODE = false;

        $this->output();
    }

    // This function re-generates secrets for a given user.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function refreshUserSecrets($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->ID) == true ||
            empty($request->payload->SECRET_TYPE) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $id = (int) $request->payload->ID;
        $secretType = $request->payload->SECRET_TYPE ?? '';

        // Check if the secret type is valid
        if (in_array($secretType, ['TOKEN', 'TOTP_SECRET']) == false) {
            $this->error('Invalid secret type.');
            $this->output();
            return $this;
        }

        // Check if user exists
        $userExists = $this->data = $this->read(
            'Users',
            'ID = :ID',
            [
                ':ID' => $id
            ],
            'ID'
        )->first();

        if ($userExists === false) {
            $this->error('User not found.', 404);
            $this->output();
            return $this;
        }

        // Get user model instance
        $User = new \ohCRUD\Users();

        // Re-generate the secret
        switch ($secretType) {
            case 'TOKEN':
                $User->enableTOKEN($id);
                break;

            case 'TOTP_SECRET':
                $this->error('Use your account security page to enroll or replace an authenticator.', 403);
                break;
        }

        $this->output();
    }

    // This function returns a list of all available log files.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function getLogList($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();
        $result = [];

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Get a list of log files in the '__OHCRUD_LOG_PATH__' directory
        $scan = glob(__OHCRUD_LOG_PATH__ . '*.log');

        // Only offer regular files that the log viewer can open.
        foreach ($scan as $logFile) {
            if ($this->isLogFile(basename($logFile)) == false) {
                continue;
            }
            $result[] = [
                'NAME' => basename($logFile),
                'PATH' => __OHCRUD_LOG_PATH__ . basename($logFile)
            ];
        }
        $this->data = $result;
        unset($this->pagination);

        $this->output();
    }

    // This function returns the data from a given log file with pagination support.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function getLogData($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->LOG) == true ||
            empty($request->payload->PAGE) == true ||
            empty($request->payload->LIMIT) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Use the same log directory and filenames as the admin list.
        $filename = $request->payload->LOG;
        if ($this->isLogFile($filename) == false) {
            $this->error('Log file not found or invalid path.', 404);
            $this->output();
            return $this;
        }
        $filepath = __OHCRUD_LOG_PATH__ . $filename;

        // Default values for optional parameters.
        $page = (int) $request->payload->PAGE <= 0 ? 1 : (int) $request->payload->PAGE;
        $limit = (int) $request->payload->LIMIT <= 0 ? 10 : min(100, (int) $request->payload->LIMIT);

        // Get total records
        $totalRecords = $this->countLogRecords($filename);
        if ($totalRecords === false) {
            $this->error('Log file not found.', 404);
            $this->output();
            return $this;
        }

        // Calculate total pages
        $totalPages = ceil($totalRecords / $limit);

        // Clamp the page after calculating totals with the effective limit.
        if ($page > $totalPages) $page = max(1, (int) $totalPages);
        $offset = ($page - 1) * $limit;
        if ($offset < 0) $offset = 0;

        // Open log file
        $fp = fopen($filepath, 'r');
        if (!$fp) {
            $this->error('Unable to open log file: ' . $filename, 500);
            $this->output();
            return $this;
        }

        // Read backwards from a fixed end position, retaining only the requested page.
        fseek($fp, 0, SEEK_END);
        $position = ftell($fp);
        $currentLine = '';
        $foundLines = 0;
        $this->data = [];

        while ($position > 0 && $foundLines < $limit + $offset) {
            $seekSize = min(4096, $position);
            $position -= $seekSize;
            fseek($fp, $position);
            $lines = explode("\n", fread($fp, $seekSize) . $currentLine);

            // The first fragment is complete only when we reach the start of the file.
            if ($position > 0) {
                $currentLine = array_shift($lines);
            }

            foreach (array_reverse($lines) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                if ($foundLines >= $offset) {
                    $this->data[] = $this->parseLogLine(rtrim($line, "\r"));
                }
                $foundLines++;
                if ($foundLines >= $limit + $offset) {
                    break;
                }
            }
        }
        fclose($fp);

        // Get pagination meta data
        $hasNextPage = $page < $totalPages;
        $hasPreviousPage = $page > 1;
        $showingRangeFrom = $totalRecords > 0 ? ($offset + 1) : 0;
        $showingRangeTo = ($offset + $limit);
        if ($showingRangeTo > $totalRecords) $showingRangeTo = $totalRecords;

        $showing = $showingRangeFrom . ' - ' . $showingRangeTo . ' of ' . $totalRecords;

        $this->pagination = [
            'totalRecords' => $totalRecords,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'limit' => $limit,
            'hasNextPage' => $hasNextPage,
            'hasPreviousPage' => $hasPreviousPage,
            'showing' => $showing
        ];

        $this->output();
    }

    // This function clears the contents of a given log file.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function clearLog($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        // Initializes variables
        $this->data = new \stdClass();

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->LOG) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Use the same log directory and filenames as the admin list.
        $filename = $request->payload->LOG;
        if ($this->isLogFile($filename) == false) {
            $this->error('Log file not found or invalid path.', 404);
            $this->output();
            return $this;
        }
        $filepath = __OHCRUD_LOG_PATH__ . $filename;

        // Clear the log file
        file_put_contents($filepath, '');
        $this->unsetCache('cAdmin:logCount:' . __OHCRUD_LOG_PATH__ . $filename);
        $this->log('info', 'Log file truncated.');
        $this->success = true;

        $this->output();
    }

    // This function runs a raw SQL query against the database.
    #[\ohCRUD\Endpoint(permission: 1, methods: ['POST'])]
    public function runSQLQuery($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

        if(__OHCRUD_ADMIN_ENABLE_SQL_EXECUTION__ === false) {
            $this->error('SQL execution is disabled.', 403);
            $this->output();
            return $this;
        }

        // Delay to mitigate brute force and timing attacks, only in production mode
        if(__OHCRUD_DEBUG_MODE__ == false) {
            usleep(rand(500000, 1000000));
        }

        // Initializes variables
        $this->data = new \stdClass();
        $this->pagination = null;

        // Performs CSRF token validation and displays an error if the token is missing or invalid.
        if ($this->checkCSRF($request->payload->CSRF ?? '') === false)
            $this->error('Missing or invalid CSRF token.');

        // Check if the request payload contains the necessary data.
        if (isset($request->payload) == false ||
            empty($request->payload->SQL) == true)
            $this->error('Missing or incomplete data.');

        if ($this->success === false) {
            $this->output();
            return $this;
        }

        // Cleanup the input data
        $sql = $this->stripSQLComments($request->payload->SQL);

        // Check if SQL is empty after stripping comments
        if (trim($sql) === '') {
            $this->error('The SQL query is empty or contains only comments.');
            $this->output();
            return $this;
        }

        // Handle pagination for SELECT queries
        if (preg_match("/^SELECT(.*?)/i", $sql) === 1) {

            // Default values for optional parameters.
            if (isset($request->payload->PAGE) == false) $request->payload->PAGE = 1;
            if (isset($request->payload->LIMIT) == false) $request->payload->LIMIT = 10;
            $page = (int) $request->payload->PAGE<= 0 ? 1 : (int) $request->payload->PAGE;
            $limit = (int) $request->payload->LIMIT <= 0 ? 10 : min(100, (int) $request->payload->LIMIT);

            // Get total records
            $totalRecords = $this->run("SELECT COUNT(*) AS `COUNT` FROM ( {$sql} ) AS _total_records_query;", [], false)->first()->COUNT ?? 0;
            $totalPages = ceil($totalRecords / $limit);

            // Clamp the page after calculating totals with the effective limit.
            if ($page > $totalPages) $page = max(1, (int) $totalPages);
            $offset = ($page - 1) * $limit;
            if ($offset <= 0) $offset = 0;

            // Modify the SQL to include LIMIT and OFFSET
            $limitedSQL = "SELECT *
                FROM (
                    {$sql}
                ) AS _limited_query
                LIMIT {$limit} OFFSET {$offset};
            ";
            $sql = $limitedSQL;

            // Get pagination meta data
            $hasNextPage = $page < $totalPages;
            $hasPreviousPage = $page > 1;
            $showingRangeFrom = $totalRecords > 0 ? ($offset + 1) : 0;
            $showingRangeTo = ($offset + $limit);
            if ($showingRangeTo > $totalRecords) $showingRangeTo = $totalRecords;

            $showing = $showingRangeFrom . ' - ' . $showingRangeTo . ' of ' . $totalRecords;

            $this->pagination = [
                'totalRecords' => $totalRecords,
                'totalPages' => $totalPages,
                'currentPage' => $page,
                'limit' => $limit,
                'hasNextPage' => $hasNextPage,
                'hasPreviousPage' => $hasPreviousPage,
                'showing' => $showing
            ];
        }

        // Run the query
        try {
            $this->data = new \stdClass();
            $result = $this->db->prepare($sql);
            $this->success = $result->execute();

            // Check if execution failed
            if ($this->success === false) {
                $errorInfo = $result->errorInfo();
                $errorMessage = "DB Error: " . (isset($errorInfo[2]) ? $errorInfo[2] : "Unknown error.");
                $this->error($errorMessage, 500);
                return $this->output();
            }

            // Determine query type and handle return
            $sqlCommand = strtoupper(substr($sql, 0, strpos($sql, ' ') ?: strlen($sql)));

            // SELECT and EXPLAIN (which behaves like SELECT in returning a result set)
            if (preg_match("/^SELECT(.*?)/i", $sql) === 1 || $sqlCommand === 'EXPLAIN') {
                $result->setFetchMode(\PDO::FETCH_ASSOC);
                $rows = array();
                while ($row = $result->fetch()) {
                    $rows[] = (object) $row;
                }

                // Cleanup the data and shorten long results and obfuscate ohCRUD secrets
                foreach ($rows as $index => $value) {
                    // Shorten long results
                    foreach ($value as $key => $value) {
                        if (gettype($value) === 'string') {
                            $rows[$index]->{$key} = $this->shortenString($value, 100);
                        }
                    }
                }

                // Get columns metadata
                if (isset($rows[0]) == true) {
                    foreach($rows[0] as $columnName => $columnValue) {
                        $field = new \stdClass();
                        $field->NAME = $columnName;
                        $field->TYPE = gettype($columnValue);
                        $field->DETECTED_TYPE = $this->detectDataType((string) $columnValue, $field->TYPE);
                        $field->ICON = $this->getFAIconForDetectedType($field->TYPE, $field->DETECTED_TYPE, strtoupper($columnName));
                        $this->data->COLUMNS[] = $field;
                    }
                }

                $this->data->RESULTS = $rows;
            } else {
                // NON-SELECT/DML/DDL/TCL Query
                $rowCount = $result->rowCount();
                $this->lastInsertId = ($sqlCommand === 'INSERT') ? $this->db->lastInsertId() : 0;
                $message = '';

                switch ($sqlCommand) {
                    case 'INSERT':
                        $message = "Record(s) successfully inserted (Affected rows: {$rowCount}, Last Insert ID: {$this->lastInsertId}).";
                        break;
                    case 'UPDATE':
                    case 'DELETE':
                        $message = "{$rowCount} row(s) were " . strtolower($sqlCommand) . "d.";
                        break;
                    case 'CREATE':
                    case 'ALTER':
                    case 'DROP':
                    case 'TRUNCATE':
                        $message = "Database structure command '" . strtolower($sqlCommand) . "' executed successfully.";
                        break;
                    case 'BEGIN':
                    case 'START':
                    case 'COMMIT':
                    case 'ROLLBACK':
                        $message = "Transaction command '" . strtolower($sqlCommand) . "' executed successfully.";
                        break;
                    default:
                        $message = "Command '" . strtolower($sqlCommand) . "' executed successfully (Affected rows: {$rowCount}).";
                        break;
                }

                // Store the message in the data property
                $this->data = $message;
            }
        } catch (\PDOException $e) {
            $this->data = false;
            $this->error($e->getMessage(), 500);
            $this->output();
            return $this;
        }

        $this->output();
        return $this;
    }

    // This function returns a font-awesome icon based on a given data type.
    private function getFAIconForDetectedType($type, $detectedType, $columnName = '') {

        // Handle icons for ohCRUD stamp fields
        if (in_array($columnName, ['CDATE', 'MDATE']) == true) {
            return 'fa-calendar';
        }
        if (in_array($columnName, ['CUSER', 'MUSER']) == true) {
            return 'fa-hashtag';
        }

        // Handle icons for ohCRUD columns
        if (in_array($columnName, ['STATUS', 'TOTP']) == true) {
            return 'fa-toggle-on';
        }

        // Get icons based on type
        switch ($type) {
            case 'tinyint(1)':
            case 'boolean':
            case 'bool':
            case 'bit(1)':
                return 'fa-toggle-on';
        }

        // Get icons based on detected type
        switch ($detectedType) {
            case 'empty':
                return 'fa-square-o';
            case 'email':
                return 'fa-envelope-o';
            case 'URL':
                return 'fa-link';
            case 'IPv4':
                return 'fa-globe';
            case 'IPv6':
                return 'fa-globe';
            case 'datetime':
                return 'fa-calendar';
            case 'date':
                return 'fa-calendar';
            case 'time':
                return 'fa-clock-o';
            case 'UUID':
                return 'fa-star-o';
            case 'boolean-like':
                return 'fa-toggle-on';
            case 'integer':
                return 'fa-hashtag';
            case 'float':
                return 'fa-hashtag';
            case 'encrypted (bcrypt)':
                return 'fa-shield';
            case 'hash (MD5)':
                return 'fa-snowflake-o';
            case 'hash (SHA1)':
                return 'fa-snowflake-o';
            case 'hash (SHA256)':
                return 'fa-snowflake-o';
            case 'hash (unkown)':
                return 'fa-snowflake-o';
            case 'base64':
                return 'fa-snowflake-o';
            case 'encrypted (guessed)':
                return 'fa-shield';
            case 'string':
                return 'fa-font';
            default:
                return 'fa-square-o';
        }
    }

    // This function shortens a given string to a specified length.
    private function shortenString(string $string, int $maxLength) {
        // Check if the string is already shorter than or equal to the max length
        if (strlen($string) <= $maxLength) {
            return $string;
        }

        $truncatedLength = $maxLength - 3;
        if ($truncatedLength < 0) {
            $truncatedLength = 0; // Or handle as an error, depending on desired behavior
        }

        return substr($string, 0, $truncatedLength) . '...';
    }

    // Plain text logs can contain any data. Keep reads and clears inside the listed .log files.
    private function isLogFile($filename) {
        if (is_string($filename) == false || preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_.-]*\.log$/D', $filename) !== 1) {
            return false;
        }
        $path = __OHCRUD_LOG_PATH__ . $filename;
        return is_link($path) == false && is_file($path) == true;
    }

    // Keep one record per nonblank line, including mixed formats and stack trace continuations.
    private function parseLogLine($line) {
        $line = str_replace('"file":"' . __SELF__, '"file":".../', $line);
        $line = mb_scrub($line, 'UTF-8');

        // Preserve Monolog and custom JSON fields. Unencodable values must not break the whole page.
        $record = json_decode($line, false, 128, JSON_BIGINT_AS_STRING);
        if (is_object($record) == true && json_encode($record) !== false) {
            return $record;
        }

        $record = (object) [
            'level_name' => null,
            'channel' => null,
            'message' => $line,
            'datetime' => null,
            'context' => [],
            'extra' => [],
        ];

        // Common and combined access logs share the fields through the response size.
        $access = '~^(\S+) \S+ \S+ \[(\d{1,2}/[A-Za-z]{3}/\d{4}:\d\d:\d\d:\d\d [+-]\d{4})\] "(.*?)" (\d{3}) (\d+|-)(?: |$)~';
        if (preg_match($access, $line, $matches) === 1) {
            $date = \DateTimeImmutable::createFromFormat('d/M/Y:H:i:s O', $matches[2]);
            $status = (int) $matches[4];
            $record->channel = 'access';
            $record->datetime = $date === false ? $matches[2] : $date->format(DATE_ATOM);
            $record->level_name = $status >= 500 ? 'ERROR' : ($status >= 400 ? 'WARNING' : 'INFO');
            $record->message = $status . ' ' . $matches[3];
            $record->context = [
                'client' => $matches[1],
                'status' => $status,
                'bytes' => $matches[5] === '-' ? null : (int) $matches[5],
            ];
            $record->raw = $line;
            return $record;
        }

        // Keep server-local timestamps as written when the log omits a time zone.
        $nginx = '~^(\d{4}/\d\d/\d\d \d\d:\d\d:\d\d) \[(\w+)\] (.+)$~';
        $apache = '~^\[([A-Za-z]{3} [A-Za-z]{3} +\d+ [\d:.]+ \d{4})\] \[(?:[\w-]+:)?(\w+)\] (.+)$~';
        $php = '~^\[([^]]+)\] PHP (?:(Fatal error|Parse error|Recoverable fatal error|Warning|Notice|Deprecated|Strict Standards):\s*)?(.+)$~i';
        if (preg_match($nginx, $line, $matches) === 1) {
            $record->channel = 'nginx';
        } elseif (preg_match($apache, $line, $matches) === 1) {
            $record->channel = 'apache';
        } elseif (preg_match($php, $line, $matches) === 1) {
            $record->channel = 'php';
        } else {
            return $record;
        }

        $level = strtoupper($matches[2]);
        $record->level_name = match ($level) {
            '' => null,
            'WARN' => 'WARNING',
            'ERR', 'FATAL ERROR', 'PARSE ERROR', 'RECOVERABLE FATAL ERROR' => 'ERROR',
            'CRIT' => 'CRITICAL',
            'EMERG' => 'EMERGENCY',
            default => $level,
        };
        $record->datetime = $matches[1];
        $record->message = $matches[3];
        $record->raw = $line;
        return $record;
    }

    // Reuse counts for unchanged logs; keep exact page totals and close every handle.
    private function countLogRecords($logFile) {
        $path = __OHCRUD_LOG_PATH__ . $logFile;
        if (is_file($path) == false) {
            return false;
        }
        clearstatcache(true, $path);
        $stat = stat($path);
        if ($stat === false) {
            return false;
        }
        $signature = [$stat['ino'], $stat['size'], $stat['mtime'], $stat['ctime']];
        $cacheKey = 'cAdmin:logCount:' . $path;
        $cached = $this->getCache($cacheKey);
        if (is_object($cached) == true && ($cached->signature ?? null) === $signature &&
            is_int($cached->count ?? null) == true) {
            return $cached->count;
        }
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return false;
        }
        $lineCount = 0;
        try {
            while (($line = fgets($handle)) !== false) {
                if (trim($line) !== '') {
                    $lineCount++;
                }
            }
        } finally {
            fclose($handle);
        }
        // A changed log is counted again on the next request.
        clearstatcache(true, $path);
        $after = stat($path);
        if ($after !== false && [$after['ino'], $after['size'], $after['mtime'], $after['ctime']] === $signature) {
            $this->setCache($cacheKey, ['signature' => $signature, 'count' => $lineCount]);
        }
        return $lineCount;
    }

    // This function strips SQL comments from a given SQL string.
    private function stripSQLComments($sql) {
        // Remove multi-line comments (/* ... */)
        $sql = preg_replace('/\/\*[\s\S]*?\*\//', '', $sql);
        // Remove single-line comments (-- ... and # ...)
        $sql = preg_replace('/(--|#).*$/m', '', $sql);
        // Cleanup extra whitespace and empty lines left behind
        $sql = preg_replace('/^\s*$/m', '', $sql);
        // Remove trailing semicolon if present
        $sql = rtrim($sql, " \t\n\r\0\x0B;");
        return trim($sql);
    }

}
