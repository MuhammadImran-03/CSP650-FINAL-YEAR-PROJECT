<?php
// upload-scan.php - Upload files or folders for static vulnerability scanning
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
    <title>Upload Scan - CyberGuard Intelligence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .upload-workspace {
            width: 100%;
            max-width: 100%;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .upload-hero-card {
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
        .upload-hero-title {
            margin: 0 0 6px 0;
            color: #ffffff;
            font-size: 20px;
            font-weight: 700;
        }
        .upload-hero-sub {
            margin: 0;
            color: #9ca3af;
            font-size: 13.5px;
            line-height: 1.5;
        }
        .upload-pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .upload-pill {
            background: rgba(17, 24, 39, 0.85);
            border: 1px solid #374151;
            color: #d8b4fe;
            font-size: 12px;
            padding: 6px 11px;
            border-radius: 999px;
            font-family: 'Share Tech Mono', monospace;
        }
        .upload-main-card {
            width: 100%;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 26px !important;
            border-radius: 12px;
        }
        .upload-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }
        .upload-panel {
            background: #111827;
            border: 1px solid #2d3748;
            border-radius: 10px;
            padding: 18px;
        }
        .upload-panel-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #f3f4f6;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .upload-select {
            width: 100%;
            padding: 11px 12px;
            background: #0b1120;
            color: #ffffff;
            border: 1px solid #374151;
            border-radius: 8px;
            font-size: 13.5px;
            margin-bottom: 14px;
        }
        .upload-dropzone {
            border: 1.5px dashed rgba(139, 92, 246, 0.55);
            background: rgba(15, 23, 42, 0.8);
            border-radius: 10px;
            padding: 18px;
            text-align: center;
            transition: border-color 0.2s ease, background 0.2s ease;
        }
        .upload-dropzone:hover {
            border-color: #a78bfa;
            background: rgba(124, 58, 237, 0.08);
        }
        .upload-dropzone i {
            font-size: 26px;
            color: #a78bfa;
            margin-bottom: 8px;
            display: block;
        }
        .upload-dropzone input[type="file"] {
            max-width: 100%;
            color: #d1d5db;
            font-size: 12.5px;
            margin-top: 8px;
        }
        .upload-selection-meta {
            margin-top: 10px;
            font-size: 12px;
            color: #9ca3af;
            font-family: 'Share Tech Mono', monospace;
            word-break: break-word;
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
            padding: 10px 12px;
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
        .upload-footer-bar {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid #242d3d;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .upload-supported-note {
            color: #9ca3af;
            font-size: 12.5px;
        }
        .upload-submit-btn {
            padding: 11px 22px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        @media (max-width: 960px) {
            .upload-grid {
                grid-template-columns: 1fr;
            }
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
                <li><a href="new-scan.php"><i class="fa-solid fa-magnifying-glass"></i> <span>New Scan</span></a></li>
                <li class="active"><a href="upload-scan.php"><i class="fa-solid fa-folder-open"></i> <span>Upload Scan</span></a></li>
                <li><a href="reports.php"><i class="fa-solid fa-file-lines"></i> <span>Reports</span></a></li>
              <!-- <li><a href="scan-result.php"><i class="fa-solid fa-bug"></i> <span>Vulnerabilities</span></a></li> -->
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
                    <h2>Upload Scan</h2>
                </div>
                <div class="user-profile">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100" alt="Avatar">
                    <span>User</span>
                </div>
            </header>

            <div class="content-body">
                <div class="upload-workspace">
                    <!-- Top Banner -->
                    <div class="upload-hero-card">
                        <div>
                            <h3 class="upload-hero-title">Static Source &amp; OWASP Folder Scanner</h3>
                            <p class="upload-hero-sub">
                                Upload source files or an entire project directory for static vulnerability pattern matching and AI-assisted code review.
                            </p>
                        </div>
                        <div class="upload-pill-row">
                            <span class="upload-pill"><i class="fa-solid fa-code"></i> SAST + AI Review</span>
                            <span class="upload-pill"><i class="fa-solid fa-folder-tree"></i> Recursive Folder Scan</span>
                        </div>
                    </div>

                    <!-- Main Form Card -->
                    <div class="table-card upload-main-card">
                        <form action="process-upload-scan.php" method="POST" enctype="multipart/form-data">
                            <div class="upload-grid">
                                <!-- Left Column: Target Source Selection -->
                                <div class="upload-panel">
                                    <div class="upload-panel-label">
                                        <span><i class="fa-solid fa-cloud-arrow-up"></i> Target Source</span>
                                    </div>

                                    <label for="uploadMode" style="display: block; color: #9ca3af; font-size: 12.5px; margin-bottom: 6px;">
                                        Upload Mode
                                    </label>
                                    <select id="uploadMode" name="upload_mode" class="upload-select" onchange="switchUploadInput()">
                                        <option value="files">Single / Multiple Files</option>
                                        <option value="folder">Entire Folder</option>
                                    </select>

                                    <div id="fileInputBox" class="upload-dropzone">
                                        <i class="fa-solid fa-file-code"></i>
                                        <div style="color: #f3f4f6; font-size: 13.5px; font-weight: 600;">Select One or More Source Files</div>
                                        <div style="color: #9ca3af; font-size: 12px; margin-top: 3px;">PHP, HTML, JS, TS, JSX, TSX, Python, SQL, JSON, XML, ENV, SH, C/C++</div>
                                        <input id="scanFilesInput" type="file" name="scan_files[]" multiple accept=".php,.html,.htm,.js,.ts,.jsx,.tsx,.py,.sql,.json,.xml,.txt,.env,.sh,.java,.c,.cpp" onchange="updateSelectionSummary()">
                                    </div>

                                    <div id="folderInputBox" class="upload-dropzone" style="display: none;">
                                        <i class="fa-solid fa-folder-open"></i>
                                        <div style="color: #f3f4f6; font-size: 13.5px; font-weight: 600;">Select Project or OWASP Folder</div>
                                        <div style="color: #9ca3af; font-size: 12px; margin-top: 3px;">All nested subfolders and supported source files will be crawled</div>
                                        <input id="scanFolderInput" type="file" name="scan_folder[]" webkitdirectory directory multiple onchange="updateSelectionSummary()">
                                    </div>

                                    <div id="selectionSummary" class="upload-selection-meta">
                                        No files selected yet.
                                    </div>
                                </div>

                                <!-- Right Column: Vulnerability Modules -->
                                <div class="upload-panel">
                                    <div class="upload-panel-label">
                                        <span><i class="fa-solid fa-sliders"></i> Scan Modules</span>
                                        <div class="module-actions">
                                            <button type="button" class="module-mini-btn" onclick="toggleAllModules(true)">Select All</button>
                                            <button type="button" class="module-mini-btn" onclick="toggleAllModules(false)">Clear</button>
                                        </div>
                                    </div>

                                    <div class="modules-grid">
                                        <label class="module-tile">
                                            <input type="checkbox" name="modules[]" value="sqli" checked>
                                            <span>SQL Injection</span>
                                        </label>
                                        <label class="module-tile">
                                            <input type="checkbox" name="modules[]" value="xss" checked>
                                            <span>Cross-Site Scripting (XSS)</span>
                                        </label>
                                        <label class="module-tile">
                                            <input type="checkbox" name="modules[]" value="cmdi" checked>
                                            <span>Command Execution</span>
                                        </label>
                                        <label class="module-tile">
                                            <input type="checkbox" name="modules[]" value="secrets" checked>
                                            <span>Hardcoded Secrets</span>
                                        </label>
                                        <label class="module-tile">
                                            <input type="checkbox" name="modules[]" value="path_traversal" checked>
                                            <span>Path Traversal</span>
                                        </label>
                                        <label class="module-tile">
                                            <input type="checkbox" name="modules[]" value="deserialization" checked>
                                            <span>Insecure Deserialization</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Action Bar -->
                            <div class="upload-footer-bar">
                                <span class="upload-supported-note">
                                    <i class="fa-solid fa-circle-info"></i> Findings are sent to live scan progress and analyzed line-by-line.
                                </span>
                                <button type="submit" class="btn-new-scan upload-submit-btn">
                                    <i class="fa-solid fa-shield-virus"></i> Start Upload Scan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    function switchUploadInput() {
        const mode = document.getElementById("uploadMode").value;
        document.getElementById("fileInputBox").style.display = mode === "files" ? "block" : "none";
        document.getElementById("folderInputBox").style.display = mode === "folder" ? "block" : "none";
        updateSelectionSummary();
    }

    function updateSelectionSummary() {
        const mode = document.getElementById("uploadMode").value;
        const summary = document.getElementById("selectionSummary");
        const input = mode === "folder"
            ? document.getElementById("scanFolderInput")
            : document.getElementById("scanFilesInput");

        if (!input || !input.files || input.files.length === 0) {
            summary.textContent = "No files selected yet.";
            return;
        }

        const count = input.files.length;
        const firstName = input.files[0].webkitRelativePath || input.files[0].name;
        summary.textContent = count === 1
            ? `Selected (1 file): ${firstName}`
            : `Selected (${count} items) — starting with: ${firstName}`;
    }

    function toggleAllModules(checked) {
        document.querySelectorAll('input[name="modules[]"]').forEach(cb => {
            cb.checked = checked;
        });
    }
    </script>
    <script src="script.js"></script>
</body>
</html>
