@props([
    'action',
    'label' => 'MULAI KERJA',          // teks pertama pada cap foto
    'submitText' => 'Submit',
    'extra' => '',                   // teks tambahan di cap (mis. nama customer)
    'facing' => 'user',              // 'user' = kamera depan, 'environment' = belakang
])

{{-- Form GPS + kamera live + foto bercap timestamp. Logika: resources/js/capture-form.js. Lihat design.md bagian 5. --}}
<form method="POST" action="{{ $action }}"
      x-data="captureForm({{ \Illuminate\Support\Js::from([
          'label' => $label,
          'extra' => $extra,
          'facing' => $facing,
          'userName' => auth()->user()->name,
          'tz' => config('app.timezone'),
          'serverEpoch' => (int) round(microtime(true) * 1000),
      ]) }})"
      @submit="onSubmit($event)" class="space-y-6">
    @csrf

    {{ $fields ?? '' }}

    {{-- GPS --}}
    <div>
        <div class="flex items-center justify-between mb-2">
            <x-input-label value="Lokasi GPS" class="!mb-0" />
            <button type="button" @click="getLocation()" class="btn-glass glass-panel !py-1.5 !px-3 text-xs" :disabled="locating">
                <span x-text="locating ? 'Mencari…' : (locationObtained ? 'Ambil ulang' : 'Ambil lokasi')"></span>
            </button>
        </div>
        <div class="glass-panel rounded-2xl p-3 text-sm">
            <template x-if="locationObtained">
                <div>
                    <p class="font-medium text-slate-800 dark:text-white">
                        <span x-text="Number(latitude).toFixed(6)"></span>, <span x-text="Number(longitude).toFixed(6)"></span>
                        <span class="text-xs font-normal text-slate-500 dark:text-slate-400">(&plusmn;<span x-text="Math.round(accuracy)"></span> m)</span>
                    </p>
                    <p x-show="address" x-text="address" class="mt-1 text-xs text-slate-500 dark:text-slate-400"></p>
                </div>
            </template>
            <p x-show="!locationObtained && !locError" class="text-slate-500 dark:text-slate-400">Mengambil lokasi… izinkan akses lokasi di browser.</p>
            <p x-show="locError" x-text="locError" class="text-red-600 dark:text-red-400"></p>
        </div>
        <input type="hidden" name="latitude" :value="latitude">
        <input type="hidden" name="longitude" :value="longitude">
        <input type="hidden" name="accuracy" :value="accuracy">
        <input type="hidden" name="address" :value="address">
    </div>

    {{-- Kamera --}}
    <div>
        <x-input-label value="Foto (kamera langsung)" />
        <div x-show="!photoCaptured" class="space-y-3">
            <video x-ref="video" autoplay playsinline muted class="cap-video"></video>
            <p x-show="cameraError" x-text="cameraError" class="text-sm text-red-600 dark:text-red-400"></p>
            <div class="flex gap-2">
                <button type="button" @click="capture()" :disabled="!canCapture" class="btn-primary flex-1 disabled:opacity-40 disabled:cursor-not-allowed">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/></svg>
                    <span x-text="locationObtained ? 'Ambil Foto' : 'Tunggu GPS dulu…'"></span>
                </button>
                <button type="button" @click="switchCamera()" class="btn-glass glass-panel" aria-label="Ganti kamera">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 4v5h.58m15.36 2A8 8 0 004.58 9M20 20v-5h-.58m0 0a8 8 0 01-15.36-2m15.36 2H15M9 9H4.58"/></svg>
                </button>
            </div>
        </div>

        <div x-show="photoCaptured" x-cloak class="space-y-3">
            <img x-ref="preview" alt="Foto bercap" class="cap-img">
            <p class="text-xs text-slate-500 dark:text-slate-400">Cap waktu + koordinat dicetak langsung ke foto (jam server) dan dikunci saat disimpan.</p>
            <button type="button" @click="retake()" class="btn-glass glass-panel w-full">Ulangi Foto</button>
        </div>

        <canvas x-ref="canvas" class="hidden"></canvas>
        <input type="hidden" name="photo_data" :value="photoData">
        <input type="hidden" name="photo_stamped" :value="photoStamped">
        @error('photo_data')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>

    {{ $after ?? '' }}

    <button type="submit" class="btn-primary w-full disabled:opacity-40 disabled:cursor-not-allowed" :disabled="!canSubmit">
        <span x-show="!canSubmit && !submitting">Lengkapi GPS dan foto</span>
        <span x-show="submitting" x-cloak>Mengirim…</span>
        <span x-show="canSubmit">{{ $submitText }}</span>
    </button>
</form>
