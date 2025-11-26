<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard CNOP Access 2025 TestDrive</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body data-can-edit="{{ Auth::user()->division === 'CSO' ? '1' : '0' }}" data-division="{{ Auth::user()->division }}">
    <header>
        <div class="brand">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 3v18h18"/>
                <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
            </svg>
            CNOP Dashboard
        </div>
        <div style="display: flex; gap: 12px; align-items: center;">
            <div style="font-size: 13px; color: var(--text-secondary); margin-right: 8px; display: flex; flex-direction: column; align-items: flex-end;">
                <span style="font-weight: 600; color: var(--text);">{{ Auth::user()->full_name }}</span>
                <span style="font-size: 11px;">{{ Auth::user()->division }}</span>
            </div>
            
            <a href="{{ route('profile.password') }}" class="theme-toggle" title="Ganti Password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </a>

            @if (Auth::user()->division === 'CSO')
                <a href="{{ route('user.approval') }}" class="theme-toggle" title="Approval User">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    @if($pendingUserCount) 
                        <span style="position: absolute; top: -2px; right: -2px; width: 8px; height: 8px; background: #ef4444; border-radius: 50%;"></span>
                    @endif
                </a>
            @endif

            <button id="themeToggle" class="theme-toggle" title="Toggle Theme">
                <!-- Icon injected by JS -->
            </button>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="theme-toggle" title="Keluar" style="color: #ef4444; border-color: #fecaca;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                </button>
            </form>
        </div>
    </header>

    <div class="wrapper">
        <div class="hero">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                <div>
                    <h1>Dashboard Fulfillment CNOP</h1>
                    <div class="file-meta">
                        @if ($lastUpdated)
                            <span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Update: {{ $lastUpdated->format('d M Y H:i') }}
                            </span>
                        @endif
                        <span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M5 12h14M5 7h14M5 17h8"/>
                            </svg>
                            Total: {{ number_format($totalEntries) }}
                        </span>
                    </div>
                </div>
                @if (Auth::user()->division === 'CSO')
                    <div class="hero-actions">
                        <button id="btnAddRow" class="btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 5v14M5 12h14"/>
                            </svg>
                            Tambah Data
                        </button>
                        <a href="{{ route('import') }}" class="btn-secondary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            Import Data
                        </a>
                    </div>
                @endif
            </div>

            @if ($sheets->isEmpty())
                <div class="alert">Belum ada data di dalam database. Silakan import data.</div>
            @else
                <div class="summary-grid">
                    @foreach ($sheets as $sheet)
                        <div class="summary-card" data-summary-sheet="{{ $sheet->sheet_name }}">
                            <strong>{{ number_format($sheet->row_count) }}</strong>
                            <span>{{ $sheet->display_label ?? ($sheet->display_name === 'NL' ? 'Order' : $sheet->display_name) }}</span>
                        </div>
                    @endforeach
                </div>
                @if (Auth::user()->division !== 'CSO')
                    <div class="alert" style="margin-top:12px; padding: 12px; font-size: 13px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: text-bottom; margin-right: 6px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        Mode baca saja: hanya superadmin CSO yang dapat mengubah data.
                    </div>
                @endif
            @endif
        </div>

    <!-- Main Content -->
    @if ($sheets->isNotEmpty())
                <div class="sheet-tabs" style="display:none;"></div>
                @foreach ($sheets as $index => $sheet)
                    <section 
                        id="sheet-{{ $sheet->id }}" 
                        class="sheet-panel {{ $index === 0 ? 'active' : '' }}"
                        data-sheet-name="{{ $sheet->sheet_name }}"
                        data-display-name="{{ $sheet->display_label ?? ($sheet->display_name === 'NL' ? 'Order' : $sheet->display_name) }}"
                        data-scroll-sync
                    >
                        <div class="sheet-content">
                            <div class="sheet-header">
                                <div class="sheet-actions">
                                    <div class="search-box">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="11" cy="11" r="8"></circle>
                                            <path d="M21 21l-4.35-4.35"></path>
                                        </svg>
                                        <input type="text" placeholder="Cari data..." class="table-search" data-target-table="table-{{ $sheet->id }}">
                                    </div>
                                    <div class="table-filters" data-filter-target="table-{{ $sheet->id }}">
                                        <button class="filter-btn active" data-filter="ongoing">Ongoing</button>
                                        <button class="filter-btn" data-filter="issue">Issue</button>
                                        <button class="filter-btn" data-filter="oa">OA</button>
                                        <button class="filter-btn" data-filter="all">All Data</button>
                                        <button class="filter-btn" data-filter="fallout">Milestone Fallout</button>
                                    </div>
                                    <div class="sheet-meta">
                                        <span class="match-count">0 baris ditampilkan</span>
                                        <span class="total-count">Total: {{ number_format($sheet->row_count) }}</span>
                                    </div>
                                </div>
                            </div>
                    @php
                        $headers = $sheet->headers;
                        if (empty($headers)) {
                            $headers = [];
                            for ($i = 1; $i <= $sheet->column_count; $i++) {
                                $headers[] = 'Kolom ' . $i;
                            }
                        }
                    @endphp
                                <div class="table-wrapper">
                                    @php $columnCount = max(1, $sheet->column_count); @endphp
                                    <table
                                        id="table-{{ $sheet->id }}"
                                        data-column-count="{{ $columnCount }}"
                                        data-columns-meta="{{ json_encode($sheet->columns_meta) }}"
                                    >
                                        <thead>
                                            <tr>
                                                @foreach ($headers as $header)
                                                    <th>{{ $header }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody data-virtual-body="true"></tbody>
                                    </table>
                                    {{-- Empty script tag to satisfy dashboard.js for now --}}
                                    <script type="application/json" data-table-rows="table-{{ $sheet->id }}">[]</script>
                                </div>
                            </div>
                        </div>
                    </section>
                @endforeach
            @endif
    </div><!-- End Wrapper -->

    @if (Auth::user()->division === 'CSO')
        <div class="edit-modal" data-edit-modal hidden>
            <div class="edit-modal-card">
                <div class="edit-modal-header">
                    <h3>Ubah Data</h3>
                    <button type="button" class="edit-modal-close" data-edit-close>&times;</button>
                </div>
                <form data-edit-form>
                    <div class="edit-modal-body" data-edit-fields></div>
                    <div class="edit-status" data-edit-status></div>
                    <div class="edit-modal-actions">
                        <button type="button" class="btn-secondary" data-edit-cancel>Batal</button>
                        <button type="submit" class="btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Row Modal -->
        <div id="addRowModal" class="modal" style="display: none;">
            <div class="modal-content">
                <div class="edit-modal-header">
                    <h3>Tambah Data Baru</h3>
                    <button type="button" class="edit-modal-close close-modal">&times;</button>
                </div>
                <div class="edit-modal-body" id="addRowFields">
                    <!-- Fields generated by JS -->
                </div>
                <div class="edit-modal-actions">
                    <button type="button" class="btn-secondary close-modal">Batal</button>
                    <button type="button" id="btnSaveNewRow" class="btn-primary">Simpan Data</button>
                </div>
            </div>
        </div>
    @endif

    <script src="{{ asset('js/dashboard.js') }}"></script>
</body>
</html>
