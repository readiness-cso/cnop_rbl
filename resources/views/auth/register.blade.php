<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun CNOP</title>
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
            width: min(100%, 1020px);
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
            font-size: clamp(24px, 4vw, 34px);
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
        input[type="password"],
        input[type="email"],
        select {
            width: 100%;
            padding: 14px 16px;
            border-radius: 14px;
            border: 1px solid rgba(15, 23, 42, 0.15);
            font-size: 15px;
            background: #fff;
            box-sizing: border-box;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-top: 14px;
        }

        .form-group {
            margin-top: 16px;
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
            margin-top: 24px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.35);
        }

        .links {
            text-align: center;
            margin-top: 16px;
            font-size: 14px;
        }

        .links a {
            color: #2563eb;
            text-decoration: none;
        }

        .help-text {
            display: block;
            font-size: 12px;
            color: #475569;
            margin-top: 4px;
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
            background: linear-gradient(140deg, #fb923c, #0ea5e9);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 24px;
        }

        @media (max-width: 700px) {
            .auth-form, .auth-brand {
                padding: 32px 24px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-form">
            <h1>Daftar akun baru</h1>
            <p>Lengkapi data berikut untuk mendapatkan akses dashboard CNOP.</p>
            
            @if ($errors->any())
                <div class="alert error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-grid">
                    <div>
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" required>
                    </div>
                    <div>
                        <label for="password">Password (min. 5 karakter)</label>
                        <input type="password" id="password" name="password" minlength="5" required>
                    </div>
                </div>
                <div class="form-grid">
                    <div>
                        <label for="full_name">Nama Lengkap</label>
                        <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required>
                    </div>
                    <div>
                        <label for="nip">NIP</label>
                        <input type="text" id="nip" name="nip" value="{{ old('nip') }}" required>
                    </div>
                </div>
                <div class="form-grid">
                    <div>
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required>
                    </div>
                    <div>
                        <label for="phone">Nomor HP</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="division">Divisi</label>
                    <select id="division" name="division" required>
                        <option value="">-- Pilih divisi --</option>
                        @foreach ($divisionGroups as $groupLabel => $groupOptions)
                            @if (count($groupOptions) === 1)
                                @php $optionValue = $groupOptions[0]; @endphp
                                <option value="{{ $optionValue }}" {{ old('division') === $optionValue ? 'selected' : '' }}>
                                    {{ $optionValue }}
                                </option>
                            @else
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach ($groupOptions as $optionValue)
                                        <option value="{{ $optionValue }}" {{ old('division') === $optionValue ? 'selected' : '' }}>
                                            {{ $optionValue }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="nda_file">Unggah NDA (PDF)</label>
                    <input type="file" id="nda_file" name="nda_file" accept="application/pdf" required>
                    <span class="help-text">Pastikan file NDA sudah ditandatangani dan berformat PDF.</span>
                </div>
                <button type="submit">Buat Akun</button>
            </form>
            <div class="links">
                Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
            </div>
        </div>
        <div class="auth-brand">
            <div class="brand-logo">FC</div>
            <h2>Dashboard Fulfillment CNOP</h2>
            <small>© {{ date('Y') }} Dashboard Fulfillment CNOP - InfraNexia</small>
        </div>
    </div>
</body>
</html>
