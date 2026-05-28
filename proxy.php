<?php
/**
 * proxy.php — Yahoo Finance CORS Proxy
 * ─────────────────────────────────────
 * Place this file in the SAME folder as your beta_calculator.html on your web server.
 * It fetches Yahoo Finance data server-side (no CORS issues) and returns it to your browser.
 *
 * Requirements: PHP 7+ with cURL extension (enabled on virtually all web hosts)
 * Usage:        proxy.php?url=https://query1.finance.yahoo.com/...
 */

// ── Security: only allow Yahoo Finance domains ────────────────────────────────
$ALLOWED_HOSTS = [
    'query1.finance.yahoo.com',
    'query2.finance.yahoo.com',
    'finance.yahoo.com',
];

// ── CORS headers so your HTML page can call this script ──────────────────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── Validate request ──────────────────────────────────────────────────────────
$targetUrl = isset($_GET['url']) ? trim($_GET['url']) : '';

if (empty($targetUrl)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing ?url= parameter']);
    exit;
}

// Decode and validate the URL
$targetUrl = urldecode($targetUrl);

$parsedHost = parse_url($targetUrl, PHP_URL_HOST);
$allowed = false;
foreach ($ALLOWED_HOSTS as $host) {
    if ($parsedHost === $host) { $allowed = true; break; }
}

if (!$allowed) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Host not allowed: ' . $parsedHost]);
    exit;
}

// ── Fetch from Yahoo Finance ──────────────────────────────────────────────────
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $targetUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 3,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    CURLOPT_HTTPHEADER     => [
        'Accept: application/json, text/plain, */*',
        'Accept-Language: en-US,en;q=0.9',
        'Cache-Control: no-cache',
        'Referer: https://finance.yahoo.com/',
    ],
    // Capture response headers to forward Content-Type
    CURLOPT_HEADER         => false,
    CURLINFO_HEADER_OUT    => true,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$curlError = curl_error($ch);
curl_close($ch);

// ── Handle errors ─────────────────────────────────────────────────────────────
if ($response === false || !empty($curlError)) {
    http_response_code(502);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'cURL error: ' . $curlError]);
    exit;
}

// ── Return response ───────────────────────────────────────────────────────────
http_response_code($httpCode);
// Forward content type; default to JSON
header('Content-Type: ' . ($contentType ?: 'application/json'));
echo $response;
?>
