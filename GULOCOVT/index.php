<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Local Government Document Management System">
    <title>Welcome - Local Government Document Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #10243e;
            --muted: #63748a;
            --blue: #1769aa;
            --blue-dark: #0a3157;
            --gold: #f4b942;
            --paper: #f4f7fa;
            --line: #dce5ee;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            background: var(--paper);
            color: var(--ink);
            font-family: 'DM Sans', sans-serif;
        }

        .page {
            min-height: 100vh;
            display: grid;
            grid-template-rows: auto 1fr auto;
            overflow: hidden;
            position: relative;
        }

        .page::before {
            content: '';
            position: absolute;
            width: 52vw;
            height: 52vw;
            max-width: 760px;
            max-height: 760px;
            right: -16vw;
            top: -22vw;
            border: 1px solid rgba(23, 105, 170, 0.14);
            border-radius: 50%;
            box-shadow: 0 0 0 42px rgba(23, 105, 170, 0.035), 0 0 0 84px rgba(23, 105, 170, 0.025);
            pointer-events: none;
        }

        header {
            width: min(1180px, calc(100% - 48px));
            margin: 0 auto;
            padding: 28px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            z-index: 1;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 18px;
            color: var(--ink);
            text-decoration: none;
        }

        .brand-mark {
            width: 64px;
            height: 64px;
            padding: 8px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            object-fit: contain;
        }

        .brand-name {
            max-width: 360px;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 20px;
            font-weight: 700;
            line-height: 1.15;
        }

        .brand-subtitle {
            margin-top: 4px;
            color: var(--muted);
            font-size: 11px;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        .header-link {
            color: var(--blue-dark);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .header-link:hover {
            color: var(--blue);
        }

        main {
            width: min(1180px, calc(100% - 48px));
            margin: 0 auto;
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(320px, 0.9fr);
            gap: clamp(48px, 8vw, 120px);
            align-items: center;
            padding: 52px 0 88px;
            position: relative;
            z-index: 1;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: var(--blue);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: '';
            width: 26px;
            height: 2px;
            background: var(--gold);
        }

        h1 {
            max-width: 700px;
            margin-top: 20px;
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(42px, 6vw, 76px);
            line-height: 0.98;
            letter-spacing: -1.5px;
        }

        h1 span {
            color: var(--blue);
        }

        .intro {
            max-width: 570px;
            margin-top: 26px;
            color: var(--muted);
            font-size: 18px;
            line-height: 1.7;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 24px;
            margin-top: 36px;
            flex-wrap: wrap;
        }

        .login-button {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 15px 22px;
            border-radius: 7px;
            background: var(--blue-dark);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 10px 24px rgba(10, 49, 87, 0.2);
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .login-button:hover {
            background: var(--blue);
            transform: translateY(-2px);
        }

        .login-button::after {
            content: '\2192';
            font-size: 20px;
            line-height: 0;
        }

        .gallery-link {
            color: var(--blue-dark);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border-bottom: 1px solid var(--gold);
            padding-bottom: 4px;
        }

        .gallery-link:hover {
            color: var(--blue);
        }

        .feature-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            max-width: 680px;
            margin-top: 78px;
        }

        .feature {
            padding-top: 16px;
            border-top: 2px solid var(--line);
        }

        .feature strong {
            display: block;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 15px;
        }

        .feature p {
            margin-top: 7px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .welcome-panel {
            min-height: 430px;
            padding: 34px;
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 18px;
            background: linear-gradient(145deg, #0a3157 0%, #1769aa 100%);
            color: #fff;
            box-shadow: 0 24px 50px rgba(10, 49, 87, 0.18);
            position: relative;
            overflow: hidden;
        }

        .welcome-panel::after {
            content: '';
            position: absolute;
            width: 230px;
            height: 230px;
            right: -92px;
            bottom: -92px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            box-shadow: 0 0 0 28px rgba(255, 255, 255, 0.04), 0 0 0 56px rgba(255, 255, 255, 0.03);
        }

        .panel-label {
            color: #f9cf74;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .welcome-panel h2 {
            max-width: 350px;
            margin-top: 104px;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 34px;
            line-height: 1.1;
        }

        .welcome-panel p {
            max-width: 330px;
            margin-top: 18px;
            color: rgba(255, 255, 255, 0.72);
            font-size: 15px;
            line-height: 1.7;
        }

        .panel-rule {
            width: 64px;
            height: 3px;
            margin-top: 30px;
            background: var(--gold);
        }

        footer {
            width: min(1180px, calc(100% - 48px));
            margin: 0 auto;
            padding: 20px 0 28px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 12px;
            position: relative;
            z-index: 1;
        }

        @media (max-width: 800px) {
            header, main, footer {
                width: min(100% - 32px, 620px);
            }

            header {
                padding: 20px 0;
            }

            main {
                grid-template-columns: 1fr;
                padding: 44px 0 64px;
            }

            .feature-list {
                margin-top: 52px;
            }

            .welcome-panel {
                min-height: 330px;
            }

            .welcome-panel h2 {
                margin-top: 70px;
            }
        }

        @media (max-width: 480px) {
            .header-link {
                display: none;
            }

            .brand {
                gap: 12px;
            }

            .brand-mark {
                width: 54px;
                height: 54px;
            }

            .brand-name {
                max-width: 250px;
                font-size: 16px;
            }

            h1 {
                font-size: 43px;
            }

            .intro {
                font-size: 16px;
            }

            .feature-list {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .welcome-panel {
                padding: 26px;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <header>
            <a class="brand" href="index.php" aria-label="Local Government Document Management System home">
                <img class="brand-mark" src="Screenshot 2026-06-24 151209.png" alt="">
                <span>
                    <span class="brand-name">Local Government Document Management System</span>
                    <span class="brand-subtitle">Secure document services</span>
                </span>
            </a>
            <a class="header-link" href="login.php">Sign in to the system</a>
        </header>

        <main>
            <section>
                <div class="eyebrow">Welcome to the system</div>
                <h1>Documents, <span>organized.</span></h1>
                <p class="intro">A secure digital workspace for managing, finding, tracking, and accessing local government documents from one central place.</p>
                <div class="actions">
                    <a class="login-button" href="login.php">Continue to login</a>
                    <a class="gallery-link" href="gallery_images.php">View gallery</a>
                </div>

                <div class="feature-list">
                    <div class="feature">
                        <strong>Secure access</strong>
                        <p>Role-based access keeps documents available to the right people.</p>
                    </div>
                    <div class="feature">
                        <strong>One repository</strong>
                        <p>Keep important files centralized and easy to retrieve.</p>
                    </div>
                    <div class="feature">
                        <strong>Clear tracking</strong>
                        <p>Follow document activity with useful audit records.</p>
                    </div>
                </div>
            </section>

            <aside class="welcome-panel">
                <div class="panel-label">Document services</div>
                <h2>Ready when your office is.</h2>
                <p>Sign in to upload documents, search the repository, review notifications, and manage your workspace.</p>
                <div class="panel-rule"></div>
            </aside>
        </main>

        <footer>&copy; <?php echo date('Y'); ?> Local Government Document Management System</footer>
    </div>
</body>
</html>
