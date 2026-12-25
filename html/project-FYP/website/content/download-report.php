<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$scan_id = $_GET['id'] ?? 0;

$conn_dash = new mysqli("localhost", "root", "", "report_Db");
if ($conn_dash->connect_error) {
    die("Database Connection Failed: " . $conn_dash->connect_error);
}

$stmt = $conn_dash->prepare("SELECT * FROM scans WHERE id = ?");
$stmt->bind_param("i", $scan_id);
$stmt->execute();
$result = $stmt->get_result();
$scan = $result->fetch_assoc();
$stmt->close();
$conn_dash->close();

if (!$scan) {
    die("Report not found in report_Db!");
}

// Format timestamp to 12-hour AM/PM format
$timestamp = strtotime($scan['date'] ?? 'now');
$formatted_date = date('Y-m-d h:i:s A', $timestamp);

// Professional Clean AI Parser
function formatReportAI($text) {
    // Convert code blocks into clean styled blocks
    $text = preg_replace('/```php(.*?)```/s', '<div style="background: #0b0d12; border-left: 3px solid #6c5ce7; padding: 15px; margin: 15px 0; border-radius: 6px; font-family: monospace; font-size: 13px; color: #38bdf8; overflow-x: auto;"><code>$1</code></div>', $text);
    $text = preg_replace('/```(.*?)```/s', '<div style="background: #0b0d12; border-left: 3px solid #6c5ce7; padding: 15px; margin: 15px 0; border-radius: 6px; font-family: monospace; font-size: 13px; color: #38bdf8; overflow-x: auto;"><code>$1</code></div>', $text);

    // Convert headers (### 1. Summary) into professional headings
    $text = preg_replace('/###\s*(\d+\.\s*[^<\n]+)/i', '<div style="font-size: 16px; font-weight: 700; color: #a78bfa; margin-top: 25px; margin-bottom: 10px; border-bottom: 1px solid #2d3748; padding-bottom: 6px;"><i class="fa-solid fa-shield-halved" style="margin-right: 8px; font-size: 13px;"></i>$1</div>', $text);
    $text = preg_replace('/###\s*([^\d<\n]+)/i', '<div style="font-size: 16px; font-weight: 700; color: #a78bfa; margin-top: 25px; margin-bottom: 10px; border-bottom: 1px solid #2d3748; padding-bottom: 6px;">$1</div>', $text);

    // Convert bold tags
    $text = preg_replace('/\*\*(.*?)\*\*/s', '<strong style="color: #ffffff; font-weight: 600;">$1</strong>', $text);

    return nl2br($text);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Scan Report #<?php echo $scan['id']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #0d0f14; color: #fff; margin: 0; padding: 30px; }
        .report-wrapper { max-width: 950px; margin: 0 auto; }
        .no-print { max-width: 950px; margin: 0 auto 20px auto; background: #161922; border: 1px solid #2d3748; color: #fff; padding: 15px 25px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; }
        .btn-print { background: #6c5ce7; color: #fff; border: none; padding: 10px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; }
        .btn-print:hover { background: #5b4bc4; }

        .card-box { background: #161922; border: 1px solid #2d3748; border-radius: 12px; padding: 30px; margin-bottom: 30px; }
        .card-header-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card-title { font-size: 24px; font-weight: bold; color: #fff; margin: 0; }
        
        .badge-high { background: rgba(255, 71, 87, 0.15); color: #ff4757; border: 1px solid #ff4757; padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: bold; display: inline-flex; align-items: center; gap: 5px; }
        .badge-confirmed { background: rgba(46, 213, 115, 0.15); color: #2ed573; border: 1px solid #2ed573; padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: bold; display: inline-flex; align-items: center; gap: 5px; }

        .vuln-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        .field-group { margin-bottom: 20px; }
        .field-label { font-size: 13px; font-weight: 600; color: #a0aec0; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
        .field-value { font-size: 14px; color: #e2e8f0; line-height: 1.5; }
        .field-value.url { color: #6c5ce7; font-family: monospace; word-break: break-all; }

        .side-subbox { background: #0d0f14; border: 1px solid #2d3748; border-radius: 8px; padding: 18px; margin-bottom: 15px; }
        .side-subbox h4 { margin: 0 0 10px 0; font-size: 13px; color: #a0aec0; text-transform: uppercase; }
        .cvss-score { font-size: 22px; font-weight: bold; color: #ff4757; margin: 0; }
        .reference-list { margin: 0; padding-left: 18px; color: #cbd5e1; font-size: 13px; line-height: 1.6; }

        .ai-subcard { background: #0d0f14; border: 1px solid #2d3748; border-radius: 8px; padding: 25px; margin-bottom: 20px; }
        .ai-section-title { font-size: 16px; font-weight: 700; color: #fff; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid #2d3748; padding-bottom: 10px; }
        .ai-section-title i { color: #6c5ce7; }
        .ai-content-box { color: #cbd5e1; font-size: 14px; line-height: 1.8; }

        @media print {
            body { background: #161922; padding: 0; }
            .no-print { display: none; }
            .report-wrapper { max-width: 100%; }
            .card-box { border: none; box-shadow: none; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <div>
            <h3 style="margin: 0; font-size: 16px; color: #a0aec0;"><i class="fa-solid fa-file-pdf"></i> Executive Report ID #<?php echo $scan['id']; ?></h3>
        </div>
        <button class="btn-print" onclick="window.print()">
            <i class="fa-solid fa-download"></i> Save as PDF / Print
        </button>
    </div>

    <div class="report-wrapper">
        <div class="card-box">
            <div style="font-size: 12px; color: #a0aec0; margin-bottom: 15px; font-weight: 600; text-transform: uppercase;">1. Vulnerability Overview</div>
            
            <div class="card-header-top">
                <h2 class="card-title">SQL Injection (SQLi)</h2>
                <div style="display: flex; gap: 10px;">
                    <span class="badge-high"><i class="fa-solid fa-circle-exclamation"></i> High</span>
                    <span class="badge-confirmed"><i class="fa-solid fa-check"></i> Confirmed</span>
                </div>
            </div>

            <div class="vuln-grid">
                <div>
                    <div class="field-group">
                        <div class="field-label">Description</div>
                        <div class="field-value">The application accepts raw user input and processes it directly in backend SQL statements without adequate parameterization.</div>
                    </div>
                    <div class="field-group">
                        <div class="field-label">Target URL</div>
                        <div class="field-value url"><?php echo htmlspecialchars($scan['url']); ?></div>
                    </div>
                    <div class="field-group">
                        <div class="field-label">Potential Impact</div>
                        <div class="field-value">Allows attackers to read sensitive database contents, modify records, bypass authentication mechanisms, or execute administrative operations.</div>
                    </div>
                </div>

                <div>
                    <div class="side-subbox">
                        <h4>CVSS Score</h4>
                        <p class="cvss-score">8.8 <span style="font-size: 14px; font-weight: normal; color: #a0aec0;">(High)</span></p>
                    </div>
                    <div class="side-subbox">
                        <h4>References</h4>
                        <ul class="reference-list">
                            <li>OWASP Top 10 - A03:2021</li>
                            <li>CWE-89</li>
                        </ul>
                    </div>
                    <div class="side-subbox">
                        <h4>Timestamp</h4>
                        <div style="font-size: 13px; color: #cbd5e1;"><?php echo $formatted_date; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-box">
            <div style="font-size: 12px; color: #a0aec0; margin-bottom: 15px; font-weight: 600; text-transform: uppercase;">2. Executive Summary & AI Analysis</div>

            <div class="ai-subcard">
                <div class="ai-section-title"><i class="fa-solid fa-brain"></i> LLaMA Security Intelligence Report</div>
                <div class="ai-content-box">
                    <?php echo formatReportAI($scan['ai_explanation'] ?? 'AI analysis unavailable.'); ?>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #a0aec0; margin-top: 15px;">
                <i class="fa-solid fa-shield-halved" style="color: #6c5ce7;"></i> Analysis generated automatically by LLaMA AI Security Engine.
            </div>
        </div>
    </div>

</body>
</html>
