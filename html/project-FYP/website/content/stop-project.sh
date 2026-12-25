#!/bin/bash

echo "Stopping OWASP Juice Shop Docker container..."
sudo docker stop $(sudo docker ps -q --filter ancestor=bkimminich/juice-shop) 2>/dev/null || echo "No Juice Shop container running."

echo "Stopping OWASP WebGoat Docker container..."
sudo docker stop $(sudo docker ps -q --filter ancestor=webgoat/webgoat) 2>/dev/null || echo "No WebGoat container running."

echo "Killing Python application..."
sudo pkill -f "python3 app.py" 2>/dev/null || echo "No active app.py process."

echo "Killing Ngrok tunnel..."
sudo pkill -f ngrok 2>/dev/null || echo "No active ngrok process."

echo "All project services stopped!"
