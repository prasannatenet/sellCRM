
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sells CRM</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #3730a3;
            --sidebar-bg: #111827;
            --text-dark: #1e293b;
            --muted: #64748b;
            --bg: #f4f7fb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: var(--bg);
        }

        .login-wrapper {
            min-height: 100vh;
            display: flex;
        }

        .login-brand-panel {
            width: 48%;
            min-height: 100vh;
            background: linear-gradient(145deg, #111827, #1e1b4b 60%, #312e81);
            color: white;
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .login-brand-panel::before {
            content: "";
            position: absolute;
            width: 450px;
            height: 450px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 50%;
            right: -160px;
            top: -140px;
            box-shadow:
                0 0 0 50px rgba(255,255,255,.025),
                0 0 0 100px rgba(255,255,255,.025);
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 23px;
            font-weight: 700;
            letter-spacing: -.5px;
            position: relative;
        }

        .brand-icon {
            width: 44px;
            height: 44px;
            background: #6366f1;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .brand-content {
            max-width: 540px;
            position: relative;
        }

        .brand-content h1 {
            font-size: clamp(36px, 4vw, 54px);
            font-weight: 750;
            line-height: 1.15;
            letter-spacing: -1.5px;
            margin-bottom: 24px;
        }

        .brand-content h1 span {
            color: #a5b4fc;
        }

        .brand-content p {
            color: #cbd5e1;
            font-size: 17px;
            line-height: 1.8;
            max-width: 460px;
        }

        .feature-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
            margin-top: 36px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 14px;
            color: #e2e8f0;
        }

        .feature-item i {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: rgba(129, 140, 248, .16);
            color: #a5b4fc;
        }

        .brand-footer {
            font-size: 13px;
            color: #94a3b8;
            position: relative;
        }

        .login-form-panel {
            flex: 1;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
        }

        .mobile-brand {
            display: none;
            margin-bottom: 38px;
        }

        .login-heading h2 {
            font-size: 32px;
            font-weight: 750;
            color: var(--text-dark);
            letter-spacing: -1px;
            margin-bottom: 10px;
        }

        .login-heading p {
            color: var(--muted);
            margin-bottom: 32px;
        }

        .form-label {
            font-weight: 600;
            color: #334155;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .form-control {
            height: 52px;
            border: 1px solid #dbe2ea;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 15px;
            background: #fff;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, .10);
        }

        .input-group .form-control {
            border-right: 0;
        }

        .input-group .btn {
            border: 1px solid #dbe2ea;
            border-left: 0;
            border-radius: 0 10px 10px 0;
            color: #64748b;
            background: white;
        }

        .input-group .form-control:focus + .btn {
            border-color: var(--primary);
        }

        .btn-login {
            height: 52px;
            border-radius: 10px;
            background: var(--primary);
            border: none;
            color: #fff;
            font-weight: 600;
            font-size: 15px;
            transition: .2s;
        }

        .btn-login:hover {
            background: var(--primary-dark);
            color: white;
            transform: translateY(-1px);
        }

        .security-note {
            background: #eef2ff;
            border: 1px solid #e0e7ff;
            padding: 14px;
            border-radius: 10px;
            color: #475569;
            font-size: 13px;
        }

        .security-note i {
            color: var(--primary);
        }

        .login-bottom {
            color: #94a3b8;
            font-size: 13px;
            text-align: center;
            margin-top: 32px;
        }

        @media (max-width: 991px) {
            .login-brand-panel {
                display: none;
            }

            .login-form-panel {
                background: #f4f7fb;
            }

            .mobile-brand {
                display: flex;
                align-items: center;
                gap: 12px;
            }

            .mobile-brand .brand-icon {
                color: white;
            }

            .login-card {
                background: #fff;
                padding: 32px;
                border-radius: 20px;
                box-shadow: 0 10px 40px rgba(15, 23, 42, .06);
            }
        }

        @media (max-width: 576px) {
            .login-form-panel {
                padding: 20px 16px;
            }

            .login-card {
                padding: 24px 20px;
            }

            .login-heading h2 {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>

<div class="login-wrapper">

    <!-- Left branding panel -->
    <section class="login-brand-panel">
        <div class="brand-logo">
            <div class="brand-icon">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
            <span>Sells CRM</span>
        </div>

        <div class="brand-content">
            <h1>Build stronger<br>relationships.<br><span>Close more deals.</span></h1>

            <p>
                Your team's sales pipeline, customer relationships, and
                performance insights — all in one workspace.
            </p>

            <div class="feature-list">
                <div class="feature-item">
                    <i class="bi bi-people"></i>
                    <span>Manage your sales team efficiently</span>
                </div>

                <div class="feature-item">
                    <i class="bi bi-kanban"></i>
                    <span>Track every lead and opportunity</span>
                </div>

                <div class="feature-item">
                    <i class="bi bi-bar-chart"></i>
                    <span>Monitor performance in real time</span>
                </div>
            </div>
        </div>

        <div class="brand-footer">
            &copy; {{ date('Y') }} Sells CRM. All rights reserved.
        </div>
    </section>

    <!-- Right login panel -->
    <section class="login-form-panel">
        <div class="login-card">

            <!-- Mobile brand -->
            <div class="mobile-brand">
                <div class="brand-icon">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <span class="fw-bold fs-4 text-dark">Sells CRM</span>
            </div>

            <div class="login-heading">
                <h2>Welcome back 👋</h2>
                <p>Enter your credentials to access your workspace.</p>
            </div>

            <!-- Session status -->
            @if (session('status'))
                <div class="alert alert-success">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Validation errors -->
            @if ($errors->any())
                <div class="alert alert-danger">
                    <div class="fw-semibold mb-1">Login failed</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Login form -->
            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-4">
                    <label for="email" class="form-label">Email address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="name@company.com"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>

                    <div class="input-group">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            class="btn"
                            type="button"
                            id="togglePassword"
                            aria-label="Toggle password visibility"
                        >
                            <i class="bi bi-eye" id="passwordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            class="form-check-input"
                            id="remember"
                            name="remember"
                            value="1"
                        >
                        <label class="form-check-label small text-secondary" for="remember">
                            Remember me
                        </label>
                    </div>

                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}"
                           class="small text-decoration-none fw-semibold"
                           style="color: var(--primary)">
                            Forgot password?
                        </a>
                    @endif
                </div>

                <button type="submit" class="btn btn-login w-100">
                    Sign in <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>

            <div class="security-note mt-4">
                <i class="bi bi-shield-lock-fill me-2"></i>
                Your account is protected. Access is restricted to authorized team members.
            </div>

            <div class="login-bottom">
                Secure access to your sales workspace
            </div>
        </div>
    </section>
</div>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const passwordIcon = document.getElementById('passwordIcon');

    togglePassword.addEventListener('click', function () {
        const isPassword = passwordInput.type === 'password';

        passwordInput.type = isPassword ? 'text' : 'password';
        passwordIcon.classList.toggle('bi-eye', !isPassword);
        passwordIcon.classList.toggle('bi-eye-slash', isPassword);
    });
</script>

</body>
</html>
