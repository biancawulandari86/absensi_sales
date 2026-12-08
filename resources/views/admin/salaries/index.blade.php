<x-app-layout>
    <x-slot name="header">Pengaturan Gaji</x-slot>
    <x-settings-tabs />
    @php $rp = fn ($v) => number_format((float) $v, 0, ',', '.'); @endphp

    @if($errors->any())
        <x-input-error :messages="$errors->all()" class="mb-4" />
    @endif

    <form method="POST" action="{{ route('admin.salaries.period') }}" class="glass-panel rounded-3xl p-4 mb-6">
        @csrf @method('PUT')
        <div class="flex flex-wrap items-end gap-3">
            <label class="text-xs text-slate-500 dark:text-slate-400">Mulai tanggal (bulan lalu)
                <input type="number" name="payroll_start_day" value="{{ $startDay }}" min="1" max="28" required class="glass-input w-full mt-1">
            </label>
            <label class="text-xs text-slate-500 dark:text-slate-400">Sampai tanggal (bulan ini)
                <input type="number" name="payroll_end_day" value="{{ $endDay }}" min="1" max="31" required class="glass-input w-full mt-1">
            </label>
            <button type="submit" class="btn-primary">Simpan periode</button>
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Periode bulan ini: {{ $range }}</p>
        @if($startDay > 1 && $startDay === $endDay)
            <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">Tanggal {{ $startDay }} masuk dua periode, jadi operasional dan potongan absen hari itu terhitung dua kali.</p>
        @endif
    </form>

    <div x-data="{ q: '' }">
        <input type="search" x-model="q" placeholder="Cari nama atau NIK" aria-label="Cari karyawan" class="glass-input w-full sm:w-72 mb-4">

        <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="text-xs text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Nama</th>
                        @foreach($fields as $label)
                            <th class="py-2 pr-4 font-medium">{{ $label }}</th>
                        @endforeach
                        <th class="py-2 pr-4 font-medium">Operasional</th>
                        <th class="py-2 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                    @forelse($users as $user)
                        <tr data-search="{{ mb_strtolower($user->name . ' ' . $user->employee_id) }}" x-show="$el.dataset.search.includes(q.toLowerCase())">
                            <td class="py-3 pr-4">{{ $user->name }}<span class="block text-xs text-slate-500">{{ $user->employee_id }}</span></td>
                            @foreach($fields as $name => $label)
                                <td class="py-3 pr-4">{{ $rp($user->$name) }}</td>
                            @endforeach
                            <td class="py-3 pr-4">
                                <button type="button" class="act-btn act-view" x-on:click.prevent="$dispatch('open-modal', 'op-{{ $user->id }}')">{{ count($user->operationalItems()) }} biaya</button>
                            </td>
                            <td class="py-3">
                                <button type="button" class="act-btn act-edit" x-on:click.prevent="$dispatch('open-modal', 'salary-{{ $user->id }}')">Edit</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($fields) + 3 }}" class="py-6 text-center text-slate-500">Belum ada sales atau atasan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach($users as $user)
        <x-modal name="op-{{ $user->id }}" :show="(int) old('_op') === $user->id" maxWidth="2xl">
            <form method="POST" action="{{ route('admin.salaries.operational', $user) }}" class="p-6"
                  x-data="{
                      items: @js(array_values((int) old('_op') === $user->id ? old('items', []) : $user->operationalItems())),
                      add(name, type) { this.items.push({ name, type, amount: 0 }) },
                  }">
                @csrf @method('PUT')
                <input type="hidden" name="_op" value="{{ $user->id }}">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Biaya operasional {{ $user->name }}</h3>

                <div class="flex flex-wrap gap-2 mt-4">
                    @foreach(['Makan' => 'daily', 'Sewa Motor' => 'monthly', 'Pulsa' => 'monthly', 'BBM' => 'daily', 'Parkir' => 'daily', 'Tol' => 'daily'] as $preset => $type)
                        <button type="button" class="act-btn act-view" x-on:click="add('{{ $preset }}', '{{ $type }}')">{{ $preset }}</button>
                    @endforeach
                    <button type="button" class="act-btn act-edit" x-on:click="add('', 'daily')">+ Lainnya</button>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Per Hari: dikali hari hadir. Bulanan: proporsional sesuai kehadiran. Tetap: nominal utuh, tidak dipengaruhi absensi.</p>

                <div class="space-y-3 mt-4">
                    <template x-for="(item, i) in items" :key="i">
                        <div class="grid grid-cols-1 sm:grid-cols-[1fr_9rem_10rem_auto] gap-2 items-center">
                            <input type="text" :name="`items[${i}][name]`" x-model="item.name" maxlength="50" required placeholder="Nama biaya" aria-label="Nama biaya" class="glass-input w-full">
                            <select data-native :name="`items[${i}][type]`" x-model="item.type" aria-label="Tipe" class="glass-input w-full dark:[color-scheme:dark]">
                                @foreach(\App\Models\User::OPERATIONAL_TYPES as $val => $text)
                                    <option value="{{ $val }}" class="dark:bg-slate-800">{{ $text }}</option>
                                @endforeach
                            </select>
                            <input type="number" :name="`items[${i}][amount]`" x-model="item.amount" min="0" step="any" required aria-label="Nominal rupiah" class="glass-input w-full">
                            <button type="button" class="act-btn act-delete" x-on:click="items.splice(i, 1)">Hapus</button>
                        </div>
                    </template>
                    <p x-show="items.length === 0" class="text-sm text-slate-500">Belum ada biaya. Pilih tombol di atas.</p>
                </div>

                <div class="flex justify-end gap-3 mt-5">
                    <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Batal</button>
                    <button type="submit" class="btn-primary">Simpan biaya</button>
                </div>
            </form>
        </x-modal>

        <x-modal name="salary-{{ $user->id }}" :show="(int) old('_user') === $user->id" maxWidth="2xl">
            <form method="POST" action="{{ route('admin.salaries.update', $user) }}" class="p-6">
                @csrf @method('PUT')
                <input type="hidden" name="_user" value="{{ $user->id }}">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Gaji {{ $user->name }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($fields as $name => $label)
                        <label class="text-xs text-slate-500 dark:text-slate-400">{{ $label }}
                            <input type="number" name="{{ $name }}" value="{{ (int) old('_user') === $user->id ? old($name) : (float) $user->$name }}" min="0" step="any" required class="glass-input w-full mt-1">
                        </label>
                    @endforeach
                </div>
                <div class="flex justify-end gap-3 mt-5">
                    <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Batal</button>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-app-layout>
