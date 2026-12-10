/**
 * Form kamera + GPS untuk absen kerja dan kunjungan sales (Alpine.data('captureForm')).
 * - Kamera LIVE saja (getUserMedia), tidak ada input file/galeri.
 * - Timestamp memakai jam SERVER (serverEpoch dari halaman + selisih performance.now), bukan jam HP.
 * - Browser mengirim foto mentah (photo_data) + foto bercap (photo_stamped). Server mencap ulang foto mentah
 *   dengan jam server (PhotoStampService); foto bercap browser hanya cadangan bila GD server tidak ada.
 */
export function registerCapture(Alpine) {
    Alpine.data('captureForm', (cfg = {}) => ({
        label: cfg.label || 'MULAI KERJA',
        extra: cfg.extra || '',
        userName: cfg.userName || '',
        tz: cfg.tz || 'Asia/Jakarta',
        facing: cfg.facing || 'user',
        t0: 0,
        latitude: '',
        longitude: '',
        accuracy: '',
        address: '',
        locating: false,
        locationObtained: false,
        locError: '',
        photoData: '',
        photoStamped: '',
        photoCaptured: false,
        cameraError: '',
        stamp: '',
        stream: null,
        submitting: false,

        init() {
            this.t0 = performance.now();
            this.startCamera();
            this.getLocation();
        },

        serverNow() {
            return new Date((cfg.serverEpoch || Date.now()) + (performance.now() - this.t0));
        },

        get canCapture() { return this.locationObtained && !this.cameraError && !!this.stream; },
        get canSubmit() { return this.locationObtained && this.photoCaptured && !this.submitting; },

        async startCamera() {
            this.cameraError = '';
            this.stopCamera();
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: this.facing, width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false });
                this.$refs.video.srcObject = this.stream;
                try { await this.$refs.video.play(); } catch (e) { /* Safari: autoplay sudah jalan via atribut */ }
            } catch (e) {
                this.cameraError = 'Kamera tidak bisa diakses: ' + (e && e.message ? e.message : e) + '. Izinkan kamera di browser lalu muat ulang.';
            }
        },

        stopCamera() {
            if (this.stream) { this.stream.getTracks().forEach((t) => t.stop()); this.stream = null; }
        },

        async switchCamera() {
            this.facing = this.facing === 'user' ? 'environment' : 'user';
            await this.startCamera();
        },

        getLocation() {
            if (!navigator.geolocation) { this.locError = 'Browser tidak mendukung GPS.'; return; }
            this.locating = true;
            this.locError = '';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.latitude = pos.coords.latitude;
                    this.longitude = pos.coords.longitude;
                    this.accuracy = Math.round(pos.coords.accuracy * 100) / 100;
                    this.locationObtained = true;
                    this.locating = false;
                    window.dispatchEvent(new CustomEvent('geo', { detail: { lat: this.latitude, lng: this.longitude, accuracy: this.accuracy } }));
                    this.reverseGeocode();
                },
                (err) => {
                    this.locating = false;
                    this.locError = 'Gagal ambil lokasi: ' + err.message + '. Aktifkan GPS dan izin lokasi.';
                },
                { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
            );
        },

        async reverseGeocode() {
            const fallback = `${this.latitude}, ${this.longitude}`;
            try {
                const ctrl = new AbortController();
                const timer = setTimeout(() => ctrl.abort(), 6000);
                const r = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${this.latitude}&lon=${this.longitude}`, { signal: ctrl.signal });
                clearTimeout(timer);
                const d = await r.json();
                this.address = d.display_name || fallback;
            } catch (e) {
                this.address = fallback;
            }
        },

        stampLines(at) {
            const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
                timeZone: this.tz, day: '2-digit', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
            }).formatToParts(at).map((p) => [p.type, p.value]));
            const zone = { 'Asia/Jakarta': 'WIB', 'Asia/Makassar': 'WITA', 'Asia/Jayapura': 'WIT' }[this.tz] || this.tz;
            const when = `${parts.day} ${parts.month} ${parts.year} ${parts.hour}:${parts.minute}:${parts.second} ${zone}`;
            let coord = `${Number(this.latitude).toFixed(6)}, ${Number(this.longitude).toFixed(6)}`;
            if (this.accuracy !== '') coord += ` (+/-${Math.round(this.accuracy)} m)`;
            // nama customer dari <select name="customer_id"> bila ada (form mulai kunjungan)
            const sel = this.$el.querySelector('select[name="customer_id"]');
            const picked = sel && sel.selectedIndex > 0 ? sel.options[sel.selectedIndex].text : '';
            const extra = picked || this.extra;
            return [`${this.label}  ${when}`, this.userName + (extra ? `  |  ${extra}` : ''), coord, (this.address || '').slice(0, 140)];
        },

        capture() {
            if (!this.canCapture) return;
            const video = this.$refs.video;
            const vw = video.videoWidth, vh = video.videoHeight;
            if (!vw || !vh) return;

            const scale = Math.min(1, 1280 / Math.max(vw, vh));
            const w = Math.round(vw * scale), h = Math.round(vh * scale);
            const canvas = this.$refs.canvas;
            canvas.width = w; canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, w, h);

            // foto mentah (server yang mencap resmi)
            this.photoData = canvas.toDataURL('image/jpeg', 0.85);

            // foto bercap (preview + cadangan)
            const lines = this.stampLines(this.serverNow()).filter(Boolean);
            const size = Math.max(11, Math.round(w / 34));
            const lineH = Math.round(size * 1.55);
            const pad = Math.round(size * 0.7);
            const barH = pad * 2 + lineH * lines.length;
            ctx.fillStyle = 'rgba(0,0,0,0.72)';
            ctx.fillRect(0, h - barH, w, barH);
            ctx.font = `700 ${size}px Outfit, system-ui, sans-serif`;
            ctx.textBaseline = 'top';
            lines.forEach((t, i) => {
                ctx.fillStyle = i === 0 ? '#7dbeff' : '#ffffff';
                ctx.fillText(t, pad, h - barH + pad + lineH * i, w - pad * 2);
            });
            this.photoStamped = canvas.toDataURL('image/jpeg', 0.85);
            this.stamp = lines[0];

            this.$refs.preview.src = this.photoStamped;
            this.photoCaptured = true;
            this.stopCamera();
        },

        retake() {
            this.photoData = '';
            this.photoStamped = '';
            this.photoCaptured = false;
            this.stamp = '';
            this.startCamera();
        },

        onSubmit(e) {
            if (!this.canSubmit) { e.preventDefault(); return; }
            this.submitting = true;
        },
    }));
}
