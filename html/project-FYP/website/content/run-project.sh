#!/bin/bash

# Ensure script runs inside the directory where script lives
cd "$(dirname "$0")"

echo "Starting OWASP Juice Shop Docker container (Port 3000)..."
sudo docker run -d --rm -p 3000:3000 bkimminich/juice-shop

echo "Starting OWASP WebGoat Docker container (Port 8080)..."
sudo docker run -d --rm -p 8080:8080 webgoat/webgoat

echo "Starting Python application in background..."
nohup python3 app.py > /dev/null 2>&1 &

# Give background services 2 seconds to initialize
sleep 2

echo "Starting Ngrok tunnel for Port 80..."
# Run ngrok as user 'imran' so it uses your saved auth token
sudo -u imran nohup ngrok http 80 > /dev/null 2>&1 &

echo "All services initiated!"
