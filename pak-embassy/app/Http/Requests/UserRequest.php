<?php

namespace App\Http\Requests;

use App\Contracts\IRole;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\Permission\Models\Role;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // For update requests, get user ID from route parameter
        $userId = $this->isMethod('post') ? null : $this->route('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required', 
                'string', 
                'max:20', 
                'regex:/^9665\d{8}$/',
                $this->isMethod('post') ? 'unique:users,phone' : 'unique:users,phone,' . $userId
            ],
            'email' => [
                $this->isMethod('post') ? 'required' : 'nullable',
                'email', 
                'max:255',
                $this->isMethod('post') ? 'unique:users,email' : 'unique:users,email,' . $userId
            ],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:6', 'confirmed'],
            'nid' => ['required', 'digits:10', 'regex:/^[1-3][0-9]{9}$/'],
            'department_id' => ['required', 'exists:departments,id'],
            'role' => ['required', 'string', 'exists:roles,name', $this->assignableRole(...)],
            'is_active' => ['boolean'],
        ];
    }

    /** Staff cannot give anyone (or themselves) a built-in role, or one with more permissions than their own. */
    private function assignableRole(string $attribute, mixed $name, Closure $fail): void
    {
        $role = Role::with('permissions')->where('name', $name)->first();

        // Compare the stored name: the database matches names regardless of case
        if ($role && in_array($role->name, IRole::RESERVED, true)) {
            $fail('The selected role is invalid.');

            return;
        }

        $unchanged = $role && ! $this->isMethod('post') && User::find($this->route('id'))?->hasRole($role);

        if (! $role || $unchanged) {
            return;
        }

        $own = $this->user()->getAllPermissions()->pluck('name');

        if ($role->permissions->pluck('name')->diff($own)->isNotEmpty()) {
            $fail('You cannot assign a role that has more permissions than your own.');
        }
    }
}
