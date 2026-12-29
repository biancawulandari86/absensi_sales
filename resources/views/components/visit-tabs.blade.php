@props(['prefix'])
<div class="flex gap-2 text-sm">
    <a href="{{ route($prefix . '.visits.index') }}" class="px-4 py-2 rounded-full {{ request()->routeIs($prefix . '.visits.index') ? 'bg-primary text-white' : 'glass-panel' }}">Daftar Kunjungan</a>
    <a href="{{ route($prefix . '.visits.map') }}" class="px-4 py-2 rounded-full {{ request()->routeIs($prefix . '.visits.map') ? 'bg-primary text-white' : 'glass-panel' }}">Peta Penuh</a>
</div>
