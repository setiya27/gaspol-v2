<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): Response
    {
        $rolesFromDb = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->get()
            ->keyBy('name');

        $roles = array_map(static function (UserRole $roleEnum) use ($rolesFromDb): array {
            $model = $rolesFromDb->get($roleEnum->value);

            return [
                'name' => $roleEnum->value,
                'label' => $roleEnum->label(),
                'description' => $roleEnum->description(),
                'badge_color' => $roleEnum->badgeColor(),
                'users_count' => (int) ($model?->users_count ?? 0),
                'permissions' => $model
                    ? $model->permissions->pluck('name')->sort()->values()->all()
                    : [],
            ];
        }, UserRole::cases());

        return Inertia::render('Admin/Roles/Index', [
            'roles' => $roles,
        ]);
    }
}
