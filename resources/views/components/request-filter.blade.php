@props([
    'employees' => collect(),   // koleksi User (id, name, employee_id)
    'showType' => false,        // true untuk Leave (filter tipe cuti)
])

{{-- Filter daftar request (Leave/Overtime). Form GET; nilai dibaca dari request(). Lihat design.md bagian 3. --}}
<form method="GET" action="{{ url()->current() }}" class="glass-panel rounded-3xl p-4 mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div class="lg:col-span-1">
            <label for="f-status" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Status</label>
            <select id="f-status" name="status" class="w-full glass-input">
                <option value="">All Status</option>
                @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $val => $text)
                    <option value="{{ $val }}" @selected(request('status') === $val)>{{ $text }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-1">
            <label for="f-user" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Employee</label>
            <select id="f-user" name="user_id" class="w-full glass-input">
                <option value="">All Employees</option>
                @foreach ($employees as $emp)
                    <option value="{{ $emp->id }}" @selected((string) request('user_id') === (string) $emp->id)>{{ $emp->name }}{{ $emp->employee_id ? ' (' . $emp->employee_id . ')' : '' }}</option>
                @endforeach
            </select>
        </div>

        @if ($showType)
            <div class="lg:col-span-1">
                <label for="f-type" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Type</label>
                <select id="f-type" name="type" class="w-full glass-input">
                    <option value="">All Types</option>
                    @foreach (['annual' => 'Annual', 'sick' => 'Sick', 'unpaid' => 'Unpaid', 'other' => 'Other'] as $val => $text)
                        <option value="{{ $val }}" @selected(request('type') === $val)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="lg:col-span-1">
            <label for="f-from" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">From</label>
            <input id="f-from" type="date" name="from" value="{{ request('from') }}" class="w-full glass-input">
        </div>

        <div class="lg:col-span-1">
            <label for="f-to" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">To</label>
            <input id="f-to" type="date" name="to" value="{{ request('to') }}" class="w-full glass-input">
        </div>

        <div class="flex items-center gap-2 {{ $showType ? 'lg:col-span-1' : 'lg:col-span-2' }}">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            @if (request()->hasAny(['status', 'user_id', 'type', 'from', 'to']))
                <a href="{{ url()->current() }}" class="btn-glass">Reset</a>
            @endif
        </div>
    </div>
</form>
