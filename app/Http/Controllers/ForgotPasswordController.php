<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    public function submitResetRequest(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'new_password' => 'required|min:6|confirmed',
            'phone' => 'required|string',
            'nda_file' => 'required|file|mimes:pdf|max:5120',
        ], [
            'nda_file.required' => 'File NDA wajib diunggah.',
            'nda_file.mimes' => 'File NDA harus berformat PDF.',
            'nda_file.max' => 'Ukuran file NDA maksimal 5MB.',
        ]);

        $user = User::where('username', $request->username)->first();
        if (!$user) {
            return back()->withErrors(['username' => 'User tidak ditemukan.'])->withInput();
        }

        // Upload NDA
        $file = $request->file('nda_file');
        $safeUsername = preg_replace('/[^a-z0-9]+/i', '', $user->username) ?: 'user';
        $filename = sprintf('nda_reset_%s_%s.pdf', strtolower($safeUsername), uniqid());
        $path = $file->storeAs('uploads/nda', $filename, 'public');
        $publicPath = 'storage/' . $path;

        // Remove previous pending NDA if exists
        if ($user->pending_nda_path) {
            $pending = ltrim(str_replace('storage/', '', $user->pending_nda_path), '/');
            Storage::disk('public')->delete($pending);
        }

        $user->update([
            'pending_password_hash' => Hash::make($request->new_password),
            'pending_phone' => $request->phone,
            'pending_nda_path' => $publicPath,
            'pending_requested_at' => now(),
        ]);

        return back()->with('success', 'Permintaan reset dikirim. Admin akan meninjau NDA dan menyetujui reset.');
    }
}
