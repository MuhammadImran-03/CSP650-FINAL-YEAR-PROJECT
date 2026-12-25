<?php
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
    <title>About Platform - CyberGuard Intelligence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@500;600;700&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Matrix Cyberpunk Theme overrides for content body */
        .matrix-body {
            background-color: #0d0f14;
            color: #e2e8f0;
            font-family: 'Rajdhani', sans-serif;
            position: relative;
        }
        #matrixCanvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: 0;
            opacity: 0.15;
            pointer-events: none;
        }
        .matrix-content {
            position: relative;
            z-index: 2;
            padding: 30px;
        }
        .hero-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 35px;
            align-items: center;
            margin-bottom: 50px;
        }
        .hero-tag {
            font-family: 'Share Tech Mono', monospace;
            color: #00ff66;
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .hero-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 38px;
            font-weight: 900;
            line-height: 1.2;
            color: #fff;
            margin-bottom: 20px;
            text-transform: uppercase;
        }
        .glow-green { color: #00ff66; text-shadow: 0 0 15px rgba(0, 255, 102, 0.4); }
        .glow-purple { color: #a78bfa; text-shadow: 0 0 15px rgba(167, 139, 250, 0.4); }
        
        .hero-desc {
            font-size: 16px;
            color: #94a3b8;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .cyber-card {
            background: rgba(22, 25, 34, 0.85);
            border: 1px solid rgba(108, 92, 231, 0.3);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 0 25px rgba(0, 0, 0, 0.8);
        }
        .code-display {
            font-family: 'Share Tech Mono', monospace;
            font-size: 12px;
            line-height: 1.7;
            color: #00ff66;
        }
        .code-line { margin-bottom: 6px; }
        .code-line .purple { color: #a78bfa; }
        .code-line .yellow { color: #f1c40f; }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .feature-box {
            background: rgba(22, 25, 34, 0.9);
            border: 1px solid #2d3748;
            border-radius: 10px;
            padding: 22px;
            transition: all 0.3s;
        }
        .feature-box:hover {
            border-color: #00ff66;
            transform: translateY(-4px);
        }
        .feature-icon { font-size: 24px; color: #6c5ce7; margin-bottom: 15px; }
        .feature-box h3 { font-family: 'Orbitron', sans-serif; font-size: 16px; color: #fff; margin-bottom: 8px; }
        .feature-box p { color: #94a3b8; font-size: 13px; line-height: 1.5; }
    </style>
</head>
<body class="dashboard-body matrix-body">

    <!-- Matrix Canvas Background -->
    <canvas id="matrixCanvas"></canvas>

    <div class="dashboard-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar" style="z-index: 10;">
            <div class="sidebar-logo"><i class="fa-solid fa-shield-halved"></i></div>
            <ul class="sidebar-menu">
               <li class="active"><a href="about.php"><i class="fa-solid fa-circle-info"></i> <span>About Platform</span></a></li>
                <li><a href="dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li><a href="chat/index.php"><i class="fa-solid fa-robot"></i> <span>AI Assistant</span></a></li>
                <li><a href="new-scan.php"><i class="fa-solid fa-magnifying-glass"></i> <span>New Scan</span></a></li>
                <li><a href="upload-scan.php"><i class="fa-solid fa-folder-open"></i> <span>Upload Scan</span></a></li>
               <!-- <li><a href="scan-progress.php"><i class="fa-solid fa-clock-rotate-left"></i> <span>Scan History</span></a></li> -->
                <li><a href="reports.php"><i class="fa-solid fa-file-lines"></i> <span>Reports</span></a></li>
              <!--  <li><a href="scan-result.php"><i class="fa-solid fa-bug"></i> <span>Vulnerabilities</span></a></li> -->
                <li><a href="pentest/pentestSQLI-tools.php"><i class="fa-solid fa-terminal"></i> <span>Pentest Tools</span></a></li>
               <!--  <li><a href="#"><i class="fa-solid fa-users"></i> <span>Users</span></a></li> -->
               <!--  <li><a href="#"><i class="fa-solid fa-gear"></i> <span>Settings</span></a></li> -->
               
            </ul>
         <div class="sidebar-logout">
               <a href="index.php"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a></li>
         </div>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <header class="top-navbar" style="z-index: 10;">
                <div class="navbar-title">
                   <!-- <i class="fa-solid fa-bars menu-icon"></i> -->
                   <h2><button type="button" id="sidebarToggle" class="menu-icon" title="Toggle Sidebar"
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
</button> </h2>
                    <h2>About Platform</h2>
                </div>
                <div class="user-profile">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100" alt="User Avatar">
                    <span>User</span>
                </div>
            </header>

            <div class="matrix-content">
                <!-- Hero Section -->
                <div class="hero-grid">
                    <div>
                        <div class="hero-tag"><span>// CYBERGUARD SECURITY ENGINE</span></div>
                        <h1 class="hero-title">
                            Automated <span class="glow-green">SQLi</span> Scanner & <span class="glow-purple">LLaMA AI</span>
                        </h1>
                        <p class="hero-desc">
                            CyberGuard is an advanced web vulnerability platform built to identify SQL Injection flaws, simulate penetration tests, and synthesize actionable remediation intelligence instantly.
                        </p>
                        <div style="display: flex; gap: 15px;">
                            <a href="new-scan.php" style="background: #00ff66; color: #05070a; font-family: 'Orbitron', sans-serif; font-weight: 700; font-size: 13px; padding: 12px 28px; text-decoration: none; border-radius: 4px; box-shadow: 0 0 15px rgba(0,255,102,0.4);">
                                START NEW SCAN <i class="fa-solid fa-arrow-right"></i>
                            </a>
                            <a href="dashboard.php" style="background: transparent; border: 1px solid #6c5ce7; color: #a78bfa; font-family: 'Orbitron', sans-serif; font-weight: 700; font-size: 13px; padding: 12px 28px; text-decoration: none; border-radius: 4px;">
                                VIEW DASHBOARD
                            </a>
                        </div>
                    </div>

                    <!-- Terminal Simulation Box -->
                    <div class="cyber-card">
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; margin-bottom: 15px;">
                            <span style="font-family: 'Share Tech Mono', monospace; font-size: 11px; color: #94a3b8;">SYSTEM_CORE.SYS</span>
                            <span style="color: #00ff66; font-size: 11px; font-weight: bold;">● OPERATIONAL</span>
                        </div>
                        <div class="code-display">
                            <div class="code-line"><span class="purple">[INIT]</span> Target inspection protocol loaded.</div>
                            <div class="code-line"><span class="yellow">[MODULE]</span> SQL Injection vulnerability scanner active.</div>
                            <div class="code-line"><span class="purple">[AI ENGINE]</span> LLaMA model standing by for analysis.</div>
                            <div class="code-line" style="color: #fff; margin-top: 10px;">// Status: System ready for assessment.</div>
                        </div>
                    </div>
                </div>

                <!-- Features Grid -->
                <div class="features-grid">
                    <div class="feature-box">
                        <div class="feature-icon"><i class="fa-solid fa-bug"></i></div>
                        <h3>SQLi Detection</h3>
                        <p>Scans input parameters and forms to uncover database injection vectors with precision.</p>
                    </div>
                    <div class="feature-box">
                        <div class="feature-icon"><i class="fa-solid fa-brain" style="color: #a78bfa;"></i></div>
                        <h3>LLaMA AI Analysis</h3>
                        <p>Translates complex terminal logs into readable executive summaries and developer fixes.</p>
                    </div>
                    <div class="feature-box">
                        <div class="feature-icon"><i class="fa-solid fa-file-pdf" style="color: #00ff66;"></i></div>
                        <h3>Professional PDFs</h3>
                        <p>Generates timestamped security assessment reports ready for export and presentation.</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Matrix Rain JavaScript -->
    <script>
        const canvas = document.getElementById('matrixCanvas');
        const ctx = canvas.getContext('2d');

        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;

        const katakana = 'アァカサタナハマヤャラワガザダバパイィキシチニヒミリヰギジヂビピウゥクスツヌフムユュルグズブヅプエェケセテネヘメレヱゲゼデベペオォコソトノホモヨョロヲゴゾドボポヴッン';
        const latin = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789@#$%&*';
        const alphabet = katakana + latin;

        const fontSize = 16;
        const columns = canvas.width / fontSize;
        const rainDrops = Array.from({ length: columns }).fill(1);

        function drawMatrix() {
            ctx.fillStyle = 'rgba(13, 15, 20, 0.05)';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            ctx.fillStyle = '#00ff66';
            ctx.font = fontSize + 'px monospace';

            for (let i = 0; i < rainDrops.length; i++) {
                const text = alphabet.charAt(Math.floor(Math.random() * alphabet.length));
                ctx.fillText(text, i * fontSize, rainDrops[i] * fontSize);

                if (rainDrops[i] * fontSize > canvas.height && Math.random() > 0.975) {
                    rainDrops[i] = 0;
                }
                rainDrops[i]++;
            }
        }

        setInterval(drawMatrix, 30);

        window.addEventListener('resize', () => {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        });
    </script>
</body>
</html>
