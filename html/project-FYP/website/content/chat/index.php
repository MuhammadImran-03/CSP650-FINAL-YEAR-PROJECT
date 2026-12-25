<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Assistant - CyberGuard Intelligence</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="chat-style.css">
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-logo"><i class="fa-solid fa-shield-halved"></i></div>
            <ul class="sidebar-menu">
                <li><a href="../about.php"><i class="fa-solid fa-circle-info"></i> <span>About Platform</span></a></li>
                <li><a href="../dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li class="active"><a href="index.php"><i class="fa-solid fa-robot"></i> <span>AI Assistant</span></a></li>
                <li><a href="../new-scan.php"><i class="fa-solid fa-magnifying-glass"></i> <span>New Scan</span></a></li>
               <li><a href="../upload-scan.php"><i class="fa-solid fa-folder-open"></i> <span>Upload Scan</span></a></li>
               <!-- <li><a href="../scan-progress.php"><i class="fa-solid fa-clock-rotate-left"></i> <span>Scan History</span></a></li> -->
                <li><a href="../reports.php"><i class="fa-solid fa-file-lines"></i> <span>Reports</span></a></li>
               <!-- <li><a href="../scan-result.php"><i class="fa-solid fa-bug"></i> <span>Vulnerabilities</span></a></li> -->
                <li><a href="../pentest/pentestSQLI-tools.php"><i class="fa-solid fa-terminal"></i> <span>Pentest Tools</span></a></li>
               <!-- <li><a href="../pentestXSS-tools.php"><i class="fa-solid fa-code"></i> <span>XSS Tools</span></a></li> -->
               <!-- <li><a href="#"><i class="fa-solid fa-users"></i> <span>Users</span></a></li> -->
               <!-- <li><a href="#"><i class="fa-solid fa-gear"></i> <span>Settings</span></a></li> -->
            </ul>
            <div class="sidebar-logout">
                <a href="../index.php"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-navbar">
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
                    <h2>AI Security Assistant</h2>
                </div>
                <div class="user-profile">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100" alt="Avatar">
                    <span>User</span>
                </div>
            </header>

            <div class="content-body">
                <div class="table-card" style="padding: 25px; height: calc(100vh - 140px); display: flex; flex-direction: column;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                        <i class="fa-solid fa-robot" style="color: #8b5cf6; font-size: 22px;"></i>
                        <div>
                            <h3 style="color: #fff; margin: 0; font-size: 16px;">CyberGuard Cybersecurity Expert</h3>
                            <p style="color: #9ca3af; font-size: 12px; margin: 2px 0 0 0;">Ask anything about web security, vulnerabilities, platform usage, or network defense.</p>
                        </div>
                    </div>
                    
                    <!-- Chat Messages Container -->
                    <div id="chat-messages" style="flex: 1; overflow-y: auto; background: #0b0f19; border: 1px solid #1f2937; border-radius: 8px; padding: 20px; margin-bottom: 15px; display: flex; flex-direction: column; gap: 12px;">
                        <div class="ai-message-bubble" style="background: #1e293b; color: #f8fafc; padding: 12px 16px; border-radius: 8px; max-width: 85%; align-self: flex-start; border: 1px solid #334155; font-size: 13px; line-height: 1.5;">
                            Hello! I am your CyberGuard AI Assistant. Ask me anything about web security, vulnerabilities (like XSS or SQLi), or how to use this platform!
                        </div>
                    </div>

                    <!-- Input Form -->
                    <div style="display: flex; gap: 10px; position: relative; z-index: 999; pointer-events: auto;">
                        <input type="text" id="chat-input" placeholder="Type your security question here..." style="flex: 1; background: #0b0f19; border: 1px solid #334155; border-radius: 8px; padding: 12px 15px; color: #fff; font-size: 13px; outline: none; pointer-events: auto;">
                        <button type="button" id="chat-send-btn" style="background: #7c3aed; color: #fff; border: none; border-radius: 8px; padding: 0 25px; font-weight: bold; cursor: pointer; pointer-events: auto; transition: background 0.2s;"><i class="fa-solid fa-paper-plane"></i></button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Script with Thinking Indicator & Short Answer formatting -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const chatMessages = document.getElementById('chat-messages');
        const chatInput = document.getElementById('chat-input');
        const chatSendBtn = document.getElementById('chat-send-btn');

        // Load existing history
        fetch('chat-backend.php')
            .then(res => res.json())
            .then(data => {
                if (Array.isArray(data) && data.length > 0) {
                    chatMessages.innerHTML = '';
                    data.forEach(chat => {
                        appendMessage(chat.sender, chat.message);
                    });
                }
            })
            .catch(err => console.error('Error loading history:', err));

        function appendMessage(sender, text) {
            const bubble = document.createElement('div');
            if (sender === 'user') {
                bubble.style.cssText = "background: #7c3aed; color: #fff; padding: 12px 16px; border-radius: 8px; max-width: 85%; align-self: flex-end; font-size: 13px; line-height: 1.5; word-break: break-word;";
            } else {
                bubble.style.cssText = "background: #1e293b; color: #f8fafc; padding: 12px 16px; border-radius: 8px; max-width: 85%; align-self: flex-start; border: 1px solid #334155; font-size: 13px; line-height: 1.5; word-break: break-word;";
            }
            bubble.textContent = text;
            chatMessages.appendChild(bubble);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Show "AI is thinking..." indicator bubble
        function showThinkingIndicator() {
            const indicator = document.createElement('div');
            indicator.id = 'ai-thinking';
            indicator.style.cssText = "background: #1e293b; color: #9ca3af; padding: 12px 16px; border-radius: 8px; max-width: 85%; align-self: flex-start; border: 1px solid #334155; font-size: 13px; font-style: italic;";
            indicator.innerHTML = '<i class="fa-solid fa-robot fa-spin" style="margin-right: 8px; color: #8b5cf6;"></i> AI is thinking...';
            chatMessages.appendChild(indicator);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Remove thinking indicator
        function removeThinkingIndicator() {
            const indicator = document.getElementById('ai-thinking');
            if (indicator) indicator.remove();
        }

        function handleSendMessage() {
            const message = chatInput.value.trim();
            if (!message) return;

            appendMessage('user', message);
            chatInput.value = '';

            // Show thinking indicator
            showThinkingIndicator();

            fetch('chat-backend.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: message })
            })
            .then(res => res.json())
            .then(data => {
                removeThinkingIndicator();
                if (data.status === 'success') {
                    appendMessage('ai', data.reply);
                } else {
                    appendMessage('ai', data.reply || 'Error getting response.');
                }
            })
            .catch(err => {
                removeThinkingIndicator();
                console.error('Network error:', err);
                appendMessage('ai', 'Failed to connect to server.');
            });
        }

        if (chatSendBtn) {
            chatSendBtn.onclick = function(e) {
                e.preventDefault();
                handleSendMessage();
            };
        }

        if (chatInput) {
            chatInput.onkeydown = function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleSendMessage();
                }
            };
        }
    });
    </script>
</body>
</html>
