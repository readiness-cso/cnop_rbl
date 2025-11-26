<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'password_hash',
        'full_name',
        'email',
        'nip',
        'phone',
        'division',
        'nda_path',
        'is_approved',
        'is_rejected',
        'is_active',
        'pending_password_hash',
        'pending_phone',
        'pending_nda_path',
        'pending_requested_at',
        'approved_at',
        'approved_by',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
        'pending_password_hash',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password_hash' => 'hashed',
        'is_approved' => 'boolean',
        'is_rejected' => 'boolean',
        'is_active' => 'boolean',
        'pending_requested_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }
}
