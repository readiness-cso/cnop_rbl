<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Approval - Dashboard CNOP</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <style>
        .approval-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 28px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }
        .back-link {
            color: #64748b;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
            overflow-x: auto;
            border: 1px solid #e2e8f0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
            vertical-align: middle;
            line-height: 1.4;
        }
        th {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            font-weight: 600;
            color: #475569;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            position: sticky;
            top: 0;
            z-index: 2;
        }
        tr:last-child td {
            border-bottom: none;
        }
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending { background: #fff7ed; color: #c2410c; }
        .status-approved { background: #f0fdf4; color: #15803d; }
        .status-rejected { background: #fef2f2; color: #b91c1c; }
        .status-inactive { background: #f1f5f9; color: #475569; }

        .btn-group {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .cell-name {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 160px;
        }
        .cell-meta {
            color: #64748b;
            font-size: 12px;
            white-space: nowrap;
        }
        .cell-small {
            white-space: nowrap;
        }
        .cell-actions {
            white-space: nowrap;
        }
        .btn-sm {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-block;
        }
        .btn-approve { background: #10b981; color: white; }
        .btn-reject { background: #ef4444; color: white; }
        .btn-edit { background: #3b82f6; color: white; }
        .btn-toggle { background: #64748b; color: white; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .modal-content {
            background: white;
            padding: 24px;
            border-radius: 12px;
            width: 400px;
        }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input { width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="approval-container">
        <div class="header">
            <div>
                <a href="{{ route('dashboard') }}" class="back-link">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Kembali ke Dashboard
                </a>
                <h1 style="margin: 16px 0 0 0; font-size: 24px;">Kelola User</h1>
            </div>
        </div>

        @if(session('success'))
            <div style="background: #dcfce7; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 24px;">
                {{ session('success') }}
            </div>
        @endif

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Nama / Username</th>
                        <th style="width: 110px;">NIP</th>
                        <th style="width: 180px;">Email</th>
                        <th style="width: 140px;">No. HP</th>
                        <th>Divisi</th>
                        <th style="width: 110px;">NDA Daftar</th>
                        <th style="width: 120px;">NDA Reset</th>
                        <th style="width: 130px;">Permintaan Reset</th>
                        <th style="width: 130px;">Tanggal Daftar</th>
                        <th style="width: 120px;">Status</th>
                        <th style="width: 240px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td class="cell-name">
                                <div style="font-weight: 700;">{{ $user->full_name }}</div>
                                <div class="cell-meta">{{ $user->username }}</div>
                            </td>
                            <td class="cell-small">{{ $user->nip ?? '-' }}</td>
                            <td class="cell-small">{{ $user->email ?? '-' }}</td>
                            <td class="cell-small">{{ $user->phone ?? '-' }}</td>
                            <td class="cell-small">{{ $user->division ?? '-' }}</td>
                            <td class="cell-small">
                                @if($user->nda_path)
                                    <a href="{{ asset($user->nda_path) }}" target="_blank" style="color: #3b82f6; text-decoration: none;">
                                        Lihat File
                                    </a>
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td class="cell-small">
                                @if($user->pending_nda_path)
                                    <a href="{{ asset($user->pending_nda_path) }}" target="_blank" style="color: #3b82f6; text-decoration: none;">
                                        NDA Reset
                                    </a>
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td class="cell-small">
                                @if($user->pending_requested_at)
                                    <span class="status-badge status-pending">Menunggu</span><br>
                                    <small style="color:#475569;">{{ \Carbon\Carbon::parse($user->pending_requested_at)->format('d M Y H:i') }}</small>
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td class="cell-small">{{ $user->created_at->format('d M Y H:i') }}</td>
                            <td class="cell-small">
                                @if(!$user->is_active)
                                    <span class="status-badge status-inactive">Nonaktif</span>
                                @elseif($user->is_approved)
                                    <span class="status-badge status-approved">Disetujui</span>
                                @elseif($user->is_rejected)
                                    <span class="status-badge status-rejected">Ditolak</span>
                                @else
                                    <span class="status-badge status-pending">Menunggu</span>
                                @endif
                            </td>
                            <td class="cell-actions">
                                <div class="btn-group">
                                    @if(!$user->is_approved && !$user->is_rejected)
                                        <form action="{{ route('user.approve', $user->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn-sm btn-approve">Setujui</button>
                                        </form>
                                        <form action="{{ route('user.reject', $user->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn-sm btn-reject">Tolak</button>
                                        </form>
                                    @else
                                        <button type="button" class="btn-sm btn-edit" onclick="openEditModal({{ $user->id }}, '{{ $user->division }}')">
                                            Ubah Divisi
                                        </button>
                                        <form action="{{ route('user.toggle-status', $user->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn-sm btn-toggle">
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($user->pending_password_hash || $user->pending_requested_at)
                                        <form action="{{ route('user.reset-approve', $user->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn-sm btn-approve">Setujui Reset</button>
                                        </form>
                                        <form action="{{ route('user.reset-reject', $user->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn-sm btn-reject">Tolak Reset</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: #64748b; padding: 32px;">
                                Tidak ada data user.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Division Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-top: 0;">Ubah Divisi</h3>
            <form id="editForm" method="POST">
                @csrf
                <div class="form-group">
                    <label>Divisi Baru</label>
                    <select name="division" id="divisionInput" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px;">
                        <option value="">-- Pilih divisi --</option>
                        @foreach ($divisionGroups as $groupLabel => $groupOptions)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($groupOptions as $optionValue)
                                    <option value="{{ $optionValue }}">
                                        {{ $optionValue }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn-sm btn-toggle" onclick="closeEditModal()">Batal</button>
                    <button type="submit" class="btn-sm btn-approve">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('editModal');
        const form = document.getElementById('editForm');
        const input = document.getElementById('divisionInput');

        function openEditModal(userId, currentDivision) {
            form.action = `/user-approval/${userId}/division`;
            input.value = currentDivision;
            modal.style.display = 'flex';
        }

        function closeEditModal() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>
