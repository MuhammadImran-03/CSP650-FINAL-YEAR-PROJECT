<?php
// Error-free local vulnerable script
$host = "localhost";
$username = "root";
$password = "";
$database = "test";

// Create connection without crashing
$conn = new mysqli($host, $username, $password);
if ($conn->connect_error) {
    die("Database connection failed");
}

// Create database and table safely
$conn->query("CREATE DATABASE IF NOT EXISTS $database");
$conn->select_db($database);
$conn->query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50))");

// Ensure a test user exists
$check = $conn->query("SELECT * FROM users WHERE id=1");
if ($check->num_rows == 0) {
    $conn->query("INSERT INTO users (username) VALUES ('admin')");
}

$id = $_GET['id'] ?? 1;

// INTENTIONALLY VULNERABLE SQL QUERY
$sql = "SELECT username FROM users WHERE id = " . $id;
$result = $conn->query($sql);

echo "<h2>Vulnerable Test Page</h2>";
if ($result) {
    while($row = $result->fetch_assoc()) {
        echo "<p>User: " . $row["username"] . "</p>";
    }
} else {
    echo "<p>Query error.</p>";
}
$conn->close();
?>
