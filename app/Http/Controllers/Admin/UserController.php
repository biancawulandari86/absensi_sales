<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')->paginate(15);

        // untuk popup Add New User
        $roles = Role::all();
        $supervisors = User::whereHas('role', function ($q) {
            $q->where('name', 'atasan');
        })->get();

        return view('admin.users.index', compact('users', 'roles', 'supervisors'));
    }

    public function create()
    {
        $roles = Role::all();
        $supervisors = User::whereHas('role', function($q) {
            $q->where('name', 'atasan');
        })->get();

        return view('admin.users.create', compact('roles', 'supervisors'));
    }

    public function store(Request $request)
    {
        $this->lowerUsername($request);

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email' => 'nullable|email|unique:users,email',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string|max:20',
            'employee_id' => 'nullable|string|unique:users,employee_id',
            'base_salary' => 'required|numeric|min:0',
            'leave_deduction_per_day' => 'nullable|numeric|min:0',
            'role_id' => 'required|exists:roles,id',
            'supervisor_id' => 'nullable|exists:users,id',
        ]);

        User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'employee_id' => $request->employee_id ?: User::nextEmployeeId(),
            'base_salary' => $request->base_salary,
            'leave_deduction_per_day' => $request->input('leave_deduction_per_day') ?: 0,
            'role_id' => $request->role_id,
            'supervisor_id' => $request->supervisor_id,
        ]);

        \App\Models\AuditLog::log('user_created', 'User', null);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User berhasil dibuat');
    }

    public function show(User $user)
    {
        $user->load('role', 'supervisor', 'subordinates');
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $roles = Role::all();
        $supervisors = User::whereHas('role', function($q) {
            $q->where('name', 'atasan');
        })->where('id', '!=', $user->id)->get();

        return view('admin.users.edit', compact('user', 'roles', 'supervisors'));
    }

    public function update(Request $request, User $user)
    {
        $this->lowerUsername($request);

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username,' . $user->id],
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string|max:20',
            'employee_id' => 'nullable|string|unique:users,employee_id,' . $user->id,
            'base_salary' => 'required|numeric|min:0',
            'leave_deduction_per_day' => 'nullable|numeric|min:0',
            'role_id' => 'required|exists:roles,id',
            'supervisor_id' => 'nullable|exists:users,id',
        ]);

        $oldValues = $user->toArray();

        $data = [
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'phone' => $request->phone,
            'employee_id' => $request->employee_id ?: ($user->employee_id ?: User::nextEmployeeId()),
            'base_salary' => $request->base_salary,
            'leave_deduction_per_day' => $request->input('leave_deduction_per_day') ?: 0,
            'role_id' => $request->role_id,
            'supervisor_id' => $request->supervisor_id,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        \App\Models\AuditLog::log('user_updated', 'User', $user->id, $oldValues, $user->toArray());

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User berhasil diperbarui');
    }

    private function lowerUsername(Request $request): void
    {
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
    }

    public function destroy(User $user)
    {
        // Prevent deleting own account
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri');
        }

        $user->delete();

        \App\Models\AuditLog::log('user_deleted', 'User', $user->id);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User berhasil dihapus');
    }
}
