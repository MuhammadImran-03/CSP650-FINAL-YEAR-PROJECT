<?php
$host = 'localhost';
$db   = 'target_vuln_db'; // Update with your actual database name if different
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $stmt = $pdo->query("SELECT username, password FROM users");
    
    echo "<div style='font-family: monospace; padding: 20px; background: #111; color: #22c55e;'>";
    echo "<h2>[+] Extracted Database Records:</h2><ul>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<li>Username: <strong>" . htmlspecialchars($row['username']) . "</strong> | Password: <strong>" . htmlspecialchars($row['password']) . "</strong></li>";
    }
    echo "</ul></div>";
} catch (\PDOException $e) {
    echo "<div style='color: red;'>Connection failed: " . $e->getMessage() . "</div>";
}
?>
