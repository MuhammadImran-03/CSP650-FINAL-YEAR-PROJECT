<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$history = is_array($_SESSION['scan_history'] ?? null) ? $_SESSION['scan_history'] : [];
if (!empty($_SESSION['upload_history']) && is_array($_SESSION['upload_history'])) {
    $seenKeys = [];
    foreach ($history as $item) {
        $k = ($item['scan_id'] ?? $item['id'] ?? '') . '|' . ($item['url'] ?? $item['filename'] ?? '') . '|' . ($item['date'] ?? '');
        $seenKeys[$k] = true;
    }
    foreach ($_SESSION['upload_history'] as $up) {
        if (!is_array($up)) {
            continue;
        }
        $k = ($up['scan_id'] ?? $up['id'] ?? '') . '|' . ($up['url'] ?? $up['filename'] ?? '') . '|' . ($up['date'] ?? '');
        if (!isset($seenKeys[$k])) {
            $history[] = $up;
            $seenKeys[$k] = true;
        }
    }
}

$totalScans = count($history);
$totalVulns = 0;
$urlScanCount = 0;
$uploadScanCount = 0;

$vulnCounts = [];

$hasText = function (string $haystack, string $needle): bool {
    return $needle !== '' && stripos($haystack, $needle) !== false;
};

// Normalize vulnerability type names so URL and Upload scan findings group cleanly
$normalizeVulnName = function (string $raw) use ($hasText): string {
    $clean = trim($raw);
    if ($clean === '') {
        return '';
    }
    $lower = strtolower($clean);

    if ($hasText($lower, 'sql') || $lower === 'sqli') {
        return 'SQL Injection';
    }
    if ($hasText($lower, 'xss') || $hasText($lower, 'cross-site scripting')) {
        return 'Cross-Site Scripting (XSS)';
    }
    if ($hasText($lower, 'command') || $hasText($lower, 'rce') || $hasText($lower, 'os command')) {
        return 'Command Injection';
    }
    if ($hasText($lower, 'secret') || $hasText($lower, 'credential') || $hasText($lower, 'api key') || $hasText($lower, 'hardcoded')) {
        return 'Hardcoded Secrets';
    }
    if ($hasText($lower, 'path traversal') || $hasText($lower, 'directory traversal')) {
        return 'Path Traversal';
    }
    if ($hasText($lower, 'deserial')) {
        return 'Insecure Deserialization';
    }
    if ($hasText($lower, 'ssrf') || $hasText($lower, 'server-side request forgery')) {
        return 'SSRF';
    }
    if ($hasText($lower, 'csrf') || $hasText($lower, 'request forgery')) {
        return 'CSRF';
    }

    return $clean;
};

$addVuln = function (string $name, int $count = 1) use (&$vulnCounts, $normalizeVulnName): int {
    if ($count <= 0) {
        return 0;
    }
    $label = $normalizeVulnName($name);
    if ($label === '') {
        return 0;
    }
    $vulnCounts[$label] = ($vulnCounts[$label] ?? 0) + $count;
    return $count;
};

$extractFromStructure = function ($data) use (&$extractFromStructure, $addVuln): int {
    if (!is_array($data)) {
        return 0;
    }

    $added = 0;

    foreach ($data as $key => $val) {
        if (is_string($key) && is_numeric($val)) {
            $kLower = strtolower($key);
            if (!in_array($kLower, ['vuln_count', 'count', 'total', 'id', 'status', 'progress', 'line', 'severity'], true)) {
                $added += $addVuln($key, (int)$val);
            }
            continue;
        }

        if (is_array($val)) {
            $typeCandidate = $val['type'] ?? $val['vuln_type'] ?? $val['vulnerability'] ?? $val['category'] ?? $val['name'] ?? null;
            if (is_string($typeCandidate) && trim($typeCandidate) !== '') {
                $added += $addVuln($typeCandidate, 1);
            } else {
                $added += $extractFromStructure($val);
            }
        }
    }

    return $added;
};

foreach ($history as $scan) {
    if (!is_array($scan)) {
        continue;
    }

    $typeLabel = (string)($scan['type'] ?? $scan['scan_type'] ?? '');
    if ($hasText($typeLabel, 'upload') || $hasText($typeLabel, 'file') || $hasText($typeLabel, 'static') || $hasText($typeLabel, 'sast') || !empty($scan['filename'])) {
        $uploadScanCount++;
    } else {
        $urlScanCount++;
    }

    $extractedCount = 0;
    foreach (['vuln_types', 'findings', 'vulnerabilities', 'results', 'matches'] as $field) {
        if (!empty($scan[$field]) && is_array($scan[$field])) {
            $extractedCount += $extractFromStructure($scan[$field]);
        }
    }

    $explicitCount = isset($scan['vuln_count']) ? (int)$scan['vuln_count'] : 0;
    $count = $explicitCount > 0 ? $explicitCount : $extractedCount;
    $totalVulns += $count;

    if ($extractedCount === 0 && !empty($scan['vuln_type']) && is_string($scan['vuln_type'])) {
        $extractedCount += $addVuln($scan['vuln_type'], max(1, $count));
    }

    $scanId = $scan['scan_id'] ?? $scan['id'] ?? null;
    if ($extractedCount === 0 && $scanId !== null && $scanId !== '') {
        foreach (['scan_results', 'upload_results', 'last_scan_result', 'results_by_id'] as $sessKey) {
            if (!empty($_SESSION[$sessKey]) && is_array($_SESSION[$sessKey])) {
                $target = $_SESSION[$sessKey][$scanId] ?? $_SESSION[$sessKey];
                $extractedCount += $extractFromStructure($target);
                if ($extractedCount > 0) {
                    break;
                }
            }
        }
    }

    if ($extractedCount === 0 && $count > 0) {
        foreach (['result_file', 'report_file', 'json_file'] as $fileKey) {
            if (!empty($scan[$fileKey]) && is_string($scan[$fileKey]) && is_readable($scan[$fileKey])) {
                $decoded = json_decode((string)file_get_contents($scan[$fileKey]), true);
                if (is_array($decoded)) {
                    $extractedCount += $extractFromStructure($decoded);
                    if ($extractedCount > 0) {
                        break;
                    }
                }
            }
        }
    }

    if ($extractedCount === 0 && $count > 0) {
        $vulnCounts['Unlabeled Vulnerability'] = ($vulnCounts['Unlabeled Vulnerability'] ?? 0) + $count;
    } elseif ($extractedCount > 0 && $extractedCount < $count) {
        $vulnCounts['Unlabeled Vulnerability'] = ($vulnCounts['Unlabeled Vulnerability'] ?? 0) + ($count - $extractedCount);
    }
}

arsort($vulnCounts);
$chartLabels = array_keys($vulnCounts);
$chartValues = array_values($vulnCounts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CyberGuard Intelligence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        .vuln-analytics-layout {
            display: grid;
            grid-template-columns: 1.45fr 1fr;
            gap: 20px;
            align-items: stretch;
        }
        .vuln-breakdown-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .vuln-breakdown-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 14px;
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.75);
            border: 1px solid rgba(148, 163, 184, 0.14);
        }
        .vuln-name-text {
            color: #e5e7eb;
            font-size: 13px;
            font-weight: 500;
        }
        .vuln-count-badge {
            font-family: 'Share Tech Mono', monospace;
            font-size: 13px;
            font-weight: bold;
            padding: 3px 10px;
            border-radius: 999px;
            background: rgba(139, 92, 246, 0.2);
            color: #c4b5fd;
        }
        .vuln-note-box {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 8px;
            background: rgba(56, 189, 248, 0.08);
            border: 1px solid rgba(56, 189, 248, 0.22);
            color: #cbd5e1;
            font-size: 12px;
            line-height: 1.5;
        }
        @media (max-width: 980px) {
            .vuln-analytics-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <!-- Collapsible Left Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-logo"><i class="fa-solid fa-shield-halved"></i></div>
            <ul class="sidebar-menu">
                <li><a href="about.php"><i class="fa-solid fa-circle-info"></i> <span>About Platform</span></a></li>
                <li class="active"><a href="dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li><a href="chat/index.php"><i class="fa-solid fa-robot"></i> <span>AI Assistant</span></a></li>
                <li><a href="new-scan.php"><i class="fa-solid fa-magnifying-glass"></i> <span>New Scan</span></a></li>
                <li><a href="upload-scan.php"><i class="fa-solid fa-folder-open"></i> <span>Upload Scan</span></a></li>
                <li><a href="reports.php"><i class="fa-solid fa-file-lines"></i> <span>Reports</span></a></li>
                <li><a href="pentest/pentestSQLI-tools.php"><i class="fa-solid fa-terminal"></i> <span>Pentest Tools</span></a></li>
            </ul>
            <div class="sidebar-logout">
                <a href="index.php"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
            </div>
        </aside>

        <!-- Main Workspace Content -->
        <main class="main-content">
            <header class="top-navbar">
                <div class="navbar-title" style="display: flex; align-items: center; gap: 12px;">
                    <button type="button" id="sidebarToggle" class="menu-icon" title="Toggle Sidebar"
                        onclick="
                            const sb = document.querySelector('.sidebar');
                            if (sb) {
                                sb.classList.toggle('collapsed');
                                const nowCollapsed = sb.classList.contains('collapsed');
                                sb.style.display = nowCollapsed ? 'none' : 'flex';
                                localStorage.setItem('fyp_sidebar_collapsed', nowCollapsed ? 'true' : 'false');
                            }
                        "
                        style="position: relative; z-index: 50; background: rgba(124,58,237,0.18); border: 1px solid #4c1d95; color: #e5e7eb; padding: 8px 11px; border-radius: 6px; cursor: pointer; font-size: 15px;">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h2>Dashboard</h2>
                </div>
                <div class="user-profile">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100" alt="Avatar">
                    <span>User</span>
                </div>
            </header>

            <div class="content-body">
                <!-- Summary Stats Grid -->
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
                    <div class="table-card" style="padding: 20px; display: flex; align-items: center; gap: 15px;">
                        <div style="background: rgba(124,58,237,0.15); color: #8b5cf6; padding: 15px; border-radius: 10px; font-size: 20px;"><i class="fa-solid fa-shield"></i></div>
                        <div>
                            <div style="font-size: 12px; color: #9ca3af; text-transform: uppercase;">Total Scans</div>
                            <div style="font-size: 22px; font-weight: bold; color: #fff; font-family: 'Share Tech Mono', monospace;"><?php echo $totalScans; ?></div>
                        </div>
                    </div>
                    <div class="table-card" style="padding: 20px; display: flex; align-items: center; gap: 15px;">
                        <div style="background: rgba(234,179,8,0.15); color: #eab308; padding: 15px; border-radius: 10px; font-size: 20px;"><i class="fa-solid fa-triangle-exclamation"></i></div>
                        <div>
                            <div style="font-size: 12px; color: #9ca3af; text-transform: uppercase;">Vulnerabilities Found</div>
                            <div style="font-size: 22px; font-weight: bold; color: #fff; font-family: 'Share Tech Mono', monospace;"><?php echo $totalVulns; ?></div>
                        </div>
                    </div>
                    <div class="table-card" style="padding: 20px; display: flex; align-items: center; gap: 15px;">
                        <div style="background: rgba(239,68,68,0.15); color: #ef4444; padding: 15px; border-radius: 10px; font-size: 20px;"><i class="fa-solid fa-bug"></i></div>
                        <div>
                            <div style="font-size: 12px; color: #9ca3af; text-transform: uppercase;">Total Threats</div>
                            <div style="font-size: 22px; font-weight: bold; color: #fff; font-family: 'Share Tech Mono', monospace;"><?php echo $totalVulns; ?></div>
                        </div>
                    </div>
                    <div class="table-card" style="padding: 20px; display: flex; align-items: center; gap: 15px;">
                        <div style="background: rgba(34,197,94,0.15); color: #22c55e; padding: 15px; border-radius: 10px; font-size: 20px;"><i class="fa-solid fa-file-lines"></i></div>
                        <div>
                            <div style="font-size: 12px; color: #9ca3af; text-transform: uppercase;">Reports Generated</div>
                            <div style="font-size: 22px; font-weight: bold; color: #fff; font-family: 'Share Tech Mono', monospace;"><?php echo $totalScans; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Vulnerability Breakdown Chart + Readable Summary -->
                <div class="table-card" style="padding: 22px; margin-bottom: 30px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <h3 style="color: #fff; margin: 0; font-size: 16px;">Vulnerabilities Found by Name (URL &amp; Upload Scans)</h3>
                            <div style="font-size: 12px; color: #9ca3af; margin-top: 4px;">
                                Live / URL Scans: <strong style="color: #60a5fa;"><?php echo $urlScanCount; ?></strong> &nbsp;|&nbsp;
                                Upload / Static Scans: <strong style="color: #c084fc;"><?php echo $uploadScanCount; ?></strong>
                            </div>
                        </div>
                        <span style="font-size: 12px; color: #a78bfa; font-family: 'Share Tech Mono', monospace;">Total Findings: <?php echo $totalVulns; ?></span>
                    </div>

                    <div class="vuln-analytics-layout">
                        <div style="position: relative; height: 260px; width: 100%;">
                            <canvas id="vulnNameChart"></canvas>
                        </div>

                        <div>
                            <div style="font-size: 12px; color: #9ca3af; text-transform: uppercase; margin-bottom: 10px; letter-spacing: 0.04em;">
                                Finding Breakdown
                            </div>
                            <div class="vuln-breakdown-list">
                                <?php if (empty($vulnCounts)): ?>
                                    <div class="vuln-breakdown-row">
                                        <span class="vuln-name-text" style="color: #9ca3af;">No vulnerability findings recorded yet</span>
                                        <span class="vuln-count-badge">0</span>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($vulnCounts as $vName => $vCount): ?>
                                        <div class="vuln-breakdown-row">
                                            <span class="vuln-name-text"><?php echo htmlspecialchars($vName); ?></span>
                                            <span class="vuln-count-badge"><?php echo (int)$vCount; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <?php if (isset($vulnCounts['Unlabeled Vulnerability'])): ?>
                                <div class="vuln-note-box">
                                    <strong>Why "Unlabeled Vulnerability" appears:</strong> A scan recorded <code>vuln_count</code> without attaching finding type labels (such as <code>SQL Injection</code> or <code>Cross-Site Scripting (XSS)</code>) to <code>$_SESSION['scan_history']</code> or a saved scan result.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Scans Table -->
                <div class="table-card">
                    <div class="table-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="color: #fff; margin: 0; font-size: 16px;">Recent Scans</h3>
                        <a href="new-scan.php" class="btn-new-scan" style="text-decoration: none; padding: 8px 16px; font-size: 12px;"><i class="fa-solid fa-plus"></i> New Scan</a>
                    </div>

                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="border-bottom: 1px solid #1f2937; text-align: left; color: #9ca3af;">
                                <th style="padding: 12px;">URL / Target</th>
                                <th style="padding: 12px;">Scan Type</th>
                                <th style="padding: 12px;">Status</th>
                                <th style="padding: 12px;">Vulnerabilities</th>
                                <th style="padding: 12px;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 30px; color: #9ca3af;">No recent scans found. Start a new scan above!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($history as $scan): ?>
                                <?php $targetDisp = (string)($scan['url'] ?? $scan['filename'] ?? ''); ?>
                                <tr style="border-bottom: 1px solid #111827;">
                                    <td style="padding: 12px; color: #60a5fa; font-family: 'Share Tech Mono', monospace; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo htmlspecialchars($targetDisp); ?></td>
                                    <td style="padding: 12px; color: #d1d5db;"><?php echo htmlspecialchars((string)($scan['type'] ?? $scan['scan_type'] ?? 'Scan')); ?></td>
                                    <td style="padding: 12px;">
                                        <span style="background: rgba(34,197,94,0.15); color: #22c55e; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;"><?php echo htmlspecialchars((string)($scan['status'] ?? 'Completed')); ?></span>
                                    </td>
                                    <td style="padding: 12px; color: <?php echo ((int)($scan['vuln_count'] ?? 0)) > 0 ? '#f87171' : '#22c55e'; ?>; font-weight: bold; font-family: 'Share Tech Mono', monospace;"><?php echo (int)($scan['vuln_count'] ?? 0); ?></td>
                                    <td style="padding: 12px; color: #9ca3af; font-family: 'Share Tech Mono', monospace; font-size: 12px;"><?php echo htmlspecialchars((string)($scan['date'] ?? '')); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script src="script.js"></script>
    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const sidebar = document.querySelector(".sidebar");
        if (sidebar) {
            const savedCollapsed = localStorage.getItem("fyp_sidebar_collapsed") === "true";
            sidebar.classList.toggle("collapsed", savedCollapsed);
            sidebar.style.display = savedCollapsed ? "none" : "flex";
        }

        const labels = <?php echo json_encode($chartLabels); ?>;
        const values = <?php echo json_encode($chartValues); ?>;
        const ctx = document.getElementById("vulnNameChart");

        if (ctx && typeof Chart !== "undefined") {
            if (window.fypVulnNameChart instanceof Chart) {
                window.fypVulnNameChart.destroy();
            }

            const hasData = labels.length > 0;
            const palette = [
                "rgba(168, 85, 247, 0.8)",
                "rgba(239, 68, 68, 0.8)",
                "rgba(56, 189, 248, 0.8)",
                "rgba(234, 179, 8, 0.8)",
                "rgba(34, 197, 94, 0.8)",
                "rgba(244, 114, 182, 0.8)"
            ];

            window.fypVulnNameChart = new Chart(ctx, {
                type: "bar",
                data: {
                    labels: hasData ? labels : ["No Findings Yet"],
                    datasets: [{
                        label: "Findings",
                        data: hasData ? values : [0],
                        backgroundColor: (hasData ? labels : ["No Findings Yet"]).map((_, i) => palette[i % palette.length]),
                        borderColor: "#c4b5fd",
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: {
                            ticks: { color: "#e5e7eb", font: { size: 12 } },
                            grid: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: "#9ca3af", precision: 0 },
                            grid: { color: "rgba(255,255,255,0.06)" }
                        }
                    }
                }
            });
        }
    });
    </script>
</body>
</html>
