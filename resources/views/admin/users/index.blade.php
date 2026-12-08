<x-app-layout>
    <x-slot name="header">User Management</x-slot>
    
    <x-slot name="sidebar">
        <x-nav-link href="{{ route('admin.dashboard') }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <span>Dashboard</span>
        </x-nav-link>

        <x-nav-link href="{{ route('admin.users.index') }}" :active="true">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
            <span>Users</span>
        </x-nav-link>
    </x-slot>

    <div class="mb-6 flex items-center justify-between">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Users</h2>
        <button type="button" x-on:click.prevent="$dispatch('open-modal', 'create-user')" class="btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
            Add New User
        </button>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Position</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($users as $user)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900 flex items-center justify-center text-blue-600 dark:text-blue-400 font-semibold">
                                    {{ substr($user->name, 0, 1) }}
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $user->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $user->employee_id }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                            {{ $user->email }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                {{ $user->role->name === 'admin' ? 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200' : '' }}
                                {{ $user->role->name === 'atasan' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : '' }}
                                {{ $user->role->name === 'karyawan' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : '' }}">
                                {{ ucfirst($user->role->name) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                            {{ $user->position }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.users.show', $user) }}" class="act-btn act-view" title="View">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    View
                                </a>
                                <a href="{{ route('admin.users.edit', $user) }}" class="act-btn act-edit" title="Edit">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                    Edit
                                </a>
                                @if($user->id !== auth()->id())
                                    <form id="del-user-{{ $user->id }}" action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="act-btn act-delete" title="Delete"
                                                onclick="confirmDelete('del-user-{{ $user->id }}', 'Delete {{ e($user->name) }}?', 'User ini akan dihapus dan tidak bisa dikembalikan.')">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"/></svg>
                                            Delete
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                            No users found
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $users->links() }}
    </div>

    {{-- Popup: Add New User (design.md bagian 3). Error validasi membuka popup lagi lewat old('_form'). --}}
    <x-modal name="create-user" :show="old('_form') === 'create-user'" maxWidth="2xl">
        <form action="{{ route('admin.users.store') }}" method="POST" class="p-6">
            @csrf
            <input type="hidden" name="_form" value="create-user">

            <div class="flex items-start justify-between mb-5">
                <div>
                    <h3 class="text-xl font-semibold text-slate-900 dark:text-white">Add New User</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Isi data akun karyawan baru.</p>
                </div>
                <button type="button" x-on:click="$dispatch('close')" aria-label="Close" class="w-9 h-9 rounded-full glass-panel flex items-center justify-center hover:text-primary transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="w-full glass-input">
                        @error('name')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Email *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="w-full glass-input">
                        @error('email')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Password *</label>
                        <input type="password" name="password" required class="w-full glass-input">
                        @error('password')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="w-full glass-input">
                        @error('phone')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Employee ID *</label>
                        <input type="text" name="employee_id" value="{{ old('employee_id') }}" required class="w-full glass-input">
                        @error('employee_id')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Position *</label>
                        <input type="text" name="position" value="{{ old('position') }}" required class="w-full glass-input">
                        @error('position')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Base Salary (Rp) *</label>
                        <input type="number" name="base_salary" value="{{ old('base_salary') }}" required class="w-full glass-input">
                        @error('base_salary')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Potongan Absen (Rp/hari)</label>
                        <input type="number" name="leave_deduction_per_day" value="{{ old('leave_deduction_per_day', 0) }}" min="0" class="w-full glass-input">
                        @error('leave_deduction_per_day')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Role *</label>
                        <select name="role_id" required class="w-full glass-input">
                            <option value="">Select Role</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ ucfirst($role->name) }}</option>
                            @endforeach
                        </select>
                        @error('role_id')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Supervisor (Optional)</label>
                        <select name="supervisor_id" class="w-full glass-input">
                            <option value="">No Supervisor</option>
                            @foreach($supervisors as $supervisor)
                                <option value="{{ $supervisor->id }}" @selected(old('supervisor_id') == $supervisor->id)>{{ $supervisor->name }} ({{ $supervisor->employee_id }})</option>
                            @endforeach
                        </select>
                        @error('supervisor_id')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
                    </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="btn-glass">Cancel</button>
                <button type="submit" class="btn-primary">Create User</button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
