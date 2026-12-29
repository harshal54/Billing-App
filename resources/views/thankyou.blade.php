<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset Successful</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(-10px) rotate(-1deg); }
        }

        .container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 50px 40px;
            border-radius: 24px;
            box-shadow:
                0 20px 40px rgba(0, 0, 0, 0.1),
                0 1px 3px rgba(0, 0, 0, 0.05),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
            max-width: 480px;
            width: 100%;
            text-align: center;
            position: relative;
            z-index: 1;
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

        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            box-shadow: 0 12px 24px rgba(16, 185, 129, 0.3);
            position: relative;
            /* animation: checkmark 1s ease-in-out 0.5s both; */
        }

        /* @keyframes checkmark {
            0% {
                transform: scale(0);
                opacity: 0;
            }
            50% {
                transform: scale(1.2);
                opacity: 1;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        } */

        .success-icon::before {
            content: '✓';
            color: white;
            font-size: 36px;
            font-weight: bold;
            animation: checkPop 0.6s ease-in-out 1s both;
        }

        /* @keyframes checkPop {
            0% {
                transform: scale(0) rotate(0deg);
                opacity: 0;
            }
            50% {
                transform: scale(1.3) rotate(10deg);
                opacity: 1;
            }
            100% {
                transform: scale(1) rotate(0deg);
                opacity: 1;
            }
        } */

        .success-icon::after {
            content: '';
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            border: 2px solid rgba(16, 185, 129, 0.3);
            border-radius: 50%;
            animation: ripple 2s ease-out infinite;
        }

        /* @keyframes ripple {
            0% {
                transform: scale(1);
                opacity: 1;
            }
            100% {
                transform: scale(1.5);
                opacity: 0;
            }
        } */

        h2 {
            color: #065f46;
            margin-bottom: 16px;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: -0.025em;
            animation: fadeInUp 0.8s ease-out 0.3s both;
        }

        /* @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        } */

        .subtitle {
            color: #047857;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 24px;
            animation: fadeInUp 0.8s ease-out 0.5s both;
        }

        .message {
            font-size: 16px;
            color: #374151;
            line-height: 1.6;
            margin-bottom: 32px;
            background: rgba(16, 185, 129, 0.05);
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #10b981;
            animation: fadeInUp 0.8s ease-out 0.7s both;
        }

        .actions {
            display: flex;
            flex-direction: column;
            gap: 16px;
            animation: fadeInUp 0.8s ease-out 0.9s both;
        }

        .btn {
            padding: 16px 32px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(16, 185, 129, 0.4);
        }

        .btn-secondary {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
            border: 2px solid rgba(16, 185, 129, 0.2);
        }

        .btn-secondary:hover {
            background: rgba(16, 185, 129, 0.15);
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(16, 185, 129, 0.2);
        }

        .security-tips {
            margin-top: 32px;
            padding: 20px;
            background: rgba(59, 130, 246, 0.05);
            border-radius: 12px;
            border-left: 4px solid #3b82f6;
            text-align: left;
            animation: fadeInUp 0.8s ease-out 1.1s both;
        }

        .security-tips h3 {
            color: #1e40af;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .security-tips h3::before {
            content: '🛡️';
        }

        .security-tips ul {
            color: #374151;
            font-size: 14px;
            line-height: 1.5;
            padding-left: 20px;
        }

        .security-tips li {
            margin-bottom: 8px;
        }

        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background: #10b981;
            animation: confetti-fall 3s linear infinite;
        }

        .confetti:nth-child(1) { left: 10%; animation-delay: 0s; background: #10b981; }
        .confetti:nth-child(2) { left: 20%; animation-delay: 0.5s; background: #f59e0b; }
        .confetti:nth-child(3) { left: 30%; animation-delay: 1s; background: #ef4444; }
        .confetti:nth-child(4) { left: 40%; animation-delay: 1.5s; background: #8b5cf6; }
        .confetti:nth-child(5) { left: 50%; animation-delay: 2s; background: #06b6d4; }
        .confetti:nth-child(6) { left: 60%; animation-delay: 0.3s; background: #10b981; }
        .confetti:nth-child(7) { left: 70%; animation-delay: 0.8s; background: #f59e0b; }
        .confetti:nth-child(8) { left: 80%; animation-delay: 1.3s; background: #ef4444; }
        .confetti:nth-child(9) { left: 90%; animation-delay: 1.8s; background: #8b5cf6; }

        @keyframes confetti-fall {
            0% {
                transform: translateY(-100vh) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(100vh) rotate(720deg);
                opacity: 0;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 40px 30px;
                margin: 10px;
            }

            h2 {
                font-size: 28px;
            }

            .success-icon {
                width: 70px;
                height: 70px;
            }

            .success-icon::before {
                font-size: 30px;
            }

            .actions {
                gap: 12px;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <center>
            <img src="{{ asset('assets/images/sidebarlogo.svg') }}" alt="logo" style="width: 100px;" width="70px">
        </center>

        <h2>Success!</h2>
        <div class="subtitle">Password Reset Complete</div>

        <div class="message">
            {{ session('message') }}
        </div>
    </div>
</body>
</html>
