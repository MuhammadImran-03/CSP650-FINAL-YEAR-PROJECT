<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$activeScanMode = $_SESSION['scan_mode'] ?? 'url';
if ($activeScanMode === 'upload' && isset($_SESSION['upload_scan_results'])) {
    $vulns = $_SESSION['upload_scan_results'] ?? [];
    $target = $_SESSION['upload_target_scanned'] ?? ($_SESSION['target_scanned'] ?? ($_SESSION['target_url'] ?? 'File Upload'));
} else {
    $vulns = $_SESSION['scan_results'] ?? [];
    $target = $_SESSION['target_scanned'] ?? ($_SESSION['target_url'] ?? 'https://example.com');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vulnerability Results - CyberGuard Intelligence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .vuln-tabs {
            display: flex;
            gap: 25px;
            border-bottom: 1px solid #1f2937;
            margin-bottom: 25px;
        }
        .vuln-tab {
            background: none;
            border: none;
            color: #9ca3af;
            font-size: 14px;
            font-weight: 600;
            padding-bottom: 12px;
            cursor: pointer;
            position: relative;
        }
        .vuln-tab.active { color: #a78bfa; }
        .vuln-tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 2px;
            background: #7c3aed;
        }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-logo"><i class="fa-solid fa-shield-halved"></i></div>
            <ul class="sidebar-menu">
                <li><a href="about.php"><i class="fa-solid fa-circle-info"></i> <span>About Platform</span></a></li>
                <li><a href="dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li><a href="chat/index.php"><i class="fa-solid fa-robot"></i> <span>AI Assistant</span></a></li>
                <li><a href="new-scan.php"><i class="fa-solid fa-magnifying-glass"></i> <span>New Scan</span></a></li>
                <li><a href="upload-scan.php"><i class="fa-solid fa-folder-open"></i> <span>Upload Scan</span></a></li>
                <li><a href="reports.php"><i class="fa-solid fa-file-lines"></i> <span>Reports</span></a></li>
                <li class="active"><a href="scan-result.php"><i class="fa-solid fa-bug"></i> <span>Vulnerabilities</span></a></li>
                <li><a href="pentest/pentestSQLI-tools.php"><i class="fa-solid fa-terminal"></i> <span>Pentest Tools</span></a></li>
            </ul>
            <div class="sidebar-logout">
                <a href="index.php"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
            </div>
        </aside>

        <!-- Main Content -->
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
                    <h2>Vulnerability Scan Results</h2>
                </div>
                <div class="user-profile">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100" alt="Avatar">
                    <span>User</span>
                </div>
            </header>

            <div class="content-body">
                <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                    <a href="scan-progress.php" style="color: #a78bfa; text-decoration: none; font-size: 13px;"><i class="fa-solid fa-arrow-left"></i> Back to Progress</a>
                    <span style="font-family: 'Share Tech Mono', monospace; font-size: 13px; color: #22c55e;">Target: <?php echo htmlspecialchars($target); ?></span>
                </div>

                <?php if (empty($vulns)): ?>
                    <div class="table-card" style="text-align: center; padding: 50px;">
                        <i class="fa-solid fa-shield-check" style="font-size: 48px; color: #22c55e; margin-bottom: 15px;"></i>
                        <h3 style="color: #fff; margin-bottom: 10px;">No Vulnerabilities Detected</h3>
                        <p style="color: #9ca3af; font-size: 13px; margin-bottom: 20px;">The selected scan modules found no vulnerabilities on target: <strong><?php echo htmlspecialchars($target); ?></strong></p>
                        <div style="display: flex; gap: 12px; justify-content: center;">
                            <a href="new-scan.php" class="btn-new-scan" style="display: inline-flex; text-decoration: none; justify-content: center;">Run New Scan</a>
                            <a href="upload-scan.php" class="btn-new-scan" style="display: inline-flex; text-decoration: none; justify-content: center;">Upload File / Folder</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($vulns as $index => $v):
                        $vulnType = $v['type'] ?? 'Security Finding';
                        $typeLower = strtolower((string)$vulnType);

                        if (str_contains($typeLower, 'command')) {
                            $defaultRef = 'OWASP Command Injection';
                            $defaultCwe = 'CWE-78';
                            $defaultCvss = '9.8 (Critical)';
                            $defaultSeverity = 'Critical Severity';
                            $severityColor = '#ef4444';
                            $iconClass = 'fa-terminal';
                        } elseif (str_contains($typeLower, 'path') || str_contains($typeLower, 'traversal')) {
                            $defaultRef = 'OWASP Path Traversal';
                            $defaultCwe = 'CWE-22';
                            $defaultCvss = '7.5 (High)';
                            $defaultSeverity = 'High Severity';
                            $severityColor = '#ef4444';
                            $iconClass = 'fa-folder-open';
                        } elseif (str_contains($typeLower, 'xss') || str_contains($typeLower, 'cross-site')) {
                            $defaultRef = 'OWASP Cross-Site Scripting (XSS)';
                            $defaultCwe = 'CWE-79';
                            $defaultCvss = '6.1 (Medium)';
                            $defaultSeverity = 'Medium Severity';
                            $severityColor = '#eab308';
                            $iconClass = 'fa-code';
                        } elseif (str_contains($typeLower, 'deserial')) {
                            $defaultRef = 'OWASP Deserialization';
                            $defaultCwe = 'CWE-502';
                            $defaultCvss = '8.1 (High)';
                            $defaultSeverity = 'High Severity';
                            $severityColor = '#ef4444';
                            $iconClass = 'fa-box-open';
                        } elseif (str_contains($typeLower, 'secret')) {
                            $defaultRef = 'OWASP Sensitive Data Exposure';
                            $defaultCwe = 'CWE-798';
                            $defaultCvss = '6.5 (Medium)';
                            $defaultSeverity = 'Medium Severity';
                            $severityColor = '#eab308';
                            $iconClass = 'fa-key';
                        } else {
                            $defaultRef = 'OWASP SQL Injection';
                            $defaultCwe = 'CWE-89';
                            $defaultCvss = '8.8 (High)';
                            $defaultSeverity = 'High Severity';
                            $severityColor = '#ef4444';
                            $iconClass = 'fa-triangle-exclamation';
                        }

                        $severityLabel = $v['severity_label'] ?? $defaultSeverity;
                        $cvssScore = $v['cvss'] ?? $defaultCvss;
                        $owaspRef = $v['owasp_ref'] ?? $defaultRef;
                        $cweRef = $v['cwe'] ?? $defaultCwe;
                        $locationText = $v['url'] ?? ($v['file'] ?? $target);
                    ?>
                    <div class="table-card" style="margin-bottom: 30px; padding: 30px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #1f2937; padding-bottom: 15px; margin-bottom: 20px;">
                            <h2 style="color: #fff; margin: 0; font-size: 20px;">
                                <i class="fa-solid <?php echo htmlspecialchars($iconClass); ?>" style="color: <?php echo $severityColor; ?>; margin-right: 8px;"></i>
                                <?php echo htmlspecialchars($vulnType); ?>
                            </h2>
                            <div>
                                <span style="background: rgba(239,68,68,0.15); color: <?php echo $severityColor; ?>; border: 1px solid <?php echo $severityColor; ?>; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; margin-right: 8px;">
                                    <?php echo htmlspecialchars($severityLabel); ?>
                                </span>
                                <span style="background: rgba(34,197,94,0.15); color: #22c55e; border: 1px solid #22c55e; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                                    <i class="fa-solid fa-check"></i> Confirmed
                                </span>
                            </div>
                        </div>

                        <!-- Navigation Tabs -->
                        <div class="vuln-tabs">
                            <button class="vuln-tab active" onclick="switchTab(event, 'overview-<?php echo $index; ?>')">Overview</button>
                            <button class="vuln-tab" onclick="switchTab(event, 'req-<?php echo $index; ?>')">Request / Response</button>
                            <button class="vuln-tab" onclick="switchTab(event, 'ai-<?php echo $index; ?>')">AI Analysis</button>
                            <button class="vuln-tab" onclick="switchTab(event, 'remed-<?php echo $index; ?>')">Remediation</button>
                        </div>

                        <!-- TAB 1: OVERVIEW -->
                        <div id="overview-<?php echo $index; ?>" class="tab-content active">
                            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px;">
                                <div>
                                    <div style="margin-bottom: 15px;">
                                        <label style="font-size: 11px; color: #9ca3af; text-transform: uppercase; display: block; margin-bottom: 4px;">Description</label>
                                        <p style="font-size: 14px; color: #d1d5db; margin: 0; line-height: 1.5;">
                                            <?php echo htmlspecialchars($v['description'] ?? 'Vulnerability detected by scanning engine.'); ?>
                                        </p>
                                    </div>

                                    <div style="margin-bottom: 15px;">
                                        <label style="font-size: 11px; color: #9ca3af; text-transform: uppercase; display: block; margin-bottom: 4px;">Affected Parameter / Code Line &amp; Payload</label>
                                        <div style="font-family: 'Share Tech Mono', monospace; font-size: 13px; color: #a78bfa; background: #0b0f19; padding: 12px; border-radius: 6px; border: 1px solid #374151;">
                                            Parameter / File: <strong><?php echo htmlspecialchars($v['parameter'] ?? 'unknown'); ?></strong><br>
                                            Payload / Snippet: <span style="color: #f87171;"><?php echo htmlspecialchars($v['payload'] ?? 'N/A'); ?></span>
                                        </div>
                                    </div>

                                    <div style="margin-bottom: 10px;">
                                        <label style="font-size: 11px; color: #9ca3af; text-transform: uppercase; display: block; margin-bottom: 4px;">Vulnerable Endpoint URL / File Path</label>
                                        <div style="font-family: 'Share Tech Mono', monospace; font-size: 12px; color: #60a5fa; word-break: break-all;">
                                            <?php echo htmlspecialchars($locationText); ?>
                                        </div>
                                    </div>
                                </div>

                                <div style="background: #0b0f19; padding: 20px; border-radius: 8px; border: 1px solid #374151; height: fit-content;">
                                    <label style="font-size: 11px; color: #9ca3af; text-transform: uppercase; display: block; margin-bottom: 4px;">CVSS Score</label>
                                    <div style="font-size: 22px; font-weight: bold; color: <?php echo $severityColor; ?>; font-family: 'Share Tech Mono', monospace; margin-bottom: 15px;">
                                        <?php echo htmlspecialchars($cvssScore); ?>
                                    </div>
                                    <label style="font-size: 11px; color: #9ca3af; text-transform: uppercase; display: block; margin-bottom: 4px;">References</label>
                                    <ul style="margin: 0 0 15px 0; padding-left: 15px; font-size: 12px; color: #a78bfa;">
                                        <li><?php echo htmlspecialchars($owaspRef); ?></li>
                                        <li><?php echo htmlspecialchars($cweRef); ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: REQUEST / RESPONSE -->
                        <div id="req-<?php echo $index; ?>" class="tab-content">
                            <h4 style="color: #fff; margin-top: 0; font-size: 14px;">HTTP Test Request / Source Context</h4>
                            <pre style="background: #0b0f19; padding: 15px; border-radius: 6px; border: 1px solid #374151; color: #22c55e; font-family: 'Share Tech Mono', monospace; font-size: 12px; overflow-x: auto;"><?php echo htmlspecialchars($v['request_raw'] ?? "GET " . $locationText . " HTTP/1.1\nHost: target"); ?></pre>
                        </div>

                        <!-- TAB 3: AI ANALYSIS -->
                        <div id="ai-<?php echo $index; ?>" class="tab-content">
                            <div style="background: #0b0f19; padding: 20px; border-radius: 8px; border: 1px solid #7c3aed;">
                                <h4 style="color: #a78bfa; margin-top: 0; font-size: 15px;"><i class="fa-solid fa-robot"></i> AI Explanation (LLaMA Security Engine)</h4>
                                <div style="font-size: 13px; color: #d1d5db; line-height: 1.6; white-space: pre-line;">
                                    <?php echo htmlspecialchars($v['ai_analysis'] ?? 'No AI analysis generated for this finding.'); ?>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 4: REMEDIATION -->
                        <div id="remed-<?php echo $index; ?>" class="tab-content">
                            <h4 style="color: #fff; margin-top: 0; font-size: 15px;">Step-by-Step Remediation Guide</h4>
                            <div style="font-size: 13px; color: #d1d5db; line-height: 1.6; white-space: pre-line;">
                                <?php echo htmlspecialchars($v['remediation'] ?? 'No remediation steps provided.'); ?>
                            </div>
                        </div>

                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="script.js"></script>
    <script>
        function switchTab(evt, tabId) {
            const card = evt.currentTarget.closest('.table-card');
            card.querySelectorAll('.vuln-tab').forEach(t => t.classList.remove('active'));
            card.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));

            evt.currentTarget.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }
    </script>
</body>
</html>
