<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "target_vuln_db");
$users =$conn->query("SELECT * FROM users");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Internal Target Dashboard</title>
</head>
<body style="background:#0b0b10; color:#fff; padding:40px; font-family:sans-serif;">
    <div style="max-width: 800px; margin: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; background: #14141c; padding: 20px 30px; border-radius: 8px; border: 1px solid #2a2a3c; margin-bottom: 25px;">
            <div>
                <h2 style="margin: 0; color: #a78bfa;">Internal Staff Dashboard</h2>
                <p style="margin: 5px 0 0 0; color: #34d399; font-size: 14px;">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
            </div>
            <a href="login.php" style="background: #ef4444; color: #fff; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-size: 13px; font-weight: bold;">Logout</a>
        </div>

        <div style="background: #14141c; padding: 25px; border-radius: 8px; border: 1px solid #2a2a3c;">
            <h3 style="color: #a78bfa; margin-top: 0;">👥 Database Records Dumped from `target_vuln_db`</h3>
            <table style="width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px;">
                <tr style="border-bottom: 1px solid #2a2a3c; text-align: left; color: #8c8c9e;">
                    <th style="padding: 10px;">ID</th>
                    <th style="padding: 10px;">Username</th>
                    <th style="padding: 10px;">Password</th>
                    <th style="padding: 10px;">Role</th>
                </tr>
                <?php while($u =$users->fetch_assoc()): ?>
                <tr style="border-bottom: 1px solid #1a1a24;">
                    <td style="padding: 10px; color: #fff;"><?php echo $u['id']; ?></td>
                    <td style="padding: 10px; color: #34d399; font-weight: bold;"><?php echo $u['username']; ?></td>
                    <td style="padding: 10px; color: #f87171; font-family: monospace;"><?php echo $u['password']; ?></td>
                    <td style="padding: 10px; color: #cbd5e1;"><?php echo $u['role']; ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>
