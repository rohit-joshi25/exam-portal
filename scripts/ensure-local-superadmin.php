<?php

use App\Models\SuperAdmin;
use Illuminate\Support\Facades\Hash;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

SuperAdmin::query()->updateOrCreate(
    ['email' => 'superadmin@gmail.com'],
    [
        'name' => 'Super Admin',
        'password' => Hash::make('12345678'),
        'role' => 'superadmin',
        'is_active' => true,
    ],
);

echo "SuperAdmin ready: superadmin@gmail.com / 12345678\n";
