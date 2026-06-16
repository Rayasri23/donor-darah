<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Ayo Donor Darah</title>
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('admin/dist/img/logo.png') }}">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --base-red: #e01820;
            --dark-red: #9c0c10;
            --light-red: #ff5259;
            --text-dark: #1e293b;
            --border: #e2e8f0;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body, html {
            width: 100%;
            height: 100%;
            font-family: 'Outfit', sans-serif;
            overflow: hidden; /* Strict containment to fix page height issues */
            position: relative;
        }

        /* MASTER BACKGROUND: SOLID PROGRESSIVE GRADIENT */
        body {
            background: linear-gradient(180deg, #ed3237 0%, #b31014 100%);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* FOOLPROOF SOLID VECTOR WAVE ENGINE (Impossible to miss) */
        .wave-container {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 45%; /* Covers the bottom half clearly */
            overflow: hidden;
            line-height: 0;
            z-index: 1;
            pointer-events: none;
        }

        .wave-svg {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 200%; /* Extra wide for sliding */
            height: 100%;
            display: block;
        }

        /* Wave 1: The Deepest Movement */
        .w1 {
            fill: rgba(130, 10, 15, 0.6);
            animation: slideWave 25s linear infinite;
            z-index: 2;
        }
        /* Wave 2: Mid Flow */
        .w2 {
            fill: rgba(255, 255, 255, 0.08);
            animation: slideWave 35s linear infinite reverse;
            z-index: 3;
            bottom: 5px;
        }
        /* Wave 3: Active Top Lip */
        .w3 {
            fill: rgba(237, 50, 55, 0.5);
            animation: slideWave 20s linear infinite;
            z-index: 4;
            bottom: -10px;
        }

        @keyframes slideWave {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        /* Ambient Floating Ring for extra depth upstairs */
        .orb-glow {
            position: absolute;
            top: -150px;
            right: -100px;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            filter: blur(40px);
            z-index: 0;
            animation: floatOrb 15s infinite alternate ease-in-out;
        }

        @keyframes floatOrb {
            to { transform: translate(-30px, 30px) scale(1.1); }
        }

        /* ABSOLUTE RIGID Z-INDEX WRAPPER FOR THE CARD */
        .login-boundary {
            position: relative;
            z-index: 100; /* Sits absolute atop waves */
            width: 100%;
            max-width: 400px;
            padding: 20px;
            animation: popReveal 0.7s cubic-bezier(0.175, 0.885, 0.32, 1.1) forwards;
            opacity: 0;
            transform: scale(0.95);
        }

        @keyframes popReveal {
            to { opacity: 1; transform: scale(1); }
        }

        .card-structure {
            background: #ffffff;
            border-radius: 24px;
            padding: 50px 40px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            border-top: 6px solid #d62226;
            position: relative;
        }

        .logo-unit {
            width: 95px;
            height: auto;
            margin-bottom: 40px;
            filter: drop-shadow(0 5px 10px rgba(0,0,0,0.04));
            transition: transform 0.3s ease;
        }
        .logo-unit:hover { transform: scale(1.05); }

        .field-group {
            margin-bottom: 22px;
            text-align: left;
        }

        .field-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .field-wrap i {
            position: absolute;
            left: 20px;
            color: #94a3b8;
            font-size: 1rem;
            transition: color 0.3s;
            pointer-events: none;
        }

        .input-entry {
            width: 100%;
            padding: 16px 16px 16px 52px;
            border: 2px solid #f1f5f9;
            border-radius: 14px;
            font-family: 'Outfit', sans-serif;
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-dark);
            background: #f8fafc;
            outline: none;
            transition: all 0.3s ease;
        }

        .input-entry:focus {
            background: #ffffff;
            border-color: #ed3237;
            box-shadow: 0 0 0 4px rgba(237, 50, 55, 0.1);
        }

        .input-entry:focus + i {
            color: #ed3237;
        }

        .btn-trigger {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #ed3237 0%, #c1171b 100%);
            color: #ffffff;
            border: none;
            border-radius: 14px;
            font-family: 'Outfit', sans-serif;
            font-size: 1.05rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            box-shadow: 0 10px 20px rgba(237, 50, 55, 0.3);
            transition: all 0.3s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .btn-trigger:hover {
            box-shadow: 0 15px 30px rgba(237, 50, 55, 0.45);
            transform: translateY(-2px);
        }

        .foot-stamp {
            margin-top: 40px;
            font-size: 0.85rem;
            color: #64748b;
            font-weight: 500;
        }

        @media (max-width: 420px) {
            .card-structure { padding: 40px 25px; }
        }
    </style>
</head>
<body>

    <!-- Subtle atmospheric orb -->
    <div class="orb-glow"></div>

    <!-- 🌊 THE DEFINITIVE SOLID WAVES SYSTEM 🌊 -->
    <div class="wave-container">
        <!-- Wave 1 -->
        <svg class="wave-svg w1" viewBox="0 0 1200 120" preserveAspectRatio="none">
            <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V120H0V0C0,0,321.39,56.44,321.39,56.44Z"></path>
            <path d="M1521.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C2023.78,31,2106.67,72,2185.66,92.83c70.05,18.48,146.53,26.09,214.34,3V120H1200V0C1200,0,1521.39,56.44,1521.39,56.44Z"></path>
        </svg>
        <!-- Wave 2 -->
        <svg class="wave-svg w2" viewBox="0 0 1200 120" preserveAspectRatio="none">
            <path d="M985.66,92.83C906.67,72,823.78,31,743.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86C215,74.67,138.51,67.06,70.66,48.58c-24-6.56-46.6-15-68.16-25.53V120H1200V95.8C1132.19,118.92,1055.71,111.31,985.66,92.83Z"></path>
            <path d="M2185.66,92.83C2106.67,72,2023.78,31,1943.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86C1415,74.67,1338.51,67.06,1270.66,48.58c-24-6.56-46.6-15-68.16-25.53V120H2400V95.8C2332.19,118.92,2255.71,111.31,2185.66,92.83Z"></path>
        </svg>
        <!-- Wave 3 -->
        <svg class="wave-svg w3" viewBox="0 0 1200 120" preserveAspectRatio="none">
            <path d="M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5,73.84-4.36,147.54,16.88,218.2,35.26,69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V120H0Z"></path>
            <path d="M1200,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5,73.84-4.36,147.54,16.88,218.2,35.26,69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C2189.49,25,2313-14.29,2400,52.47V120H1200Z"></path>
        </svg>
    </div>

    <!-- THE FOCAL INTERFACE HUB -->
    <div class="login-boundary">
        <div class="card-structure">
            <img src="{{ asset('admin/dist/img/logo.png') }}" alt="Ayo Donor Darah" class="logo-unit">

            <form action="{{ route('login') }}" method="POST">
                @csrf
                
                @if ($errors->any())
                    <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; color: #991b1b; padding: 12px 16px; margin-bottom: 24px; border-radius: 8px; font-size: 0.9rem; text-align: left; display: flex; flex-direction: column; gap: 4px; box-shadow: 0 4px 6px -1px rgba(239, 68, 68, 0.1);">
                        @foreach ($errors->all() as $error)
                            <div><i class="fas fa-exclamation-circle" style="margin-right: 6px; color: #ef4444;"></i> {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="field-group">
                    <div class="field-wrap">
                        <input type="email" name="email" class="input-entry" placeholder="Alamat Email" value="{{ old('email') }}" required autofocus>
                        <i class="far fa-envelope"></i>
                    </div>
                </div>

                <div class="field-group">
                    <div class="field-wrap">
                        <input type="password" name="password" class="input-entry" placeholder="Kata Sandi" required>
                        <i class="fas fa-lock"></i>
                    </div>
                </div>

                <button type="submit" class="btn-trigger">
                    <span>Login</span>
                    <i class="fas fa-arrow-right" style="font-size: 0.9rem;"></i>
                </button>
            </form>

            <div class="foot-stamp">
                &copy; {{ date('Y') }} Ayo Donor Darah
            </div>
        </div>
    </div>

</body>
</html>
