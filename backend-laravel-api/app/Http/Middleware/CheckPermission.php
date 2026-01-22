<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Superadmin has all permissions
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Check specific role permissions
        $hasPermission = $this->checkRolePermission($user, $permission);

        if (!$hasPermission) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }

    private function checkRolePermission($user, string $permission): bool
    {
        $rolePermissions = [
            'hr' => ['users.view', 'users.create', 'users.update', 'leaves.approve', 'attendances.view'],
            'finance' => ['users.view', 'reimbursements.approve', 'reimbursements.pay'],
            'worker' => ['attendances.self', 'leaves.self', 'reimbursements.self'],
        ];

        if (!isset($rolePermissions[$user->role->value])) {
            return false;
        }

        return in_array($permission, $rolePermissions[$user->role->value]);
    }
}
