<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

$conn = new mysqli("localhost", "root", "", "target_vuln_db");
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = isset($_POST['username']) ? $_POST['username'] : '';
    $pass = isset($_POST['password']) ? $_POST['password'] : '';

    // Vulnerable SQL query for authentication bypass
    $query = "SELECT * FROM users WHERE username = '$user'";
    $result = $conn->query($query);

    if ($result === false) {
        $error = "Database Error: " . $conn->error;
    } elseif ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['logged_in'] = true;
        $_SESSION['username'] = $row['username'];
        
        $usersResult = $conn->query("SELECT * FROM users");
        
        echo "<div style='background:#0b0b10; color:#fff; padding:40px; font-family:sans-serif;'>";
        echo "<h2 style='color:#34d399;'>[+] Login Successful via SQL Injection!</h2>";
        echo "<p style='color:#a78bfa;'>Welcome, " . htmlspecialchars($row['username']) . "! Here are the dumped database records:</p>";
        echo "<table style='width:100%; border-collapse:collapse; margin-top:15px;'>";
        echo "<tr style='border-bottom:1px solid #2a2a3c; text-align:left; color:#8c8c9e;'><th style='padding:10px;'>ID</th><th style='padding:10px;'>Username</th><th style='padding:10px;'>Password</th><th style='padding:10px;'>Role</th><th style='padding:10px;'>Email</th></tr>";
        while($u = $usersResult->fetch_assoc()) {
            echo "<tr style='border-bottom:1px solid #1a1a24;'>";
            echo "<td style='padding:10px;'>" . $u['id'] . "</td>";
            echo "<td style='padding:10px; color:#34d399; font-weight:bold;'>" . $u['username'] . "</td>";
            echo "<td style='padding:10px; color:#f87171; font-family:monospace;'>" . $u['password'] . "</td>";
            echo "<td style='padding:10px; color:#cbd5e1;'>" . $u['role'] . "</td>";
            echo "<td style='padding:10px; color:#60a5fa;'>" . $u['email'] . "</td>";
            echo "</tr>";
        }
        echo "</table></div>";
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Target App Login Portal</title>
</head>
<body style="background:#0b0b10; color:#fff; display:flex; flex-direction:column; justify-content:center; align-items:center; height:100vh; font-family:sans-serif; margin:0;">
    
    <!-- VULNERABLE XSS REFLECTION PARAMETER (?q=) -->
    <?php if (isset($_GET['q'])): ?>
        <div style="margin-bottom: 20px; padding: 10px 20px; background: rgba(124,58,237,0.15); border: 1px solid #7c3aed; border-radius: 5px; color: #00ff66;">
            Search Query Result: <?php echo $_GET['q']; // VULNERABLE UNESCAPED REFLECTION ?>
        </div>
    <?php endif; ?>

    <div style="background: #14141c; padding: 40px; border-radius: 10px; border: 1px solid #2a2a3c; width: 380px;">
        <h2 style="color: #a78bfa; margin-top: 0; text-align: center;">Target App Login</h2>
        <?php if($error): ?>
            <div style="background: rgba(239,68,68,0.1); border: 1px solid #ef4444; color: #f87171; padding: 10px; border-radius: 5px; font-size: 13px; margin-bottom: 15px; text-align: center;"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 13px; color: #cbd5e1; margin-bottom: 5px;">Username:</label>
                <input type="text" name="username" placeholder="e.g. ' OR 1=1 -- " style="width: 100%; padding: 10px; background: #0b0b10; border: 1px solid #333; color: #fff; border-radius: 5px; box-sizing: border-box;" required>
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 13px; color: #cbd5e1; margin-bottom: 5px;">Password:</label>
                <input type="password" name="password" placeholder="Password" style="width: 100%; padding: 10px; background: #0b0b10; border: 1px solid #333; color: #fff; border-radius: 5px; box-sizing: border-box;" required>
            </div>
            <button type="submit" style="width: 100%; padding: 12px; background: #7c3aed; color: #fff; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">Authenticate / Login</button>
        </form>
    </div>
</body>
</html>
