#!/bin/bash

echo "=========================================="
echo "          PROJECT SERVICE STATUS          "
echo "=========================================="
echo ""

echo "--- 1. Docker Containers ---"
if sudo docker ps --format '{{.Names}} ({{.Image}})' | grep -q "juice-shop"; then
    echo "[ONLINE] OWASP Juice Shop container is running."
    sudo docker ps --filter ancestor=bkimminich/juice-shop --format "  ID: {{.ID}} | Ports: {{.Ports}} | Status: {{.Status}}"
else
    echo "[OFFLINE] OWASP Juice Shop container is NOT running."
fi

if sudo docker ps --format '{{.Names}} ({{.Image}})' | grep -q "webgoat"; then
    echo "[ONLINE] OWASP WebGoat container is running."
    sudo docker ps --filter ancestor=webgoat/webgoat --format "  ID: {{.ID}} | Ports: {{.Ports}} | Status: {{.Status}}"
else
    echo "[OFFLINE] OWASP WebGoat container is NOT running."
fi
echo ""

echo "--- 2. Python Application ---"
PYTHON_PID=$(pgrep -f "python3 app.py")
if [ -n "$PYTHON_PID" ]; then
    echo "[ONLINE] python3 app.py is running (PID: $PYTHON_PID)."
else
    echo "[OFFLINE] python3 app.py is NOT running."
fi
echo ""

echo "--- 3. Ngrok Tunnel ---"
NGROK_PID=$(pgrep -f "ngrok")
if [ -n "$NGROK_PID" ]; then
    echo "[ONLINE] Ngrok process is running (PID: $NGROK_PID)."
else
    echo "[OFFLINE] Ngrok process is NOT running."
fi
echo ""

echo "--- 4. Active Listening Ports ---"
sudo ss -tulpn | grep -E "3000|8080|80" || echo "No active services found on ports 80, 3000, or 8080."
echo "=========================================="
