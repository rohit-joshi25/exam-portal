<?php

namespace App\Support;

final class MailBrand
{
    public static function name(): string
    {
        return (string) config('mail.from.name', 'VidyaSetu');
    }
}
