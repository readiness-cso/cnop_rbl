<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ganti Password - Dashboard CNOP</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body class="page-shell">
    <div class="page-top">
        <div class="wrapper content-narrow">
            <div class="page-bar">
                <div class="user-id">
                    <span class="user-name">{{ Auth::user()->full_name }}</span>
                    <span class="user-meta">{{ Auth::user()->division }}</span>
                </div>
                <div class="page-actions">
                    <a class="ghost-link" href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="ghost-link danger" type="submit">Keluar</button>
                    </form>
                </div>
            </div>

            <div class="page-hero-block">
                <h1>Ganti Password</h1>
                <p>Perbarui kata sandi akun Anda secara berkala untuk keamanan maksimal.</p>
                <div class="pill-row">
                    <span class="pill invert">Minimal 6 karakter</span>
                    <span class="pill invert">Campurkan huruf & angka</span>
                    <span class="pill invert">Hindari kata yang mudah ditebak</span>
                </div>
            </div>
        </div>
    </div>

    <main class="page-main">
        <div class="wrapper content-narrow">
            <div class="section-card">
                <div class="section-heading">
                    <div>
                        <h2>Ubah Password</h2>
                        <p>Masukkan password lama dan buat password baru yang lebih kuat.</p>
                    </div>
                </div>

                @if (session('success'))
                    <div class="notice success">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="notice error">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form class="stack" method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    
                    <div class="form-field">
                        <label for="current_password">Password Lama</label>
                        <input 
                            id="current_password"
                            class="input-control"
                            type="password" 
                            name="current_password" 
                            required
                        >
                    </div>

                    <div class="form-field">
                        <label for="new_password">Password Baru</label>
                        <input 
                            id="new_password"
                            class="input-control"
                            type="password" 
                            name="new_password" 
                            required
                        >
                        <p class="hint">Gunakan minimal 6 karakter dengan kombinasi huruf besar, kecil, dan angka.</p>
                    </div>

                    <div class="form-field">
                        <label for="new_password_confirmation">Konfirmasi Password Baru</label>
                        <input 
                            id="new_password_confirmation"
                            class="input-control"
                            type="password" 
                            name="new_password_confirmation" 
                            required
                        >
                    </div>

                    <div class="actions-row">
                        <button class="btn-primary btn-wide" type="submit">
                            Simpan Password Baru
                        </button>
                        <span class="hint">Simpan password Anda di tempat aman dan jangan bagikan ke siapa pun.</span>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
