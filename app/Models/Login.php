<?php

namespace App\Models;

use Illuminate\Support\Facades\Hash;

/**
 * Login Model (SEQ-001).
 * Memeriksa kredensial ke tabel users.
 */
class Login
{
    /**
     * cekDatabase(username|email, password) => statusData()
     * Identitas boleh berupa username atau email.
     * Mengembalikan User jika kredensial cocok, atau null jika tidak.
     */
    public static function cekDatabase(string $username, string $password): ?User
    {
        $user = User::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        if ($user && Hash::check($password, $user->password)) {
            return $user;
        }

        return null;
    }
}
