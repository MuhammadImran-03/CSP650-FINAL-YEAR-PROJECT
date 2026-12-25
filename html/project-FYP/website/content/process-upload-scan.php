<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: upload-scan.php');
    exit;
}

function hasSubstr(string $haystack, string $needle): bool
{
    return $needle !== '' && stripos($haystack, $needle) !== false;
}

function startsWithStr(string $haystack, string $prefix): bool
{
    return $prefix !== '' && strncmp($haystack, $prefix, strlen($prefix)) === 0;
}

function endsWithStr(string $haystack, string $suffix): bool
{
    $len = strlen($suffix);
    if ($len === 0) {
        return true;
    }
    return strlen($haystack) >= $len && substr_compare($haystack, $suffix, -$len, $len, true) === 0;
}

function isBinaryOrSkippedFile(string $relPath, string $fullPath): bool
{
    $lower = strtolower($relPath);
    if (endsWithStr($lower, '.min.js') || endsWithStr($lower, '.min.css')) {
        return true;
    }
    foreach (['/node_modules/', '/.git/', '/__pycache__/', '/venv/', '/.venv/', '/dist/', '/build/'] as $skipDir) {
        if (hasSubstr('/' . $lower, $skipDir)) {
            return true;
        }
    }

    $binaryExts = [
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'svg', 'bmp', 'tiff',
        'woff', 'woff2', 'ttf', 'eot', 'otf',
        'zip', 'tar', 'gz', 'rar', '7z', 'exe', 'dll', 'so', 'dylib', 'bin', 'pyc', 'class', 'jar',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'mp3', 'mp4', 'avi', 'mov', 'wav', 'ogg', 'webm', 'sqlite', 'db'
    ];
    $ext = strtolower(pathinfo($lower, PATHINFO_EXTENSION));
    if ($ext !== '' && in_array($ext, $binaryExts, true)) {
        return true;
    }

    if (is_file($fullPath)) {
        $size = @filesize($fullPath);
        if ($size === false || $size === 0 || $size > 3 * 1024 * 1024) {
            return true;
        }
        $sample = @file_get_contents($fullPath, false, null, 0, 2048);
        if (is_string($sample) && strpos($sample, "\0") !== false) {
            return true;
        }
    }

    return false;
}

function defaultRemediationForModule(string $module): string
{
    return match ($module) {
        'sqli' => "1. Use parameterized queries or prepared statements with bound parameters.\n2. Avoid concatenating, formatting, or interpolating dynamic variables into SQL statements or execute()/query() calls.\n3. Validate and allowlist input values and identifiers.",
        'xss' => "1. Escape or encode untrusted data for the target HTML, attribute, script, or template context.\n2. Avoid passing unescaped or dynamic input into innerHTML, outerHTML, document.write, dangerouslySetInnerHTML, Markup(), or raw HTTP responses.\n3. Enforce a Content-Security-Policy (CSP).",
        'cmdi' => "1. Avoid passing dynamic or external input to os.system, os.popen, subprocess calls with shell=True, shell_exec, passthru, eval, or exec.\n2. Use safe argument lists (e.g., subprocess.run([...], shell=False)) or safe native libraries.\n3. Validate and allowlist allowed commands/arguments.",
        'secrets' => "1. Remove hardcoded credentials, API keys, tokens, and private keys from source code.\n2. Load secrets from environment variables or a secret store at runtime.\n3. Rotate exposed credentials immediately.",
        'path_traversal' => "1. Resolve target paths against a fixed base directory and verify the canonical path stays inside that root.\n2. Reject ../ and ..\\ traversal sequences and avoid passing unvalidated variables into file sinks (open, send_file, readfile, file_get_contents, include/require).\n3. Map user input to a strict allowlist.",
        'deserialization' => "1. Do not pass untrusted data to unsafe deserializers (pickle.loads, cPickle.loads, marshal.loads, yaml.load, yaml.unsafe_load, unserialize).\n2. Use safe formats such as JSON or yaml.safe_load.\n3. Validate and authenticate serialized payloads before loading.",
        default => "1. Validate and sanitize all untrusted inputs on the server side.\n2. Use safe APIs and avoid unvalidated dynamic execution, queries, or file access.\n3. Review the surrounding code flow."
    };
}

function enrichUploadFindingWithAi(array $finding, string $aiScriptPath, string $module): array
{
    static $aiCache = [];
    $cacheKey = md5(($finding['type'] ?? '') . '|' . ($finding['payload'] ?? ''));
    if (isset($aiCache[$cacheKey])) {
        return array_merge($finding, $aiCache[$cacheKey]);
    }

    $snippet = $finding['payload'] ?? 'N/A';
    $loc = $finding['url'] ?? ($finding['file'] ?? 'uploaded-file');
    $fallbackAnalysis = "Static code match for {$finding['type']} at {$loc}: `{$snippet}`. Static source review only (no live dynamic probe executed); review whether external/dynamic input reaches this sink without safe handling.";
    $fallbackRemediation = defaultRemediationForModule($module);

    if (!function_exists('shell_exec') || !file_exists($aiScriptPath)) {
        $finding['ai_analysis'] = $fallbackAnalysis;
        $finding['remediation'] = $fallbackRemediation;
        return $finding;
    }

    $jsonArg = json_encode([
        'mode' => 'static_source_only',
        'do_not_claim_dynamic_probing' => true,
        'type' => $finding['type'] ?? 'Security Finding',
        'parameter' => $finding['parameter'] ?? 'unknown',
        'payload' => $snippet,
        'url' => $loc,
        'context' => $finding['request_raw'] ?? ''
    ]);

    if ($jsonArg === false) {
        $finding['ai_analysis'] = $fallbackAnalysis;
        $finding['remediation'] = $fallbackRemediation;
        return $finding;
    }

    $cmd = 'python3 ' . escapeshellarg($aiScriptPath) . ' ' . escapeshellarg($jsonArg) . ' 2>/dev/null';
    $rawOut = @shell_exec($cmd);
    if (!is_string($rawOut) || trim($rawOut) === '') {
        $finding['ai_analysis'] = $fallbackAnalysis;
        $finding['remediation'] = $fallbackRemediation;
        return $finding;
    }

    $aiData = json_decode(trim($rawOut), true);
    if (!is_array($aiData) || isset($aiData['error'])) {
        $finding['ai_analysis'] = $fallbackAnalysis;
        $finding['remediation'] = $fallbackRemediation;
        return $finding;
    }

    if (!empty($aiData['description'])) {
        $finding['description'] = (string)$aiData['description'];
    }
    $finding['ai_analysis'] = !empty($aiData['ai_analysis'])
        ? (string)$aiData['ai_analysis']
        : $fallbackAnalysis;
    $finding['remediation'] = !empty($aiData['remediation'])
        ? (string)$aiData['remediation']
        : $fallbackRemediation;

    $aiCache[$cacheKey] = [
        'description' => $finding['description'] ?? '',
        'ai_analysis' => $finding['ai_analysis'],
        'remediation' => $finding['remediation']
    ];

    return $finding;
}

function isCommentOnlyLine(string $trimmed): bool
{
    if ($trimmed === '') {
        return true;
    }
    foreach (['#', '//', '/*', '*', '<!--'] as $prefix) {
        if (startsWithStr($trimmed, $prefix)) {
            return true;
        }
    }
    return false;
}

$uploadMode = $_POST['upload_mode'] ?? 'files';
$selectedModules = $_POST['modules'] ?? ['sqli', 'xss', 'cmdi', 'secrets', 'path_traversal', 'deserialization'];
if (!is_array($selectedModules) || empty($selectedModules)) {
    $selectedModules = ['sqli', 'xss', 'cmdi', 'secrets', 'path_traversal', 'deserialization'];
}

$baseUploadDir = __DIR__ . '/uploads';
if (!is_dir($baseUploadDir)) {
    @mkdir($baseUploadDir, 0775, true);
}

$scanId = 'upload_' . time() . '_' . random_int(1000, 9999);
$scanDir = $baseUploadDir . '/' . $scanId;
if (!is_dir($scanDir)) {
    @mkdir($scanDir, 0775, true);
}

$savedFiles = [];
$skippedCount = 0;
$logs = [];
$logs[] = "[*] Initializing isolated upload scan session: {$scanId}";
$logs[] = "[*] Upload mode: " . ($uploadMode === 'folder' ? 'Entire Folder' : 'Single / Multiple Files');

$fileBuckets = [];
foreach (['scan_files', 'scan_folder', 'upload_files', 'files', 'file_upload'] as $key) {
    if (isset($_FILES[$key]) && is_array($_FILES[$key]['name'])) {
        $fileBuckets[] = $_FILES[$key];
    }
}

foreach ($fileBuckets as $bucket) {
    $names = $bucket['name'];
    $tmpNames = $bucket['tmp_name'];
    $errors = $bucket['error'];
    $totalItems = count($names);

    for ($i = 0; $i < $totalItems; $i++) {
        if (!isset($errors[$i]) || $errors[$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($errors[$i] !== UPLOAD_ERR_OK) {
            $skippedCount++;
            continue;
        }

        $rawRelPath = str_replace('\\', '/', (string)$names[$i]);
        $parts = array_values(array_filter(explode('/', $rawRelPath), function ($seg) {
            return $seg !== '' && $seg !== '.' && $seg !== '..';
        }));

        if (empty($parts)) {
            $skippedCount++;
            continue;
        }

        $cleanRelPath = implode('/', $parts);
        $targetPath = $scanDir . '/' . $cleanRelPath;
        $targetParent = dirname($targetPath);
        if (!is_dir($targetParent)) {
            @mkdir($targetParent, 0775, true);
        }

        if (is_dir($targetParent) && @move_uploaded_file($tmpNames[$i], $targetPath)) {
            if (isBinaryOrSkippedFile($cleanRelPath, $targetPath)) {
                $skippedCount++;
            } else {
                $savedFiles[] = [
                    'rel_path' => $cleanRelPath,
                    'full_path' => $targetPath
                ];
            }
        } else {
            $skippedCount++;
        }
    }
}

$crawledFiles = [];
if (is_dir($scanDir)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($scanDir, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    foreach ($iterator as $fileObj) {
        if (!$fileObj->isFile()) {
            continue;
        }
        $fullPath = $fileObj->getPathname();
        $relPath = ltrim(str_replace('\\', '/', substr($fullPath, strlen($scanDir))), '/');
        if (!isBinaryOrSkippedFile($relPath, $fullPath)) {
            $crawledFiles[] = [
                'rel_path' => $relPath,
                'full_path' => $fullPath
            ];
        }
    }
}
if (!empty($crawledFiles)) {
    $savedFiles = $crawledFiles;
}

$logs[] = "[+] Crawled " . count($savedFiles) . " readable source/text file(s) in uploads/{$scanId}";
if ($skippedCount > 0) {
    $logs[] = "[!] Skipped {$skippedCount} binary, oversized, or errored item(s).";
}

// Broad, OWASP-friendly sink & pattern rules across Python, PHP, JS/TS, SQL, and general source files
$rules = [
    [
        'module' => 'sqli',
        'type' => 'SQL Injection',
        'severity' => 'High',
        'description' => 'SQL query construction or execution sink detected (SELECT/INSERT/UPDATE/DELETE or cursor/db execute/query).',
        'pattern' => '/(\b(SELECT|INSERT|UPDATE|DELETE|DROP|ALTER|UNION)\b[^\n;]*(\bFROM\b|\bINTO\b|\bSET\b|\bWHERE\b|\bVALUES\b)[^\n;]*(\+|\s*%|\bf["\']|\.format\s*\(|\{|\$|\b(query|sql|param|input|data|user|name|id|args|form|request)\b)|\b(execute|executemany|executescript|raw|text|mysql_query|mysqli_query|pg_query)\s*\([^\n)]*\))/i'
    ],
    [
        'module' => 'xss',
        'type' => 'Cross-Site Scripting (XSS)',
        'severity' => 'Medium',
        'description' => 'HTML/DOM/template/response rendering sink detected with dynamic or unescaped data.',
        'pattern' => '/(\b(innerHTML|outerHTML|document\.write)\s*=|dangerouslySetInnerHTML|render_template_string\s*\(|\bMarkup\s*\(|\|\s*safe\b|make_response\s*\([^\n)]*\)|Response\s*\([^\n)]*(text\/html|<html|<script|unquote|param|args|form|request)|(\becho|print)\s+[^\n;]*(\$|request\.|args|form|param|html|script))/i'
    ],
    [
        'module' => 'cmdi',
        'type' => 'Command Execution',
        'severity' => 'Critical',
        'description' => 'OS command execution or dynamic code evaluation sink detected.',
        'pattern' => '/(\bos\.(system|popen|exec[a-z0-9_]*|spawn[a-z0-9_]*)\s*\([^\n)]*\)|\bsubprocess\.(run|Popen|call|check_output|check_call|getoutput|getstatusoutput)\s*\([^\n)]*\)|\b(eval|exec|shell_exec|passthru|proc_open)\s*\([^\n)]*\))/i'
    ],
    [
        'module' => 'secrets',
        'type' => 'Hardcoded Secret',
        'severity' => 'Medium',
        'description' => 'Hardcoded secret, credential, token, or API key literal detected.',
        'pattern' => '/(\b(AKIA[0-9A-Z]{16}|sk-[A-Za-z0-9]{20,}|ghp_[A-Za-z0-9]{20,}|AIza[0-9A-Za-z\-_]{35}|-----BEGIN [A-Z ]*PRIVATE KEY-----)\b|\b(api[_-]?key|secret[_-]?key|aws[_-]?secret[_-]?access[_-]?key|private[_-]?key|auth[_-]?token|access[_-]?token|db[_-]?password|password|passwd)\b\s*[:=]\s*["\'][^"\'\r\n]{4,}["\'])/i'
    ],
    [
        'module' => 'path_traversal',
        'type' => 'Path Traversal',
        'severity' => 'High',
        'description' => 'File-access or path-resolution sink detected (open, send_file, readfile, file_get_contents, os.path.join, include/require).',
        'pattern' => '/((\.\.\/|\.\.\\\\)|(codecs\.open|\bopen|\breadfile|\bfile_get_contents|\bfopen|include|require|send_file)\s*\([^\n)]*\)|os\.path\.join\s*\([^\n)]*\))/i'
    ],
    [
        'module' => 'deserialization',
        'type' => 'Insecure Deserialization',
        'severity' => 'High',
        'description' => 'Deserialization or YAML loading sink detected (pickle, marshal, yaml.load, unserialize).',
        'pattern' => '/(\b(pickle|cPickle|marshal)\.(loads?|load)\s*\([^\n)]*\)|\byaml\.(unsafe_load|load)\s*\([^\n)]*\)|\bunserialize\s*\([^\n)]*\))/i'
    ]
];

$aiScriptPath = __DIR__ . '/ai_analyzer.py';
$scanResults = [];
$vulnTypeSummary = [];
$seenFindings = [];
$maxFindingsPerFile = 30;

foreach ($savedFiles as $fileInfo) {
    $content = @file_get_contents($fileInfo['full_path']);
    if ($content === false || $content === '') {
        continue;
    }

    $lines = preg_split('/\r\n|\r|\n/', $content);
    $lineCount = count($lines);
    $logs[] = "[*] Crawling {$fileInfo['rel_path']} ({$lineCount} lines)";
    $fileFindingCount = 0;

    foreach ($lines as $idx => $lineText) {
        if ($fileFindingCount >= $maxFindingsPerFile) {
            break;
        }

        $lineNum = $idx + 1;
        $trimmedLine = trim($lineText);
        if (isCommentOnlyLine($trimmedLine) || strlen($trimmedLine) > 1200) {
            continue;
        }

        $startIdx = max(0, $idx - 8);
        $endIdx = min($lineCount - 1, $idx + 5);
        $ctxLines = [];
        for ($c = $startIdx; $c <= $endIdx; $c++) {
            $prefix = ($c === $idx) ? '>> ' : '   ';
            $ctxLines[] = $prefix . ($c + 1) . ': ' . $lines[$c];
        }
        $codeWindow = implode("\n", $ctxLines);

        // Combine previous + current + next non-comment line to catch multi-line OWASP Benchmark statements
        $prevLineTrimmed = isset($lines[$idx - 1]) ? trim((string)$lines[$idx - 1]) : '';
        $nextLineTrimmed = isset($lines[$idx + 1]) ? trim((string)$lines[$idx + 1]) : '';
        $combinedCandidate = $trimmedLine;
        if ($prevLineTrimmed !== '' && !isCommentOnlyLine($prevLineTrimmed) && strlen($prevLineTrimmed) <= 1200) {
            $combinedCandidate = $prevLineTrimmed . ' ' . $combinedCandidate;
        }
        if ($nextLineTrimmed !== '' && !isCommentOnlyLine($nextLineTrimmed) && strlen($nextLineTrimmed) <= 1200) {
            $combinedCandidate .= ' ' . $nextLineTrimmed;
        }

        foreach ($rules as $rule) {
            if (!in_array($rule['module'], $selectedModules, true)) {
                continue;
            }

            if (@preg_match($rule['pattern'], $lineText) || @preg_match($rule['pattern'], $combinedCandidate)) {
                // Group repeated matches of the same rule in the same file into one finding with all lines listed
                $dedupKey = $fileInfo['rel_path'] . '|' . $rule['module'];
                $locLabel = $fileInfo['rel_path'] . ':' . $lineNum;

                if (isset($seenFindings[$dedupKey])) {
                    $existingIdx = $seenFindings[$dedupKey];
                    if (isset($scanResults[$existingIdx]) && !hasSubstr((string)$scanResults[$existingIdx]['url'], $locLabel)) {
                        $scanResults[$existingIdx]['url'] .= ', ' . $locLabel;
                        $scanResults[$existingIdx]['parameter'] .= ', ' . $locLabel;
                    }
                    continue;
                }

                $snippet = substr($trimmedLine, 0, 240);
                $paramLabel = $fileInfo['rel_path'] . ' (Line ' . $lineNum . ')';

                $finding = [
                    'type' => $rule['type'],
                    'severity' => $rule['severity'],
                    'description' => $rule['description'],
                    'parameter' => $paramLabel,
                    'payload' => $snippet,
                    'file' => $fileInfo['rel_path'],
                    'url' => $locLabel,
                    'line' => $lineNum,
                    'code' => $snippet,
                    'request_raw' => $codeWindow,
                    'scan_mode' => 'upload',
                    'ai_analysis' => 'Static source review only (no live probe executed).',
                    'remediation' => defaultRemediationForModule($rule['module'])
                ];

                $logs[] = "[*] Analyzing {$locLabel} ({$rule['type']}) with AI...";
                $seenFindings[$dedupKey] = count($scanResults);
                $scanResults[] = enrichUploadFindingWithAi($finding, $aiScriptPath, $rule['module']);
                $vulnTypeSummary[$rule['type']] = ($vulnTypeSummary[$rule['type']] ?? 0) + 1;
                $fileFindingCount++;
                break;
            }
        }
    }
}

$logs[] = "[+] Upload scan completed with " . count($scanResults) . " finding(s).";

$allNames = array_column($savedFiles, 'rel_path');
$firstRelPath = $allNames[0] ?? '';
$firstSegments = $firstRelPath !== '' ? explode('/', $firstRelPath) : [];
$targetLabel = ($uploadMode === 'folder' && count($firstSegments) > 1)
    ? 'Folder: ' . $firstSegments[0] . ' (' . count($savedFiles) . ' files)'
    : 'File Upload (' . count($savedFiles) . ' ' . (count($savedFiles) === 1 ? 'file' : 'files') . '): ' . (!empty($allNames) ? implode(', ', $allNames) : 'none');

$uploadScanEntry = [
    'scan_id' => $scanId,
    'target' => $targetLabel,
    'url' => $targetLabel,
    'type' => 'Upload Scan',
    'scan_mode' => 'upload',
    'upload_mode' => $uploadMode,
    'status' => 'Completed',
    'file_count' => count($savedFiles),
    'skipped_count' => $skippedCount,
    'modules' => $selectedModules,
    'logs' => $logs,
    'results' => $scanResults,
    'findings' => $scanResults,
    'vuln_types' => $vulnTypeSummary,
    'vuln_count' => count($scanResults),
    'timestamp' => date('Y-m-d H:i:s'),
    'date' => date('Y-m-d H:i:s')
];

if (!isset($_SESSION['scan_history']) || !is_array($_SESSION['scan_history'])) {
    $_SESSION['scan_history'] = [];
}
$_SESSION['scan_history'][] = [
    'scan_id' => $scanId,
    'url' => $targetLabel,
    'type' => 'Upload Scan',
    'status' => 'Completed',
    'vuln_count' => count($scanResults),
    'vuln_types' => $vulnTypeSummary,
    'findings' => $scanResults,
    'date' => date('Y-m-d H:i:s')
];

$_SESSION['upload_scan_mode'] = 'upload';
$_SESSION['upload_scan_results'] = $scanResults;
$_SESSION['upload_target_scanned'] = $targetLabel;
$_SESSION['upload_scan_logs'] = $logs;
$_SESSION['last_upload_scan'] = $uploadScanEntry;

if (!isset($_SESSION['upload_scan_history'])) {
    $_SESSION['upload_scan_history'] = [];
}
array_unshift($_SESSION['upload_scan_history'], $uploadScanEntry);

$_SESSION['scan_kind'] = 'upload';
$_SESSION['scan_mode'] = 'upload';
$_SESSION['scan_results'] = $scanResults;
$_SESSION['target_scanned'] = $targetLabel;
$_SESSION['target_url'] = $targetLabel;
$_SESSION['scan_logs'] = $logs;
$_SESSION['last_scan'] = $uploadScanEntry;

session_write_close();
header('Location: scan-progress.php');
exit;
