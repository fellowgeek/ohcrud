<?php
namespace ohCRUD;

use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

// Prevent direct access to this class.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

// Manage WebAuthn credentials and complete browser authentication through Users.
class Passkeys extends Users {

    private const TIMEOUT = 300;
    private $serializer;

    // Derive the relying-party ID from a configured, canonical HTTPS origin.
    public static function relyingPartyId() {
        $origin = defined('__OHCRUD_PASSKEY_ORIGIN__') ? __OHCRUD_PASSKEY_ORIGIN__ : '';
        if (is_string($origin) == false || $origin === '') {
            return null;
        }
        $parts = parse_url($origin);
        $host = $parts['host'] ?? '';
        $port = $parts['port'] ?? 443;
        $authority = $host . ($port === 443 ? '' : ':' . $port);
        if ($origin !== 'https://' . $authority || $port < 1 ||
            strtolower($host) !== $host || str_ends_with($host, '.') == true ||
            filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false ||
            filter_var($host, FILTER_VALIDATE_IP) !== false ||
            strtolower($_SERVER['HTTP_HOST'] ?? '') !== $authority ||
            (($_SERVER['HTTPS'] ?? '') !== 'on' && ($_SERVER['REQUEST_SCHEME'] ?? '') !== 'https')) {
            return null;
        }
        return $host;
    }

    // A deployment without the passkey migration has no active passkey policy.
    public function settings() {
        try {
            return $this->db->query('SELECT ENABLED, VERSION FROM PasskeySettings WHERE ID = 1')
                ->fetch(\PDO::FETCH_OBJ) ?: null;
        } catch (\PDOException $exception) {
            return null;
        }
    }

    // Use the current policy for both displaying and starting sign-in.
    public function enabled() {
        return self::relyingPartyId() !== null && (int) ($this->settings()->ENABLED ?? 0) === 1;
    }

    // Change the installation policy from an authenticated administrator session.
    public function setEnabled($enabled) {
        $user = $_SESSION['User'] ?? null;
        if ((int) ($user->PERMISSIONS ?? 0) !== 1 || is_bool($enabled) == false ||
            ($enabled === true && self::relyingPartyId() === null) ||
            $this->settings() === null) {
            return false;
        }
        $value = (int) $enabled;
        $statement = $this->db->prepare('UPDATE PasskeySettings SET ENABLED = :enabled, VERSION = VERSION + 1
            WHERE ID = 1 AND ENABLED <> :target');
        $statement->execute([':enabled' => $value, ':target' => $value]);
        if ($statement->rowCount() === 1) {
            $this->log('info', 'Passkey sign-in setting changed.', ['user' => $user->ID, 'enabled' => $enabled]);
        }
        return true;
    }

    // List only the current user's credentials for this relying party.
    public function listForUser() {
        $rpId = self::relyingPartyId();
        if ($rpId === null || $this->settings() === null || isset($_SESSION['User']->ID) == false) {
            return [];
        }
        $statement = $this->db->prepare('SELECT ID, LABEL, CREATED_AT, LAST_USED_AT FROM Passkeys
            WHERE USER_ID = :user AND RP_ID = :rp ORDER BY CREATED_AT, ID');
        $statement->execute([':user' => $_SESSION['User']->ID, ':rp' => $rpId]);
        return $statement->fetchAll(\PDO::FETCH_OBJ);
    }

    // Require ownership and fresh proof of the existing factors before revocation.
    public function revoke($id, $password, $code) {
        $rpId = self::relyingPartyId();
        if ($rpId === null || $this->settings() === null || is_string($id) == false ||
            preg_match('/^[0-9a-f]{64}$/D', $id) !== 1) {
            return false;
        }
        $user = $this->reauthenticate($password, $code);
        if ($user === false) {
            return false;
        }
        $statement = $this->db->prepare('DELETE FROM Passkeys WHERE ID = :id AND USER_ID = :user AND RP_ID = :rp');
        $statement->execute([':id' => $id, ':user' => $user->ID, ':rp' => $rpId]);
        return $statement->rowCount() === 1;
    }

    // Bind enrollment to the reauthenticated account and require a discoverable, verified credential.
    public function registrationOptions($label, $password, $code) {
        $rpId = self::relyingPartyId();
        $policy = $rpId === null ? null : $this->settings();
        $label = is_string($label) == true ? trim($label) : '';
        if ((int) ($policy->ENABLED ?? 0) !== 1 || $label === '' || mb_strlen($label) > 80 ||
            preg_match('/[\x00-\x1f\x7f]/', $label) === 1) {
            return false;
        }
        $user = $this->reauthenticate($password, $code);
        if ($user === false) {
            return false;
        }

        // Use an opaque user handle and reuse the existing handle for this relying party.
        $statement = $this->db->prepare('SELECT CREDENTIAL FROM Passkeys WHERE USER_ID = :user AND RP_ID = :rp');
        $statement->execute([':user' => $user->ID, ':rp' => $rpId]);
        $handle = hash_hmac('sha256', 'passkey:' . $rpId . ':' . $user->ID, __OHCRUD_SECRET__, true);
        $excluded = [];
        foreach ($statement->fetchAll(\PDO::FETCH_COLUMN) as $stored) {
            $record = $this->serializer()->deserialize($stored, CredentialRecord::class, 'json');
            $handle = $record->userHandle;
            $excluded[] = $record->getPublicKeyCredentialDescriptor();
        }
        $options = PublicKeyCredentialCreationOptions::create(
            rp: PublicKeyCredentialRpEntity::create(__APP__, $rpId),
            user: PublicKeyCredentialUserEntity::create($user->USERNAME, $handle, $user->NAME ?: $user->USERNAME),
            challenge: random_bytes(32),
            pubKeyCredParams: [PublicKeyCredentialParameters::createPk(-7), PublicKeyCredentialParameters::createPk(-257)],
            authenticatorSelection: AuthenticatorSelectionCriteria::create(userVerification: 'required', residentKey: 'required'),
            attestation: 'none',
            excludeCredentials: $excluded,
            timeout: self::TIMEOUT * 1000,
        );
        return $this->startChallenge('register', $options, $policy, [
            'user' => (int) $user->ID,
            'fingerprint' => $this->authenticationFingerprint($user),
            'label' => $label,
        ]);
    }

    // Verify the registration response before storing its public credential record.
    public function register($payload) {
        $challenge = $this->consumeChallenge('register');
        $rpId = self::relyingPartyId();
        if ($challenge === null || (int) ($_SESSION['User']->ID ?? 0) !== $challenge['user']) {
            return false;
        }
        try {
            $credential = $this->decodeCredential($payload);
            if ($credential->response instanceof AuthenticatorAttestationResponse === false) {
                return false;
            }
            $options = $this->serializer()->deserialize($challenge['options'], PublicKeyCredentialCreationOptions::class, 'json');
            $validator = AuthenticatorAttestationResponseValidator::create($this->ceremony()->creationCeremony());
            $record = $validator->check($credential->response, $options, $rpId);
            if (hash_equals($record->publicKeyCredentialId, $credential->rawId) == false) {
                return false;
            }
        } catch (\Throwable $exception) {
            return false;
        }

        // Lock the account until the credential is stored. A policy change invalidates the challenge.
        $this->db->beginTransaction();
        try {
            $user = $this->activeUser($challenge['user'], true);
            if ($user === false || hash_equals($this->authenticationFingerprint($user), $challenge['fingerprint']) == false) {
                return false;
            }
            $statement = $this->db->prepare('INSERT INTO Passkeys (ID, USER_ID, RP_ID, LABEL, CREDENTIAL, CREATED_AT)
                SELECT :id, :user, :rp, :label, :credential, :created FROM PasskeySettings
                WHERE ID = 1 AND ENABLED = 1 AND VERSION = :version');
            $statement->execute([
                ':id' => hash('sha256', $credential->rawId),
                ':user' => $user->ID,
                ':rp' => $rpId,
                ':label' => $challenge['label'],
                ':credential' => $this->serializer()->serialize($record, 'json'),
                ':created' => $this->authenticationTime(),
                ':version' => $challenge['version'],
            ]);
            if ($statement->rowCount() !== 1) {
                return false;
            }
            return $this->db->commit();
        } catch (\PDOException $exception) {
            return false;
        } finally {
            if ($this->db->inTransaction() == true) {
                $this->db->rollBack();
            }
        }
    }

    // Start a username-free sign-in without disclosing whether any credentials exist.
    public function loginOptions() {
        $rpId = self::relyingPartyId();
        $policy = $rpId === null ? null : $this->settings();
        if ((int) ($policy->ENABLED ?? 0) !== 1 ||
            $this->allowAuthenticationAttempt('passkey-options:' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 100) == false) {
            return false;
        }
        $options = PublicKeyCredentialRequestOptions::create(
            challenge: random_bytes(32),
            rpId: $rpId,
            userVerification: 'required',
            timeout: self::TIMEOUT * 1000,
        );
        return $this->startChallenge('login', $options, $policy);
    }

    // Verify the assertion and atomically update its credential before creating the normal user session.
    public function loginWithPasskey($payload) {
        $challenge = $this->consumeChallenge('login');
        if ($challenge === null ||
            $this->allowAuthenticationAttempt('passkey-verify:' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 100) == false) {
            return false;
        }
        $rpId = self::relyingPartyId();
        try {
            $credential = $this->decodeCredential($payload);
            if ($credential->response instanceof AuthenticatorAssertionResponse === false) {
                return false;
            }
            $id = hash('sha256', $credential->rawId);
            $statement = $this->db->prepare('SELECT USER_ID, CREDENTIAL, REVISION FROM Passkeys WHERE ID = :id AND RP_ID = :rp');
            $statement->execute([':id' => $id, ':rp' => $rpId]);
            $stored = $statement->fetch(\PDO::FETCH_OBJ);
            if ($stored === false) {
                return false;
            }
            $record = $this->serializer()->deserialize($stored->CREDENTIAL, CredentialRecord::class, 'json');
            if (hash_equals($record->publicKeyCredentialId, $credential->rawId) == false) {
                return false;
            }
            $options = $this->serializer()->deserialize($challenge['options'], PublicKeyCredentialRequestOptions::class, 'json');
            $validator = AuthenticatorAssertionResponseValidator::create($this->ceremony()->requestCeremony());
            $record = $validator->check($record, $credential->response, $options, $rpId, null);
        } catch (\Throwable $exception) {
            return false;
        }

        // A concurrent use, revocation or policy change must not resurrect the old credential.
        $statement = $this->db->prepare('UPDATE Passkeys SET CREDENTIAL = :credential, LAST_USED_AT = :used, REVISION = REVISION + 1
            WHERE ID = :id AND REVISION = :revision AND EXISTS
                (SELECT 1 FROM PasskeySettings WHERE ID = 1 AND ENABLED = 1 AND VERSION = :version)');
        $statement->execute([
            ':credential' => $this->serializer()->serialize($record, 'json'),
            ':used' => $this->authenticationTime(),
            ':id' => $id,
            ':revision' => $stored->REVISION,
            ':version' => $challenge['version'],
        ]);
        $user = $statement->rowCount() === 1 ? $this->activeUser($stored->USER_ID) : false;
        $sessionKey = (object) ['id' => $id, 'version' => $challenge['version']];
        if ($user === false || self::sessionCredentialIsActive($this->db, $user->ID, $sessionKey) == false) {
            return false;
        }
        return $this->createUserSession($user, $sessionKey);
    }

    // End passkey-authenticated sessions when their credential or policy is withdrawn.
    public static function sessionCredentialIsActive($db, $userId, $passkey) {
        $rpId = self::relyingPartyId();
        if ($rpId === null) {
            return false;
        }
        try {
            $statement = $db->prepare('SELECT 1 FROM Passkeys WHERE ID = :id AND USER_ID = :user AND RP_ID = :rp
                AND EXISTS (SELECT 1 FROM PasskeySettings WHERE ID = 1 AND ENABLED = 1 AND VERSION = :version)');
            $statement->execute([':id' => $passkey->id, ':user' => $userId, ':rp' => $rpId, ':version' => $passkey->version]);
            return $statement->fetchColumn() !== false;
        } catch (\PDOException $exception) {
            return false;
        }
    }

    // Read the active account from the database, optionally locking it during enrollment.
    private function activeUser($id, $lock = false) {
        $lockClause = $lock === true && $this->config['DRIVER'] === 'MYSQL' ? ' FOR UPDATE' : '';
        $statement = $this->db->prepare('SELECT * FROM Users WHERE ID = :id AND STATUS = 1' . $lockClause);
        $statement->execute([':id' => $id]);
        return $statement->fetch(\PDO::FETCH_OBJ);
    }

    // Store the server's exact options with a short, session-bound expiry.
    private function startChallenge($kind, $options, $policy, $account = []) {
        $serialized = $this->serializer()->serialize($options, 'json');
        $this->setSession('pendingPasskey', $account + [
            'kind' => $kind,
            'origin' => __OHCRUD_PASSKEY_ORIGIN__,
            'options' => $serialized,
            'expires' => $this->authenticationTime() + self::TIMEOUT,
            'version' => (int) $policy->VERSION,
        ]);
        return json_decode($serialized);
    }

    // Read and remove the challenge while the PHP session lock is held.
    private function consumeChallenge($kind) {
        session_start();
        $challenge = $_SESSION['pendingPasskey'] ?? null;
        unset($_SESSION['pendingPasskey']);
        session_write_close();
        $policy = self::relyingPartyId() === null ? null : $this->settings();
        if ($challenge === null || $challenge['kind'] !== $kind ||
            $challenge['expires'] <= $this->authenticationTime() || (int) ($policy->ENABLED ?? 0) !== 1 ||
            $challenge['origin'] !== __OHCRUD_PASSKEY_ORIGIN__ || (int) $policy->VERSION !== $challenge['version']) {
            return null;
        }
        return $challenge;
    }

    // Decode a bounded credential payload and require a top-level ceremony at the configured origin.
    private function decodeCredential($payload) {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        if (is_object($payload) == false || strlen($json) > 65536) {
            throw new \InvalidArgumentException('Invalid credential payload.');
        }
        $credential = $this->serializer()->deserialize($json, PublicKeyCredential::class, 'json');
        $client = $credential->response->clientDataJSON;
        if ($client->origin !== __OHCRUD_PASSKEY_ORIGIN__ || $client->crossOrigin === true ||
            $client->topOrigin !== null || strlen($credential->rawId) < 1 || strlen($credential->rawId) > 1023) {
            throw new \InvalidArgumentException('Invalid credential context.');
        }
        return $credential;
    }

    // Use the library validators for both WebAuthn ceremonies.
    private function ceremony() {
        $factory = new CeremonyStepManagerFactory();
        $factory->setAllowedOrigins([__OHCRUD_PASSKEY_ORIGIN__]);
        return $factory;
    }

    // Serialize the browser options and the server-side credential with the same library.
    private function serializer() {
        return $this->serializer ??= (new WebauthnSerializerFactory(new AttestationStatementSupportManager()))->create();
    }
}
