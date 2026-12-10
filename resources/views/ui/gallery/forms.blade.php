{{-- Gallery section (T011 part B): field, input, textarea, select, checkbox, radio in every state. --}}
@php
    $classrooms = [
        '7a' => 'VII A', '7b' => 'VII B', '8a' => 'VIII A', '8b' => 'VIII B', '8c' => 'VIII C',
        '9a' => 'IX A', '9b' => 'IX B',
    ];
    $subjects = [
        'mtk' => 'Matematika', 'ipa' => 'IPA', 'ips' => 'IPS', 'bindo' => 'Bahasa Indonesia', 'bing' => 'Bahasa Inggris',
    ];
    $stateLabelClasses = 'm-0 text-caption text-ink-2';
@endphp

<section id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-judul" class="grid scroll-mt-20 gap-4">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="{{ $sectionId }}-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">{{ $sectionTitle }}</h2>
        <p class="m-0 max-w-[70ch] text-ink-2">Label di atas isian, bantuan di bawahnya. Kesalahan selalu memakai ikon dan kalimat, bukan warna saja.</p>
    </div>

    <x-ui.card title="Isian teks">
        <div class="grid gap-x-4 gap-y-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="grid content-start gap-1.5">
                <p class="{{ $stateLabelClasses }}">Biasa</p>
                <x-ui.input id="g-nama" name="name" label="Nama" placeholder="Nama lengkap siswa" help="Sesuai rapor." />
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $stateLabelClasses }}">Hover</p>
                <x-ui.input id="g-cari" type="search" label="Cari ujian" value="Persamaan linear" preview="hover" />
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $stateLabelClasses }}">Fokus</p>
                <x-ui.input id="g-wali" label="Nama orang tua atau wali" value="Siti Aminah" preview="focus" help="Garis indigo dan bingkai fokus indigo 2 px." required />
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $stateLabelClasses }}">Kesalahan</p>
                <x-ui.input id="g-lahir" label="Tanggal lahir" value="12/12/2027" error="Tanggal lahir tidak boleh setelah hari ini." />
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $stateLabelClasses }}">Nonaktif</p>
                <x-ui.input id="g-nis" label="NIS" value="2024081207" disabled help="Dibuat otomatis, tidak bisa diubah." />
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $stateLabelClasses }}">Opsional</p>
                <x-ui.input id="g-hp" type="tel" inputmode="tel" label="Nomor HP orang tua" placeholder="08xx xxxx xxxx" optional />
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $stateLabelClasses }}">Tanpa label terlihat</p>
                <x-ui.input id="g-token" label="Kode ujian" hide-label placeholder="Kode ujian, misalnya MTK-8B" autocomplete="off" />
            </div>
            <div class="grid content-start gap-1.5" x-data="{ nilai: 78 }">
                <p class="{{ $stateLabelClasses }}">Dengan Alpine (x-model)</p>
                <x-ui.input id="g-kkm" type="number" min="0" max="100" label="KKM" x-model.number="nilai" help="Nilai minimal untuk tuntas." />
                <p class="m-0 text-meta text-ink-2" aria-live="polite">Siswa tuntas jika nilainya <span class="font-semibold text-ink" x-text="nilai">78</span> atau lebih.</p>
            </div>
        </div>
    </x-ui.card>

    <div class="grid items-start gap-4 lg:grid-cols-2">
        <x-ui.card title="Teks panjang">
            <div class="grid gap-5">
                <div class="grid content-start gap-1.5" x-data="{ jawaban: 'Karena 2x + 5 = 17, maka 2x = 12, jadi x = 6.' }">
                    <p class="{{ $stateLabelClasses }}">Biasa, dengan penghitung huruf (Alpine)</p>
                    <x-ui.textarea id="g-esai" label="Jawaban esai soal 27" x-model="jawaban" rows="4" maxlength="1000" help="Tulis langkah pengerjaannya, bukan hanya hasil akhir." />
                    <p class="m-0 text-right text-meta text-ink-2"><span x-text="jawaban.length">44</span> dari 1000 karakter</p>
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Fokus</p>
                    <x-ui.textarea id="g-catatan" label="Catatan untuk guru" rows="3" preview="focus" optional>Soal nomor 12 gambarnya kurang jelas.</x-ui.textarea>
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Kesalahan</p>
                    <x-ui.textarea id="g-esai-kosong" label="Jawaban esai soal 28" rows="3" error="Jawaban masih kosong. Tulis jawabanmu sebelum mengirim ujian." />
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Nonaktif</p>
                    <x-ui.textarea id="g-esai-kunci" label="Jawaban esai soal 29" rows="3" disabled help="Waktu habis, jawaban sudah dikunci.">Gaya gravitasi menarik benda ke pusat bumi.</x-ui.textarea>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Pilihan daftar">
            <div class="grid gap-x-4 gap-y-5 sm:grid-cols-2">
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Biasa</p>
                    <x-ui.select id="g-kelas" name="classroom" label="Kelas" :options="$classrooms" value="8b" />
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Hover</p>
                    <x-ui.select id="g-semester-pilih" label="Semester" :options="['1' => 'Ganjil', '2' => 'Genap']" value="1" preview="hover" />
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Fokus</p>
                    <x-ui.select id="g-mapel-fokus" label="Mata pelajaran" :options="$subjects" value="ipa" preview="focus" />
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Kesalahan</p>
                    <x-ui.select id="g-mapel" label="Mata pelajaran" :options="$subjects" placeholder="Pilih mata pelajaran" error="Pilih mata pelajaran dulu." required />
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Nonaktif</p>
                    <x-ui.select id="g-tahun" label="Tahun ajaran" disabled help="Ditentukan oleh admin sekolah.">
                        <option selected>2026/2027</option>
                    </x-ui.select>
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $stateLabelClasses }}">Tanpa label terlihat (penyaring)</p>
                    <x-ui.select id="g-saring" label="Saring status ujian" hide-label :options="['semua' => 'Semua status', 'buka' => 'Berlangsung', 'segera' => 'Akan datang', 'selesai' => 'Selesai']" />
                </div>
            </div>
        </x-ui.card>
    </div>

    <x-ui.card title="Kotak centang dan tombol radio">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
            <x-ui.field group for="g-kelas-ujian" label="Kelas yang ikut ujian" help="Centang satu kelas atau lebih.">
                <x-ui.checkbox name="classrooms[]" value="8a" label="VIII A" checked />
                <x-ui.checkbox name="classrooms[]" value="8b" label="VIII B" checked />
                <x-ui.checkbox name="classrooms[]" value="8c" label="VIII C" />
                <x-ui.checkbox name="classrooms[]" value="8d" label="VIII D" disabled help="Sedang karyawisata, tidak bisa dipilih." />
            </x-ui.field>

            <div class="grid content-start gap-3">
                <p class="m-0 text-sm font-semibold">Keadaan kotak centang</p>
                <x-ui.checkbox id="g-cb-hover" label="Hover" preview="hover" />
                <x-ui.checkbox id="g-cb-fokus" label="Fokus" preview="focus" />
                <x-ui.checkbox id="g-cb-dipilih" label="Dipilih" checked />
                <x-ui.checkbox id="g-cb-nonaktif" label="Nonaktif, dipilih" checked disabled />
                <x-ui.checkbox id="g-cb-setuju" label="Saya sudah memeriksa semua jawaban." required error="Centang dulu sebelum mengirim ujian." />
            </div>

            <div class="grid content-start gap-6">
                <x-ui.field group for="g-semester" label="Semester" help="Nilai rapor dihitung per semester.">
                    <x-ui.radio name="semester" value="1" label="Ganjil" checked />
                    <x-ui.radio name="semester" value="2" label="Genap" />
                </x-ui.field>

                <x-ui.field group for="g-jenis-kelamin" label="Jenis kelamin" required error="Pilih salah satu jenis kelamin.">
                    <x-ui.radio name="gender" value="L" label="Laki-laki" invalid />
                    <x-ui.radio name="gender" value="P" label="Perempuan" invalid />
                </x-ui.field>
            </div>

            <div class="grid content-start gap-3">
                <p class="m-0 text-sm font-semibold">Keadaan tombol radio</p>
                <x-ui.radio id="g-rd-hover" name="demo-radio-hover" value="h" label="Hover" preview="hover" />
                <x-ui.radio id="g-rd-fokus" name="demo-radio-fokus" value="f" label="Fokus" preview="focus" />
                <x-ui.radio id="g-rd-nonaktif" name="demo-radio-nonaktif" value="3" label="Semester pendek" disabled help="Nonaktif: tidak ada di SMP." />
            </div>

            <div class="grid content-start gap-3" x-data="{ rows: [{ id: 1, label: 'A' }, { id: 2, label: 'B' }] }">
                <p class="m-0 text-sm font-semibold">Di dalam x-for: id per baris dari x-bind:id</p>
                <template x-for="row in rows" :key="row.id">
                    <div class="grid gap-2">
                        <x-ui.input type="number" min="1" value="1" label="Bobot" x-bind:id="'g-bobot-' + row.id" />
                        <x-ui.radio name="g-kunci" label="Jawaban benar" x-bind:id="'g-kunci-' + row.id" x-bind:value="row.label" />
                    </div>
                </template>
            </div>
        </div>
    </x-ui.card>
</section>
