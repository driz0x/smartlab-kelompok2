@include('mahasiswa.partials.confetti-style')

@pushOnce('scripts')
<script>
    /**
     * Buka pop-up formulir peminjaman dari tombol mana pun.
     * Tanpa argumen: mode pemilih aset. Dengan id: aset langsung terpilih.
     */
    window.smartlabBukaPeminjaman = function (id) {
        window.dispatchEvent(new CustomEvent('peminjaman-open', {
            detail: { id: (id === undefined || id === null) ? null : String(id) },
        }));
    };

    /**
     * State bersama untuk formulir peminjaman (mode halaman & mode modal).
     */
    function peminjamanForm(config) {
        const data = config || {};
        const daftar = Array.isArray(data.daftarAset) ? data.daftarAset : [];
        const peta = {};

        daftar.forEach(function (aset) {
            peta[String(aset.id)] = aset;
        });

        const suksesAwal = data.sukses && typeof data.sukses === 'object' ? data.sukses : {};

        return {
            modal: Boolean(data.modal),
            open: Boolean(data.open),
            tampilError: Boolean(data.tampilError),
            asetId: data.asetId ? String(data.asetId) : '',
            filterKategori: '',
            daftarAset: daftar,
            petaAset: peta,
            setuju: Boolean(data.setuju),
            mengirim: false,

            // Tahapan modal: 'form' -> 'loading' -> 'berhasil'.
            tahap: 'form',
            daftarError: Array.isArray(data.errorAwal) ? data.errorAwal : [],
            sukses: {
                id: suksesAwal.id || '',
                kode_booking: suksesAwal.kode_booking || '',
                nama_aset: suksesAwal.nama_aset || '',
                kode_aset: suksesAwal.kode_aset || '',
                status_label: suksesAwal.status_label || 'Menunggu Persetujuan',
                tanggal_label: suksesAwal.tanggal_label || '',
                waktu_label: suksesAwal.waktu_label || '',
                redirect_url: suksesAwal.redirect_url || '',
            },

            get asetTampil() {
                return this.petaAset[this.asetId] || null;
            },

            get daftarTampil() {
                const kategori = this.filterKategori;

                return this.daftarAset.filter(function (aset) {
                    return kategori === '' || aset.kategori === kategori;
                });
            },

            buka(detail) {
                const info = detail || {};

                if (info.id) {
                    this.asetId = String(info.id);
                }

                this.open = true;
                this.tahap = 'form';
                this.mengirim = false;
            },

            tutup() {
                this.open = false;
                this.mengirim = false;
                this.tampilError = false;
                this.daftarError = [];
                this.tahap = 'form';
            },

            pilihAset(id) {
                this.asetId = id ? String(id) : '';
            },

            labelLokasi(aset) {
                if (! aset) {
                    return '';
                }

                return aset.lokasi + (aset.nomor_meja ? ' • Meja ' + aset.nomor_meja : '');
            },

            /**
             * Submit form. Mode halaman memakai submit standar (redirect),
             * mode modal mengirim fetch JSON agar bisa menampilkan loading & feedback.
             */
            kirim(event) {
                if (! this.modal) {
                    this.mengirim = true;

                    return;
                }

                event.preventDefault();

                if (this.mengirim) {
                    return;
                }

                const form = event.currentTarget;
                const mulai = Date.now();

                if (! form) {
                    return;
                }

                this.mengirim = true;
                this.tampilError = false;
                this.daftarError = [];
                this.tahap = 'loading';

                const isi = new FormData(form);
                const token = form.querySelector('input[name="_token"]');

                isi.set('pc_id', this.asetId);

                fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token ? token.value : '',
                    },
                    body: isi,
                })
                    .then((respons) => respons.json()
                        .catch(() => ({}))
                        .then((hasil) => ({ status: respons.status, ok: respons.ok, hasil: hasil })))
                    .then((jawaban) => this.jedaMinimal(mulai).then(() => jawaban))
                    .then((jawaban) => {
                        if (jawaban.status === 422) {
                            this.tampilkanError(jawaban.hasil);

                            return;
                        }

                        if (! jawaban.ok) {
                            throw new Error((jawaban.hasil && jawaban.hasil.message) || 'Pengajuan gagal dikirim.');
                        }

                        const ringkasan = (jawaban.hasil && jawaban.hasil.data) || {};

                        this.sukses = Object.assign({}, this.sukses, ringkasan);
                        this.mengirim = false;
                        this.tahap = 'berhasil';
                    })
                    .catch((kesalahan) => this.jedaMinimal(mulai).then(() => {
                        this.mengirim = false;
                        this.tahap = 'form';
                        this.tampilError = true;
                        this.daftarError = [
                            kesalahan && kesalahan.message
                                ? kesalahan.message
                                : 'Terjadi kesalahan jaringan. Silakan coba kirim ulang pengajuan Anda.',
                        ];
                    }));
            },

            /**
             * Tampilkan pesan validasi 422 dari server di dalam modal form.
             */
            tampilkanError(hasil) {
                const kumpulan = (hasil && hasil.errors) || {};
                const pesan = [];

                Object.keys(kumpulan).forEach((kunci) => {
                    const nilai = kumpulan[kunci];

                    if (Array.isArray(nilai)) {
                        nilai.forEach((satu) => pesan.push(satu));
                    } else if (nilai) {
                        pesan.push(nilai);
                    }
                });

                if (pesan.length === 0) {
                    pesan.push((hasil && hasil.message) || 'Periksa kembali data pengajuan Anda.');
                }

                this.daftarError = pesan;
                this.tampilError = true;
                this.mengirim = false;
                this.tahap = 'form';
            },

            /**
             * Pastikan tahap loading tampil minimal ~450ms agar transisi halus.
             */
            jedaMinimal(mulai) {
                const sisa = 450 - (Date.now() - mulai);

                return new Promise(function (selesai) {
                    window.setTimeout(selesai, sisa > 0 ? sisa : 0);
                });
            },

            lihatStatus() {
                window.location.href = this.sukses.redirect_url || @js(route('mahasiswa.peminjaman.index'));
            },

            tutupBerhasil() {
                window.location.reload();
            },
        };
    }
</script>
@endPushOnce
