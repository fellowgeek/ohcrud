<?php
// Exercise real fragment caching and asset bundles in the disposable HTTP fixture.
$GLOBALS['OHCRUD'] = true;
define('__OHCRUD_PERMISSION_ALL__', -1);
define('__OHCRUD_CMS_MINIFY_CSS__', true);
define('__OHCRUD_CMS_MINIFY_JS__', true);
// Load the fixture settings with the two minification flags already selected.
$originalSettings = file_get_contents(getenv('OHCRUD_TEST_ROOT') . '/settings.php');
$settings = $originalSettings;
$settings = str_replace("define('__OHCRUD_CMS_MINIFY_CSS__', false);", '', $settings);
$settings = str_replace("define('__OHCRUD_CMS_MINIFY_JS__', false);", '', $settings);
file_put_contents(getenv('OHCRUD_TEST_ROOT') . '/settings.php', $settings);
try {
    require __DIR__ . '/autoload.php';
} finally {
    file_put_contents(getenv('OHCRUD_TEST_ROOT') . '/settings.php', $originalSettings);
}
$GLOBALS['PATH'] = '/';
$cms = new \app\controllers\cCMS((object) []);
$render = new ReflectionMethod($cms, 'renderMarkdown');
$html = $render->invoke($cms, '**cache fixture** <script>alert(1)</script>');
if (strpos($html, '<strong>cache fixture</strong>') === false || strpos($html, '<script>') !== false) {
    throw new RuntimeException('Markdown was not rendered and sanitized.');
}
// Definition caching must never require writes to Composer dependencies.
if ($cms->purifier->config->get('Cache.DefinitionImpl') !== null &&
    $cms->purifier->config->get('Cache.SerializerPath') !== __OHCRUD_CACHE_PATH__) {
    throw new RuntimeException('Purifier definitions must use the private application cache.');
}
$warm = new \app\controllers\cCMS((object) []);
if ($render->invoke($warm, '**cache fixture** <script>alert(1)</script>') !== $html || $warm->markdownExtra !== null) {
    throw new RuntimeException('Warm rendering did not reuse the sanitized fragment.');
}
if ($render->invoke($warm, '**changed fixture**') === $html || $warm->allowedComponents !== null || $warm->pages !== $warm) {
    throw new RuntimeException('Changed content, lazy scanning or connection reuse failed.');
}

// Build small bundles, then confirm warm requests skip minifier construction.
$assetRoot = getenv('OHCRUD_TEST_ROOT') . '/global';
file_put_contents($assetRoot . '/fixture.css', 'body { color: red; }');
file_put_contents($assetRoot . '/fixture.js', 'window.fixture = 1;');
$warm->includeCSSFile('/global/fixture.css');
$warm->includeJSFile('/global/fixture.js');
$css = new ReflectionMethod($warm, 'getCSSAssets');
$js = new ReflectionMethod($warm, 'getJSAssets');
$css->invoke($warm);
$js->invoke($warm);
$style = $warm->content->stylesheet;
$script = $warm->content->javascript;
$warm->minifierCSS = null;
$warm->minifierJS = null;
$css->invoke($warm);
$js->invoke($warm);
if ($warm->content->stylesheet !== $style || $warm->content->javascript !== $script ||
    $warm->minifierCSS !== null || $warm->minifierJS !== null) {
    throw new RuntimeException('Warm bundles were regenerated.');
}
file_put_contents($assetRoot . '/fixture.css', 'body { color: blue; }');
clearstatcache();
$css->invoke($warm);
if ($warm->content->stylesheet === $style) {
    throw new RuntimeException('Changed asset did not generate a new bundle.');
}
$warm->includeCSSFile('/global/missing.css');
$css->invoke($warm);
if (strpos($warm->content->stylesheet, '/global/fixture.css') === false) {
    throw new RuntimeException('Missing asset did not fall back to individual links.');
}

// Clear published fragments and bundles without touching logs, uploads, links or temporary writes.
$_SESSION['CSRF'] = 'cache-fixture';
$request = (object) ['payload' => (object) ['CSRF' => $_SESSION['CSRF']]];
$clear = function () use ($request) {
    ob_start();
    (new \app\controllers\cAdmin)->clearCache($request);
    return json_decode(ob_get_clean(), false, 512, JSON_THROW_ON_ERROR);
};
$bundles = $assetRoot . '/minified/';
$generated = array_merge(glob(__OHCRUD_CACHE_PATH__ . '*.cache'), glob($bundles . '*.min.*'));
$preserved = [
    __OHCRUD_LOG_PATH__ . 'fixture.log',
    __OHCRUD_CACHE_PATH__ . 'other.cache',
    __OHCRUD_CACHE_PATH__ . '.cache-in-progress',
    $bundles . 'custom.min.js',
    $assetRoot . '/files/' . str_repeat('a', 32) . '.cache',
];
foreach ($preserved as $file) {
    file_put_contents($file, 'preserve');
}
$link = $bundles . str_repeat('b', 40) . '.min.js';
symlink($preserved[0], $link);
$result = $clear();
if ($result->success !== true || $result->data->cleared !== count($generated) || $clear()->data->cleared !== 0 ||
    is_link($link) == false || array_filter($generated, 'file_exists') !== []) {
    throw new RuntimeException('Cache clearing did not remove exactly the generated files.');
}
foreach ($preserved as $file) {
    if (file_get_contents($file) !== 'preserve') {
        throw new RuntimeException('Cache clearing modified an unrelated file.');
    }
}
$js->invoke($warm);
if ($warm->minifierJS === null || $warm->content->javascript !== $script) {
    throw new RuntimeException('Cleared bundle did not rebuild on demand.');
}
echo "Sanitized fragments, versioned assets, scoped cache clearing and regeneration passed.\n";
