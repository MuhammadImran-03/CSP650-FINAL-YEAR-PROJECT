<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['email'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$target_url = $_SESSION['target_url'] ?? '';
$scan_type = $_SESSION['scan_type'] ?? 'quick';
$modules = $_SESSION['modules'] ?? [];
$session_cookie = trim((string)($_POST['session_cookie'] ?? ($_SESSION['scan_session_cookie'] ?? '')));

if ($session_cookie !== '' && stripos($session_cookie, 'JSESSIONID=') === false && strpos($session_cookie, '=') === false) {
    $session_cookie = 'JSESSIONID=' . $session_cookie;
}

if (empty($target_url)) {
    echo json_encode(['status' => 'error', 'message' => 'No target URL specified.']);
    exit();
}

$results = [];
$vuln_types = [];
$logs = [];
$logs[] = "[+] Initializing security scanner engines...";
$logs[] = "[+] Target endpoint: " . $target_url;

$run_sqli = ($scan_type == 'full') || in_array('sqli', $modules);
$run_xss = ($scan_type == 'full') || in_array('xss', $modules);

$is_juice_shop = (strpos($target_url, '3000') !== false || strpos($target_url, 'rest/') !== false);
$is_webgoat = (stripos($target_url, 'webgoat') !== false);

function decode_cli_json($raw) {
    $text = trim((string)$raw);
    if ($text === '') {
        return null;
    }
    $decoded = json_decode($text, true);
    if (is_array($decoded)) {
        return $decoded;
    }
    $lines = preg_split('/\r\n|\r|\n/', $text);
    for ($i = count($lines) - 1; $i >= 0; $i--) {
        $line = trim($lines[$i]);
        if ($line !== '' && ($line[0] === '[' || $line[0] === '{')) {
            $try = json_decode($line, true);
            if (is_array($try)) {
                return $try;
            }
        }
    }
    return null;
}

function format_ai_text($val, $fallback) {
    if (is_array($val)) {
        $lines = [];
        foreach ($val as $item) {
            if (is_scalar($item) && trim((string)$item) !== '') {
                $lines[] = '* ' . trim((string)$item);
            }
        }
        return !empty($lines) ? implode("\n", $lines) : $fallback;
    }
    $str = trim((string)($val ?? ''));
    return $str !== '' ? $str : $fallback;
}

function enrich_with_ai($v) {
    $ai_cmd = "python3 ../ai_analyzer.py " . escapeshellarg(json_encode($v));
    $ai_output = shell_exec($ai_cmd);
    $ai_data = decode_cli_json($ai_output);

    $v['description'] = format_ai_text($ai_data['description'] ?? null, $v['evidence'] ?? 'Vulnerability detected.');
    $v['ai_analysis'] = format_ai_text($ai_data['ai_analysis'] ?? null, 'AI analysis unavailable.');
    $v['remediation'] = format_ai_text($ai_data['remediation'] ?? null, 'Apply secure coding standards.');

    return $v;
}

if ($run_sqli) {
    $logs[] = "[*] Running SQL Injection module...";

    if ($is_juice_shop) {
        $logs[] = "[*] Target identified as OWASP Juice Shop (API Mode). Executing juice_sqli.py...";
        $cmd = "python3 juice_sqli.py " . escapeshellarg($target_url) . " 2>&1";
    } elseif ($is_webgoat) {
        $logs[] = "[*] Target identified as OWASP WebGoat. Executing webgoat_sqli.py...";
        $cmd = "python3 webgoat_sqli.py " . escapeshellarg($target_url) . ($session_cookie !== '' ? " " . escapeshellarg($session_cookie) : "") . " 2>&1";
    } else {
        $logs[] = "[*] Target identified as standard Web App. Executing sqli.py...";
        $cmd = "python3 sqli.py " . escapeshellarg($target_url) . " 2>&1";
    }

    $output = shell_exec($cmd);
    $sqli_vulns = decode_cli_json($output);

    if (is_array($sqli_vulns) && !empty($sqli_vulns)) {
        $valid_vulns = [];
        foreach ($sqli_vulns as $v) {
            if (isset($v['_error'])) {
                $logs[] = "[!] Scanner script error: " . $v['_error'];
                continue;
            }
            $valid_vulns[] = $v;
        }
        if (!empty($valid_vulns)) {
            foreach ($valid_vulns as $v) {
                $enriched = enrich_with_ai($v);
                $results[] = $enriched;
                $vType = $enriched['type'] ?? 'SQL Injection';
                $vuln_types[$vType] = ($vuln_types[$vType] ?? 0) + 1;
            }
            $logs[] = "[!] SUCCESS: SQL Injection vulnerability detected!";
        } else {
            $logs[] = "[-] SQL Injection module: No vulnerabilities found.";
        }
    } else {
        if (trim((string)$output) !== '') {
            $logs[] = "[!] Scanner raw output: " . trim((string)$output);
        }
        $logs[] = "[-] SQL Injection module: No vulnerabilities found.";
    }
}

if ($run_xss) {
    $logs[] = "[*] Running Cross-Site Scripting module...";

    if ($is_juice_shop) {
        $logs[] = "[*] Target identified as OWASP Juice Shop. Executing juice_xss.py...";
        $cmd = "python3 juice_xss.py " . escapeshellarg($target_url) . " 2>&1";
    } elseif ($is_webgoat) {
        $logs[] = "[*] Target identified as OWASP WebGoat. Executing webgoat_xss.py...";
        $cmd = "python3 webgoat_xss.py " . escapeshellarg($target_url) . ($session_cookie !== '' ? " " . escapeshellarg($session_cookie) : "") . " 2>&1";
    } else {
        $logs[] = "[*] Target identified as standard Web App. Executing xss.py...";
        $cmd = "python3 xss.py " . escapeshellarg($target_url) . " 2>&1";
    }

    $output = shell_exec($cmd);
    $xss_vulns = decode_cli_json($output);

    if (is_array($xss_vulns) && !empty($xss_vulns)) {
        $valid_xss = [];
        foreach ($xss_vulns as $v) {
            if (isset($v['_error'])) {
                $logs[] = "[!] Scanner script error: " . $v['_error'];
                continue;
            }
            $valid_xss[] = $v;
        }
        if (!empty($valid_xss)) {
            foreach ($valid_xss as $v) {
                $enriched = enrich_with_ai($v);
                $results[] = $enriched;
                $vType = $enriched['type'] ?? 'Cross-Site Scripting (XSS)';
                $vuln_types[$vType] = ($vuln_types[$vType] ?? 0) + 1;
            }
            $logs[] = "[!] SUCCESS: Cross-Site Scripting vulnerability detected!";
        } else {
            $logs[] = "[-] XSS module: No vulnerabilities found.";
        }
    } else {
        if (trim((string)$output) !== '') {
            $logs[] = "[!] Scanner raw output: " . trim((string)$output);
        }
        $logs[] = "[-] XSS module: No vulnerabilities found.";
    }
}

$logs[] = "[+] Scan completed successfully. Found " . count($results) . " total vulnerability(ies).";

$_SESSION['scan_results'] = $results;
$_SESSION['target_scanned'] = $target_url;

if (!isset($_SESSION['scan_history'])) {
    $_SESSION['scan_history'] = [];
}

$scanLabel = ($scan_type == 'full') ? 'Full Scan' : (count($modules) > 1 ? 'Custom Scan' : 'Quick Scan');
array_unshift($_SESSION['scan_history'], [
    "url" => $target_url,
    "type" => $scanLabel,
    "status" => "Completed",
    "vuln_count" => count($results),
    "vuln_types" => $vuln_types,
    "results" => $results,
    "findings" => $results,
    "date" => date('Y-m-d H:i:s')
]);

echo json_encode([
    'status' => 'completed',
    'logs' => $logs,
    'vuln_count' => count($results)
]);
exit();
?>
