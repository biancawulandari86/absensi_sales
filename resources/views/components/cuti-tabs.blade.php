{{-- Tab Admin Cuti: pengajuan | saldo --}}
<div class="flex gap-2 mb-6">
    <a href="{{ route('admin.cuti.index') }}" class="{{ request()->routeIs('admin.cuti.index', 'admin.cuti.show') ? 'btn-primary' : 'btn-glass glass-panel' }}">Pengajuan</a>
    <a href="{{ route('admin.cuti.balances') }}" class="{{ request()->routeIs('admin.cuti.balances') ? 'btn-primary' : 'btn-glass glass-panel' }}">Saldo Cuti</a>
</div>
