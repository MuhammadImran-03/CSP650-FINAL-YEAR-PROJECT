<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

// If scan_kind was explicitly set to 'url', force scan_mode to 'url' and drop stale upload logs
if (($_SESSION['scan_kind'] ?? '') === 'url') {
    $_SESSION['scan_mode'] = 'url';
    unset($_SESSION['upload_scan_logs']);
}

$scanMode = $_SESSION['scan_mode'] ?? 'url';
$target = ($scanMode === 'upload')
    ? ($_SESSION['upload_target_scanned'] ?? ($_SESSION['target_scanned'] ?? ($_SESSION['target_url'] ?? 'File Upload')))
    : ($_SESSION['target_url'] ?? 'https://example.com');
$scanSessionCookie = $_SESSION['scan_session_cookie'] ?? '';
$uploadLogs = ($scanMode === 'upload') ? ($_SESSION['upload_scan_logs'] ?? []) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Progress - CyberGuard Intelligence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .progress-circle {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: conic-gradient(#7c3aed 0deg, #1f2937 0deg);
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            margin: 0 auto 20px auto;
            transition: background 0.3s ease;
        }
        .progress-circle::before {
            content: "";
            position: absolute;
            width: 112px;
            height: 112px;
            background: #111827;
            border-radius: 50%;
        }
        .progress-value {
            position: relative;
            font-size: 24px;
            font-weight: 700;
            color: #fff;
            font-family: 'Share Tech Mono', monospace;
        }
        .terminal-logs {
            background: #090d16;
            border: 1px solid #7c3aed;
            border-radius: 8px;
            padding: 15px;
            font-family: 'Share Tech Mono', monospace;
            font-size: 12px;
            color: #22c55e;
            height: 180px;
            overflow-y: auto;
        }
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
                <li class="active"><a href="scan-progress.php"><i class="fa-solid fa-microchip"></i> <span>Process</span></a></li>
                <li><a href="reports.php"><i class="fa-solid fa-file-lines"></i> <span>Reports</span></a></li>
                <li><a href="scan-result.php"><i class="fa-solid fa-bug"></i> <span>Vulnerabilities</span></a></li>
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
                    <h2>Scan Progress</h2>
                </div>
                <div class="user-profile">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100" alt="Avatar">
                    <span>User</span>
                </div>
            </header>

            <div class="content-body">
                <p style="color: #9ca3af; font-size: 13px; margin-bottom: 20px;">Scanning target: <?php echo htmlspecialchars($target); ?></p>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                    <!-- Circular Progress Card -->
                    <div class="table-card" style="text-align: center; padding: 30px;">
                        <div class="progress-circle" id="progressCircle">
                            <span class="progress-value" id="progressText">15%</span>
                        </div>
                        <h3 style="color: #fff; font-size: 16px; margin-bottom: 5px;" id="statusText">Crawling &amp; Probing...</h3>
                        <p style="color: #a78bfa; font-size: 13px; font-family: 'Share Tech Mono', monospace;" id="actionText">
                            <?php echo $scanMode === 'upload' ? 'Analyzing uploaded files/folder...' : 'Executing python security modules...'; ?>
                        </p>
                    </div>

                    <!-- Scan Info Card -->
                    <div class="table-card" style="padding: 25px; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <h3 style="color: #fff; font-size: 16px; margin-bottom: 15px;">Scan Information</h3>
                            <div style="display: flex; justify-content: space-between; font-size: 13px; color: #9ca3af; margin-bottom: 10px;">
                                <span>Target</span>
                                <span style="color: #fff; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo htmlspecialchars($target); ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 13px; color: #9ca3af; margin-bottom: 10px;">
                                <span>Status</span>
                                <span id="statusBadge" style="color: #eab308; font-weight: 600;">In Progress</span>
                            </div>
                        </div>
                        <a href="scan-result.php" id="viewResultsBtn" class="btn-new-scan" style="text-align: center; justify-content: center; text-decoration: none; margin-top: 15px; opacity: 0.5; pointer-events: none;">
                            <i class="fa-solid fa-arrow-right"></i> View Vulnerability Results
                        </a>
                    </div>
                </div>

                <!-- Terminal Logs -->
                <div class="table-card" style="padding: 20px;">
                    <h3 style="color: #fff; font-size: 15px; margin-bottom: 15px;"><i class="fa-solid fa-terminal"></i> Live Execution Logs</h3>
                    <div class="terminal-logs" id="terminalLogs">
                        <div>[+] Connecting to backend runner...</div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="script.js"></script>
    <script>
        const SCAN_MODE = <?php echo json_encode($scanMode); ?>;
        const SCAN_SESSION_COOKIE = <?php echo json_encode($scanSessionCookie); ?>;
        const UPLOAD_LOGS = <?php echo json_encode($uploadLogs); ?>;

        const logsContainer = document.getElementById('terminalLogs');
        const progressText = document.getElementById('progressText');
        const progressCircle = document.getElementById('progressCircle');
        const statusText = document.getElementById('statusText');
        const actionText = document.getElementById('actionText');
        const statusBadge = document.getElementById('statusBadge');
        const viewResultsBtn = document.getElementById('viewResultsBtn');

        let currentPct = 15;

        function appendLog(message, color = '') {
            const line = document.createElement('div');
            if (color) {
                line.style.color = color;
            }
            line.textContent = message;
            logsContainer.appendChild(line);
            logsContainer.scrollTop = logsContainer.scrollHeight;
        }

        function updateProgress(pct, message) {
            currentPct = pct;
            progressText.innerText = pct + '%';
            progressCircle.style.background = `conic-gradient(#7c3aed ${pct * 3.6}deg, #1f2937 0deg)`;
            actionText.innerText = message;
        }

        function finishScanUI(logs) {
            (logs || []).forEach(log => appendLog(String(log)));

            updateProgress(100, "Scan finalized successfully.");
            statusText.innerText = "Scan Completed";
            statusBadge.innerText = "Completed";
            statusBadge.style.color = "#22c55e";

            viewResultsBtn.style.opacity = "1";
            viewResultsBtn.style.pointerEvents = "auto";

            setTimeout(() => {
                window.location.href = 'scan-result.php';
            }, 1500);
        }

        let crawlInterval = setInterval(() => {
            if (currentPct < 70) {
                currentPct += 5;
                updateProgress(currentPct, SCAN_MODE === 'upload'
                    ? "Scanning uploaded source files for OWASP patterns..."
                    : "Fuzzing parameters and analyzing responses...");
            } else if (currentPct < 92) {
                currentPct += 2;
                updateProgress(currentPct, "Running AI explanation engine (loading analysis)...");
                statusText.innerText = "Generating AI Explanations...";
            }
        }, 350);

        if (SCAN_MODE === 'upload') {
            appendLog("[+] Running static OWASP scan on uploaded files/folder...");

            setTimeout(() => {
                clearInterval(crawlInterval);
                finishScanUI(UPLOAD_LOGS);
            }, 900);
        } else {
            appendLog("[+] Initiating live network request to Python scan engines...");
            appendLog("[*] AI analysis will enrich findings once scan probes finish...");

            const fetchOptions = SCAN_SESSION_COOKIE
                ? {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'session_cookie=' + encodeURIComponent(SCAN_SESSION_COOKIE)
                }
                : {};

            fetch('scanners/run-backend-scan.php', fetchOptions)
                .then(response => response.json())
                .then(data => {
                    clearInterval(crawlInterval);

                    if (data.status === 'completed') {
                        finishScanUI(data.logs);
                    } else {
                        appendLog(`[-] Error: ${data.message || 'Scan failed'}`, "#ef4444");
                        statusText.innerText = "Scan Failed";
                        statusBadge.innerText = "Failed";
                        statusBadge.style.color = "#ef4444";
                    }
                })
                .catch(error => {
                    clearInterval(crawlInterval);
                    appendLog("[-] Network or server execution error.", "#ef4444");
                    statusText.innerText = "Scan Failed";
                    statusBadge.innerText = "Failed";
                    statusBadge.style.color = "#ef4444";
                    console.error('Error:', error);
                });
        }
    </script>
</body>
</html>
