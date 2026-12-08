<x-app-layout>
    <x-slot name="header">Cuti</x-slot>
    <x-cuti-tabs />
    <form method="GET" action="{{ route('admin.cuti.index') }}" class="glass-panel rounded-3xl p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label for="f-status" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Status</label>
                <select id="f-status" name="status" class="w-full glass-input">
                    <option value="">Semua Status</option>
                    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $v => $t)
                        <option value="{{ $v }}" @selected(request('status') === $v)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-user" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Sales</label>
                <select id="f-user" name="user_id" class="w-full glass-input">
                    <option value="">Semua sales</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" @selected((string) request('user_id') === (string) $e->id)>{{ $e->name }}{{ $e->employee_id ? ' (' . $e->employee_id . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-type" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Jenis cuti</label>
                <select id="f-type" name="leave_type_id" class="w-full glass-input">
                    <option value="">Semua jenis</option>
                    @foreach($types as $t)
                        <option value="{{ $t->id }}" @selected((string) request('leave_type_id') === (string) $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-from" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Dari</label>
                <input id="f-from" type="date" name="from" value="{{ request('from') }}" class="w-full glass-input">
            </div>
            <div>
                <label for="f-to" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">To</label>
                <input id="f-to" type="date" name="to" value="{{ request('to') }}" class="w-full glass-input">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if(request()->hasAny(['status', 'user_id', 'leave_type_id', 'from', 'to']))<a href="{{ route('admin.cuti.index') }}" class="btn-glass">Reset</a>@endif
            </div>
        </div>
    </form>
    <x-cuti-table :leaves="$leaves" prefix="admin" />
    <div class="mt-6">{{ $leaves->links() }}</div>
</x-app-layout>
