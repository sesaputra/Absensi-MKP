
document.addEventListener('DOMContentLoaded', () => {

    // =====================================================
    // KONFIGURASI
    // =====================================================

    const config = window.manajemenDanaProyekConfig || {};


    // =====================================================
    // HELPER — FORMAT RUPIAH
    // =====================================================

    function formatRupiah(angka) {
        const nilai = Number(angka) || 0;
        return new Intl.NumberFormat('id-ID').format(nilai);
    }


    // =====================================================
    // HELPER — ERROR HANDLER
    // =====================================================

    function tampilkanError(message) {
        if (typeof window.Swal !== 'undefined') {
            window.Swal.fire({
                icon: 'error',
                title: 'Tidak dapat memproses',
                text: message,
                confirmButtonText: 'Tutup',
                confirmButtonColor: '#0f172a'
            });

            return;
        }

        window.alert(message);
    }


    // =====================================================
    // HELPER — MODAL
    // =====================================================

    function bukaModal(modalId) {
        const modal = document.getElementById(modalId);

        if (!modal) {
            console.error(`Modal "${modalId}" tidak ditemukan.`);
            return;
        }

        document.querySelectorAll('[data-modal="true"]').forEach(modalLain => {
            if (modalLain.id !== modalId) {
                modalLain.classList.add('hidden');
                modalLain.classList.remove('flex');
                modalLain.setAttribute('aria-hidden', 'true');
            }
        });

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');

        document.body.classList.add('overflow-hidden');
    }


    function tutupModal(modalId) {
        const modal = document.getElementById(modalId);

        if (!modal) {
            return;
        }

        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');

        const masihAdaModal = document.querySelector(
            '[data-modal="true"]:not(.hidden)'
        );

        if (!masihAdaModal) {
            document.body.classList.remove('overflow-hidden');
        }
    }


    // =====================================================
    // MODAL — TERMIN KLIEN
    // =====================================================

    window.bukaModalPemasukan = function () {
        bukaModal('modalCatatPemasukan');
    };

    window.tutupModalPemasukan = function () {
        tutupModal('modalCatatPemasukan');
    };


    // =====================================================
    // MODAL — PIUTANG
    // =====================================================

    window.bukaModalPiutang = function () {
        bukaModal('modalCatatPiutang');
    };

    window.tutupModalPiutang = function () {
        tutupModal('modalCatatPiutang');
    };


    // =====================================================
    // MODAL — PEMBAYARAN PIUTANG
    // =====================================================

    window.bukaModalPembayaranPiutang = function (button) {
        if (!button) {
            return;
        }

        const piutangId = button.dataset.piutangId;
        const sisaPiutang = Number(button.dataset.sisa) || 0;

        const inputPiutangId = document.getElementById(
            'inputPembayaranPiutangId'
        );

        const inputNominal = document.getElementById(
            'inputNominalPembayaranPiutang'
        );

        const teksSisa = document.getElementById(
            'teksSisaPiutang'
        );

        if (!piutangId || !inputPiutangId || !inputNominal || !teksSisa) {
            tampilkanError(
                'Data piutang tidak lengkap. Silakan muat ulang halaman.'
            );
            return;
        }

        if (sisaPiutang <= 0) {
            tampilkanError(
                'Piutang ini sudah lunas dan tidak memiliki sisa tagihan.'
            );
            return;
        }

        inputPiutangId.value = piutangId;
        inputNominal.value = '';
        inputNominal.max = sisaPiutang;

        teksSisa.textContent = 'Rp ' + formatRupiah(sisaPiutang);

        // Reset form pembayaran setiap kali modal dibuka.
        const modal = document.getElementById('modalPembayaranPiutang');
        const form = modal?.querySelector('form');

        if (form) {
            form.querySelectorAll('[data-metode-pembayaran]').forEach(select => {
                select.value = 'Cash';
                select.dispatchEvent(new Event('change'));
            });

            const namaPihak = form.querySelector('[data-nama-pihak]');

            if (namaPihak) {
                namaPihak.value = '';
            }

            const keterangan = form.querySelector('[name="keterangan"]');

            if (keterangan) {
                keterangan.value = '';
            }
        }

        bukaModal('modalPembayaranPiutang');

        inputNominal.focus();
    };


    window.tutupModalPembayaranPiutang = function () {
        tutupModal('modalPembayaranPiutang');
    };


    // =====================================================
    // MODAL — PENGELUARAN
    // =====================================================

    window.bukaModalPengeluaran = function () {
        bukaModal('modalCatatPengeluaran');
    };

    window.tutupModalPengeluaran = function () {
        tutupModal('modalCatatPengeluaran');
    };


    // =====================================================
    // MODAL — KASBON
    // =====================================================

    window.bukaModalKasbon = function () {
        bukaModal('modalCatatKasbon');
    };

    window.tutupModalKasbon = function () {
        tutupModal('modalCatatKasbon');
    };


    // =====================================================
    // MODAL — BAYAR UPAH
    // =====================================================

    window.bukaModalGaji = function () {
        bukaModal('modalGaji');
    };

    window.tutupModalGaji = function () {
        tutupModal('modalGaji');
    };


    // =====================================================
    // METODE PEMBAYARAN — CASH / TRANSFER
    // =====================================================

    function aturFieldNamaPihak(select) {
        const form = select.closest('form');

        if (!form) {
            return;
        }

        const wrapper = form.querySelector(
            '[data-nama-pihak-wrapper]'
        );

        const inputNama = form.querySelector(
            '[data-nama-pihak]'
        );

        if (!wrapper || !inputNama) {
            return;
        }

        const menggunakanTransfer = select.value === 'Transfer';

        wrapper.classList.toggle('hidden', !menggunakanTransfer);

        inputNama.required = menggunakanTransfer;

        if (!menggunakanTransfer) {
            inputNama.value = '';
        }
    }


    document.querySelectorAll('[data-metode-pembayaran]').forEach(select => {

        select.addEventListener('change', () => {
            aturFieldNamaPihak(select);
        });

        // Atur kondisi awal.
        aturFieldNamaPihak(select);
    });


    // =====================================================
    // VALIDASI PEMBAYARAN PIUTANG
    // =====================================================

    const formPembayaranPiutang = document.querySelector(
        '#modalPembayaranPiutang form'
    );

    if (formPembayaranPiutang) {
        formPembayaranPiutang.addEventListener('submit', event => {

            const inputNominal = document.getElementById(
                'inputNominalPembayaranPiutang'
            );

            const tombolSubmit = formPembayaranPiutang.querySelector(
                'button[type="submit"]'
            );

            const nominal = Number(inputNominal?.value) || 0;
            const sisa = Number(inputNominal?.max) || 0;

            if (nominal <= 0) {
                event.preventDefault();

                tampilkanError(
                    'Nominal pembayaran harus lebih besar dari nol.'
                );

                return;
            }

            if (nominal > sisa) {
                event.preventDefault();

                tampilkanError(
                    'Nominal pembayaran tidak boleh melebihi sisa piutang sebesar Rp ' +
                    formatRupiah(sisa) + '.'
                );

                return;
            }

            if (!formPembayaranPiutang.reportValidity()) {
                event.preventDefault();
                return;
            }

            if (tombolSubmit) {
                tombolSubmit.disabled = true;
                tombolSubmit.textContent = 'Menyimpan pembayaran...';
            }
        });
    }


    // =====================================================
    // VALIDASI NOMINAL PEMBAYARAN PIUTANG SAAT DIKETIK
    // =====================================================

    const inputNominalPembayaranPiutang = document.getElementById(
        'inputNominalPembayaranPiutang'
    );

    if (inputNominalPembayaranPiutang) {
        inputNominalPembayaranPiutang.addEventListener('input', () => {
            const nominal = Number(inputNominalPembayaranPiutang.value) || 0;
            const sisa = Number(inputNominalPembayaranPiutang.max) || 0;

            inputNominalPembayaranPiutang.setCustomValidity(
                nominal > sisa
                    ? 'Nominal pembayaran melebihi sisa piutang.'
                    : ''
            );
        });
    }


    
    // =====================================================
    // MODAL — EDIT TRANSAKSI
    // =====================================================

    window.bukaModalEditTransaksi = function (button) {
        const modal = document.getElementById('modalEditTransaksi');
        const form = document.getElementById('formEditTransaksi');

        if (!modal || !form || !button) {
            return;
        }

        const data = button.dataset;

        const tipe = document.getElementById('editTipeTransaksi');
        const kategori = document.getElementById('editKategoriTransaksi');

        const wrapperKategori = document.getElementById(
            'wrapperKategoriTransaksi'
        );

        const nominal = document.getElementById(
            'editNominalTransaksi'
        );

        const tanggal = document.getElementById(
            'editTanggalTransaksi'
        );

        const keterangan = document.getElementById(
            'editKeteranganTransaksi'
        );

        const metode = document.getElementById(
            'editMetodePembayaran'
        );

        const bukti = document.getElementById(
            'editBuktiTransaksi'
        );

        const namaPihak = form.querySelector('[data-nama-pihak]');

        // URL transaksi.
        form.action = data.url;

        // Jenis transaksi.
        tipe.value = data.tipe || '';

        if (data.tipe === 'Pemasukan') {
            wrapperKategori.classList.add('hidden');

            kategori.value = 'Termin';
            kategori.removeAttribute('required');
            kategori.disabled = true;

        } else {
            wrapperKategori.classList.remove('hidden');

            kategori.disabled = false;
            kategori.value = data.kategori || '';
            kategori.setAttribute('required', 'required');
        }

        // Nominal.
        nominal.value = data.nominal
            ? Math.round(Number(data.nominal.replace(',', '.'))).toString()
            : '';

        // Tanggal.
        tanggal.value = data.tanggal || '';

        // =============================================
        // PARSING KETERANGAN DAN NAMA PIHAK
        // =============================================

        let keteranganBersih = data.keterangan || '';
        let namaPihakLama = '';

        const polaNamaPihak = /^(Pengirim|Penerima):\s*([^|]*?)(?:\s*\|\s*(.*))?$/i;

        const hasilParsing = keteranganBersih.match(polaNamaPihak);

        if (hasilParsing) {
            namaPihakLama = hasilParsing[2].trim();
            keteranganBersih = (hasilParsing[3] || '').trim();
        }

        // Tampilkan keterangan tanpa awalan Pengirim/Penerima.
        keterangan.value = keteranganBersih;

        // =============================================
        // METODE PEMBAYARAN
        // =============================================

        if (metode) {
            metode.value = data.metode || 'Cash';

            // Perbarui tampilan field nama pihak.
            aturFieldNamaPihak(metode);
        }

        // Isi nama pengirim atau penerima.
        if (namaPihak) {
            namaPihak.value = namaPihakLama;
        }

        // Bukti transaksi.
        if (bukti) {
            bukti.value = '';
        }

        // Buka modal.
        bukaModal('modalEditTransaksi');

        if (data.tipe === 'Pengeluaran') {
            kategori.focus();
        } else {
            nominal.focus();
        }
    };


    window.tutupModalEditTransaksi = function () {
        tutupModal('modalEditTransaksi');
    };



    // =====================================================
    // SUBMIT — EDIT TRANSAKSI
    // =====================================================

    const formEditTransaksi = document.getElementById(
        'formEditTransaksi'
    );

    if (formEditTransaksi) {
        formEditTransaksi.addEventListener('submit', event => {

            if (!formEditTransaksi.reportValidity()) {
                event.preventDefault();
                return;
            }

            const tombolSubmit = formEditTransaksi.querySelector(
                'button[type="submit"]'
            );

            if (tombolSubmit) {
                tombolSubmit.disabled = true;
                tombolSubmit.textContent = 'Menyimpan perubahan...';
            }
        });
    }


    // =====================================================
    // TUTUP MODAL DENGAN ESC
    // =====================================================

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') {
            return;
        }

        const modalAktif = document.querySelector(
            '[data-modal="true"]:not(.hidden)'
        );

        if (!modalAktif) {
            return;
        }

        tutupModal(modalAktif.id);
    });


    // =====================================================
    // FILTER BUKU KAS
    // =====================================================

    const searchInput = document.getElementById('cariTransaksi');

    const filterInput = document.getElementById(
        'filterTipeTransaksi'
    );


    function filterBukuKas() {
        if (!searchInput || !filterInput) {
            return;
        }

        const keyword = searchInput.value.toLowerCase().trim();

        const tipeFilter = filterInput.value.toLowerCase();

        const rows = document.querySelectorAll(
            '#tabelBukuKas .row-transaksi'
        );

        let adaHasil = false;

        rows.forEach(row => {

            const isiBaris = row.textContent.toLowerCase();

            const tipe = (
                row.getAttribute('data-tipe') || ''
            ).toLowerCase();

            const cocokKeyword = isiBaris.includes(keyword);

            const cocokTipe =
                tipeFilter === '' || tipe === tipeFilter;

            const tampil = cocokKeyword && cocokTipe;

            row.style.display = tampil ? '' : 'none';

            if (tampil) {
                adaHasil = true;
            }
        });

        const pesanKosong = document.getElementById(
            'pesanTransaksiKosong'
        );

        if (pesanKosong) {
            pesanKosong.classList.toggle('hidden', adaHasil);
        }
    }


    // =====================================================
    // EVENT FILTER
    // =====================================================

    if (searchInput) {
        searchInput.addEventListener('input', filterBukuKas);
    }

    if (filterInput) {
        filterInput.addEventListener('change', filterBukuKas);
    }


    // =====================================================
    // BUKTI PEMBAYARAN GAJI — REFERENSI ELEMEN
    // =====================================================

    const formBayarGaji = document.getElementById('formBayarGaji');

    const inputBuktiFileGaji = document.getElementById(
        'inputBuktiFileGaji'
    );

    const namaBuktiFileGaji = document.getElementById(
        'namaBuktiFileGaji'
    );

    const teksNamaBuktiFileGaji = document.getElementById(
        'teksNamaBuktiFileGaji'
    );

    const pratinjauBuktiGaji = document.getElementById(
        'pratinjauBuktiGaji'
    );

    const gambarBuktiGaji = document.getElementById(
        'gambarBuktiGaji'
    );

    const btnKonfirmasiGaji = document.getElementById(
        'btnKonfirmasiGaji'
    );

    let urlPratinjauBuktiGaji = null;


    // =====================================================
    // RESET BUKTI PEMBAYARAN
    // =====================================================

    function resetBuktiPembayaran() {

        if (urlPratinjauBuktiGaji) {
            URL.revokeObjectURL(urlPratinjauBuktiGaji);
            urlPratinjauBuktiGaji = null;
        }

        if (inputBuktiFileGaji) {
            inputBuktiFileGaji.value = '';
        }

        if (teksNamaBuktiFileGaji) {
            teksNamaBuktiFileGaji.textContent = '';
        }

        if (namaBuktiFileGaji) {
            namaBuktiFileGaji.classList.add('hidden');
            namaBuktiFileGaji.classList.remove('flex');
        }

        if (gambarBuktiGaji) {
            gambarBuktiGaji.removeAttribute('src');
        }

        if (pratinjauBuktiGaji) {
            pratinjauBuktiGaji.classList.add('hidden');
        }
    }


    // =====================================================
    // AJAX — PREVIEW GAJI
    // =====================================================

    const formCekGaji = document.getElementById('formCekGaji');

    if (formCekGaji) {

        formCekGaji.addEventListener('submit', async event => {

            event.preventDefault();

            const btnCek = document.getElementById('btnCekGaji');

            const areaHasil = document.getElementById(
                'areaHasilGaji'
            );

            if (!btnCek || !areaHasil) {
                console.error(
                    'Tombol cek gaji atau area hasil gaji tidak ditemukan.'
                );

                return;
            }

            if (!config.previewGajiUrl) {
                tampilkanError(
                    'URL preview gaji belum dikonfigurasi. Periksa konfigurasi manajemenDanaProyekConfig.'
                );

                return;
            }

            const textLama = btnCek.innerHTML;

            btnCek.disabled = true;
            btnCek.innerHTML = 'Menghitung...';

            areaHasil.classList.add('hidden');

            const formData = new FormData(formCekGaji);

            try {

                const response = await fetch(
                    config.previewGajiUrl,
                    {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    }
                );

                let result;

                try {
                    result = await response.json();

                } catch (parseError) {
                    throw new Error(
                        'Server mengirim response yang tidak valid. Periksa route dan controller preview gaji.'
                    );
                }

                // =============================================
                // RESPONSE ERROR
                // =============================================

                if (
                    !response.ok ||
                    result.success !== true ||
                    !result.data
                ) {

                    let message =
                        result.message ||
                        'Data gaji tidak dapat dihitung.';

                    if (!result.message && result.errors) {
                        message = Object.values(result.errors)
                            .flat()
                            .join('\n');
                    }

                    tampilkanError(message);

                    return;
                }

                // =============================================
                // DATA BERHASIL
                // =============================================

                const data = result.data;

                const txtHariFull = document.getElementById(
                    'txtHariFull'
                );

                if (txtHariFull) {
                    txtHariFull.innerText = data.hari_full ?? 0;
                }

                const txtHariSetengah = document.getElementById(
                    'txtHariSetengah'
                );

                if (txtHariSetengah) {
                    txtHariSetengah.innerText =
                        data.hari_setengah ?? 0;
                }

                const txtUpahKotor = document.getElementById(
                    'txtUpahKotor'
                );

                if (txtUpahKotor) {
                    txtUpahKotor.innerText =
                        'Rp ' + formatRupiah(data.upah_kotor);
                }

                const txtPotonganKasbon = document.getElementById(
                    'txtPotonganKasbon'
                );

                if (txtPotonganKasbon) {
                    txtPotonganKasbon.innerText =
                        '- Rp ' + formatRupiah(data.potongan_kasbon);
                }

                const txtGajiBersih = document.getElementById(
                    'txtGajiBersih'
                );

                if (txtGajiBersih) {
                    txtGajiBersih.innerText =
                        'Rp ' + formatRupiah(data.upah_bersih);
                }

                // Nominal pembayaran.
                const inputNominalDibayar = document.getElementById(
                    'inputNominalDibayar'
                );

                if (inputNominalDibayar) {
                    inputNominalDibayar.value = Math.max(
                        0,
                        Number(data.upah_bersih) || 0
                    );
                }

                // Data final pembayaran.
                const finalPegawaiId = document.getElementById(
                    'finalPegawaiId'
                );

                if (finalPegawaiId) {
                    finalPegawaiId.value =
                        data.pegawai_id ??
                        formData.get('pegawai_id') ??
                        '';
                }

                const finalStartDate = document.getElementById(
                    'finalStartDate'
                );

                if (finalStartDate) {
                    finalStartDate.value =
                        formData.get('start_date') || '';
                }

                const finalEndDate = document.getElementById(
                    'finalEndDate'
                );

                if (finalEndDate) {
                    finalEndDate.value =
                        formData.get('end_date') || '';
                }

                const finalEstimasiSistem = document.getElementById(
                    'finalEstimasiSistem'
                );

                if (finalEstimasiSistem) {
                    finalEstimasiSistem.value =
                        Number(data.upah_bersih) || 0;
                }

                const finalIdAbsensi = document.getElementById(
                    'finalIdAbsensi'
                );

                if (finalIdAbsensi) {
                    finalIdAbsensi.value = JSON.stringify(
                        Array.isArray(data.attendance_ids)
                            ? data.attendance_ids
                            : []
                    );
                }

                // Reset bukti untuk preview baru.
                resetBuktiPembayaran();

                // Tampilkan hasil.
                areaHasil.classList.remove('hidden');

            } catch (error) {

                console.error('Preview gaji error:', error);

                tampilkanError(
                    error.message ||
                    'Gagal mengambil data gaji. Silakan coba lagi.'
                );

            } finally {

                btnCek.innerHTML = textLama;
                btnCek.disabled = false;
            }
        });
    }


    // =====================================================
    // PILIH FILE BUKTI PEMBAYARAN GAJI
    // =====================================================

    if (inputBuktiFileGaji) {

        inputBuktiFileGaji.addEventListener('change', () => {

            const file = inputBuktiFileGaji.files?.[0];

            if (urlPratinjauBuktiGaji) {
                URL.revokeObjectURL(urlPratinjauBuktiGaji);
                urlPratinjauBuktiGaji = null;
            }

            if (gambarBuktiGaji) {
                gambarBuktiGaji.removeAttribute('src');
            }

            if (namaBuktiFileGaji) {
                namaBuktiFileGaji.classList.add('hidden');
                namaBuktiFileGaji.classList.remove('flex');
            }

            if (pratinjauBuktiGaji) {
                pratinjauBuktiGaji.classList.add('hidden');
            }

            if (!file) {
                return;
            }

            const ekstensiDiizinkan =
                /\.(jpg|jpeg|png|pdf)$/i.test(file.name);

            if (!ekstensiDiizinkan) {

                inputBuktiFileGaji.value = '';

                tampilkanError(
                    'Format bukti pembayaran harus JPG, JPEG, PNG, atau PDF.'
                );

                return;
            }

            const batasUkuran = 5 * 1024 * 1024;

            if (file.size > batasUkuran) {

                inputBuktiFileGaji.value = '';

                tampilkanError(
                    'Ukuran file bukti pembayaran maksimal 5 MB.'
                );

                return;
            }

            if (teksNamaBuktiFileGaji) {
                teksNamaBuktiFileGaji.textContent = file.name;
            }

            if (namaBuktiFileGaji) {
                namaBuktiFileGaji.classList.remove('hidden');
                namaBuktiFileGaji.classList.add('flex');
            }

            if (
                file.type.startsWith('image/') &&
                gambarBuktiGaji &&
                pratinjauBuktiGaji
            ) {

                urlPratinjauBuktiGaji = URL.createObjectURL(file);

                gambarBuktiGaji.src = urlPratinjauBuktiGaji;

                pratinjauBuktiGaji.classList.remove('hidden');
            }
        });
    }


    // =====================================================
    // SUBMIT PEMBAYARAN GAJI
    // =====================================================

    if (formBayarGaji && btnKonfirmasiGaji) {

        formBayarGaji.addEventListener('submit', event => {

            if (!formBayarGaji.reportValidity()) {
                event.preventDefault();
                return;
            }

            if (
                !inputBuktiFileGaji ||
                !inputBuktiFileGaji.files ||
                inputBuktiFileGaji.files.length === 0
            ) {

                event.preventDefault();

                tampilkanError(
                    'Silakan unggah bukti pembayaran terlebih dahulu.'
                );

                return;
            }

            if (btnKonfirmasiGaji.disabled) {
                event.preventDefault();
                return;
            }

            btnKonfirmasiGaji.disabled = true;

            btnKonfirmasiGaji.textContent =
                'Memproses pembayaran...';
        });
    }


    // =====================================================
    // SUBMIT FORM TERMIN / PIUTANG / PENGELUARAN
    // =====================================================

    const formTransaksiBaru = document.querySelectorAll(
        '#modalCatatPemasukan form, ' +
        '#modalCatatPiutang form, ' +
        '#modalCatatPengeluaran form'
    );

    formTransaksiBaru.forEach(form => {

        form.addEventListener('submit', event => {

            if (!form.reportValidity()) {
                event.preventDefault();
                return;
            }

            const tombolSubmit = form.querySelector(
                'button[type="submit"]'
            );

            if (!tombolSubmit) {
                return;
            }

            if (tombolSubmit.disabled) {
                event.preventDefault();
                return;
            }

            tombolSubmit.disabled = true;
            tombolSubmit.textContent = 'Menyimpan...';
        });
    });


    // =====================================================
    // SWEETALERT — SESSION & VALIDASI LARAVEL
    // =====================================================

    if (typeof window.Swal !== 'undefined') {

        // Sukses.
        if (config.successMessage) {

            window.Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: config.successMessage,
                confirmButtonColor: '#0f172a',
                timer: 2500,
                timerProgressBar: true,
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl'
                }
            });
        }

        // Error dari controller.
        if (config.errorMessage) {

            window.Swal.fire({
                icon: 'error',
                title: 'Tidak dapat diproses',
                text: config.errorMessage,
                confirmButtonColor: '#0f172a',
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl'
                }
            });
        }

        // Error validasi Laravel.
        if (
            config.hasValidationErrors &&
            Array.isArray(config.validationErrors) &&
            config.validationErrors.length
        ) {

            window.Swal.fire({
                icon: 'error',
                title: 'Validasi gagal',

                html: config.validationErrors
                    .map(pesan => {
                        const elemen = document.createElement('div');
                        elemen.textContent = pesan;
                        return elemen.outerHTML;
                    })
                    .join(''),

                confirmButtonColor: '#0f172a',

                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl'
                }
            });
        }
    }

});
