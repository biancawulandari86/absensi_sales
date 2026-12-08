{{-- Tab submenu Settings. Lihat design.md bagian 3. --}}
<div class="flex flex-wrap gap-2 mb-6">
    @foreach([['admin.settings.*', 'admin.settings.index', 'Umum'], ['admin.leave-types.*', 'admin.leave-types.index', 'Jenis Cuti'], ['admin.vehicles.*', 'admin.vehicles.index', 'Kendaraan'], ['admin.salaries.*', 'admin.salaries.index', 'Gaji']] as [$pattern, $route, $label])
        <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'btn-primary' : 'btn-glass glass-panel' }}">{{ $label }}</a>
    @endforeach
</div>
