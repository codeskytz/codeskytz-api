<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Codeskytz API Server</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Instrument Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #030213 0%, #0a0a0a 50%, #000000 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            width: 100%;
            text-align: center;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo-box {
            background: linear-gradient(135deg, #f53003 0%, #ff6b35 100%);
            padding: 20px 40px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(245, 48, 3, 0.3);
            display: inline-block;
        }

        .logo-box h1 {
            font-size: 3rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1;
        }

        .subtitle {
            font-size: 1.1rem;
            color: #999;
            margin-bottom: 10px;
        }

        .card {
            background: linear-gradient(135deg, #1a1a1a 0%, #0f0f0f 100%);
            border: 1px solid #333;
            border-radius: 20px;
            padding: 40px 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            margin-bottom: 30px;
        }

        .status-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 30px;
        }

        .status-dot {
            width: 12px;
            height: 12px;
            background: #22c55e;
            border-radius: 50%;
            animation: pulse 2s ease-in-out infinite;
            box-shadow: 0 0 20px rgba(34, 197, 94, 0.8);
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.6;
            }
        }

        .status-text {
            font-size: 1rem;
            color: #22c55e;
            font-weight: 600;
        }

        .uptime-section {
            background: linear-gradient(135deg, rgba(245, 48, 3, 0.1) 0%, rgba(255, 107, 53, 0.05) 100%);
            border: 1px solid rgba(245, 48, 3, 0.3);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .uptime-label {
            display: block;
            font-size: 0.85rem;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 10px;
        }

        .uptime-value {
            font-size: 3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #f53003 0%, #ff6b35 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-family: 'Courier New', monospace;
            letter-spacing: 0.05em;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: #1a1a1a;
            border: 1px solid #333;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .stat-box:hover {
            border-color: #f53003;
            background: rgba(245, 48, 3, 0.05);
            transform: translateY(-2px);
        }

        .stat-label {
            display: block;
            font-size: 0.75rem;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #fff;
        }

        .stat-value.success {
            color: #22c55e;
        }

        .button {
            background: linear-gradient(135deg, #f53003 0%, #ff6b35 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(245, 48, 3, 0.4);
        }

        .footer {
            color: #666;
            font-size: 0.9rem;
            margin-top: 20px;
        }

        .footer p {
            margin: 4px 0;
        }

        @media (max-width: 600px) {
            .logo-box h1 {
                font-size: 2rem;
            }

            .card {
                padding: 25px 20px;
            }

            .uptime-value {
                font-size: 2rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .button {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Logo -->
        <div class="logo-box">
            <h1>Codeskytz</h1>
        </div>
        <p class="subtitle">API Server</p>

        <!-- Main Card -->
        <div class="card">
            <!-- Status Indicator -->
            <div class="status-indicator">
                <div class="status-dot"></div>
                <span class="status-text">API is Running</span>
            </div>

            <!-- Uptime Section -->
            <div class="uptime-section">
                <span class="uptime-label">Server Uptime</span>
                <div class="uptime-value" id="uptime">00:00:00</div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-box">
                    <span class="stat-label">Status</span>
                    <span class="stat-value success">Active</span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">API Version</span>
                    <span class="stat-value">v1.0</span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Framework</span>
                    <span class="stat-value">Laravel</span>
                </div>
            </div>

            <!-- CTA Button -->
            <a href="/api" class="button">View API Documentation</a>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Codeskytz API Platform</p>
            <p>Ready to serve your application</p>
        </div>
    </div>

    <script>
        const startTime = Date.now();
        
        function formatUptime(seconds) {
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            const secs = Math.floor(seconds % 60);
            
            return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        }
        
        function updateUptime() {
            const elapsed = Math.floor((Date.now() - startTime) / 1000);
            document.getElementById('uptime').textContent = formatUptime(elapsed);
        }
        
        updateUptime();
        setInterval(updateUptime, 1000);
    </script>
</body>
</html>
