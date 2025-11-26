<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Dashboard CNOP</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", "Inter", system-ui, sans-serif;
            background: #0b1220;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .auth-card {
            width: min(100%, 980px);
            background: #fff;
            border-radius: 28px;
            box-shadow: 0 35px 100px rgba(15, 23, 42, 0.35);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            overflow: hidden;
        }

        .auth-form {
            padding: 48px;
        }

        .auth-brand {
            background: #f8fbff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 32px;
        }

        h1 {
            margin: 0;
            font-size: clamp(24px, 4vw, 36px);
        }

        p {
            color: #475569;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 14px 16px;
            border-radius: 14px;
            border: 1px solid rgba(15, 23, 42, 0.15);
            font-size: 15px;
        }

        .form-group {
            margin-top: 18px;
        }

        button {
            width: 100%;
            border: none;
            border-radius: 18px;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            background: #0f172a;
            color: #fff;
            margin-top: 20px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.35);
        }

        .alert {
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        .alert.error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }
        
        .brand-logo {
            width: 120px;
            height: 120px;
            border-radius: 32px;
            background: linear-gradient(140deg, #0ea5e9, #2563eb);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 24px;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-form">
            <h1>Welcome</h1>
            <p>Log in to your account to view dashboard:</p>

            @if ($errors->any())
                <div class="alert error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit">Submit</button>
            </form>
            
            <div style="text-align: center; margin-top: 16px; font-size: 14px;">
                Belum punya akun? <a href="{{ route('register') }}" style="color: #2563eb; text-decoration: none;">Daftar di sini</a>
                <br><br>
                <a href="{{ route('password.request') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">Lupa Password?</a>
            </div>

            @if (session('success'))
                <div class="alert" style="background: #d1fae5; border: 1px solid #10b981; color: #047857; margin-top: 20px;">
                    {{ session('success') }}
                    @if (session('wa_link'))
                        <div style="margin-top: 10px;">
                            <a href="{{ session('wa_link') }}" target="_blank" style="display: inline-block; background: #25D366; color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; font-weight: 600;">
                                Hubungi Admin via WhatsApp
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
        <div class="auth-brand">
            <div class="brand-logo">FC</div>
            <h2>Dashboard Fulfillment CNOP</h2>
            <small>© {{ date('Y') }} Dashboard Fulfillment CNOP - InfraNexia</small>
        </div>
    </div>
</body>
</html>
