<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login | {{ config('app.name', 'VidyaSetu') }}</title>

    @include('partials.favicon')

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Libre+Baskerville:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --navy: #092472;
            --deep-navy: #061b5b;
            --red: #c92e3b;
            --blue: #2864d7;
            --ink: #292d2e;
            --muted: #60666b;
            --pale: #eef8fb;
            --line: #d8e1e5;
        }
        
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        
        body { 
            font-family: 'Inter', sans-serif;
            margin: 0;
            background: linear-gradient(135deg, var(--navy) 0%, var(--deep-navy) 100%);
            min-height: 100vh;
        }
        
        .login-bg {
            position: relative;
            overflow: hidden;
            min-height: 100vh;
        }
        
        .login-bg::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(201, 46, 59, 0.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            animation: float 6s ease-in-out infinite;
        }
        
        .login-bg::after {
            content: '';
            position: absolute;
            bottom: -20%;
            left: -5%;
            width: 420px;
            height: 420px;
            background: radial-gradient(circle, rgba(40, 100, 215, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            animation: float 8s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(20px); }
        }
        
        .login-wrapper {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 32px;
            animation: fadeInDown 0.6s ease;
        }
        
        .brand-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--red) 0%, #a8263a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 24px;
            font-weight: 700;
            box-shadow: 0 8px 20px rgba(201, 46, 59, 0.3);
        }
        
        .brand-text {
            color: #fff;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        
        .brand-text small {
            display: block;
            font-size: 11px;
            font-weight: 500;
            color: var(--pale);
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-top: 2px;
            opacity: 0.8;
        }
        
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 25px 60px rgba(6, 27, 91, 0.3);
            overflow: hidden;
            animation: fadeInUp 0.7s ease;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--navy) 0%, var(--deep-navy) 100%);
            padding: 40px 32px;
            text-align: center;
            position: relative;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: -20%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(201, 46, 59, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .card-header h2 {
            color: #fff;
            font-size: 28px;
            font-weight: 700;
            margin: 0 0 8px;
            position: relative;
            z-index: 1;
            letter-spacing: -0.5px;
        }
        
        .card-header p {
            color: var(--pale);
            font-size: 14px;
            margin: 0;
            position: relative;
            z-index: 1;
            opacity: 0.9;
            font-weight: 500;
        }
        
        .card-body {
            padding: 40px 32px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-input-wrapper {
            position: relative;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--line);
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: 'Inter', sans-serif;
            background: #f9fafb;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--blue);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(40, 100, 215, 0.1);
            transform: translateY(-1px);
        }
        
        .form-input::placeholder {
            color: #9ca3af;
        }
        
        .form-input:invalid:not(:placeholder-shown) {
            border-color: #ef4444;
        }
        
        .form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            font-size: 13px;
            gap: 10px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--blue);
            border-radius: 4px;
        }
        
        .checkbox-group label {
            color: var(--muted);
            cursor: pointer;
            margin: 0;
            font-weight: 500;
            user-select: none;
        }
        
        .forgot-password {
            color: #9ca3af;
            cursor: not-allowed;
            user-select: none;
            font-weight: 500;
        }
        
        .login-button {
            width: 100%;
            padding: 14px 20px;
            background: linear-gradient(135deg, var(--red) 0%, #a8263a 100%);
            color: #fff;
            border: 0;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: 0.3px;
            box-shadow: 0 4px 12px rgba(201, 46, 59, 0.2);
            text-transform: uppercase;
        }
        
        .login-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px rgba(201, 46, 59, 0.35);
        }
        
        .login-button:active {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(201, 46, 59, 0.3);
        }
        
        .login-button i {
            font-size: 16px;
        }
        
        .card-footer {
            background: #f9fafb;
            text-align: center;
            padding: 18px 32px;
            border-top: 1px solid var(--line);
            font-size: 11px;
            color: var(--muted);
            font-weight: 500;
            letter-spacing: 0.3px;
        }
        
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 24px;
            font-size: 12px;
            color: #059669;
            font-weight: 600;
        }
        
        .security-badge svg {
            width: 16px;
            height: 16px;
        }
        
        .error-box {
            background: #fef2f2;
            border-left: 4px solid var(--red);
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 24px;
            display: flex;
            gap: 12px;
            align-items: flex-start;
            animation: slideDown 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .error-box svg {
            width: 20px;
            height: 20px;
            color: var(--red);
            flex-shrink: 0;
            margin-top: 1px;
        }
        
        .error-box p {
            color: #991b22;
            font-size: 13px;
            font-weight: 600;
            margin: 0;
        }
        
        @keyframes slideDown {
            from { 
                opacity: 0; 
                transform: translateY(-12px);
            }
            to { 
                opacity: 1; 
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="login-bg">
        <div class="login-wrapper">
            <!-- Brand Badge -->
            <div class="brand-badge">
                <div class="brand-icon">
                    <i class="bi bi-mortarboard"></i>
                </div>
                <div>
                    <div class="brand-text">
                        {{ config('app.name', 'VidyaSetu') }}
                        <small>Secure Assessment Platform</small>
                    </div>
                </div>
            </div>
            
            <!-- Login Card -->
            <div class="login-card">
                <!-- Card Header -->
                <div class="card-header">
                    <h2>Welcome Back</h2>
                    <p>Secure Student Portal</p>
                </div>
                
                <!-- Card Body -->
                <div class="card-body">
                    @include('partials.session-expired-alert')

                    <!-- Error Messages -->
                    @if ($errors->any())
                        <div class="error-box">
                            <svg viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <p>{{ $errors->first() }}</p>
                        </div>
                    @endif
                    
                    <!-- Login Form -->
                    <form action="{{ route('student.login.submit') }}" method="POST" novalidate>
                        @csrf
                        
                        <!-- Email Field -->
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="form-input-wrapper">
                                <input 
                                    type="email" 
                                    name="email" 
                                    id="email" 
                                    required 
                                    autofocus 
                                    autocomplete="username"
                                    class="form-input"
                                    placeholder="student@institution.edu" 
                                    value="{{ old('email') }}">
                            </div>
                        </div>
                        
                        <!-- Password Field -->
                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <div class="form-input-wrapper">
                                <input 
                                    type="password" 
                                    name="password" 
                                    id="password" 
                                    required 
                                    autocomplete="current-password"
                                    class="form-input"
                                    placeholder="••••••••">
                            </div>
                        </div>
                        
                        <!-- Remember & Forgot -->
                        <div class="form-footer">
                            <div class="checkbox-group">
                                <input id="remember" name="remember" type="checkbox">
                                <label for="remember">Remember me</label>
                            </div>
                            <span class="forgot-password">Forgot password?</span>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="login-button">
                            <i class="bi bi-box-arrow-in-right"></i>
                            Sign In
                        </button>
                        
                        <!-- Security Badge -->
                        <div class="security-badge">
                            <svg viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Secure Connection
                        </div>
                    </form>

                    <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                        <p style="font-size: 0.875rem; font-weight: 600; color: #374151; margin-bottom: 0.75rem;">Login with Phone OTP</p>
                        <form action="{{ route('student.login.otp.verify') }}" method="POST" id="otpLoginForm">
                            @csrf
                            <div class="form-group">
                                <label for="otp_phone" class="form-label">Phone Number</label>
                                <div class="form-input-wrapper">
                                    <input type="tel" name="phone" id="otp_phone" class="form-input" placeholder="9876543210" value="{{ old('phone') }}" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" autocomplete="tel">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="otp_code" class="form-label">OTP</label>
                                <div class="form-input-wrapper" style="display:flex; gap:0.5rem;">
                                    <input type="text" name="otp" id="otp_code" class="form-input" placeholder="6-digit OTP" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code">
                                    <button type="button" id="sendOtpBtn" class="login-button" style="width:auto; padding:0 1rem; white-space:nowrap;">Send OTP</button>
                                </div>
                            </div>
                            <button type="submit" class="login-button">
                                <i class="bi bi-phone"></i>
                                Verify & Sign In
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Card Footer -->
                <div class="card-footer">
                    &copy; {{ date('Y') }} {{ config('app.name', 'VidyaSetu') }} &mdash; Secure Online Examinations
                </div>
            </div>
        </div>
    </div>
</body>
<script>
document.getElementById('sendOtpBtn')?.addEventListener('click', async function () {
    const btn = this;
    const phone = document.getElementById('otp_phone')?.value?.replace(/\D/g, '');
    if (!phone || phone.length !== 10) {
        alert('Enter a valid 10-digit phone number.');
        return;
    }
    btn.disabled = true;
    try {
        const res = await fetch('{{ route('student.login.otp.send') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ phone }),
        });
        const data = await res.json();
        if (!res.ok) {
            alert(data.message || 'Unable to send OTP.');
            return;
        }
        let message = data.message || 'OTP sent.';
        if (data.debug_otp && {{ app()->environment('local') ? 'true' : 'false' }}) {
            message += ' Dev OTP: ' + data.debug_otp;
        }
        alert(message);
        setTimeout(() => { btn.disabled = false; }, 60000);
    } catch (e) {
        alert('Unable to send OTP. Please try again.');
        btn.disabled = false;
    }
});
</script>
</html>
