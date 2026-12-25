<?php
// Ensure this points correctly to connect.php in the same folder
include 'connect.php';

if (isset($_POST['signUp'])) {
    $firstName = $_POST['fName'];
    $lastName = $_POST['lName'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    $hashedPassword = md5($password);

    $checkEmail = "SELECT * FROM users WHERE email='$email'";
    $result = $conn->query($checkEmail);

    if ($result->num_rows > 0) {
        echo "<script>
                alert('Email Address Already Exists!');
                window.location.href='register.php';
              </script>";
        exit();
    } else {
        $insertQuery = "INSERT INTO users (fullName, email, password) 
                        VALUES ('$firstName $lastName', '$email', '$hashedPassword')";

        if ($conn->query($insertQuery) === TRUE) {
            echo "<script>
                    alert('Registration successful! Please login.');
                    window.location.href='/content/index.php';
                  </script>";
            exit();
        } else {
            echo "<script>
                    alert('Error: " . $conn->error . "');
                    window.location.href='register.php';
                  </script>";
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Web Vulnerability Scanning System</title>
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

        /* Main Register Container Box */
        .login-wrapper {
            position: relative;
            z-index: 2;
            display: flex;
            width: 950px;
            height: 560px;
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

        .login-left .shield-icon {
            font-size: 55px;
            color: #8b5cf6;
            margin-bottom: 20px;
            animation: pulseGlow 2.5s infinite ease-in-out;
        }

        @keyframes pulseGlow {
            0% { transform: scale(1); text-shadow: 0 0 10px rgba(139, 92, 246, 0.4); }
            50% { transform: scale(1.08); text-shadow: 0 0 25px rgba(139, 92, 246, 0.8); }
            100% { transform: scale(1); text-shadow: 0 0 10px rgba(139, 92, 246, 0.4); }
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
            flex: 1.2;
            padding: 40px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-right h2 {
            color: #fff;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .login-right .subtitle {
            color: #94a3b8;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .name-row {
            display: flex;
            gap: 15px;
        }

        .input-group {
            margin-bottom: 15px;
            flex: 1;
        }

        .input-group label {
            display: block;
            color: #cbd5e1;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .input-group input {
            width: 100%;
            padding: 10px 14px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 8px;
            color: #fff;
            font-size: 13px;
            outline: none;
            transition: border-color 0.3s;
        }

        .input-group input:focus {
            border-color: #8b5cf6;
        }

        .btn-login {
            width: 100%;
            padding: 11px;
            background: #7c3aed;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 5px;
        }

        .btn-login:hover {
            background: #6d28d9;
        }

        .register-link {
            text-align: center;
            margin-top: 15px;
            color: #94a3b8;
            font-size: 13px;
        }

        .register-link a {
            color: #8b5cf6;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <canvas id="hackerCanvas"></canvas>

    <div class="login-wrapper">
        <div class="login-left">
            <div class="shield-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h2>Create Account<br>& Secure Your Web</h2>
            <p>Join the Vulnerability Scanning System.</p>
        </div>

        <div class="login-right">
            <h2>Get Started</h2>
            <div class="subtitle">Create your new account</div>

            <!-- Empty action submits cleanly to this same PHP script -->
            <form action="" method="POST">
                <div class="name-row">
                    <div class="input-group">
                        <label>First Name</label>
                        <input type="text" name="fName" placeholder="John" required>
                    </div>
                    <div class="input-group">
                        <label>Last Name</label>
                        <input type="text" name="lName" placeholder="Doe" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="example@mail.com" required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Create a password" required>
                </div>

                <button type="submit" name="signUp" class="btn-login">Register</button>
            </form>

            <div class="register-link">
                Already have an account? <a href="/index.php">Login</a>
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
</body>
</html>
