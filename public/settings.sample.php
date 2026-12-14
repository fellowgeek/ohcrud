<?php
// Prevent direct access to this class.
if (isset($GLOBALS['OHCRUD']) == false) {
    http_response_code(404);
    die();
}

// Define the base path for the application, normalized for both Nginx and Apache.
define('__SELF__', __DIR__ . '/');

// Define the application's URL based on the server's server name, or an empty string if not available.
define('__SITE__', $_SERVER['HTTP_HOST'] ?? '');

// Defines the domain to be used for this application.
define('__DOMAIN__', implode('.', array_slice(explode('.', __SITE__), -2)));

// Defines the subdomain to be used for this application.
define('__SUB_DOMAIN__', (count($parts = explode('.', $_SERVER['HTTP_HOST'] ?? '')) > 2) ? $parts[0] : '');

// Define the name of the application.
define('__APP__', 'ohCRUD!');

// Define the base API route for OhCRUD core functionality
define('__OHCRUD_BASE_API_ROUTE__', '/ohcrud');

// Enable or disable debug mode (set to false for production use).
define('__OHCRUD_DEBUG_MODE__', false);

// Enable SQL query in the API responses (set to false for production use, depends on __OHCRUD_DEBUG_MODE__).
define('__OHCRUD_DEBUG_MODE_SHOW_SQL__', false);

// Specify the initial expanded debug levels for debugging (HTML mode only).
define('__OHCRUD_DEBUG_EXPANDED_LEVEL__', 3);

// Enable raw SQL execution in the admin panel (set to false for production use).
define('__OHCRUD_ADMIN_ENABLE_SQL_EXECUTION__', false);

// Configure logging settings.
define('__OHCRUD_LOG_ENABLED__', true);
define('__OHCRUD_LOG_PATH__', '/logs/');

// Configure caching settings.
define('__OHCRUD_CACHE_ENABLED__', false);
define('__OHCRUD_CACHE_PATH__', '/ramdisk/');

// Define the secret used for password hashing and encryption (should be unique for each application).
define('__OHCRUD_SECRET__', 'XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');

// Set the session lifetime in seconds.
define('__OHCRUD_SESSION_LIFETIME__', 3600);
// Should the session cookie be secure?
define('__OHCRUD_SESSION_SECURE_COOKIE__', true);

// Canonical HTTPS origin for passkeys, for example 'https://ohcrud.test'.
// Leave empty to make passkeys unavailable. Enable enrollment under Server → Settings in the admin sidebar.
define('__OHCRUD_PASSKEY_ORIGIN__', '');

// Allow site-wide passkey sign-in and enrollment. Managed under Server → Settings.
define('__OHCRUD_PASSKEY_ENABLED__', false);

// Security headers
define('__X_FRAME_OPTIONS__', 'SAMEORIGIN'); // Prevent clickjacking
define('__X_CONTENT_TYPE_OPTIONS__', 'nosniff'); // Prevent MIME type sniffing

// Determine whether OhCRUD should add (CDATE, MDATE, CUSER, MUSER) columns to every table.
define('__OHCRUD_DB_STAMP__', true);

// Configure the database settings, specifying the driver (can be SQLITE or MYSQL).
/*
    * For SQLITE, set the SQLITE_DB path to absolute path of the database file.
    * Make sure the file is writable by the web server user.
    * For SQLite in Docker, include docker-compose.sqlite.yml to mount data.db at /data/data.db.
    * For MYSQL, set the MYSQL_HOST, MYSQL_DB, USERNAME, and PASSWORD.

    If you are using local docker development, you can use the following settings:

    define('__OHCRUD_DB_CONFIG__', [
            'DRIVER' => 'MYSQL', // 'MYSQL' or 'SQLITE'
            'PERSISTENT_CONNECTION' => false,
            'SQLITE_DB' 	=> '/data/data.db',
            'MYSQL_HOST' 	=> 'mysql',
            'MYSQL_DB' 	=> 'ohcrud',
            'USERNAME' 	=> 'ohcrud',
            'PASSWORD' 	=> 'secret'
        ]
    );

*/

define('__OHCRUD_DB_CONFIG__', [
        'DRIVER' => 'MYSQL', // 'MYSQL' or 'SQLITE'
        'PERSISTENT_CONNECTION' => false,
        'SQLITE_DB' 	=> 'database_filename.db',
        'MYSQL_HOST' 	=> 'localhost',
        'MYSQL_DB' 	=> 'database',
        'USERNAME' 	=> 'username',
        'PASSWORD' 	=> 'password'
    ]
);

// IMPORTANT
// API end points defined in routes.php.

// CMS Settings

// Define CMS cache duration in seconds
define('__OHCRUD_CMS_CACHE_DURATION__', 3600); // 1 hour

// Define default themes for the CMS and admin dashboard
define('__OHCRUD_CMS_ADMIN_THEME__', 'admin');
define('__OHCRUD_CMS_ADMIN_LAYOUT__', 'edit');

define('__OHCRUD_CMS_DEFAULT_THEME__', 'focus');
define('__OHCRUD_CMS_DEFAULT_LAYOUT__', 'index');

// Automatically lazy load all images in the CMS ( adds loading="lazy" to all <img> tags )
define('__OHCRUD_CMS_LAZY_LOAD_IMAGES__', false);

// Enable or disable minification of CSS files
define('__OHCRUD_CMS_MINIFY_CSS__', false);

// Enable or disable minification of JavaScript files
define('__OHCRUD_CMS_MINIFY_JS__', false);

// Change this release identifier when deploying assets with preserved file metadata.
define('__OHCRUD_CMS_ASSET_VERSION__', '');
