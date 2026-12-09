@props(['customer' => null])
{{-- Dropdown wilayah bertingkat: provinsi > kab/kota > kecamatan. Data dari tabel regions via route wilayah.children. --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4"
     x-data="{
        prov: @js(old('province_code', $customer?->province_code ?? '')),
        reg: @js(old('regency_code', $customer?->regency_code ?? '')),
        dis: @js(old('district_code', $customer?->district_code ?? '')),
        provs: [], regs: [], dises: [], err: '', busy: false,
        async load(parent) {
            try {
                const r = await fetch('{{ route('wilayah.children') }}' + (parent ? '?parent=' + encodeURIComponent(parent) : ''), { headers: { 'Accept': 'application/json' } });
                if (!r.ok) throw new Error('x');
                this.err = '';
                return await r.json();
            } catch (e) {
                this.err = 'Data wilayah gagal dimuat. Muat ulang halaman.';
                return [];
            }
        },
        async init() {
            this.busy = true;
            this.provs = await this.load('');
            if (this.prov) this.regs = await this.load(this.prov);
            if (this.reg) this.dises = await this.load(this.reg);
            this.busy = false;
        },
        async pickProv() { this.reg = ''; this.dis = ''; this.regs = []; this.dises = []; if (this.prov) this.regs = await this.load(this.prov); },
        async pickReg() { this.dis = ''; this.dises = []; if (this.reg) this.dises = await this.load(this.reg); },
     }">
    <div>
        <x-input-label for="province_code" value="Provinsi" />
        <select id="province_code" name="province_code" x-model="prov" @change="pickProv()" class="w-full glass-input">
            <option value="">Pilih provinsi</option>
            <template x-for="o in provs" :key="o.code"><option :value="o.code" x-text="o.name" :selected="o.code === prov"></option></template>
        </select>
    </div>
    <div>
        <x-input-label for="regency_code" value="Kabupaten / Kota" />
        <select id="regency_code" name="regency_code" x-model="reg" @change="pickReg()" :disabled="!prov" class="w-full glass-input">
            <option value="">Pilih kabupaten / kota</option>
            <template x-for="o in regs" :key="o.code"><option :value="o.code" x-text="o.name" :selected="o.code === reg"></option></template>
        </select>
    </div>
    <div>
        <x-input-label for="district_code" value="Kecamatan" />
        <select id="district_code" name="district_code" x-model="dis" :disabled="!reg" class="w-full glass-input">
            <option value="">Pilih kecamatan</option>
            <template x-for="o in dises" :key="o.code"><option :value="o.code" x-text="o.name" :selected="o.code === dis"></option></template>
        </select>
    </div>
    <p x-show="err" x-text="err" class="md:col-span-3 text-xs text-amber-700 dark:text-amber-300"></p>
</div>
