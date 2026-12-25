<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$history = $_SESSION['scan_history'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - CyberGuard Intelligence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-card {
            background: #0b0f19;
            border: 1px solid #7c3aed;
            border-radius: 12px;
            width: 850px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(124, 58, 237, 0.4);
        }

        /* Fixed PDF Print Layout for Multi-Page Pagination & Scrolling */
        @media print {
            body {
                background: #0b0f19 !important;
                color: #fff !important;
                height: auto !important;
                overflow: visible !important;
            }
            body * { 
                visibility: hidden; 
            }
            #printableReport, #printableReport * { 
                visibility: visible; 
            }
            .modal-overlay {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                background: transparent !important;
                display: block !important;
                overflow: visible !important;
            }
            #printableReport { 
                position: relative !important; 
                left: 0 !important; 
                top: 0 !important; 
                width: 100% !important; 
                background: #0b0f19 !important; 
                color: #fff !important;
                border: none !important;
                box-shadow: none !important;
                max-height: none !important;
                height: auto !important;
                overflow: visible !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print { 
                display: none !important; 
            }
        }
    </style>
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar no-print">
            <div class="sidebar-logo"><i class="fa-solid fa-shield-halved"></i></div>
            <ul class="sidebar-menu">
                <li><a href="about.php"><i class="fa-solid fa-circle-info"></i> <span>About Platform</span></a></li>
                <li><a href="dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li><a href="chat/index.php"><i class="fa-solid fa-robot"></i> <span>AI Assistant</span></a></li>
                <li><a href="new-scan.php"><i class="fa-solid fa-magnifying-glass"></i> <span>New Scan</span></a></li>
                <li><a href="upload-scan.php"><i class="fa-solid fa-folder-open"></i> <span>Upload Scan</span></a></li>
                <li class="active"><a href="reports.php"><i class="fa-solid fa-file-lines"></i> <span>Reports</span></a></li>
                <li><a href="pentest/pentestSQLI-tools.php"><i class="fa-solid fa-terminal"></i> <span>Pentest Tools</span></a></li>
            </ul>
            <div class="sidebar-logout">
                <a href="index.php"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-navbar no-print">
                <div class="navbar-title">
                    <h2>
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
                    </h2>
                    <h2>Generated Scan Reports</h2>
                </div>
                <div class="user-profile">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100" alt="Avatar">
                    <span>User</span>
                </div>
            </header>

            <div class="content-body">
                <div class="table-card">
                    <div class="table-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="color: #fff; margin: 0; font-size: 16px;">Scan Reports Archive</h3>
                        <a href="new-scan.php" class="btn-new-scan" style="text-decoration: none; padding: 8px 16px; font-size: 12px;"><i class="fa-solid fa-plus"></i> New Scan</a>
                    </div>

                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="border-bottom: 1px solid #1f2937; text-align: left; color: #9ca3af;">
                                <th style="padding: 12px;">Report Name</th>
                                <th style="padding: 12px;">Target URL</th>
                                <th style="padding: 12px;">Threats Found</th>
                                <th style="padding: 12px;">Date &amp; Time</th>
                                <th style="padding: 12px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 40px; color: #9ca3af;">No scan reports generated yet. Run a scan to generate reports!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($history as $index => $report): 
                                    $reportId = count($history) - $index;
                                    $safeDate = str_replace([' ', ':', '-'], ['_', '_', '_'], $report['date']);
                                    $reportName = "Scan_Report_" . $reportId . "_" . $safeDate . ".pdf";
                                    $resultsJson = htmlspecialchars(json_encode($report['results'] ?? []), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr style="border-bottom: 1px solid #111827;">
                                    <td style="padding: 12px; color: #a78bfa; font-weight: 500;">
                                        <i class="fa-solid fa-file-pdf" style="color: #ef4444; margin-right: 6px;"></i> <?php echo htmlspecialchars($reportName); ?>
                                    </td>
                                    <td style="padding: 12px; color: #60a5fa; font-family: 'Share Tech Mono', monospace; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?php echo htmlspecialchars($report['url']); ?>
                                    </td>
                                    <td style="padding: 12px; color: <?php echo ($report['vuln_count'] ?? 0) > 0 ? '#f87171' : '#22c55e'; ?>; font-weight: bold; font-family: 'Share Tech Mono', monospace;">
                                        <?php echo (int)($report['vuln_count'] ?? 0); ?> Vulnerability(ies)
                                    </td>
                                    <td style="padding: 12px; color: #9ca3af; font-family: 'Share Tech Mono', monospace; font-size: 12px;">
                                        <?php echo htmlspecialchars($report['date']); ?>
                                    </td>
                                    <td style="padding: 12px;">
                                        <button onclick='openReportModal(<?php echo $resultsJson; ?>, "<?php echo htmlspecialchars($report['url'], ENT_QUOTES, 'UTF-8'); ?>", "<?php echo htmlspecialchars($report['date'], ENT_QUOTES, 'UTF-8'); ?>", "<?php echo htmlspecialchars($reportName, ENT_QUOTES, 'UTF-8'); ?>")' style="background: rgba(124,58,237,0.15); color: #a78bfa; border: 1px solid #7c3aed; padding: 6px 14px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: bold; display: inline-flex; align-items: center; gap: 6px;">
                                            <i class="fa-solid fa-eye"></i> View &amp; Download
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Report Preview & Download Modal -->
    <div class="modal-overlay" id="reportModal">
        <div class="modal-card" id="printableReport">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #1f2937; padding-bottom: 15px;">
                <div>
                    <h3 style="color: #fff; margin: 0 0 5px 0; font-size: 18px;"><i class="fa-solid fa-shield-halved" style="color: #a78bfa; margin-right: 8px;"></i> Security Assessment Report</h3>
                    <span style="font-size: 12px; color: #9ca3af; font-family: 'Share Tech Mono', monospace;" id="modalReportTitle"></span>
                </div>
                <i class="fa-solid fa-xmark no-print" style="color: #9ca3af; cursor: pointer; font-size: 18px;" onclick="closeReportModal()"></i>
            </div>

            <div style="background: #020617; padding: 15px; border-radius: 8px; border: 1px solid #374151; margin-bottom: 20px; font-size: 13px;">
                <div style="color: #d1d5db; margin-bottom: 5px;">Target URL: <strong id="modalTarget" style="color: #60a5fa; font-family: 'Share Tech Mono', monospace;"></strong></div>
                <div style="color: #d1d5db;">Scan Timestamp: <strong id="modalTimestamp" style="color: #22c55e; font-family: 'Share Tech Mono', monospace;"></strong></div>
            </div>

            <!-- Dynamic Vulnerability Details Container -->
            <div id="modalVulnerabilitiesList"></div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 12px; margin-top: 25px; border-top: 1px solid #1f2937; padding-top: 20px;" class="no-print">
                <button onclick="window.print()" class="btn-new-scan" style="flex: 1; justify-content: center; padding: 12px; font-size: 14px; cursor: pointer;">
                    <i class="fa-solid fa-file-pdf"></i> Download / Print PDF Report
                </button>
                <button onclick="closeReportModal()" style="background: #1f2937; color: #d1d5db; border: 1px solid #374151; padding: 12px 20px; border-radius: 6px; cursor: pointer; font-size: 14px;">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        function openReportModal(vulns, target, date, reportName) {
            document.getElementById('modalReportTitle').innerText = reportName;
            document.getElementById('modalTarget').innerText = target;
            document.getElementById('modalTimestamp').innerText = date;

            const container = document.getElementById('modalVulnerabilitiesList');
            container.innerHTML = '';

            if (!vulns || vulns.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 30px; color: #9ca3af;">
                        <i class="fa-solid fa-circle-check" style="font-size: 36px; color: #22c55e; margin-bottom: 10px;"></i>
                        <p style="margin: 0; font-size: 14px;">No vulnerabilities were detected in this scan report.</p>
                    </div>`;
            } else {
                vulns.forEach((v, index) => {
                    const vulnType = v.type || 'Security Finding';
                    const isXss = vulnType.includes('XSS') || vulnType.includes('Cross-Site');
                    const severityColor = isXss ? '#eab308' : '#ef4444';
                    const cvssScore = isXss ? '6.1 (Medium)' : '8.8 (High)';

                    const defaultAiExp = isXss 
                        ? "- Input validation failure: the parameter is taken directly from the query string without any sanitization.\n- Frontend component renders the value without proper escaping.\n- The malicious payload is interpreted as executable JavaScript in the victim's browser context."
                        : "- The endpoint processes input without strict parameterization or validation.\n- Test payload attempts to alter query or execution logic.\n- Verify whether input is sanitized and parameterized in the backend.";
                    
                    const defaultRemediation = isXss
                        ? "* Implement server-side output encoding: HTML-escape the parameter before inserting it into the response.\n* Adopt a whitelist validation strategy for input fields.\n* Deploy a Content Security Policy (CSP) that disallows inline scripts."
                        : "* Use prepared statements with bound parameters for all database queries.\n* Validate and whitelist allowed characters for input fields.\n* Avoid exposing raw database or stack errors in responses.";

                    // Read both ai_analysis (from scan-result / run-backend-scan) and ai_explanation (legacy)
                    const aiExplanationText = v.ai_analysis || v.ai_explanation || v.explanation || defaultAiExp;
                    const remediationText = v.remediation || defaultRemediation;

                    container.innerHTML += `
                        <div style="background: #0b0f19; border: 1px solid #374151; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #1f2937; padding-bottom: 12px; margin-bottom: 15px;">
                                <h4 style="color: #fff; margin: 0; font-size: 16px;">
                                    <i class="fa-solid ${isXss ? 'fa-code' : 'fa-triangle-exclamation'}" style="color: ${severityColor}; margin-right: 6px;"></i>
                                    ${index + 1}. ${vulnType}
                                </h4>
                                <span style="background: rgba(239,68,68,0.15); color: ${severityColor}; border: 1px solid ${severityColor}; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;">
                                    ${isXss ? 'Medium Severity' : 'High Severity'}
                                </span>
                            </div>

                            <!-- Overview Section -->
                            <div style="margin-bottom: 15px;">
                                <label style="font-size: 11px; color: #9ca3af; text-transform: uppercase; display: block; margin-bottom: 3px;">Description &amp; Parameter</label>
                                <p style="font-size: 13px; color: #d1d5db; margin: 0 0 8px 0;">${v.description || v.evidence || 'Vulnerability verified and confirmed on target endpoint.'}</p>
                                <div style="font-family: 'Share Tech Mono', monospace; font-size: 12px; color: #a78bfa; background: #020617; padding: 10px; border-radius: 5px; border: 1px solid #374151;">
                                    Parameter: <strong>${v.parameter || 'N/A'}</strong><br>
                                    Payload: <span style="color: #f87171;">${v.payload || 'N/A'}</span>
                                </div>
                            </div>

                            <!-- CVSS & References -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; font-size: 12px;">
                                <div style="background: #020617; padding: 10px; border-radius: 5px; border: 1px solid #374151;">
                                    <span style="color: #9ca3af; display: block; text-transform: uppercase; font-size: 10px;">CVSS Score</span>
                                    <strong style="color: ${severityColor}; font-family: 'Share Tech Mono', monospace; font-size: 14px;">${cvssScore}</strong>
                                </div>
                                <div style="background: #020617; padding: 10px; border-radius: 5px; border: 1px solid #374151;">
                                    <span style="color: #9ca3af; display: block; text-transform: uppercase; font-size: 10px;">References</span>
                                    <span style="color: #a78bfa;">${isXss ? 'OWASP XSS / CWE-79' : 'OWASP SQLi / CWE-89'}</span>
                                </div>
                            </div>

                            <!-- Request / Response Vector -->
                            <div style="margin-bottom: 15px;">
                                <label style="font-size: 11px; color: #9ca3af; text-transform: uppercase; display: block; margin-bottom: 3px;">Request / Response Vector</label>
                                <pre style="background: #020617; padding: 10px; border-radius: 5px; border: 1px solid #374151; color: #22c55e; font-family: 'Share Tech Mono', monospace; font-size: 11px; overflow-x: auto; margin: 0;">URL: ${v.url || target}\nPayload Tested: ${v.payload || 'N/A'}</pre>
                            </div>

                            <!-- AI Analysis / Explanation Block -->
                            <div style="background: #020617; padding: 15px; border-radius: 8px; border: 1px solid #7c3aed; margin-bottom: 15px; font-size: 12px;">
                                <div style="color: #a78bfa; font-weight: bold; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-robot"></i> AI Explanation (LLaMA Security Engine)
                                </div>
                                <div style="color: #d1d5db; margin: 0; line-height: 1.5;">
                                    ${aiExplanationText.split('\n').map(line => line.trim() ? `<p style="margin: 4px 0;">&bull; ${line.replace(/^[-*•]\s*/, '')}</p>` : '').join('')}
                                </div>
                            </div>

                            <!-- Step-by-Step Remediation Guide -->
                            <div style="background: #020617; padding: 15px; border-radius: 8px; border: 1px solid #374151; font-size: 12px;">
                                <div style="color: #a78bfa; font-weight: bold; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-shield-halved"></i> Step-by-Step Remediation Guide
                                </div>
                                <div style="color: #d1d5db; margin: 0; line-height: 1.5;">
                                    ${remediationText.split('\n').map(line => line.trim() ? `<p style="margin: 4px 0;">&bull; ${line.replace(/^[-*•]\s*/, '')}</p>` : '').join('')}
                                </div>
                            </div>
                        </div>`;
                });
            }

            document.getElementById('reportModal').style.display = 'flex';
        }

        function closeReportModal() {
            document.getElementById('reportModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('reportModal');
            if (event.target == modal) {
                closeReportModal();
            }
        }
    </script>
</body>
</html>
