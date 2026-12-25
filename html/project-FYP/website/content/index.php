<?php
session_start();
include '../loginpage/connect.php';

if (isset($_POST['signIn'])) {
    $email = $_POST['email'];
    $password = md5($_POST['password']);

    $sql = "SELECT * FROM users WHERE email='$email' AND password='$password'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['email'] = $row['email'];
        $_SESSION['fullName'] = $row['fullName'];
        header("Location: about.php");
        exit();
    } else {
        echo "<script>
                alert('Incorrect Username/Email or Password, Please try again!');
                window.location.href='index.php';
              </script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Web Vulnerability Scanning System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #0b0f19;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* Matrix Hacker Canvas Background */
        #hackerCanvas {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            opacity: 0.25;
            pointer-events: none;
        }

        /* Main Login Container Box */
        .login-wrapper {
            position: relative;
            z-index: 2;
            display: flex;
            width: 900px;
            height: 520px;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6);
            overflow: hidden;
        }

        /* Left Branding Pane */
        .login-left {
            flex: 1;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.9), rgba(26, 11, 46, 0.9));
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            text-align: center;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* Animated Shield Logo */
        .login-left .shield-icon {
            font-size: 55px;
            color: #8b5cf6;
            margin-bottom: 20px;
            animation: pulseGlow 2.5s infinite ease-in-out;
        }

        @keyframes pulseGlow {
            0% {
                transform: scale(1);
                text-shadow: 0 0 10px rgba(139, 92, 246, 0.4), 0 0 20px rgba(139, 92, 246, 0.2);
            }
            50% {
                transform: scale(1.08);
                text-shadow: 0 0 25px rgba(139, 92, 246, 0.8), 0 0 40px rgba(139, 92, 246, 0.5);
            }
            100% {
                transform: scale(1);
                text-shadow: 0 0 10px rgba(139, 92, 246, 0.4), 0 0 20px rgba(139, 92, 246, 0.2);
            }
        }

        .login-left h2 {
            color: #fff;
            font-size: 22px;
            margin-bottom: 10px;
        }

        .login-left p {
            color: #94a3b8;
            font-size: 13px;
        }

        /* Right Form Pane */
        .login-right {
            flex: 1;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-right h2 {
            color: #fff;
            font-size: 26px;
            margin-bottom: 5px;
        }

        .login-right .subtitle {
            color: #94a3b8;
            font-size: 13px;
            margin-bottom: 30px;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            color: #cbd5e1;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .input-group input {
            width: 100%;
            padding: 12px 15px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s;
        }

        .input-group input:focus {
            border-color: #8b5cf6;
        }

        .forgot-pass {
            text-align: right;
            margin-bottom: 20px;
        }

        .forgot-pass a {
            color: #94a3b8;
            font-size: 12px;
            text-decoration: none;
        }

        .forgot-pass a:hover {
            color: #8b5cf6;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: #7c3aed;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .btn-login:hover {
            background: #6d28d9;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #94a3b8;
            font-size: 13px;
        }

        .register-link a {
            color: #8b5cf6;
            text-decoration: none;
            font-weight: 600;
        }

        /* ==========================================
           DEVICE PREVIEW TOGGLE STYLES
           ========================================== */
        #device-toggle-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            background-color: #1e293b;
            color: #ffffff;
            border: 2px solid #38bdf8;
            padding: 10px 16px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            transition: transform 0.2s ease;
        }

        #device-toggle-btn:hover {
            transform: scale(1.05);
        }

        html.mobile-preview {
            background-color: #0f172a;
            display: flex;
            justify-content: center;
            padding: 20px 0;
        }

        html.mobile-preview body {
            width: 390px;
            min-height: 844px;
            max-width: 390px;
            margin: 0 auto;
            border: 12px solid #334155;
            border-radius: 36px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
            overflow-x: hidden;
            position: relative;
        }
    </style>
</head>
<body>

  <!-- <button id="device-toggle-btn">📱 Mobile View</button> -->
    <canvas id="hackerCanvas"></canvas>

    <div class="login-wrapper">
        <div class="login-left">
            <div class="shield-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h2>Web Vulnerability<br>& Pentesting System</h2>
            <p>Secure Your Web. Protect Your Data.</p>
        </div>

        <div class="login-right">
            <h2>Welcome Back!</h2>
            <div class="subtitle">Login to continue</div>

            <form action="index.php" method="POST">
                <div class="input-group">
                    <label>Email / Username</label>
                    <input type="text" name="email" placeholder="example@mail.com" required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>

                <div class="forgot-pass">
                    <a href="#">Forgot Password?</a>
                </div>

                <button type="submit" name="signIn" class="btn-login">Login</button>
            </form>

            <div class="register-link">
                Don't have an account yet? <a href="/loginpage/register.php">Register</a>
            </div>
        </div>
    </div>

    <script>
        const canvas = document.getElementById('hackerCanvas');
        const ctx = canvas.getContext('2d');

        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;

        const characters = '0101010101ABCDEF0123456789<>/\\{}[]#*!_';
        const fontSize = 14;
        const columns = canvas.width / fontSize;

        const drops = [];
        for (let i = 0; i < columns; i++) {
            drops[i] = 1;
        }

        function drawMatrix() {
            ctx.fillStyle = 'rgba(11, 15, 25, 0.1)';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            ctx.fillStyle = '#8b5cf6';
            ctx.font = fontSize + 'px monospace';

            for (let i = 0; i < drops.length; i++) {
                const text = characters.charAt(Math.floor(Math.random() * characters.length));
                ctx.fillText(text, i * fontSize, drops[i] * fontSize);

                if (drops[i] * fontSize > canvas.height && Math.random() > 0.975) {
                    drops[i] = 0;
                }
                drops[i]++;
            }
        }

        setInterval(drawMatrix, 33);

        window.addEventListener('resize', () => {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        });
    </script>
    <script src="script.js"></script>
</body>
</html>
