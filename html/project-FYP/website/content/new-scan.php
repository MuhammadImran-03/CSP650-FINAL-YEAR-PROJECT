<?php
// new-scan.php - Configure and launch a target URL vulnerability scan
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Scan - CyberGuard Intelligence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .scan-workspace {
            width: 100%;
            max-width: 100%;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .scan-hero-card {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.16), rgba(17, 24, 39, 0.95));
            border: 1px solid rgba(124, 58, 237, 0.35);
            border-radius: 12px;
            padding: 22px 26px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .scan-hero-title {
            margin: 0 0 6px 0;
            color: #ffffff;
            font-size: 20px;
            font-weight: 700;
        }
        .scan-hero-sub {
            margin: 0;
            color: #9ca3af;
            font-size: 13.5px;
            line-height: 1.5;
        }
        .scan-pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .scan-pill {
            background: rgba(17, 24, 39, 0.85);
            border: 1px solid #374151;
            color: #d8b4fe;
            font-size: 12px;
            padding: 6px 11px;
            border-radius: 999px;
            font-family: 'Share Tech Mono', monospace;
        }
        .scan-main-card {
            width: 100%;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 26px !important;
            border-radius: 12px;
        }
        .scan-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }
        .scan-panel {
            background: #111827;
            border: 1px solid #2d3748;
            border-radius: 10px;
            padding: 18px;
        }
        .scan-panel-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #f3f4f6;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        .scan-url-input {
            width: 100%;
            padding: 12px 14px;
            background: #0b1120;
            color: #ffffff;
            border: 1px solid #374151;
            border-radius: 8px;
            font-size: 13.5px;
            font-family: 'Share Tech Mono', monospace;
            box-sizing: border-box;
        }
        .scan-url-input:focus {
            outline: none;
            border-color: #7c3aed;
            box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.2);
        }
        .scan-cookie-drawer {
            margin-top: 14px;
            background: #0b1120;
            border: 1px solid #283244;
            border-radius: 8px;
            padding: 10px 12px;
        }
        .scan-cookie-drawer summary {
            cursor: pointer;
            color: #d8b4fe;
            font-size: 12.5px;
            font-weight: 600;
            user-select: none;
        }
        .scan-type-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-top: 8px;
        }
        .scan-type-tile {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 12px;
            background: #0b1120;
            border: 1px solid #283244;
            border-radius: 8px;
            cursor: pointer;
            transition: border-color 0.18s ease, background 0.18s ease;
        }
        .scan-type-tile:hover {
            border-color: #7c3aed;
            background: rgba(124, 58, 237, 0.08);
        }
        .scan-type-tile.active-type {
            border-color: #8b5cf6;
            background: rgba(124, 58, 237, 0.16);
        }
        .scan-type-head {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
        }
        .scan-type-desc {
            color: #9ca3af;
            font-size: 11.5px;
            line-height: 1.35;
            padding-left: 20px;
        }
        .scan-type-tile input[type="radio"] {
            accent-color: #7c3aed;
            cursor: pointer;
            margin: 0;
        }
        .modules-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .module-tile {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 11px 12px;
            background: #0b1120;
            border: 1px solid #283244;
            border-radius: 8px;
            color: #e5e7eb;
            font-size: 13px;
            cursor: pointer;
            transition: border-color 0.18s ease, background 0.18s ease;
        }
        .module-tile:hover {
            border-color: #7c3aed;
            background: rgba(124, 58, 237, 0.1);
        }
        .module-tile input[type="checkbox"] {
            accent-color: #7c3aed;
            width: 15px;
            height: 15px;
            cursor: pointer;
        }
        .module-actions {
            display: flex;
            gap: 8px;
        }
        .module-mini-btn {
            background: #1f2937;
            border: 1px solid #374151;
            color: #d1d5db;
            font-size: 11.5px;
            padding: 4px 9px;
            border-radius: 6px;
            cursor: pointer;
        }
        .module-mini-btn:hover {
            border-color: #7c3aed;
            color: #ffffff;
        }
        .scan-footer-bar {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid #242d3d;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .scan-hint-note {
            color: #9ca3af;
            font-size: 12.5px;
        }
        .scan-submit-btn {
            padding: 11px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        @media (max-width: 1024px) {
            .scan-grid {
                grid-template-columns: 1fr;
            }
            .scan-type-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 640px) {
            .modules-grid {
                grid-template-columns: 1fr;
            }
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
                <li class="active"><a href="new-scan.php"><i class="fa-solid fa-magnifying-glass"></i> <span>New Scan</span></a></li>
                <li><a href="upload-scan.php"><i class="fa-solid fa-folder-open"></i> <span>Upload Scan</span></a></li>
                <li><a href="reports.php"><i class="fa-solid fa-file-lines"></i> <span>Reports</span></a></li>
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
                    <h2>New Scan</h2>
                </div>
                <div class="user-profile">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100" alt="Avatar">
                    <span>User</span>
                </div>
            </header>

            <div class="content-body">
                <div class="scan-workspace">
                    <!-- Top Hero Banner -->
                    <div class="scan-hero-card">
                        <div>
                            <h3 class="scan-hero-title">Target Web Application Scanner</h3>
                            <p class="scan-hero-sub">
                                Enter a target URL, choose your scan profile, and select active vulnerability modules to launch a URL scan.
                            </p>
                        </div>
                        <div class="scan-pill-row">
                            <span class="scan-pill"><i class="fa-solid fa-globe"></i> Live Target Probe</span>
                            <span class="scan-pill"><i class="fa-solid fa-robot"></i> AI Risk Analysis</span>
                        </div>
                    </div>

                    <!-- Main Configuration Card -->
                    <div class="table-card scan-main-card">
                        <form action="process-scan.php" method="POST">
                            <div class="scan-grid">
                                <!-- Left Column: Target URL & Scan Type -->
                                <div class="scan-panel">
                                    <div class="scan-panel-label">
                                        <span><i class="fa-solid fa-crosshairs"></i> Target &amp; Scan Profile</span>
                                    </div>

                                    <label for="target_url" style="display: block; color: #9ca3af; font-size: 12.5px; margin-bottom: 6px;">
                                        Target URL
                                    </label>
                                    <input
                                        type="text"
                                        id="target_url"
                                        name="target_url"
                                        class="scan-url-input"
                                        placeholder="https://example.com"
                                        required
                                    >

                                    <details class="scan-cookie-drawer">
                                        <summary>Optional: Session Cookie / JSESSIONID (for WebGoat)</summary>
                                        <div style="margin-top: 10px;">
                                            <label for="scan_session_cookie" style="display: block; color: #9ca3af; font-size: 12px; margin-bottom: 6px;">
                                                Session Cookie (leave empty if not needed)
                                            </label>
                                            <input
                                                type="text"
                                                id="scan_session_cookie"
                                                name="session_cookie"
                                                class="scan-url-input"
                                                style="padding: 9px 12px; font-size: 12px;"
                                                placeholder="JSESSIONID=..."
                                            >
                                        </div>
                                    </details>

                                    <div style="color: #9ca3af; font-size: 12.5px; margin-top: 16px; margin-bottom: 4px;">
                                        Scan Type
                                    </div>
                                    <div class="scan-type-grid">
                                        <label class="scan-type-tile active-type" id="tile_quick">
                                            <div class="scan-type-head">
                                                <input type="radio" name="scan_type" value="quick" checked onchange="applyScanPreset('quick')">
                                                <span>Quick Scan</span>
                                            </div>
                                            <div class="scan-type-desc">Fast check (SQLi)</div>
                                        </label>

                                        <label class="scan-type-tile" id="tile_full">
                                            <div class="scan-type-head">
                                                <input type="radio" name="scan_type" value="full" onchange="applyScanPreset('full')">
                                                <span>Full Scan</span>
                                            </div>
                                            <div class="scan-type-desc">All active modules</div>
                                        </label>

                                        <label class="scan-type-tile" id="tile_custom">
                                            <div class="scan-type-head">
                                                <input type="radio" name="scan_type" value="custom" onchange="applyScanPreset('custom')">
                                                <span>Custom Scan</span>
                                            </div>
                                            <div class="scan-type-desc">Select custom modules</div>
                                        </label>
                                    </div>
                                </div>

                                <!-- Right Column: Scan Modules (SQLi + XSS only) -->
                                <div class="scan-panel">
                                    <div class="scan-panel-label">
                                        <span><i class="fa-solid fa-sliders"></i> Scan Modules</span>
                                        <div class="module-actions">
                                            <button type="button" class="module-mini-btn" onclick="toggleAllModules(true)">Select All</button>
                                            <button type="button" class="module-mini-btn" onclick="toggleAllModules(false)">Clear</button>
                                        </div>
                                    </div>

                                    <div class="modules-grid">
                                        <label class="module-tile">
                                            <input type="checkbox" name="modules[]" value="sqli" checked onchange="syncCustomRadio()">
                                            <span>SQL Injection</span>
                                        </label>
                                        <label class="module-tile">
                                            <input type="checkbox" name="modules[]" value="xss" onchange="syncCustomRadio()">
                                            <span>Cross-Site Scripting (XSS)</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Action Bar -->
                            <div class="scan-footer-bar">
                                <span class="scan-hint-note">
                                    <i class="fa-solid fa-circle-info"></i> Only scan authorized targets or local test environments.
                                </span>
                                <button type="submit" class="btn-new-scan scan-submit-btn">
                                    <i class="fa-solid fa-play"></i> Start Scan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    function applyScanPreset(type) {
        document.querySelectorAll('.scan-type-tile').forEach(tile => tile.classList.remove('active-type'));
        const activeTile = document.getElementById('tile_' + type);
        if (activeTile) activeTile.classList.add('active-type');

        const checkboxes = Array.from(document.querySelectorAll('input[name="modules[]"]'));
        if (type === 'quick') {
            checkboxes.forEach((cb, idx) => {
                cb.checked = idx === 0;
            });
        } else if (type === 'full') {
            checkboxes.forEach(cb => {
                cb.checked = true;
            });
        }
    }

    function syncCustomRadio() {
        const customRadio = document.querySelector('input[name="scan_type"][value="custom"]');
        if (customRadio) {
            customRadio.checked = true;
            applyScanPreset('custom');
        }
    }

    function toggleAllModules(checked) {
        document.querySelectorAll('input[name="modules[]"]').forEach(cb => {
            cb.checked = checked;
        });
        syncCustomRadio();
    }
    </script>
    <script src="script.js"></script>
</body>
</html>
