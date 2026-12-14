<?php
namespace ohCRUD;

// Prevent direct access to this class.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

// Manage only the boolean switches exposed by the administrator settings form.
class SiteSettings {

    private const FILE = __SELF__ . 'settings.php';
    private const SWITCHES = [
        'PASSKEY_ENABLED', 'DEBUG_MODE', 'LOG_ENABLED', 'CACHE_ENABLED',
        'CMS_LAZY_LOAD_IMAGES', 'CMS_MINIFY_CSS', 'CMS_MINIFY_JS',
    ];

    // Match the bootstrap check so a settings change cannot put the site into maintenance.
    public static function productionReady() {
        return strlen(__OHCRUD_SECRET__) >= 32 && __OHCRUD_SECRET__ !== 'XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX';
    }

    // Replacing a symlink would disconnect the deployment from its configuration.
    public static function writable() {
        return is_link(self::FILE) == false && is_writable(self::FILE) == true && is_writable(__SELF__) == true;
    }

    // Explain why individual switches are unavailable.
    public static function restriction($key, $policy) {
        if ($key === 'PASSKEY_ENABLED') {
            if ($policy === null) {
                return 'Apply the database migrations to configure passkey sign-in.';
            }
            if ((int) $policy->ENABLED === 0 && Passkeys::relyingPartyId() === null) {
                return 'Use the configured HTTPS origin to enable passkeys.';
            }
        }
        if ($key === 'DEBUG_MODE' && self::productionReady() == false) {
            return 'Configure a production secret before turning off debug mode. Otherwise the site will stop serving requests.';
        }
        if ($key === 'CACHE_ENABLED' && __OHCRUD_CACHE_ENABLED__ == false &&
            (is_dir(__OHCRUD_CACHE_PATH__) == false || is_writable(__OHCRUD_CACHE_PATH__) == false)) {
            return 'Create a writable cache directory before enabling caching.';
        }
        if ($key === 'LOG_ENABLED' && __OHCRUD_LOG_ENABLED__ == false &&
            (is_dir(__OHCRUD_LOG_PATH__) == false || is_writable(__OHCRUD_LOG_PATH__) == false)) {
            return 'Create a writable log directory before enabling logging.';
        }
        if (in_array($key, ['CMS_MINIFY_CSS', 'CMS_MINIFY_JS'], true) == true &&
            constant('__OHCRUD_' . $key . '__') == false && is_writable(__SELF__ . 'global/minified') == false &&
            (file_exists(__SELF__ . 'global/minified') == true || is_writable(__SELF__ . 'global') == false)) {
            return 'Make the asset bundle directory writable before enabling minification.';
        }
        return '';
    }

    // Locate literal define() arguments without matching comments, quoted examples or expressions.
    private static function literals($source) {
        $tokens = array_values(array_filter(\PhpToken::tokenize($source, TOKEN_PARSE), function ($token) {
            return $token->isIgnorable() == false;
        }));
        $values = [];
        foreach ($tokens as $i => $token) {
            // Only edit PHP-only configuration files, including when appending a new switch.
            if ($token->id === T_CLOSE_TAG || $token->id === T_HALT_COMPILER) {
                throw new \RuntimeException('Unsupported settings file.');
            }
            if ($token->id !== T_STRING || strtolower($token->text) !== 'define' ||
                ($tokens[$i + 1]->text ?? '') !== '(' || ($tokens[$i + 2]->id ?? null) !== T_CONSTANT_ENCAPSED_STRING ||
                ($tokens[$i + 3]->text ?? '') !== ',') {
                continue;
            }
            $name = substr($tokens[$i + 2]->text, 1, -1);
            $value = $tokens[$i + 4];
            if (array_key_exists($name, $values) == true || ($tokens[$i + 5]->text ?? '') !== ')' ||
                in_array(strtolower($value->text), ['true', 'false'], true) == false) {
                $values[$name] = null;
            } else {
                $values[$name] = $value;
            }
        }
        return $values;
    }

    // A manually edited file also needs to invalidate pending challenges and existing sessions.
    // Check the file again before updating so an old PHP request cannot undo a newer save.
    public static function syncPasskeys($db, $policy) {
        if (defined('__OHCRUD_PASSKEY_ENABLED__') == false || (int) $policy->ENABLED === (int) __OHCRUD_PASSKEY_ENABLED__) {
            return $policy;
        }
        $source = file_get_contents(self::FILE);
        if ($source === false) {
            return null;
        }
        $literal = self::literals($source)['__OHCRUD_PASSKEY_ENABLED__'] ?? null;
        if ($literal === null) {
            return null;
        }
        $enabled = (int) (strtolower($literal->text) === 'true');
        return self::updatePolicy($db, $policy, $enabled);
    }

    // The version check prevents an older request from undoing a concurrent change.
    private static function updatePolicy($db, $policy, $enabled) {
        if ((int) $policy->ENABLED !== $enabled) {
            $statement = $db->prepare('UPDATE PasskeySettings SET ENABLED = :enabled, VERSION = VERSION + 1
                WHERE ID = 1 AND VERSION = :version');
            $statement->execute([':enabled' => $enabled, ':version' => $policy->VERSION]);
            if ($statement->rowCount() !== 1) {
                return null;
            }
            $policy->ENABLED = $enabled;
            $policy->VERSION = (int) $policy->VERSION + 1;
        }
        return $policy;
    }

    // Publish one complete file, preserving comments, secrets and all deployment-owned settings.
    public static function save($db, $changes) {
        if ((int) ($_SESSION['User']->PERMISSIONS ?? 0) !== 1 || is_array($changes) == false ||
            $changes === [] || $db->inTransaction() == true || self::writable() == false) {
            return false;
        }
        $policy = null;
        if (array_key_exists('PASSKEY_ENABLED', $changes) == true) {
            $policy = Passkeys::policy($db);
            if ($changes['PASSKEY_ENABLED'] === true && Passkeys::relyingPartyId() === null) {
                return false;
            }
        }
        foreach ($changes as $key => $value) {
            if (in_array($key, self::SWITCHES, true) == false || is_bool($value) == false ||
                self::restriction($key, $policy) !== '') {
                return false;
            }
        }

        $file = null;
        $temporary = null;
        try {
            // A writer waiting on a replaced inode must reload instead of overwriting the newer file.
            $file = fopen(self::FILE, 'rb');
            if ($file === false || flock($file, LOCK_EX) == false) {
                return false;
            }
            clearstatcache(true, self::FILE);
            $stat = fstat($file);
            if (self::writable() == false || $stat['ino'] !== fileinode(self::FILE)) {
                return false;
            }
            $source = stream_get_contents($file);
            $literals = self::literals($source);
            $edits = [];
            foreach ($changes as $key => $value) {
                $name = '__OHCRUD_' . $key . '__';
                $text = $value === true ? 'true' : 'false';
                $literal = $literals[$name] ?? null;
                // Upgrade an older installation on its first explicit passkey change.
                if ($key === 'PASSKEY_ENABLED' && defined($name) == false && array_key_exists($name, $literals) == false) {
                    $source .= "\n// Allow site-wide passkey sign-in and enrollment.\ndefine('" . $name . "', " . $text . ");\n";
                    continue;
                }
                // The same request may already have changed the policy in the database and file.
                $current = $key === 'PASSKEY_ENABLED' ? (bool) $policy->ENABLED : constant($name);
                if ($literal === null || (strtolower($literal->text) === 'true') !== $current) {
                    return false;
                }
                $edits[$literal->pos] = [$text, strlen($literal->text)];
            }
            krsort($edits);
            foreach ($edits as $offset => [$text, $length]) {
                $source = substr_replace($source, $text, $offset, $length);
            }

            // Keep the temporary file under the same PHP access guard and on the same filesystem.
            $temporary = __SELF__ . '.settings-' . bin2hex(random_bytes(16)) . '.php';
            $output = fopen($temporary, 'xb');
            if ($output === false) {
                return false;
            }
            try {
                if (chmod($temporary, 0600) == false || fwrite($output, $source) !== strlen($source) || fflush($output) == false) {
                    return false;
                }
            } finally {
                fclose($output);
            }
            if (chmod($temporary, $stat['mode'] & 0777) == false) {
                return false;
            }

            // Keep the versioned database guard used by WebAuthn's atomic credential writes.
            if ($policy !== null) {
                $db->beginTransaction();
                if (self::updatePolicy($db, $policy, (int) $changes['PASSKEY_ENABLED']) === null) {
                    return false;
                }
            }
            if (rename($temporary, self::FILE) == false) {
                return false;
            }
            $temporary = null;
            if (function_exists('opcache_invalidate') == true) {
                opcache_invalidate(self::FILE, true);
            }
            if ($policy !== null) {
                $db->commit();
            }
            return true;
        } catch (\Throwable $exception) {
            return false;
        } finally {
            if ($policy !== null && $db->inTransaction() == true) {
                $db->rollBack();
            }
            if ($temporary !== null && is_file($temporary) == true) {
                unlink($temporary);
            }
            if (is_resource($file) == true) {
                fclose($file);
            }
        }
    }
}
