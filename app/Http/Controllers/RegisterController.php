<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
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

        return view('auth.register', compact('divisionGroups'));
    }

    public function register(Request $request)
    {
        $request->validate([
            'username' => 'required|unique:users,username',
            'full_name' => 'required',
            'email' => 'required|email',
            'nip' => 'required',
            'phone' => 'required',
            'division' => 'required',
            'password' => 'required|min:5',
            'nda_file' => 'required|file|mimes:pdf|max:5120', // 5MB max
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah terdaftar.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'nip.required' => 'NIP wajib diisi.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'division.required' => 'Divisi wajib dipilih.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 5 karakter.',
            'nda_file.required' => 'File NDA wajib diunggah.',
            'nda_file.mimes' => 'File NDA harus berformat PDF.',
            'nda_file.max' => 'Ukuran file NDA maksimal 5MB.',
        ]);

        try {
            // Handle File Upload
            $file = $request->file('nda_file');
            $safeUsername = preg_replace('/[^a-z0-9]+/i', '', $request->username) ?: 'user';
            $filename = sprintf('nda_%s_%s.pdf', strtolower($safeUsername), uniqid());
            
            // Store in public/uploads/nda to match legacy path structure if possible, 
            // or use Laravel's storage system. Let's use Laravel's public disk.
            $path = $file->storeAs('uploads/nda', $filename, 'public');

            // Create User
            $user = User::create([
                'username' => $request->username,
                'password_hash' => Hash::make($request->password),
                'full_name' => $request->full_name,
                'email' => $request->email,
                'nip' => $request->nip,
                'phone' => $request->phone,
                'division' => $request->division,
                'nda_path' => 'storage/' . $path, // Accessible via public link
                'is_approved' => 0,
                'is_rejected' => 0,
                'is_active' => 1,
            ]);

            // WhatsApp Link
            $waMessage = rawurlencode(sprintf('Tolong Approve User Berikut : %s (%s) Terima Kasih', $request->username, $request->division));
            $waLink = 'https://wa.me/6281338833443?text=' . $waMessage;

            return redirect()->route('login')->with([
                'success' => 'Akun berhasil dibuat. Silakan login dan hubungi admin untuk approval.',
                'wa_link' => $waLink
            ]);

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal mendaftar: ' . $e->getMessage()])->withInput();
        }
    }
}
