<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;

trait MasksAadhaar
{
    protected function maskAadhaar(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?: (string) $value;
        if (strlen($digits) < 4) {
            return '****';
        }

        return '********'.substr($digits, -4);
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeAdmin(Admin|Model $admin): array
    {
        $data = $admin->toArray();
        if (array_key_exists('aadhaar_number', $data)) {
            $data['aadhaar_number'] = $this->maskAadhaar(
                isset($data['aadhaar_number']) ? (string) $data['aadhaar_number'] : null
            );
        }

        return $data;
    }

    /**
     * @param  iterable<int, Admin|Model>  $admins
     * @return list<array<string, mixed>>
     */
    protected function serializeAdmins(iterable $admins): array
    {
        $out = [];
        foreach ($admins as $admin) {
            $out[] = $this->serializeAdmin($admin);
        }

        return $out;
    }
}
