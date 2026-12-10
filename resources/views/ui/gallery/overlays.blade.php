{{--
    Gallery section (T012 part B): modal, confirm, side-panel, dropdown, toast.
    Open states are drawn in place with `preview` (a dimmed stage, no overlay and no focus trap)
    or `open`, so the screenshot shows them without covering the page. The "Coba" buttons open the
    real overlays, which trap focus and close on Escape.
--}}
@php
    $labelClass = 'm-0 text-meta font-semibold text-ink-2 [font-stretch:85%]';

    $downloadItems = [
        ['label' => 'Unduh rapor (PDF)', 'icon' => 'file-down', 'href' => '#galeri-overlays'],
        ['label' => 'Cetak rapor', 'icon' => 'printer', 'attributes' => ['x-on:click' => "\$dispatch('toast', { type: 'info', message: 'Rapor siap dicetak.' })"]],
        ['label' => 'Kirim ke orang tua', 'icon' => 'send', 'disabled' => true],
    ];

    $rowItems = [
        ['label' => 'Lihat jawaban', 'icon' => 'eye', 'current' => true],
        ['label' => 'Ubah nilai', 'icon' => 'pencil'],
        ['label' => 'Izinkan ujian ulang', 'icon' => 'rotate-ccw'],
        ['separator' => true],
        ['label' => 'Hapus hasil ujian', 'icon' => 'trash', 'tone' => 'danger'],
    ];

    $semesterItems = [
        ['label' => 'Semester 1 (Ganjil)', 'current' => true],
        ['label' => 'Semester 2 (Genap)'],
    ];
@endphp

<section id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-judul" class="grid scroll-mt-20 gap-4">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="{{ $sectionId }}-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">{{ $sectionTitle }}</h2>
        <p class="m-0 max-w-[70ch] text-ink-2">Lapisan di atas halaman: fokus terkunci di dalamnya, Esc menutupnya, lalu fokus kembali ke tombol pembukanya.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-2">
        {{-- Modal --}}
        <x-ui.card title="Modal">
            <x-slot:actions>
                <x-ui.button size="sm" icon="eye" x-on:click="$dispatch('open-modal', 'galeri-modal')">Coba modal</x-ui.button>
            </x-slot:actions>
            <div class="grid gap-3">
                <p class="{{ $labelClass }}">Terbuka (contoh di tempat)</p>
                <x-ui.modal preview id="galeri-modal-contoh" title="Rincian nilai" description="UH Teks Eksposisi, Bahasa Indonesia">
                    <dl class="m-0 grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-2 text-control">
                        <dt class="text-ink-2">Pilihan ganda (20 soal)</dt><dd class="m-0 font-semibold">68</dd>
                        <dt class="text-ink-2">Esai (2 soal)</dt><dd class="m-0 font-semibold">18</dd>
                        <dt class="border-t-line-thin border-rule-soft pt-2 font-semibold">Nilai akhir</dt>
                        <dd class="m-0 border-t-line-thin border-rule-soft pt-2"><x-ui.tag status="ok">86, Lulus</x-ui.tag></dd>
                    </dl>
                    <x-slot:footer>
                        <x-ui.button icon="printer">Cetak</x-ui.button>
                        <x-ui.button variant="primary" x-on:click="close()">Selesai</x-ui.button>
                    </x-slot:footer>
                </x-ui.modal>
                <p class="{{ $labelClass }}">Tanpa tombol bawah, ukuran kecil</p>
                <x-ui.modal preview size="sm" id="galeri-modal-kecil" title="Kode ujian">
                    <p class="m-0">Masukkan kode <b>MTK-8B-07</b> yang ditulis guru di papan tulis untuk membuka ujian.</p>
                </x-ui.modal>
            </div>
        </x-ui.card>

        {{-- Confirm --}}
        <x-ui.card title="Konfirmasi">
            <x-slot:actions>
                <x-ui.button size="sm" icon="eye" x-on:click="$dispatch('open-modal', 'galeri-konfirmasi')">Coba konfirmasi</x-ui.button>
                <x-ui.button size="sm" icon="circle-alert" x-on:click="$dispatch('open-modal', 'galeri-konfirmasi-gagal')">Coba gagal</x-ui.button>
            </x-slot:actions>
            <div class="grid gap-3">
                <p class="{{ $labelClass }}">Perhatian: langkah yang tidak bisa diulang</p>
                <x-ui.confirm preview id="galeri-konfirmasi-kirim" title="Akhiri ujian sekarang?" confirm-label="Ya, kirim">
                    <b>10 soal belum dijawab.</b> Jawaban tidak bisa diubah setelah dikirim.
                </x-ui.confirm>
                <div class="grid gap-3">
                    <div class="grid content-start gap-3">
                        <p class="{{ $labelClass }}">Bahaya: menghapus</p>
                        <x-ui.confirm preview tone="bad" id="galeri-konfirmasi-hapus" title="Hapus hasil ujian Rani?" confirm-label="Hapus">
                            Nilai UH Teks Eksposisi milik Rani Saputri (VIII B) ikut terhapus.
                        </x-ui.confirm>
                    </div>
                    <div class="grid content-start gap-3">
                        <p class="{{ $labelClass }}">Sedang diproses</p>
                        <x-ui.confirm preview loading tone="info" id="galeri-konfirmasi-proses" title="Mulai ujian sekarang?" confirm-label="Mulai" loading-text="Membuka...">
                            Waktu 60 menit mulai berjalan saat ujian dibuka.
                        </x-ui.confirm>
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- Side panel --}}
        <x-ui.card title="Panel samping">
            <x-slot:actions>
                <x-ui.button size="sm" icon="plus" x-on:click="$dispatch('open-modal', 'galeri-panel')">Coba panel</x-ui.button>
            </x-slot:actions>
            <div class="grid gap-3">
                <p class="{{ $labelClass }}">Terbuka dengan satu kesalahan isian (contoh di tempat)</p>
                <x-ui.side-panel preview id="galeri-panel-contoh" title="Tambah Siswa" description="Masuk ke kelas VIII B">
                    <form id="galeri-panel-form" class="grid gap-3.5" x-on:submit.prevent>
                        <x-ui.input id="lp-nama" label="Nama" value="Nadia Putri Ramadhani" />
                        <x-ui.select id="lp-jk" label="Jenis kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" value="P" />
                        <x-ui.input id="lp-alamat" label="Alamat" value="Jl." error="Alamat terlalu pendek. Tulis minimal 5 karakter, misalnya nama jalan dan kecamatan." />
                    </form>
                    <x-slot:footer>
                        <x-ui.button type="submit" form="galeri-panel-form" variant="primary" class="flex-1">Tambahkan Siswa</x-ui.button>
                        <x-ui.button type="reset" form="galeri-panel-form" variant="danger">Reset</x-ui.button>
                    </x-slot:footer>
                </x-ui.side-panel>
            </div>
        </x-ui.card>

        {{-- Dropdown --}}
        <x-ui.card title="Menu tarik-turun">
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <p class="{{ $labelClass }}">Tertutup: dengan teks, dengan ikon saja</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.dropdown label="Unduh" icon="download" :items="$downloadItems" />
                        <x-ui.dropdown label="Semester 1" variant="ghost" :items="$semesterItems" />
                        <x-ui.dropdown icon-only label="Aksi untuk Rani Saputri" :items="$rowItems" align="right" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <p class="{{ $labelClass }}">Terbuka: item terpilih, item nonaktif, item hapus</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="min-h-[200px]"><x-ui.dropdown open label="Unduh" icon="download" :items="$downloadItems" /></div>
                        <div class="flex min-h-[290px] items-start justify-end"><x-ui.dropdown open icon-only label="Aksi untuk Bima Pratama" :items="$rowItems" align="right" /></div>
                    </div>
                </div>
                <div class="grid gap-2">
                    <p class="{{ $labelClass }}">Di dalam tabel: menu keluar dari kotak tabel, tidak terpotong</p>
                    <div id="galeri-menu-tabel" class="grid min-h-[300px] content-start">
                        <x-ui.table caption="Contoh menu aksi di baris tabel" dense>
                            <x-slot:head>
                                <th scope="col">Nama</th>
                                <th scope="col" class="text-right">Aksi</th>
                            </x-slot:head>
                            <tr>
                                <th scope="row">Citra Lestari</th>
                                <td class="text-right"><x-ui.dropdown open icon-only label="Aksi untuk Citra Lestari" :items="$rowItems" align="right" /></td>
                            </tr>
                        </x-ui.table>
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- Toast --}}
        <x-ui.card title="Toast" class="lg:col-span-2">
            <x-slot:actions>
                <x-ui.button size="sm" icon="circle-check" x-on:click="$dispatch('toast', { type: 'ok', message: 'Jawaban tersimpan.' })">Coba berhasil</x-ui.button>
                <x-ui.button size="sm" icon="circle-alert" x-on:click="$dispatch('toast', { type: 'bad', message: 'Jawaban belum terkirim.' })">Coba gagal</x-ui.button>
                <x-ui.button size="sm" icon="triangle-alert" x-on:click="$dispatch('toast', { type: 'warn', message: 'Sisa waktu 5 menit.' })">Coba peringatan</x-ui.button>
            </x-slot:actions>
            <p class="m-0 mb-4 text-meta text-ink-2" id="galeri-toast-waktu">
                Gagal dan peringatan tetap tampil sampai ditutup. Berhasil dan info hilang setelah 5 detik;
                hitungannya berhenti selama kursor di atas toast atau fokus ada di dalamnya.
            </p>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="grid content-start gap-2">
                    <p class="{{ $labelClass }}">Empat jenis: bentuk ikon berbeda, bukan hanya warna</p>
                    <div class="grid max-w-[360px] gap-2">
                        <x-ui.toast type="ok">Jawaban tersimpan.</x-ui.toast>
                        <x-ui.toast type="warn">Sisa waktu 5 menit.</x-ui.toast>
                        <x-ui.toast type="bad">Jawaban belum terkirim.</x-ui.toast>
                        <x-ui.toast type="info">Nilai UH Teks Eksposisi sudah keluar.</x-ui.toast>
                    </div>
                </div>
                <div class="grid content-start gap-2">
                    <p class="{{ $labelClass }}">Dengan judul dan tindakan; tanpa tombol tutup</p>
                    <div class="grid max-w-[360px] gap-2">
                        <x-ui.toast type="bad" title="Koneksi terputus">
                            Jawaban disimpan di perangkat ini dan dikirim saat tersambung lagi.
                            <x-slot:action>
                                <x-ui.button size="sm" icon="refresh-cw">Coba lagi</x-ui.button>
                            </x-slot:action>
                        </x-ui.toast>
                        <x-ui.toast type="ok" title="Ujian terkirim" :dismissible="false">
                            Matematika, Bab 3 Persamaan Linear. Nilai keluar setelah diperiksa guru.
                        </x-ui.toast>
                    </div>
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- The real overlays behind the "Coba" buttons (hidden until opened). --}}
    <x-ui.modal name="galeri-modal" title="Rincian nilai" description="UH Teks Eksposisi, Bahasa Indonesia">
        <p class="m-0">Nilai akhir <b>86</b> dari pilihan ganda 68 dan esai 18. Tekan Esc atau Selesai untuk menutup.</p>
        <x-slot:footer>
            <x-ui.button variant="primary" x-on:click="close()">Selesai</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.confirm name="galeri-konfirmasi" title="Akhiri ujian sekarang?" confirm-label="Ya, kirim"
        action="new Promise((selesai) => setTimeout(selesai, 1200)).then(() => $dispatch('toast', { type: 'ok', message: 'Ujian terkirim.' }))">
        <b>10 soal belum dijawab.</b> Jawaban tidak bisa diubah setelah dikirim.
    </x-ui.confirm>

    {{-- P23: the request fails; the dialog stays open, focus returns to the confirm button. --}}
    <x-ui.confirm name="galeri-konfirmasi-gagal" title="Akhiri ujian sekarang?" confirm-label="Ya, kirim"
        action="new Promise((selesai, gagal) => setTimeout(gagal, 1200)).catch((alasan) => { $dispatch('toast', { type: 'bad', message: 'Ujian belum terkirim. Coba lagi.' }); throw alasan })">
        Contoh permintaan yang gagal: dialog tetap terbuka dan fokus kembali ke tombol kirim.
    </x-ui.confirm>

    <x-ui.side-panel name="galeri-panel" title="Tambah Siswa" description="Masuk ke kelas VIII B">
        <form id="galeri-panel-form-langsung" class="grid gap-3.5" x-on:submit.prevent="close(); $dispatch('toast', { type: 'ok', message: 'Siswa ditambahkan.' })">
            <x-ui.input id="lp-nama-langsung" label="Nama" />
            <x-ui.select id="lp-jk-langsung" label="Jenis kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" placeholder="Pilih jenis kelamin" />
        </form>
        <x-slot:footer>
            <x-ui.button type="submit" form="galeri-panel-form-langsung" variant="primary" class="flex-1">Tambahkan Siswa</x-ui.button>
            <x-ui.button x-on:click="close()">Batal</x-ui.button>
        </x-slot:footer>
    </x-ui.side-panel>
</section>
