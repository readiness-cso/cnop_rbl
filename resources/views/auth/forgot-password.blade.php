<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password - Dashboard CNOP</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", "Inter", system-ui, sans-serif;
            background: radial-gradient(circle at 20% 20%, rgba(14,165,233,0.08), transparent 35%), #0b1220;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .auth-card {
            width: min(100%, 520px);
            background: #0f172a;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 24px;
            box-shadow: 0 35px 80px rgba(0,0,0,0.45);
            padding: 32px;
            color: #e2e8f0;
        }

        h1 {
            margin: 0 0 12px 0;
            font-size: 26px;
        }

        p {
            color: #cbd5e1;
            line-height: 1.6;
            margin-bottom: 18px;
        }

        .hint {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 8px;
        }

        .form-grid {
            display: grid;
            gap: 12px;
            margin-top: 12px;
        }

        label {
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
        }

        input, select {
            width: 100%;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid rgba(226,232,240,0.2);
            background: rgba(15,23,42,0.6);
            color: #e2e8f0;
            font-size: 14px;
        }

        input:focus, select:focus {
            outline: 2px solid rgba(59,130,246,0.4);
        }

        .actions {
            margin-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        button {
            background: linear-gradient(120deg, #0ea5e9, #2563eb);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 12px 30px rgba(37,99,235,0.35);
        }

        .back-link {
            display: inline-block;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 14px;
            margin-top: 4px;
        }

        .status {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 12px;
            font-size: 14px;
        }
        .status.success { background: rgba(22,163,74,0.15); color: #bbf7d0; border: 1px solid rgba(34,197,94,0.4); }
        .status.error { background: rgba(239,68,68,0.1); color: #fecaca; border: 1px solid rgba(248,113,113,0.35); }
    </style>
</head>
<body>
    <div class="auth-card">
        <h1>Lupa Password</h1>
        <p>Reset dilakukan lewat approval admin. Upload NDA terbaru dan password baru akan dipasang setelah disetujui.</p>

        @if(session('success'))
            <div class="status success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="status error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.request.submit') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-grid">
                <div>
                    <label for="username">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" required autocomplete="off">
                </div>
                <div>
                    <label for="phone">Nomor HP</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" required autocomplete="off">
                </div>
                <div>
                    <label for="new_password">Password Baru</label>
                    <input id="new_password" type="password" name="new_password" required>
                </div>
                <div>
                    <label for="new_password_confirmation">Konfirmasi Password Baru</label>
                    <input id="new_password_confirmation" type="password" name="new_password_confirmation" required>
                </div>
                <div>
                    <label for="nda_file">Upload NDA (PDF)</label>
                    <input id="nda_file" type="file" name="nda_file" accept="application/pdf" required>
                    <div class="hint">Wajib unggah NDA terbaru (maks 5MB). Permintaan akan menunggu approval.</div>
                </div>
            </div>
            <div class="actions">
                <button type="submit">Kirim Permintaan Reset</button>
                <a href="{{ route('login') }}" class="back-link">Kembali ke halaman login</a>
            </div>
        </form>
    </div>
</body>
</html>
