<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self' https://calling.frcbd.net");

function h(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalizePhone(string $phone): ?string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '880') && strlen($digits) === 13) {
        $digits = '0' . substr($digits, 3);
    } elseif (strlen($digits) === 10 && str_starts_with($digits, '1')) {
        $digits = '0' . $digits;
    }

    return preg_match('/^01[3-9][0-9]{8}$/', $digits) === 1 ? $digits : null;
}

function renderPage(string $title, string $body, string $kind = 'normal'): never
{
    $color = $kind === 'error' ? '#b42318' : ($kind === 'warning' ? '#9a6700' : '#175cd3');
    $compact = (string)($_GET['compact'] ?? '') === '1';
    $wrapStyle = $compact ? 'max-width:none;margin:6px;padding:0' : 'max-width:760px;margin:24px auto;padding:0 16px';
    $headPadding = $compact ? '10px 12px' : '16px 20px';
    $bodyPadding = $compact ? '10px 12px' : '20px';
    $cellPadding = $compact ? '7px 5px' : '11px';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . h($title) . '</title><style>';
    echo 'body{margin:0;background:#f5f7fa;color:#172b4d;font-family:Arial,sans-serif}';
    echo '.wrap{' . $wrapStyle . '}.card{background:#fff;border:1px solid #dfe3e8;border-radius:10px;box-shadow:0 2px 8px #091e4220;overflow:hidden}';
    echo '.head{padding:' . $headPadding . ';background:' . $color . ';color:#fff}.head h2{margin:0;font-size:18px}.body{padding:' . $bodyPadding . '}';
    echo 'table{width:100%;border-collapse:collapse}td{padding:' . $cellPadding . ';border-bottom:1px solid #edf0f3}td:first-child{width:40%;font-weight:bold;color:#44546f}';
    echo '.muted{color:#667085;font-size:13px}.error{color:#b42318;font-weight:bold}</style></head><body><div class="wrap"><div class="card">';
    if (!$compact) {
        echo '<div class="head"><h2>' . h($title) . '</h2></div>';
    }
    echo '<div class="body">' . $body . '</div></div></div></body></html>';
    exit;
}

$phone = normalizePhone((string)($_GET['phone'] ?? ''));
$user = preg_replace('/[^0-9A-Za-z_-]/', '', (string)($_GET['user'] ?? '')) ?? '';
$sessionId = preg_replace('/[^0-9]/', '', (string)($_GET['session_id'] ?? '')) ?? '';
$leadId = filter_var($_GET['lead_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($phone === null || $user === '' || $sessionId === '' || $leadId === false || $leadId === null) {
    renderPage('Customer Lookup', '<p class="error">The VICIdial call information is incomplete or invalid.</p>', 'error');
}

$dbSettings = [];
foreach (file('/etc/astguiclient.conf', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (preg_match('/^(VARDB_(?:server|database|user|pass))\s*=>\s*(.*)$/', trim($line), $match)) {
        $dbSettings[$match[1]] = trim($match[2]);
    }
}

mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli(
    $dbSettings['VARDB_server'] ?? 'localhost',
    $dbSettings['VARDB_user'] ?? '',
    $dbSettings['VARDB_pass'] ?? '',
    $dbSettings['VARDB_database'] ?? 'asterisk'
);

if ($db->connect_errno) {
    renderPage('Customer Lookup', '<p class="error">The lookup service is temporarily unavailable.</p>', 'error');
}
$db->set_charset('utf8mb4');

$stmt = $db->prepare(
    "SELECT vla.lead_id,vl.phone_number
       FROM vicidial_live_agents vla
       JOIN vicidial_list vl ON vl.lead_id=vla.lead_id
      WHERE vla.user=? AND vla.conf_exten=? AND vla.lead_id=?
        AND vla.campaign_id IN ('INBOUND','OUTBOUND')
        AND vla.last_update_time >= NOW() - INTERVAL 5 MINUTE
      LIMIT 1"
);
$stmt->bind_param('ssi', $user, $sessionId, $leadId);
$stmt->execute();
$agentCall = $stmt->get_result()->fetch_assoc();
$stmt->close();
$db->close();

if (!$agentCall || normalizePhone((string)$agentCall['phone_number']) !== $phone) {
    renderPage('Customer Lookup', '<p class="error">This lookup is not associated with your current VICIdial call.</p>', 'error');
}

$config = require '/etc/vicidial-frcbd.php';
$curl = curl_init($config['api_url'] . '?phone=' . rawurlencode($phone));
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => $config['connect_timeout'],
    CURLOPT_TIMEOUT => $config['request_timeout'],
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $config['api_key'],
        'Accept: application/json',
    ],
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
]);
$response = curl_exec($curl);
$httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
$curlError = curl_error($curl);
curl_close($curl);

if ($response === false || $curlError !== '') {
    error_log('FRCBD lookup transport failure: ' . $curlError);
    renderPage('Customer Lookup', '<p class="error">The billing system could not be reached. Please try again.</p>', 'error');
}

$data = json_decode($response, true);
if ($httpCode === 404) {
    renderPage('Customer Lookup', '<p>No customer was found for <strong>' . h($phone) . '</strong>.</p>', 'warning');
}
if ($httpCode !== 200 || !is_array($data)) {
    error_log('FRCBD lookup API failure: HTTP ' . $httpCode);
    renderPage('Customer Lookup', '<p class="error">The billing system returned an error. Please contact a supervisor.</p>', 'error');
}

$rows = [
    'CallerName' => ['Name', $data['CallerName'] ?? ''],
    'CallerID' => ['Customer ID', $data['CallerID'] ?? ''],
    'ContactNumber' => ['Phone', $data['ContactNumber'] ?? $phone],
    'PackageName' => ['Package', $data['PackageName'] ?? ''],
    'PackageStatus' => ['Package Status', $data['PackageStatus'] ?? ''],
    'CurrentBalance' => ['Current Balance', trim((string)($data['CurrentBalance'] ?? '') . ' ' . (string)($data['Currency'] ?? ''))],
];
$table = '<table>';
foreach ($rows as $field => [$label, $value]) {
    $table .= '<tr><td>' . h($label) . '</td><td data-frc-field="' . h($field) . '">' . h($value !== '' ? $value : '—') . '</td></tr>';
}
$table .= '</table><p class="muted">Live data retrieved securely from the FRCBD billing system.</p>';
renderPage('Customer Information', $table);
