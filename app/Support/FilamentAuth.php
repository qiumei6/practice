<?php
namespace App\Support;

class FilamentAuth
{
    public static function isAdmin(): bool
    {
        return auth()->user()?->hasAnyRole([
            'super_admin',
            'admin',
        ]);
    }
}
