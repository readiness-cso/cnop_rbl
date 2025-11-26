<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Import Data - Dashboard CNOP</title>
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
                <h1>Import Data (Excel / CSV)</h1>
                <p>Unggah file Excel (.xlsx) atau CSV (.csv) dengan header di baris pertama untuk memperbarui data dashboard.</p>
                <div class="pill-row">
                    <span class="pill invert">Format: .xlsx / .csv</span>
                    <span class="pill invert">Maks. 50 MB</span>
                    <span class="pill invert">Header wajib</span>
                </div>
            </div>
        </div>
    </div>

    <main class="page-main">
        <div class="wrapper content-narrow">
            <div class="section-card">
                <div class="section-heading">
                    <div>
                        <h2>Unggah File</h2>
                        <p>Pastikan file sesuai format; data lama akan tergantikan.</p>
                    </div>
                    <div class="mini-kpi">
                        <div class="item"><span>Format</span><strong>Excel / CSV</strong></div>
                        <div class="item"><span>Overwrite</span><strong>Ya</strong></div>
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

                <form class="stack" method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="form-field">
                        <label for="import_file">Pilih File (Excel / CSV)</label>
                        <div class="upload-box">
                            <input 
                                id="import_file"
                                class="input-control"
                                type="file" 
                                name="import_file" 
                                accept=".xlsx,.xls,.csv"
                                required
                            >
                        </div>
                        <p class="hint">Format didukung: .xlsx, .xls, .csv (maks. 50MB). Pastikan header berada di baris pertama.</p>
                    </div>

                    <div class="actions-row">
                        <button class="btn-primary btn-wide" type="submit">
                            Upload dan Import Data
                        </button>
                        <span class="hint">Proses impor untuk file besar mungkin memakan waktu beberapa menit.</span>
                    </div>
                </form>

                <div class="aside-list" style="margin-top: 16px;">
                    <h4>Catatan Penting</h4>
                    <ul>
                        <li>Gunakan format Excel (.xlsx) atau CSV standar.</li>
                        <li>Header wajib ada di baris pertama.</li>
                        <li>Data lama akan diganti dengan data baru dari file.</li>
                        <li>Jaga koneksi stabil hingga proses selesai.</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
