<?php
// Gallery page - No login required (public)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Gallery - Local Government Document Mangement System LOCAL GOVERNMENT</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            background: #0a1628;
            padding: 30px;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: 
                radial-gradient(ellipse at 20% 50%, rgba(26, 74, 122, 0.4) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 50%, rgba(42, 82, 152, 0.3) 0%, transparent 60%);
            z-index: 0;
        }

        .gallery-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .gallery-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .gallery-header h1 {
            color: #ffffff;
            font-size: 28px;
            font-weight: 700;
        }

        .gallery-header h1 span {
            color: #f5b342;
        }

        .gallery-header .back-btn {
            padding: 10px 24px;
            background: rgba(255, 255, 255, 0.06);
            color: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .gallery-header .back-btn:hover {
            background: rgba(255, 215, 0, 0.12);
            color: #ffffff;
            border-color: rgba(255, 215, 0, 0.2);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }

        .gallery-card {
            background: rgba(255, 255, 255, 0.04);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.06);
            transition: all 0.4s ease;
        }

        .gallery-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            border-color: rgba(255, 215, 0, 0.15);
        }

        .gallery-card .image-container {
            width: 100%;
            height: 300px;
            overflow: hidden;
            background: rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .gallery-card .image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .gallery-card:hover .image-container img {
            transform: scale(1.05);
        }

        .gallery-card .image-container img.logo-img {
            object-fit: contain;
            padding: 30px;
            background: rgba(255, 255, 255, 0.03);
        }

        .gallery-card .card-info {
            padding: 20px 24px 24px;
        }

        .gallery-card .card-info h3 {
            color: #ffffff;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .gallery-card .card-info p {
            color: rgba(255, 255, 255, 0.5);
            font-size: 14px;
            margin-bottom: 12px;
        }

        .gallery-card .card-info .tag {
            display: inline-block;
            padding: 4px 14px;
            background: rgba(255, 215, 0, 0.12);
            color: #f5b342;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .gallery-card .card-info .view-link {
            display: inline-block;
            margin-top: 12px;
            padding: 8px 20px;
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .gallery-card .card-info .view-link:hover {
            background: #f5b342;
            color: #0a1628;
            border-color: #f5b342;
        }

        .gallery-footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.04);
            color: rgba(255, 255, 255, 0.25);
            font-size: 13px;
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }

            .gallery-header {
                flex-direction: column;
                gap: 16px;
                text-align: center;
            }

            .gallery-header h1 {
                font-size: 22px;
            }

            .gallery-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .gallery-card .image-container {
                height: 220px;
            }
        }

        @media (max-width: 480px) {
            .gallery-card .image-container {
                height: 180px;
            }

            .gallery-card .image-container img.logo-img {
                padding: 20px;
            }

            .gallery-card .card-info {
                padding: 16px 18px 20px;
            }
        }
    </style>
</head>
<body>

    <div class="gallery-wrapper">

        <!-- HEADER -->
        <div class="gallery-header">
            <h1>Local Government Document Mangement System <span>Image Gallery</span></h1>
            <a href="login.php" class="back-btn">← Back to Login</a>
        </div>

        <!-- GALLERY GRID -->
        <div class="gallery-grid">

            <!-- Image 1: Building -->
            <div class="gallery-card">
                <div class="image-container">
                    <img src="Screenshot 2026-06-24 151209.png" alt="Local Government Document Mangement System Headquarters Building">
                </div>
                <div class="card-info">
                    <h3>Local Government Document Mangement System Headquarters</h3>
                    <p>The main administrative building of Local Government Document Mangement System Local Government, housing key government offices and services.</p>
                    <span class="tag">🏛️ Building</span>
                    <br>
                    <a href="Screenshot 2026-06-24 151209.png" target="_blank" class="view-link">🔍 View Full Image</a>
                </div>
            </div>

            <!-- Image 2: Logo -->
            <div class="gallery-card">
                <div class="image-container" style="background: rgba(255,255,255,0.03);">
                    <img src="Screenshot 2026-06-24 151209.png" alt="Local Government Document Mangement System Logo" class="logo-img">
                </div>
                <div class="card-info">
                    <h3>Local Government Document Mangement System Official Logo</h3>
                    <p>The official emblem of Local Government Document Mangement System Local Government, representing the district's identity and heritage.</p>
                    <span class="tag">🏷️ Logo</span>
                    <br>
                    <a href="Screenshot 2026-06-24 151209.png" target="_blank" class="view-link">🔍 View Full Image</a>
                </div>
            </div>

            <!-- Image 3: Additional Building View -->
            <div class="gallery-card">
                <div class="image-container">
                    <img src="Screenshot 2026-06-24 151209.png" alt="Local Government Document Mangement System Administrative Block">
                </div>
                <div class="card-info">
                    <h3>District Administrative Block</h3>
                    <p>A view of the administrative block showcasing the modern infrastructure of Local Government Document Mangement System Local Government.</p>
                    <span class="tag">🏛️ Building</span>
                    <br>
                    <a href="Screenshot 2026-06-24 151209.png" target="_blank" class="view-link">🔍 View Full Image</a>
                </div>
            </div>

        </div>

        <div class="gallery-footer">
            Local Government Document Mangement System LOCAL GOVERNMENT &bull; Local Government Document Management System
        </div>

    </div>

</body>
</html>