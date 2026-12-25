document.addEventListener('DOMContentLoaded', () => {
    const chatMessages = document.getElementById('chat-messages');
    const chatInput = document.getElementById('chat-input');
    const chatSendBtn = document.getElementById('chat-send-btn');

    console.log("Chat script loaded successfully. Elements found:", { chatMessages, chatInput, chatSendBtn });

    function loadChatHistory() {
        fetch('chat-backend.php')
            .then(response => response.json())
            .then(data => {
                if (Array.isArray(data)) {
                    chatMessages.innerHTML = '';
                    if (data.length === 0) {
                        appendMessage('ai', "Hello! I am your CyberGuard AI Assistant. Ask me anything about web security, vulnerabilities, or how to use this platform!");
                    } else {
                        data.forEach(chat => {
                            appendMessage(chat.sender, chat.message);
                        });
                    }
                }
            })
            .catch(err => console.error('Failed to load chat history:', err));
    }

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

    function handleSendMessage() {
        const message = chatInput.value.trim();
        console.log("Send triggered with message:", message);
        if (!message) return;

        appendMessage('user', message);
        chatInput.value = '';

        fetch('chat-backend.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: message })
        })
        .then(response => response.json())
        .then(data => {
            console.log("Backend response received:", data);
            if (data.status === 'success') {
                appendMessage('ai', data.reply);
            } else {
                appendMessage('ai', data.reply || 'Error processing your request.');
            }
        })
        .catch(error => {
            console.error('Network Error:', error);
            appendMessage('ai', 'Error connecting to the AI security server.');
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

    loadChatHistory();
});
