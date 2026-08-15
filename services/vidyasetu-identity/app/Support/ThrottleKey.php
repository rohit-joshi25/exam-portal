<?php

namespace App\Support;

use Illuminate\Http\Request;

final class ThrottleKey
{
    public static function loginIdentifier(Request $request, string $field, string $prefix): string
    {
        $identifier = strtolower(trim((string) $request->input($field, '')));
        if ($identifier !== '') {
            return $prefix.':'.$identifier;
        }

        return $prefix.':ip:'.$request->ip();
    }
}
