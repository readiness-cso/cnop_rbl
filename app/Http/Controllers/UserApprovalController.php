<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UserApprovalController extends Controller
{
    public function index()
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can access user approval');
        }

        // Fetch all users except current user
        $users = User::where('id', '!=', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        $divisionGroups = [
            'CSO' => ['CSO'],
            'MSO' => array_map(fn(int $i): string => "MSO Regional {$i}", range(1, 7)),
            'DWS' => ['DWS'],
            'RWS' => array_map(fn(int $i): string => "RWS Regional {$i}", range(1, 7)),
            'DID' => ['DID'],
            'ED' => array_map(fn(int $i): string => "ED Regional {$i}", range(1, 7)),
            'TSEL HQ' => ['TSEL HQ'],
            'TSEL' => array_map(fn(int $i): string => "TSEL Regional {$i}", range(1, 12)),
        ];

        return view('user_approval', compact('users', 'divisionGroups'));
    }

    public function approve($id)
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can approve users');
        }

        $user = User::findOrFail($id);
        
        $user->update([
            'is_approved' => true,
            'is_rejected' => false,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'is_active' => true,
        ]);

        return back()->with('success', "User {$user->username} berhasil disetujui");
    }

    public function reject($id)
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can reject users');
        }

        $user = User::findOrFail($id);
        
        $user->update([
            'is_approved' => false,
            'is_rejected' => true,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'is_active' => false,
        ]);

        return back()->with('success', "User {$user->username} ditolak");
    }

    public function updateDivision(Request $request, $id)
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can update division');
        }

        $request->validate([
            'division' => 'required|string|max:50',
        ]);

        $user = User::findOrFail($id);
        $user->update([
            'division' => $request->division,
        ]);

        return back()->with('success', "Divisi user {$user->username} berhasil diubah.");
    }

    public function toggleStatus($id)
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can change status');
        }

        $user = User::findOrFail($id);
        $user->is_active = !$user->is_active;
        $user->save();

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "User {$user->username} berhasil {$status}.");
    }

    public function approveReset($id)
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can approve reset requests');
        }

        $user = User::findOrFail($id);
        if (!$user->pending_password_hash) {
            return back()->withErrors(['error' => 'Tidak ada permintaan reset untuk user ini.']);
        }

        $newNdaPath = $user->pending_nda_path ?: $user->nda_path;

        // Replace old NDA if new pending one exists
        if ($user->pending_nda_path && $user->nda_path && $user->pending_nda_path !== $user->nda_path) {
            $old = ltrim(str_replace('storage/', '', $user->nda_path), '/');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $user->update([
            'password_hash' => $user->pending_password_hash,
            'phone' => $user->pending_phone ?: $user->phone,
            'nda_path' => $newNdaPath,
            'pending_password_hash' => null,
            'pending_phone' => null,
            'pending_nda_path' => null,
            'pending_requested_at' => null,
        ]);

        return back()->with('success', "Permintaan reset {$user->username} disetujui.");
    }

    public function rejectReset($id)
    {
        if (Auth::user()->division !== 'CSO') {
            abort(403, 'Only CSO users can reject reset requests');
        }

        $user = User::findOrFail($id);
        if (!$user->pending_password_hash && !$user->pending_nda_path) {
            return back()->withErrors(['error' => 'Tidak ada permintaan reset untuk user ini.']);
        }

        if ($user->pending_nda_path) {
            $pending = ltrim(str_replace('storage/', '', $user->pending_nda_path), '/');
            if ($pending) {
                Storage::disk('public')->delete($pending);
            }
        }

        $user->update([
            'pending_password_hash' => null,
            'pending_phone' => null,
            'pending_nda_path' => null,
            'pending_requested_at' => null,
        ]);

        return back()->with('success', "Permintaan reset {$user->username} ditolak.");
    }
}
