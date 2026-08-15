<?php

namespace App\Support;

use Illuminate\Http\Request;

final class ThrottleKey
{
    public static function authenticatedUserOrIp(Request $request, string $prefix): string
    {
        $user = $request->attributes->get('auth_user');
        if ($user !== null && isset($user->id)) {
            return $prefix.':user:'.$user->id;
        }

        return $prefix.':ip:'.$request->ip();
    }
}
