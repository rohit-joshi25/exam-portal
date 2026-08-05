<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Allow only admins whose role is in the allow-list.
     * Usage: middleware('admin.role:school_admin') or admin.role:school_admin,sub_admin
     * Default (no roles passed): school_admin only.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->attributes->get('auth_user');

        if (! $user instanceof Admin) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $allowed = $this->normalizeRoles($roles);
        if ($allowed === []) {
            $allowed = [Admin::ROLE_SCHOOL_ADMIN];
        }

        $role = (string) ($user->role ?? '');
        if (! in_array($role, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to access this section.',
            ], 403);
        }

        return $next($request);
    }

    /**
     * @param  list<string>  $roles
     * @return list<string>
     */
    private function normalizeRoles(array $roles): array
    {
        $allowed = [];
        foreach ($roles as $role) {
            foreach (explode(',', $role) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $allowed[] = $part;
                }
            }
        }

        return array_values(array_unique($allowed));
    }
}
