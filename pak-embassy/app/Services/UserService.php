<?php

namespace App\Services;

use App\Contracts\IRole;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use App\Models\Department;
use Spatie\Permission\Models\Role;

class UserService
{
    public function getAllUsers($request)
    {
        $records = $request->per_page ?? 10;
        $sortBy = $request->sort_by ?? 'id';
        $sortOrder = strtolower((string) $request->sort_order) === 'asc' ? 'asc' : 'desc';

        return User::with(['department', 'roles'])
            ->whereDoesntHave('roles', function ($query) {
                $query->whereIn('name', IRole::RESERVED);
            })->applyFilter($request)
            ->orderBy($sortBy, $sortOrder)
            ->paginate($records)
            ->withQueryString();
    }

    /** The Users screen manages staff only: not the Super Admin, individuals or organizations. */
    public function findStaffUser($id): User
    {
        return User::whereDoesntHave('roles', fn ($query) => $query->whereIn('name', IRole::RESERVED))
            ->findOrFail($id);
    }

    public function createUser(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'staff_id' => $data['staff_id'],
            'department_id' => $data['department_id'] ?? null,
            'is_active' => 1,
        ]);

        if (isset($data['role'])) {
            $user->assignRole($data['role']);
        }

        return $user->load(['department', 'roles']);
    }

    public function updateUser($id, array $data)
    {
        $user = User::findOrFail($id);

        $user->update([
            'name' => $data['name'],
            'is_active' => $data['is_active'] ?? $user->is_active,
        ] + Arr::only($data, ['phone', 'staff_id', 'department_id']));

        if (isset($data['role'])) {
            $user->syncRoles([$data['role']]);
        }

        return $user->load(['department', 'roles']);
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        $user->delete();
    }

    public function getDepartments()
    {
        return Department::orderBy('name', 'asc')->get();
    }

    public function getRoles()
    {
        return Role::whereNotIn('name', IRole::RESERVED)
            ->orderBy('name', 'asc')
            ->get();
    }

    public function getUser($id)
    {
        $user = User::find($id);
        return $user;
    }
}