<?php
// Start output buffering to prevent any unwanted output
ob_start();
require_once 'config/database.php';
ob_clean();

// If already logged in, go to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['username']) && isset($_POST['password'])) {
        $username = trim($_POST['username']);
        $password = (string) $_POST['password'];
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user) {
            $passwordInfo = password_get_info($user['password']);
            $isHashed = $passwordInfo['algo'] !== null;
            $passwordMatches = $isHashed
                ? password_verify($password, $user['password'])
                : hash_equals($user['password'], $password);
            if ($passwordMatches) {
                if (!$isHashed) {
                    $hash_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $hash_stmt->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
                $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update_stmt->execute([$user['id']]);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'] ?? '';
                
                header('Location: dashboard.php');
                exit();
            } else {
                $error = 'Invalid username or password!';
            }
        } else {
            $error = 'Invalid username or password!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Local Government Document Mangement System LOCAL GOVERNMENT</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ============================================
           RESET & BASE
           ============================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            background: #e8edf5;
            padding: 24px;
            position: relative;
            overflow-x: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Professional gradient background */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: 
                radial-gradient(ellipse at 20% 50%, rgba(26, 74, 122, 0.15) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 50%, rgba(42, 82, 152, 0.10) 0%, transparent 60%),
                linear-gradient(145deg, #f0f4fa 0%, #dce3ed 100%);
            z-index: 0;
        }

        .login-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
            width: 100%;
        }

        /* ============================================
           MAIN LOGIN CONTAINER
           ============================================ */
        .login-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            background: #ffffff;
            border-radius: 24px 24px 0 0;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(12, 45, 92, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* ============================================
           LEFT PANEL - BRANDING
           ============================================ */
        .login-brand {
            background: linear-gradient(145deg, #0c2d5c, #1a4a7a);
            padding: 48px 44px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .login-brand::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -30%;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(255, 215, 0, 0.08) 0%, transparent 70%);
            border-radius: 50%;
        }

        .login-brand::after {
            content: '';
            position: absolute;
            bottom: -20%;
            left: -20%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.05) 0%, transparent 70%);
            border-radius: 50%;
        }

        .login-brand .brand-content {
            position: relative;
            z-index: 1;
        }

        .login-brand .brand-logo {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 28px;
        }

        .login-brand .brand-logo .logo-icon {
            width: 72px;
            height: 72px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.10);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(255, 215, 0, 0.20);
            overflow: hidden;
            flex-shrink: 0;
        }

        .login-brand .brand-logo .logo-icon img {
            width: 54px;
            height: 54px;
            object-fit: contain;
        }

        .login-brand .brand-logo .logo-text {
            color: #ffffff;
        }

        .login-brand .brand-logo .logo-text h1 {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.3px;
            line-height: 1.2;
        }

        .login-brand .brand-logo .logo-text h1 span {
            color: #f5b342;
        }

        .login-brand .brand-logo .logo-text .logo-sub {
            font-size: 11px;
            font-weight: 400;
            color: rgba(255, 255, 255, 0.5);
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .login-brand .brand-tagline h2 {
            color: #ffffff;
            font-size: 30px;
            font-weight: 700;
            line-height: 1.3;
            letter-spacing: -0.5px;
        }

        .login-brand .brand-tagline h2 span {
            color: #f5b342;
        }

        .login-brand .brand-tagline p {
            color: rgba(255, 255, 255, 0.65);
            font-size: 15px;
            font-weight: 400;
            line-height: 1.7;
            margin-top: 12px;
            max-width: 380px;
        }

        .login-brand .brand-features {
            margin-top: 32px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .login-brand .brand-features .feature-item {
            display: flex;
            align-items: center;
            gap: 14px;
            color: rgba(255, 255, 255, 0.75);
            font-size: 14px;
            font-weight: 400;
        }

        .login-brand .brand-features .feature-item .feature-icon {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        /* ============================================
           RIGHT PANEL - LOGIN FORM
           ============================================ */
        .login-form-panel {
            background: #ffffff;
            padding: 48px 44px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-form-panel .form-header {
            margin-bottom: 32px;
        }

        .login-form-panel .form-header h2 {
            font-size: 26px;
            font-weight: 700;
            color: #0c2d5c;
            letter-spacing: -0.3px;
        }

        .login-form-panel .form-header p {
            color: #6b7a8f;
            font-size: 14px;
            margin-top: 4px;
        }

        .login-form-panel .form-group {
            margin-bottom: 20px;
        }

        .login-form-panel .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1a2332;
            margin-bottom: 6px;
        }

        .login-form-panel .form-group .input-wrap {
            position: relative;
        }

        .login-form-panel .form-group .input-wrap .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            color: #8a9bb0;
            pointer-events: none;
        }

        .login-form-panel .form-group input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            color: #1a2332;
            background: #f8fafc;
            transition: all 0.25s ease;
        }

        .login-form-panel .form-group input:focus {
            outline: none;
            border-color: #1a4a7a;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(26, 74, 122, 0.08);
        }

        .login-form-panel .form-group input::placeholder {
            color: #a0b0c8;
        }

        .login-form-panel .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 22px 0 26px;
        }

        .login-form-panel .form-options .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #4a5a72;
            cursor: pointer;
        }

        .login-form-panel .form-options .remember-me input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #1a4a7a;
            cursor: pointer;
            border-radius: 3px;
        }

        .login-form-panel .form-options .forgot-link {
            font-size: 14px;
            color: #1a4a7a;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .login-form-panel .form-options .forgot-link:hover {
            color: #f5b342;
            text-decoration: underline;
        }

        .login-form-panel .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(145deg, #0c2d5c, #1a4a7a);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: 0.3px;
        }

        .login-form-panel .login-btn:hover {
            background: linear-gradient(145deg, #1a4a7a, #2a6ba8);
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(12, 45, 92, 0.25);
        }

        .login-form-panel .login-btn:active {
            transform: translateY(0);
        }

        .login-form-panel .login-btn .btn-icon {
            font-size: 18px;
        }

        .login-form-panel .error {
            background: #fef2f2;
            color: #b91c1c;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #fecaca;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .login-form-panel .error .error-icon {
            font-size: 18px;
        }

        /* ============================================
           FOOTER BUTTON LINKS
           ============================================ */
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 20px;
            padding: 20px 24px;
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-top: 1px solid #e8edf5;
            border-radius: 0 0 24px 24px;
            box-shadow: 0 25px 60px rgba(12, 45, 92, 0.10);
            flex-wrap: wrap;
        }

        .footer-links .footer-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 28px;
            background: #f0f4fa;
            color: #1a2332;
            border: 1px solid #dce3ed;
            border-radius: 10px;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .footer-links .footer-btn:hover {
            background: #1a4a7a;
            color: #ffffff;
            border-color: #1a4a7a;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 74, 122, 0.20);
        }

        .footer-links .footer-btn .btn-icon {
            font-size: 16px;
        }

        .footer-links .footer-btn.active {
            background: #1a4a7a;
            color: #ffffff;
            border-color: #1a4a7a;
        }

        /* ============================================
           RESPONSIVE
           ============================================ */
        @media (max-width: 992px) {
            .login-container {
                grid-template-columns: 1fr;
                border-radius: 24px 24px 0 0;
            }

            .login-brand {
                padding: 32px 28px;
                text-align: center;
            }

            .login-brand .brand-logo {
                justify-content: center;
            }

            .login-brand .brand-tagline p {
                max-width: 100%;
            }

            .login-brand .brand-features {
                display: none;
            }

            .login-form-panel {
                padding: 36px 28px;
            }

            .footer-links {
                padding: 16px;
                gap: 12px;
                border-radius: 0 0 24px 24px;
            }

            .footer-links .footer-btn {
                padding: 10px 20px;
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }

            .login-container {
                border-radius: 16px 16px 0 0;
            }

            .login-brand {
                padding: 24px 20px;
            }

            .login-brand .brand-logo .logo-icon {
                width: 54px;
                height: 54px;
            }

            .login-brand .brand-logo .logo-icon img {
                width: 40px;
                height: 40px;
            }

            .login-brand .brand-logo .logo-text h1 {
                font-size: 18px;
            }

            .login-brand .brand-tagline h2 {
                font-size: 20px;
            }

            .login-form-panel {
                padding: 28px 18px;
            }

            .login-form-panel .form-header h2 {
                font-size: 20px;
            }

            .login-form-panel .form-options {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }

            .footer-links {
                flex-direction: column;
                align-items: stretch;
                border-radius: 0 0 16px 16px;
                padding: 12px;
                gap: 10px;
            }

            .footer-links .footer-btn {
                justify-content: center;
                padding: 12px 20px;
            }
        }

        @media (max-width: 380px) {
            .login-brand .brand-tagline h2 {
                font-size: 17px;
            }

            .login-form-panel {
                padding: 20px 14px;
            }
        }
    </style>
</head>
<body>

    <div class="login-wrapper">

        <!-- ==========================================
        MAIN LOGIN CONTAINER
        ========================================== -->
        <div class="login-container">

            <!-- LEFT PANEL - BRANDING -->
            <div class="login-brand">
                <div class="brand-content">
                    <div class="brand-logo">
                        <div class="logo-icon">
                            <img src="Screenshot 2026-06-24 151209.png" alt="Local Government Document Mangement System Logo">
                        </div>
                        <div class="logo-text">
                            <h1>Local Government Document Management System</h1>
                            <div class="logo-sub">Local Government</div>
                        </div>
                    </div>

                    <div class="brand-tagline">
                        <h2>Local Government <span>Document Management</span> System</h2>
                        <p>Securely manage, track, and access district documents from any office across the district.</p>
                    </div>

                    <div class="brand-features">
                        <div class="feature-item">
                            <span class="feature-icon">&#128274;</span>
                            Secure &amp; Role-Based Access
                        </div>
                        <div class="feature-item">
                            <span class="feature-icon">&#128193;</span>
                            Centralized Document Repository
                        </div>
                        <div class="feature-item">
                            <span class="feature-icon">&#128202;</span>
                            Real-Time Tracking &amp; Audit Logs
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT PANEL - LOGIN FORM -->
            <div class="login-form-panel">
                <div class="form-header">
                    <h2>Welcome Back</h2>
                    <p>Sign in to access your documents</p>
                </div>

                <?php if($error): ?>
                    <div class="error">
                        <span class="error-icon">&#9888;</span> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <div class="input-wrap">
                            <span class="input-icon">&#128100;</span>
                            <input type="text" id="username" name="username" placeholder="Enter your username" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <span class="input-icon">&#128274;</span>
                            <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" name="remember"> Remember me
                        </label>
                        <a href="https://api.whatsapp.com/send?phone=256775225115&amp;text=Hello%2C%20I%20need%20help%20resetting%20my%20password." class="forgot-link" target="_blank" rel="noopener noreferrer">Forgot Password?</a>
                    </div>

                    <button type="submit" class="login-btn">
                        <span class="btn-icon">&#8594;</span> Sign In
                    </button>
                </form>
            </div>

        </div>

        <!-- FOOTER BUTTON LINKS -->
        <div class="footer-links">
            <a href="gallery_images.php" target="_blank" class="footer-btn active">
                <span class="btn-icon">&#128247;</span> Images
            </a>
            <a href="#" class="footer-btn" onclick="alert('&#127909; Video section coming soon! Stay tuned for district documentaries and tutorials.'); return false;">
                <span class="btn-icon">&#127909;</span> Video
            </a>
            <a href="#" class="footer-btn" onclick="alert('&#8505; Local Government Document Mangement System LOCAL GOVERNMENT\n\nLocation: Northern Region, Uganda\nHeadquarters: Gulu City\nEstablished: 1986\nPopulation: Over 500,000\nKey Sectors: Agriculture, Trade, Education, Health\n\nEmail: info@guludistrict.go.ug'); return false;">
                <span class="btn-icon">&#8505;</span> Information
            </a>
        </div>

    </div>

</body>
</html>