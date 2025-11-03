<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['email_content'])) {
    header("Location: dashboard.php");
    exit;
}

$email_content = trim($_POST['email_content']);
$user_id = $_SESSION['user_id'];

// Path to python and script (quote paths that have spaces)
$pythonPath = '"C:\\Users\\Ahmad Haikal\\AppData\\Local\\Programs\\Python\\Python312\\python.exe"';
$scriptPath = '"C:\\xampp\\htdocs\\phishguard\\predict.py"';

// Build command and redirect stderr from Python to file for debugging
$escaped_content = escapeshellarg($email_content);
$command = "$pythonPath $scriptPath $escaped_content 2>C:\\xampp\\htdocs\\phishguard\\python_err.log";

// Logging
file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] Executing: $command\n", FILE_APPEND);

// Execute
$output = shell_exec($command);

// Log raw outputs
file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] Raw Python stdout: " . ($output === null ? 'null' : addslashes($output)) . "\n", FILE_APPEND);
$pythonErr = @file_get_contents('C:\\xampp\\htdocs\\phishguard\\python_err.log');
if ($pythonErr !== false && trim($pythonErr) !== '') {
    file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] Python stderr: " . addslashes($pythonErr) . "\n", FILE_APPEND);
}

// Prepare defaults
$reasons = [];
$ml_score = 0.0;   // 0.0 - 1.0
$link_score = 0.0; // 0.0 - 1.0

// Try to extract JSON from Python output (in case of stray debug text)
$json_output = '';
if ($output !== null && trim($output) !== '') {
    // Attempt to find a JSON object in the output
    if (preg_match('/\{.*\}/s', $output, $m)) {
        $json_output = $m[0];
    } else {
        $json_output = trim($output);
    }
}

// Parse Python JSON result if present
$parsed = null;
if ($json_output !== '') {
    $parsed = json_decode($json_output, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] JSON decode error: " . json_last_error_msg() . "\n", FILE_APPEND);
        $parsed = null;
    }
}

if (is_array($parsed) && isset($parsed['score'])) {
    // model returned a score
    $ml_score = floatval($parsed['score']);
    if ($ml_score < 0) $ml_score = 0.0;
    if ($ml_score > 1) $ml_score = 1.0;

    // gather reasons from ML if provided
    if (isset($parsed['reasons']) && is_array($parsed['reasons'])) {
        foreach ($parsed['reasons'] as $r) $reasons[] = $r;
    }
    // If model returned prediction label, include it as reason (optional)
    if (isset($parsed['prediction'])) {
        $reasons[] = "ML prediction: " . (intval($parsed['prediction']) === 1 ? 'phishing' : 'benign');
    }
} else {
    // Fallback keyword detection if model failed / no JSON
    $keywords = ['verify','login','account','password','urgent','alert','unauthorized','reset','click','bank','secure','update','suspended','paypal','security','renewal','billing','expired','invoice','payment','confirm'];
    $keyword_count = 0;
    $keyword_matches = [];

    foreach ($keywords as $kw) {
        if (stripos($email_content, $kw) !== false) {
            $keyword_count++;
            $keyword_matches[] = $kw;
        }
    }

    // Cap fallback ML to avoid overriding link evidence
    $ml_score = min($keyword_count / 10, 0.6); // up to 0.6
    $reasons[] = "Fallback ML: found $keyword_count suspicious keywords (" . implode(", ", $keyword_matches) . ")";
    file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] Fallback keyword_count=$keyword_count, ml_score=$ml_score\n", FILE_APPEND);
}

// --- Link analysis (enhanced) ---
preg_match_all('/https?:\/\/[^\s"]+/i', $email_content, $matches);
$links = $matches[0] ?? [];

$link_suspicion_score = 0.0;

$suspicious_brand_patterns = '/(paypal|microsoft|adobe|amazon|apple|bank|dhl|google|meta|facebook|netflix)/i';
$trusted_domains_regex = '/(paypal\.com|microsoft\.com|adobe\.com|amazon\.com|apple\.com|google\.com|facebook\.com|meta\.com|netflix\.com)/i';

foreach ($links as $link) {
    $link_lower = strtolower($link);

    // Non-HTTPS (mild)
    if (!preg_match('/^https:/i', $link_lower)) {
        $link_suspicion_score += 0.20;
        $reasons[] = "Link uses non-HTTPS: $link";
    }

    // Raw IP (high)
    if (preg_match('/https?:\/\/(\d{1,3}\.){3}\d{1,3}/', $link_lower)) {
        $link_suspicion_score += 0.7;
        $reasons[] = "Link uses raw IP address: $link";
    }

    // Shorteners (medium)
    if (preg_match('/\b(bit\.ly|tinyurl\.com|rb\.gy|t\.co|ow\.ly|goo\.gl)\b/i', $link_lower)) {
        $link_suspicion_score += 0.45;
        $reasons[] = "Shortened URL detected: $link";
    }

    // Brand impersonation (high) — contains brand but not trusted root
    if (preg_match($suspicious_brand_patterns, $link_lower) && !preg_match($trusted_domains_regex, $link_lower)) {
        $link_suspicion_score += 0.55;
        $reasons[] = "Possible brand impersonation domain: $link";
    }

    // Suspicious keywords in path or host (medium)
    $blacklisted_keywords = ['login','secure','verify','update','renew','billing','account','signin','confirm','payment'];
    foreach ($blacklisted_keywords as $kw) {
        if (stripos($link_lower, $kw) !== false) {
            $link_suspicion_score += 0.30;
            $reasons[] = "Link contains suspicious keyword '$kw': $link";
            break;
        }
    }

    // Suspicious TLDs (mild)
    if (preg_match('/\.(info|top|xyz|tk|ml|ga|cf|gq|cn|php)$/i', $link_lower)) {
        $link_suspicion_score += 0.25;
        $reasons[] = "Suspicious TLD detected: $link";
    }

    // Multiple hyphens or long host (mild)
    $host = parse_url($link_lower, PHP_URL_HOST) ?: '';
    if ($host !== '' && substr_count($host, '-') >= 2) {
        $link_suspicion_score += 0.20;
        $reasons[] = "Domain contains multiple hyphens (often phishing): $link";
    }

    // Many subdomains (mild)
    if ($host !== '') {
        $dotCount = substr_count($host, '.');
        if ($dotCount >= 3) {
            $link_suspicion_score += 0.15;
            $reasons[] = "Domain has many subdomains (possible deception): $link";
        }
    }

    // Risky file extensions (if present)
    if (preg_match('/\.(exe|scr|zip|rar|js|vbs|ps1)(\?|$)/i', $link_lower)) {
        $link_suspicion_score += 0.40;
        $reasons[] = "Link points to risky file type: $link";
    }
}

// Normalize link score to [0,1]
$link_score = min(max($link_suspicion_score, 0.0), 1.0);

// --- Combine final score (weights tuned) ---
// Keep ML heavier but balanced with link evidence
$combined_score = ($ml_score * 0.6) + ($link_score * 0.4);

// --- Reduced amplification: only small boosts on extreme evidence ---
// Previously amplification pushed many Medium to High. Now only apply
// small adjustments when evidence is extremely strong.
if ($link_suspicion_score >= 1.5) {
    // very suspicious link evidence (e.g. raw IP + shortener + brand keyword)
    $combined_score = min(1.0, $combined_score + 0.06); // small boost
}
if ($ml_score >= 0.95) {
    // model is almost certain
    $combined_score = min(1.0, $combined_score + 0.04);
}

$phishing_score = round($combined_score * 100, 2);

// --- Thresholds (less aggressive) ---
// High now requires stronger evidence
if ($combined_score >= 0.80) {
    $threat_level = 'High';
} elseif ($combined_score >= 0.45) {
    $threat_level = 'Medium';
} else {
    $threat_level = 'Low';
}

// Ensure there is at least one human reason and deduplicate reasons
$reasons = array_values(array_filter(array_unique($reasons)));

if (empty($reasons)) {
    $reasons[] = "No obvious phishing indicators found.";
}

// JSON-encode reasons for DB
$reason_json = json_encode($reasons, JSON_UNESCAPED_UNICODE);

// --- Persist to DB ---
try {
    $stmt = $pdo->prepare("
        INSERT INTO scans (user_id, email_content, phishing_score, ml_score, link_score, threat_level, reasons, scan_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$user_id, $email_content, $phishing_score, $ml_score, $link_score, $threat_level, $reason_json]);

    // Pass result to session (optional)
    $_SESSION['scan_result'] = [
        'phishing_score' => $phishing_score,
        'threat_level' => $threat_level,
        'reasons' => $reasons
    ];

    file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] ML={$ml_score}, Link={$link_score}, Combined={$combined_score}, Level={$threat_level}\n", FILE_APPEND);
    header("Location: dashboard.php?scan=success");
    exit;
} catch (Exception $e) {
    file_put_contents('debug.log', "[".date('Y-m-d H:i:s')."] DB Error: " . $e->getMessage() . "\n", FILE_APPEND);
    header("Location: dashboard.php?error=database");
    exit;
}
?>
