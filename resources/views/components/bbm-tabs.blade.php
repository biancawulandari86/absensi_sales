{{-- Tab submenu Klaim BBM (admin). Lihat design.md bagian 3. --}}
<div class="flex flex-wrap gap-2 mb-6">
    @foreach([['admin.bbm.index|admin.bbm.show', 'admin.bbm.index', 'Klaim'], ['admin.bbm.audit', 'admin.bbm.audit', 'Audit km vs liter'], ['admin.vehicles.*', 'admin.vehicles.index', 'Kendaraan']] as [$pattern, $route, $label])
        <a href="{{ route($route) }}" class="{{ request()->routeIs(...explode('|', $pattern)) ? 'btn-primary' : 'btn-glass glass-panel' }}">{{ $label }}</a>
    @endforeach
</div>
