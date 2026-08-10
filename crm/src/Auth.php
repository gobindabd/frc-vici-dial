<?php
declare(strict_types=1);

namespace FRC\CRM;

use PDO;

final class Auth
{
    public function __construct(private Database $db, private array $config) {}

    public function user(): ?array
    {
        return isset($_SESSION['auth']) && is_array($_SESSION['auth']) ? $_SESSION['auth'] : null;
    }

    public function checkTimeout(): void
    {
        if (!$this->user()) {
            return;
        }
        $now = time();
        if (($now - (int)($_SESSION['last_seen'] ?? 0)) > $this->config['session_idle_seconds'] ||
            ($now - (int)($_SESSION['issued_at'] ?? 0)) > $this->config['session_absolute_seconds']) {
            $this->logout('timeout');
            return;
        }
        $_SESSION['last_seen'] = $now;
    }

    public function login(string $username, string $password, string $ip): bool
    {
        $username = trim($username);
        if (!preg_match('/^[A-Za-z0-9_.-]{1,20}$/', $username) || strlen($password) > 100 || $this->throttled($username, $ip)) {
            $this->attempt($username, $ip, false);
            return false;
        }

        $sql = "SELECT u.user,u.pass,u.pass_hash,u.full_name,u.user_level,u.user_group,
                       u.view_reports,u.export_reports,u.access_recordings,u.admin_hide_phone_data,
                       u.admin_hide_lead_data,u.api_only_user
                FROM vicidial_users u
                WHERE u.user=:user AND u.active='Y' AND u.api_only_user='0'
                  AND u.user_level>=7 AND u.view_reports='1' LIMIT 1";
        $stmt = $this->db->vici->prepare($sql);
        $stmt->execute(['user' => $username]);
        $row = $stmt->fetch();
        $hashMode = (int)$this->db->vici->query('SELECT pass_hash_enabled FROM system_settings LIMIT 1')->fetchColumn();
        $roleStmt = $this->db->crm->prepare("SELECT r.role_key,r.role_name FROM crm_user_roles ur
            JOIN crm_roles r ON r.role_id=ur.role_id WHERE ur.vicidial_user=:user AND ur.active=1 LIMIT 1");
        $roleStmt->execute(['user' => $username]);
        $role = $roleStmt->fetch();
        $valid = $row && $role && $hashMode === 0 && hash_equals((string)$row['pass'], $password);
        if (!$valid) {
            $this->attempt($username, $ip, false);
            $this->audit($username ?: null, 'auth.login', 'denied', null, null, $ip);
            return false;
        }

        unset($row['pass'], $row['pass_hash']);
        $row['role_key'] = $role['role_key'];
        $row['role_name'] = $role['role_name'];
        session_regenerate_id(true);
        $_SESSION['auth'] = $row;
        $_SESSION['issued_at'] = $_SESSION['last_seen'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $this->attempt($username, $ip, true);
        $this->audit($username, 'auth.login', 'success', 'session', session_id(), $ip);
        return true;
    }

    public function logout(string $reason = 'user'): void
    {
        $user = $this->user();
        if ($user) {
            $this->audit($user['user'], 'auth.logout', 'success', 'reason', $reason, $_SERVER['REMOTE_ADDR'] ?? '');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public function can(string $permission): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }
        if ($user['role_key'] === 'super_admin') {
            return true;
        }
        $stmt = $this->db->crm->prepare("SELECT COUNT(*) FROM crm_user_roles ur
            JOIN crm_role_permissions rp ON rp.role_id=ur.role_id
            JOIN crm_permissions p ON p.permission_id=rp.permission_id
            WHERE ur.vicidial_user=:user AND ur.active=1 AND p.permission_key=:permission");
        $stmt->execute(['user' => $user['user'], 'permission' => $permission]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function canViewPhoneData(): bool
    {
        $user = $this->user();
        return $user !== null && (
            ($user['role_key'] ?? '') === 'super_admin' ||
            ($user['admin_hide_phone_data'] ?? '1') === '0'
        );
    }

    public function audit(?string $user, string $action, string $result, ?string $type, ?string $id, string $ip, array $details = []): void
    {
        $stmt = $this->db->crm->prepare("INSERT INTO crm_audit_log
            (vicidial_user,action_key,object_type,object_id,ip_address,request_id,result,details_json)
            VALUES (:user,:action,:type,:id,:ip,:request,:result,:details)");
        $stmt->execute([
            'user' => $user, 'action' => $action, 'type' => $type, 'id' => $id,
            'ip' => substr($ip, 0, 45), 'request' => self::uuid(), 'result' => $result,
            'details' => $details ? json_encode($details, JSON_THROW_ON_ERROR) : null,
        ]);
    }

    private function throttled(string $username, string $ip): bool
    {
        $fingerprint = hash('sha256', strtolower($username));
        $stmt = $this->db->crm->prepare("SELECT COUNT(*) FROM crm_login_attempts
            WHERE username_fingerprint=:fingerprint AND ip_address=:ip AND successful=0
              AND attempted_at >= NOW() - INTERVAL 15 MINUTE");
        $stmt->execute(['fingerprint' => $fingerprint, 'ip' => substr($ip, 0, 45)]);
        return (int)$stmt->fetchColumn() >= 8;
    }

    private function attempt(string $username, string $ip, bool $success): void
    {
        $stmt = $this->db->crm->prepare("INSERT INTO crm_login_attempts
            (username_fingerprint,ip_address,successful) VALUES (:fingerprint,:ip,:successful)");
        $stmt->execute(['fingerprint' => hash('sha256', strtolower($username)), 'ip' => substr($ip, 0, 45), 'successful' => $success ? 1 : 0]);
    }

    private static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
