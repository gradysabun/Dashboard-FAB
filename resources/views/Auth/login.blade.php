<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Dashboard Accounting &amp; Budget</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('public/css/shared.css') }}">
</head>
<body class="login-page">

<div class="card login-card">
    <div class="card-body p-4 p-md-5">

        <div class="text-center mb-4">
            <img src="{{ asset('public/img/suzukifinance.png') }}" class="login-logo mb-3" alt="Logo">
            <h5 class="login-title mb-1">Dashboard Accounting &amp; Budget</h5>
            <div class="text-muted small">Please sign in to continue.</div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger py-2 small" role="alert">
                Username and Password doesn't match.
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
                            tabindex="-1" aria-label="Show password">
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
        Sufiportal V2 - Established in 2026 by IT DWH.
    </div>
</div>

<script>
    const loginForm = document.getElementById('loginForm');
    const loginButton = document.getElementById('btnLogin');
    const loginButtonLabel = loginButton.innerHTML;

    function resetLoginState() {
        loginForm.dataset.submitting = 'false';
        loginButton.disabled = false;
        loginButton.innerHTML = loginButtonLabel;
    }

    // Tampilkan / sembunyikan password
    document.getElementById('togglePassword').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';

        input.type = show ? 'text' : 'password';
        this.innerHTML = show ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
        this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });

    // Cegah kirim dua kali
    loginForm.addEventListener('submit', function (event) {
        if (loginForm.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        loginForm.dataset.submitting = 'true';
        loginButton.disabled = true;
        loginButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Checking...';
    });

    window.addEventListener('pagehide', resetLoginState);
    window.addEventListener('pageshow', resetLoginState);
</script>

</body>
</html>