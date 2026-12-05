<?php
declare(strict_types=1);

namespace FRC\CRM;

final class App
{
    public function __construct(
        private array $config,
        private Database $db,
        private Auth $auth,
        private VicidialRepository $repo
    ) {}

    public function run(): void
    {
        $this->headers();
        $this->auth->checkTimeout();
        $action = $_GET['action'] ?? '';
        if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf($_POST['csrf'] ?? null);
            if ($this->auth->login((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''), $_SERVER['REMOTE_ADDR'] ?? '')) {
                header('Location: ' . $this->config['base_path'] . '/');
                exit;
            }
            $this->login('Login failed. Check your authorized VICIdial administrator account.');
            return;
        }
        if ($action === 'logout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf($_POST['csrf'] ?? null);
            $this->auth->logout();
            header('Location: ' . $this->config['base_path'] . '/');
            exit;
        }
        if ($action === 'settings-save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->auth->user()) { $this->login(); return; }
            Security::verifyCsrf($_POST['csrf'] ?? null);
            if (!$this->auth->can('settings.manage')) { http_response_code(403); exit('Settings permission required.'); }
            $allowed = ['live_poll_seconds'=>[2,30],'stale_agent_seconds'=>[15,300],'default_report_days'=>[1,31],'maximum_interactive_days'=>[7,366]];
            $stmt = $this->db->crm->prepare("INSERT INTO crm_settings (setting_key,setting_value,value_type,updated_by)
              VALUES (:key,:value,'integer',:user) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)");
            foreach ($allowed as $key => [$min,$max]) {
                $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>$min,'max_range'=>$max]]);
                if ($value !== false) $stmt->execute(['key'=>$key,'value'=>(string)$value,'user'=>$this->auth->user()['user']]);
            }
            $this->auth->audit($this->auth->user()['user'],'settings.update','success','settings','runtime',$_SERVER['REMOTE_ADDR']??'');
            header('Location: '.$this->config['base_path'].'/?page=settings&saved=1'); exit;
        }
        if (!$this->auth->user()) {
            $this->login();
            return;
        }
        if (isset($_GET['api'])) {
            $this->api((string)$_GET['api']);
            return;
        }
        if (isset($_GET['export'])) {
            $this->export((string)$_GET['export']);
            return;
        }
        if (isset($_GET['recording'])) {
            $this->streamRecording((int)$_GET['recording']);
            return;
        }
        $this->page((string)($_GET['page'] ?? 'dashboard'));
    }

    private function login(string $error = ''): void
    {
        $logo = $this->config['base_path'] . '/assets/frc-logo.png';
        $csrf = Security::csrf();
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>Owner Sign In · FRC Command Center</title><link rel="stylesheet" href="' . $this->config['base_path'] . '/assets/app.css"></head>';
        echo '<body class="login-body"><main class="login-shell"><section class="login-brand"><img src="' . $logo . '" alt="FRC Broadband">';
        echo '<span class="eyebrow">Owner intelligence platform</span><h1>See the whole contact center.<br><em>In one calm view.</em></h1>';
        echo '<p>Live operations, agent performance, call outcomes and carrier health—secured with your authorized VICIdial administrator account.</p>';
        echo '<div class="login-proof"><span>● Live</span><span>Asia/Dhaka</span><span>Read-safe VICIdial access</span></div></section>';
        echo '<section class="login-card"><div><span class="eyebrow">Secure access</span><h2>Welcome back</h2><p>Sign in to FRC Command Center</p></div>';
        if ($error) echo '<div class="flash error">' . Security::e($error) . '</div>';
        echo '<form method="post" action="?action=login"><input type="hidden" name="csrf" value="' . $csrf . '">';
        echo '<label>VICIdial admin username<input name="username" autocomplete="username" maxlength="20" required autofocus></label>';
        echo '<label>Password<input type="password" name="password" autocomplete="current-password" maxlength="100" required></label>';
        echo '<button class="btn primary wide" type="submit">Open command center <span>→</span></button></form>';
        echo '<small>Authorized owners, administrators and supervisors only.</small></section></main></body></html>';
    }

    private function page(string $page): void
    {
        $allowed = ['dashboard','live-agents','live-calls','campaigns','agents','agent','history','recordings','vendors','reports','system','alerts','audit','settings'];
        if (!in_array($page, $allowed, true)) $page = 'dashboard';
        [$start, $end] = Security::dateRange($_GET);
        $data = match ($page) {
            'dashboard' => $this->repo->dashboard(),
            'live-agents' => $this->repo->liveAgents(),
            'live-calls' => $this->repo->liveCalls(),
            'campaigns' => $this->repo->campaigns(),
            'agents', 'reports' => $this->repo->agentPerformance($start, $end),
            'agent' => $this->repo->agentDetail($this->safeUser($_GET['user'] ?? ''), $start, $end),
            'history' => $this->repo->callHistory($start, $end, $_GET, (int)($_GET['p'] ?? 1)),
            'recordings' => $this->repo->recordings($start, $end, (int)($_GET['p'] ?? 1)),
            'vendors' => $this->repo->vendors($start, $end),
            'system' => $this->repo->system(),
            'alerts' => $this->repo->attention(),
            'audit' => $this->auditRows(),
            'settings' => $this->settings(),
            default => [],
        };
        $this->layout($page, $data, $start, $end);
    }

    private function api(string $name): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        $payload = match ($name) {
            'dashboard' => $this->repo->dashboard(),
            'live-agents' => $this->repo->liveAgents(),
            'live-calls' => $this->repo->liveCalls(),
            'campaigns' => $this->repo->campaigns(),
            default => ['error' => 'Unknown endpoint'],
        };
        $this->mask($payload);
        echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function export(string $type): void
    {
        if (!$this->auth->can('reports.export') || ($this->auth->user()['export_reports'] ?? '0') !== '1') {
            http_response_code(403); exit('Export permission required.');
        }
        [$start, $end] = Security::dateRange($_GET);
        $rows = $type === 'agents' ? $this->repo->agentPerformance($start, $end) : $this->repo->callHistory($start, $end, $_GET, 1)['rows'];
        $this->auth->audit($this->auth->user()['user'], 'report.export', 'success', 'report', $type, $_SERVER['REMOTE_ADDR'] ?? '');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="frc-' . preg_replace('/[^a-z-]/', '', $type) . '-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'wb');
        if ($rows) {
            fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $row));
            }
        }
        fclose($out);
    }

    private function streamRecording(int $id): void
    {
        $user = $this->auth->user();
        if (!$this->auth->can('recordings.play') || ($user['access_recordings'] ?? '0') !== '1') {
            http_response_code(403); exit('Recording permission required.');
        }
        $record = $this->repo->recording($id);
        if (!$record) { http_response_code(404); exit('Recording not found.'); }
        $path = $this->recordingPath($record);
        if (!$path) { http_response_code(404); exit('Recording file is unavailable.'); }
        $size = filesize($path); $start = 0; $end = $size - 1;
        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
            $start = $m[1] === '' ? 0 : min((int)$m[1], $end);
            $end = $m[2] === '' ? $end : min((int)$m[2], $end);
            if ($start > $end) { http_response_code(416); exit; }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }
        $mime = str_ends_with(strtolower($path), '.mp3') ? 'audio/mpeg' : 'audio/wav';
        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . ($end - $start + 1));
        header('Content-Disposition: inline; filename="recording-' . $id . '.' . ($mime === 'audio/mpeg' ? 'mp3' : 'wav') . '"');
        header('Cache-Control: private, no-store');
        $this->auth->audit($user['user'], 'recording.play', 'success', 'recording', (string)$id, $_SERVER['REMOTE_ADDR'] ?? '');
        $fp = fopen($path, 'rb'); fseek($fp, $start); $remaining = $end - $start + 1;
        while ($remaining > 0 && !feof($fp)) { $chunk = fread($fp, min(65536, $remaining)); echo $chunk; $remaining -= strlen($chunk); }
        fclose($fp);
    }

    private function recordingPath(array $record): ?string
    {
        $candidates = [];
        if (!empty($record['location'])) {
            if (!preg_match('#^https?://#i', $record['location'])) {
                $candidates[] = $record['location'];
            } else {
                // VICIdial commonly stores a public URL while the same file is
                // available locally. Trust only its basename, then resolve it
                // beneath the configured allowlisted roots.
                $urlPath = parse_url($record['location'], PHP_URL_PATH);
                $locationFile = is_string($urlPath) ? basename($urlPath) : '';
                if (preg_match('/^[A-Za-z0-9_.-]+\.(mp3|wav)$/i', $locationFile)) {
                    foreach ($this->config['recording_roots'] as $root) {
                        foreach (['', '/MP3'] as $sub) $candidates[] = rtrim($root, '/') . $sub . '/' . $locationFile;
                    }
                }
            }
        }
        foreach ($this->config['recording_roots'] as $root) {
            foreach (['', '/MP3'] as $sub) {
                foreach (['.mp3','.wav','.WAV'] as $ext) $candidates[] = rtrim($root, '/') . $sub . '/' . $record['filename'] . $ext;
            }
        }
        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if (!$real || !is_file($real) || !preg_match('/\.(mp3|wav)$/i', $real)) continue;
            foreach ($this->config['recording_roots'] as $root) {
                $allowed = realpath($root);
                if ($allowed && str_starts_with($real, $allowed . DIRECTORY_SEPARATOR)) return $real;
            }
        }
        return null;
    }

    private function layout(string $page, mixed $data, string $start, string $end): void
    {
        $view = new View($this->config, $this->auth);
        $view->render($page, $data, $start, $end);
    }

    private function alerts(): array
    {
        return $this->db->crm->query("SELECT e.alert_event_id,r.rule_name,r.severity,e.subject_type,e.subject_id,e.observed_value,e.opened_at,e.resolved_at
          FROM crm_alert_events e JOIN crm_alert_rules r ON r.rule_id=e.rule_id ORDER BY e.opened_at DESC LIMIT 200")->fetchAll();
    }

    private function auditRows(): array
    {
        if (!$this->auth->can('audit.view')) return [];
        return $this->db->crm->query("SELECT occurred_at,vicidial_user,action_key,object_type,object_id,ip_address,result
          FROM crm_audit_log ORDER BY audit_id DESC LIMIT 250")->fetchAll();
    }

    private function settings(): array
    {
        return $this->db->crm->query("SELECT setting_key,setting_value,value_type,updated_by,updated_at FROM crm_settings ORDER BY setting_key")->fetchAll();
    }

    private function safeUser(mixed $user): string
    {
        return is_string($user) && preg_match('/^[A-Za-z0-9_.-]{1,20}$/', $user) ? $user : '';
    }

    private function mask(array &$payload): void
    {
        $canView = $this->auth->canViewPhoneData();
        array_walk_recursive($payload, function (&$value, $key) use ($canView) {
            if (in_array($key, ['phone_number','callerid'], true)) $value = Security::phone((string)$value, $canView, $this->config['phone_mask_visible_digits']);
        });
    }

    private function headers(): void
    {
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; media-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }
}
