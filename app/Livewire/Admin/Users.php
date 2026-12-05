<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'المستخدمون'])]
class Users extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = 'viewer';

    public function create(): void
    {
        $this->authorize('manage_users');

        $data = $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        User::create($data + ['is_active' => true]);
        $this->reset('name', 'email', 'password');
        $this->role = 'viewer';
    }

    public function toggle(int $id): void
    {
        $this->authorize('manage_users');
        abort_if($id === auth()->id(), 422, 'لا يمكنك تعطيل حسابك.');

        $u = User::findOrFail($id);
        $u->update(['is_active' => ! $u->is_active]);
    }

    public function changeRole(int $id, string $role): void
    {
        $this->authorize('manage_users');
        abort_if($id === auth()->id(), 422, 'لا يمكنك تغيير دور حسابك.');

        User::findOrFail($id)->update(['role' => Role::from($role)]);
    }

    public function render()
    {
        return view('livewire.admin.users', ['users' => User::orderBy('id')->get(), 'roles' => Role::cases()]);
    }
}
