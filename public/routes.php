<?php
// Prevent direct access to this class.
if (isset($GLOBALS['OHCRUD']) == false) {
    http_response_code(404);
    die();
}

// Enable or disable IP filtering for allowed remote IPs.
define('__OHCRUD_ALLOWED_IPS_ENABLED__', false);

// List of allowed remote IPs that can make requests to this application.
define('__OHCRUD_ALLOWED_IPS__', [
    '127.0.0.1',
]);

// Enable or disable filtering for allowed origins for Cross-Origin Resource Sharing (CORS).
// Set to false if you want to allow all origins. ( not recommended )
define('__OHCRUD_ALLOWED_ORIGINS_ENABLED__', true);

// List of allowed remote origins for Cross-Origin Resource Sharing (CORS).
define('__OHCRUD_ALLOWED_ORIGINS__', [
    'http://localhost',
    'http://ohcrud.test',
]);

// Define API endpoints and their corresponding controller classes.
define('__OHCRUD_ENDPOINTS__', [
    __OHCRUD_BASE_API_ROUTE__ . '/admin/' => 'app\controllers\cAdmin',
    __OHCRUD_BASE_API_ROUTE__ . '/themes/' => 'app\controllers\cThemes',
    __OHCRUD_BASE_API_ROUTE__ . '/pages/' => 'app\controllers\cPages',
    __OHCRUD_BASE_API_ROUTE__ . '/users/' => 'app\controllers\cUsers',
    __OHCRUD_BASE_API_ROUTE__ . '/files/' => 'app\controllers\cFiles',
    '/example/' => 'app\controllers\cExample',

    // Register application controllers here after creating their classes.
    // See https://fellowgeek.github.io/ohcrud/docs/quickstart.html#2-register-the-route
    // '/greeting/' => 'app\controllers\cGreeting',
]);

// Define the default path handler for web/CMS requests.
define('__OHCRUD_DEFAULT_PATH_HANDLER__', '\app\controllers\cCMS');
