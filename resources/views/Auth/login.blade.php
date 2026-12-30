<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Dashboard Accounting &amp; Budget</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(180deg, #003f88 0%, #00509d 60%, #d62828 100%);
        }
        .login-card { width: 100%; max-width: 400px; border: 0; border-radius: 14px; box-shadow: 0 10px 30px rgba(0, 0, 0, .25); }
        .login-logo { max-width: 160px; }
        .login-title { color: #003f88; font-weight: 700; }
        .btn-login { background: #003f88; border-color: #003f88; font-weight: 600; }
        .btn-login:hover { background: #00509d; border-color: #00509d; }
    </style>
</head>
<body>

<div class="card login-card">
    <div class="card-body p-4 p-md-5">

        <div class="text-center mb-4">
            <img src="{{ asset('public/img/suzukifinance.png') }}" class="login-logo mb-3" alt="Logo">
            <h5 class="login-title mb-1">Dashboard Accounting &amp; Budget</h5>
            <div class="text-muted small">Silakan login untuk melanjutkan</div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('auth.authenticate') }}" id="loginForm">
            @csrf

            <div class="mb-3">
                <label for="username" class="form-label fw-semibold">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" id="username" name="username" class="form-control"
                           value="{{ old('username') }}" autocomplete="username" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="password" name="password" class="form-control"
                           autocomplete="current-password" required>
                    <button type="button" class="btn btn-outline-secondary" id="togglePassword"
                            tabindex="-1" aria-label="Tampilkan password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-login w-100" id="btnLogin">
                <i class="fa-solid fa-right-to-bracket me-1"></i>Login
            </button>
        </form>
    </div>

    <div class="card-footer bg-transparent border-0 text-center text-muted small pb-3">
        Sufiportal-V2 est 2026 by it dwh
    </div>
</div>

<script>
    // Tampilkan / sembunyikan password
    document.getElementById('togglePassword').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';

        input.type = show ? 'text' : 'password';
        this.innerHTML = show ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    });

    // Cegah kirim dua kali
    document.getElementById('loginForm').addEventListener('submit', function () {
        const btn = document.getElementById('btnLogin');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memeriksa...';
    });
</script>

</body>
</html>