{{--
    Gallery section (T033 part B): table toolbar (search, filter, result count), bulk action bar
    and file drop zone, for the teacher and admin pages. The first example works live (Alpine);
    hover, focus and drag-over cannot be held in a screenshot, so those are forced with the
    components' gallery-only preview options (marked "dipaksa").
--}}
@php
    $students = [
        ['name' => 'Adi Nugroho', 'gender' => 'L', 'nis' => '2024011201', 'status' => 'ok', 'tag' => 'Aktif'],
        ['name' => 'Aulia Rahma', 'gender' => 'P', 'nis' => '2024011202', 'status' => 'warn', 'tag' => 'Belum login'],
        ['name' => 'Bagas Pratama', 'gender' => 'L', 'nis' => '2024011203', 'status' => 'ok', 'tag' => 'Aktif'],
        ['name' => 'Citra Ayu Lestari', 'gender' => 'P', 'nis' => '2024011204', 'status' => 'warn', 'tag' => 'Belum login'],
        ['name' => 'Dimas Saputra', 'gender' => 'L', 'nis' => '2024011205', 'status' => 'ok', 'tag' => 'Aktif'],
        ['name' => 'Fajar Hidayat', 'gender' => 'L', 'nis' => '2024011206', 'status' => 'none', 'tag' => 'Nonaktif'],
    ];

    $classrooms = ['x-ipa-1' => 'X IPA 1', 'x-ipa-2' => 'X IPA 2', 'xi-ipa-1' => 'XI IPA 1', 'xi-ipa-2' => 'XI IPA 2', 'xi-ips-1' => 'XI IPS 1', 'xii-ipa-1' => 'XII IPA 1'];
    $statuses = ['ok' => 'Aktif', 'warn' => 'Belum login', 'none' => 'Nonaktif'];

    $labelClass = 'm-0 text-meta font-semibold text-ink-2 [font-stretch:85%]';
@endphp

<section id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-judul" class="grid scroll-mt-20 gap-4">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="{{ $sectionId }}-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">{{ $sectionTitle }}</h2>
        <p class="m-0 max-w-[70ch] text-ink-2">Bilah alat tabel (cari, saring, jumlah hasil), bilah tindakan untuk baris terpilih, dan area unggah file untuk impor Excel.</p>
    </div>

    {{-- Live: Data Siswa toolbar, bulk bar and table (mockup section 3) --}}
    <div x-data="{
            q: '',
            status: '',
            selected: ['2024011202', '2024011204'],
            rows: @js(collect($students)->map(fn (array $student): array => ['nis' => $student['nis'], 'text' => strtolower($student['name'].' '.$student['nis']), 'status' => $student['status']])->all()),
            shows(nis) { const row = this.rows.find(r => r.nis === nis); return row.text.includes(this.q.trim().toLowerCase()) && (this.status === '' || row.status === this.status); },
            get shown() { return this.rows.filter(r => this.shows(r.nis)).length; },
        }" class="grid min-w-0 gap-2.5">
        <p class="{{ $labelClass }}">Data Siswa, langsung: ketik di pencarian, ganti status, centang baris</p>

        <x-ui.table-toolbar label="Saring siswa">
            <x-ui.search :id="$sectionId.'-cari'" x-model="q" label="Cari siswa" placeholder="Cari nama atau NIS" />
            <x-ui.filter :id="$sectionId.'-kelas'" label="Kelas" :options="$classrooms" value="xi-ipa-2" />
            <x-ui.filter :id="$sectionId.'-status'" x-model="status" x-bind:class="status !== '' && '!border-indigo !bg-tint !text-indigo-text'"
                label="Status" placeholder="Semua status" :options="$statuses" />
            <x-slot:count>Kelas XI IPA 2, <span x-text="shown">{{ count($students) }}</span> siswa</x-slot:count>
        </x-ui.table-toolbar>

        <x-ui.bulk-bar :count="2" noun="siswa" x-show="selected.length > 0">
            <x-slot:summary><span x-text="selected.length">2</span> siswa dipilih</x-slot:summary>
            <x-ui.button size="sm" icon="arrow-right-left">Pindah kelas</x-ui.button>
            <x-ui.button size="sm" icon="download">Ekspor terpilih</x-ui.button>
            <x-ui.button size="sm" variant="danger" icon="trash">Hapus</x-ui.button>
            <x-slot:clear>
                <x-ui.button size="sm" variant="ghost" x-on:click="selected = []">Batalkan pilihan</x-ui.button>
            </x-slot:clear>
        </x-ui.bulk-bar>

        <x-ui.table caption="Siswa kelas XI IPA 2" min-width="620px" dense>
            <x-slot:head>
                <th scope="col" class="w-10">
                    <x-ui.checkbox :id="$sectionId.'-semua'" aria-label="Pilih semua siswa di halaman ini"
                        x-bind:checked="selected.length === rows.length"
                        x-effect="$el.indeterminate = selected.length > 0 && selected.length < rows.length"
                        x-on:change="selected = $event.target.checked ? rows.map(r => r.nis) : []" />
                </th>
                <th scope="col">Nama</th>
                <th scope="col">L/P</th>
                <th scope="col">NIS</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-right">Aksi</th>
            </x-slot:head>
            @foreach ($students as $student)
                <tr x-show="shows('{{ $student['nis'] }}')" x-bind:data-selected="selected.includes('{{ $student['nis'] }}')"
                    @if (in_array($student['nis'], ['2024011202', '2024011204'], true)) data-selected @endif>
                    <td><x-ui.checkbox :id="$sectionId.'-pilih-'.$student['nis']" x-model="selected" :value="$student['nis']" :aria-label="'Pilih '.$student['name']" /></td>
                    <th scope="row" class="whitespace-nowrap">{{ $student['name'] }}</th>
                    <td>{{ $student['gender'] }}</td>
                    <td>{{ $student['nis'] }}</td>
                    <td><x-ui.tag :status="$student['status']">{{ $student['tag'] }}</x-ui.tag></td>
                    <td>
                        <div class="flex justify-end gap-1.5">
                            <x-ui.icon-button icon="pencil" :label="'Sunting '.$student['name']" />
                            <x-ui.icon-button icon="trash" tone="danger" :label="'Hapus '.$student['name']" />
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>

    {{-- Search and filter states --}}
    <x-ui.card title="Cari dan saring" variant="box">
        <div class="grid gap-4 md:grid-cols-2">
            <div class="grid min-w-0 content-start gap-3">
                <div class="grid min-w-0 gap-1.5">
                    <p class="{{ $labelClass }}">Cari: kosong</p>
                    <x-ui.search :id="$sectionId.'-cari-kosong'" label="Cari guru" placeholder="Cari nama atau NIP" />
                </div>
                <div class="grid min-w-0 gap-1.5">
                    <p class="{{ $labelClass }}">Cari: terisi</p>
                    <x-ui.search :id="$sectionId.'-cari-isi'" label="Cari siswa" placeholder="Cari nama atau NIS" value="Rahma" />
                </div>
                <div class="grid min-w-0 gap-1.5">
                    <p class="{{ $labelClass }}">Cari: fokus keyboard (dipaksa)</p>
                    <x-ui.search :id="$sectionId.'-cari-fokus'" label="Cari ujian" placeholder="Cari judul ujian" preview="focus" />
                </div>
                <div class="grid min-w-0 gap-1.5">
                    <p class="{{ $labelClass }}">Cari: nonaktif (tabel sedang memuat)</p>
                    <x-ui.search :id="$sectionId.'-cari-mati'" label="Cari siswa" placeholder="Cari nama atau NIS" disabled />
                </div>
            </div>
            <div class="grid min-w-0 content-start gap-3">
                <div class="grid min-w-0 gap-1.5">
                    <p class="{{ $labelClass }}">Saring: semua (tidak menyaring), dan menyaring</p>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.filter :id="$sectionId.'-saring-semua'" label="Status" placeholder="Semua status" :options="$statuses" />
                        <x-ui.filter :id="$sectionId.'-saring-aktif'" label="Status" placeholder="Semua status" :options="$statuses" value="warn" active />
                    </div>
                </div>
                <div class="grid min-w-0 gap-1.5">
                    <p class="{{ $labelClass }}">Saring: hover dan fokus keyboard (dipaksa)</p>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.filter :id="$sectionId.'-saring-hover'" label="Kelas" :options="$classrooms" value="xi-ipa-2" preview="hover" />
                        <x-ui.filter :id="$sectionId.'-saring-fokus'" label="Mata pelajaran" placeholder="Semua mapel" :options="['mtk' => 'Matematika', 'ipa' => 'IPA']" preview="focus" />
                    </div>
                </div>
                <div class="grid min-w-0 gap-1.5">
                    <p class="{{ $labelClass }}">Saring: nonaktif</p>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.filter :id="$sectionId.'-saring-mati'" label="Kelas" :options="$classrooms" value="xi-ipa-2" disabled />
                    </div>
                </div>
                <div class="grid min-w-0 gap-1.5">
                    <p class="{{ $labelClass }}">Bilah alat tanpa hasil, dengan tombol atur ulang</p>
                    <x-ui.table-toolbar label="Saring guru" count="0 dari 42 guru">
                        <x-ui.search :id="$sectionId.'-cari-guru'" label="Cari guru" placeholder="Cari nama atau NIP" value="Wahyu" />
                        <x-slot:actions>
                            <x-ui.button size="sm" variant="ghost" icon="rotate-ccw">Atur ulang</x-ui.button>
                        </x-slot:actions>
                    </x-ui.table-toolbar>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Bulk bar states --}}
    <x-ui.card title="Tindakan untuk baris terpilih" variant="box">
        <div class="grid gap-4">
            <div class="grid min-w-0 gap-1.5">
                <p class="{{ $labelClass }}">Tidak ada yang dipilih: bilah tersembunyi (atribut hidden)</p>
                <x-ui.bulk-bar :id="$sectionId.'-bulk-kosong'" :count="0" noun="siswa">
                    <x-ui.button size="sm" variant="danger" icon="trash">Hapus</x-ui.button>
                </x-ui.bulk-bar>
                <p class="m-0 rounded-ui border-line-thin border-dashed border-rule px-3 py-2 text-meta text-ink-2">Bilah muncul di sini setelah satu baris dicentang.</p>
            </div>
            <div class="grid min-w-0 gap-1.5">
                <p class="{{ $labelClass }}">Satu guru dipilih</p>
                <x-ui.bulk-bar :count="1" noun="guru">
                    <x-ui.button size="sm" icon="download">Ekspor terpilih</x-ui.button>
                    <x-ui.button size="sm" variant="danger" icon="trash">Hapus</x-ui.button>
                    <x-slot:clear>
                        <x-ui.button size="sm" variant="ghost">Batalkan pilihan</x-ui.button>
                    </x-slot:clear>
                </x-ui.bulk-bar>
            </div>
            <div class="grid min-w-0 gap-1.5">
                <p class="{{ $labelClass }}">Sedang menghapus (tombol memuat, lainnya nonaktif)</p>
                <x-ui.bulk-bar :count="12" noun="siswa">
                    <x-ui.button size="sm" icon="arrow-right-left" disabled>Pindah kelas</x-ui.button>
                    <x-ui.button size="sm" icon="download" disabled>Ekspor terpilih</x-ui.button>
                    <x-ui.button size="sm" variant="danger" icon="trash" loading loading-text="Menghapus...">Hapus</x-ui.button>
                    <x-slot:clear>
                        <x-ui.button size="sm" variant="ghost" disabled>Batalkan pilihan</x-ui.button>
                    </x-slot:clear>
                </x-ui.bulk-bar>
            </div>
        </div>
    </x-ui.card>

    {{-- File drop zone states (Impor Excel dialogs) --}}
    <x-ui.card title="Unggah file Excel" variant="box">
        <div class="grid gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
            <div class="grid min-w-0 content-start gap-1.5">
                <p class="{{ $labelClass }}">Kosong (langsung: klik atau seret file)</p>
                <x-ui.file-drop :id="$sectionId.'-unggah'" accept=".xlsx,.xls" label="File Excel siswa" help="Format .xlsx atau .xls, paling besar 10 MB." />
            </div>
            <div class="grid min-w-0 content-start gap-1.5">
                <p class="{{ $labelClass }}">File diseret di atasnya (dipaksa)</p>
                <x-ui.file-drop :id="$sectionId.'-unggah-seret'" accept=".xlsx,.xls" label="File Excel siswa" help="Format .xlsx atau .xls, paling besar 10 MB." preview="drag" />
            </div>
            <div class="grid min-w-0 content-start gap-1.5">
                <p class="{{ $labelClass }}">File dipilih</p>
                <x-ui.file-drop :id="$sectionId.'-unggah-pilih'" accept=".xlsx,.xls" label="File Excel siswa" help="Format .xlsx atau .xls, paling besar 10 MB."
                    file-name="data-siswa-xi-ipa-2-semester-genap-2026.xlsx" file-size="48 KB" />
            </div>
            <div class="grid min-w-0 content-start gap-1.5">
                <p class="{{ $labelClass }}">Galat: jenis file salah</p>
                <x-ui.file-drop :id="$sectionId.'-unggah-galat'" accept=".xlsx,.xls" label="File Excel guru" help="Format .xlsx atau .xls, paling besar 10 MB."
                    file-name="daftar-guru.pdf" file-size="210 KB" error="File harus berformat .xlsx atau .xls. Simpan ulang dari Excel lalu pilih lagi." />
            </div>
            <div class="grid min-w-0 content-start gap-1.5">
                <p class="{{ $labelClass }}">Galat: belum ada file</p>
                <x-ui.file-drop :id="$sectionId.'-unggah-kosong'" accept=".xlsx,.xls" label="File Excel guru" required error="Pilih file Excel dulu." />
            </div>
            <div class="grid min-w-0 content-start gap-1.5">
                <p class="{{ $labelClass }}">Nonaktif (sedang mengimpor)</p>
                <x-ui.file-drop :id="$sectionId.'-unggah-mati'" accept=".xlsx,.xls" label="File Excel siswa" help="Format .xlsx atau .xls, paling besar 10 MB."
                    file-name="data-siswa-xi-ipa-2.xlsx" file-size="48 KB" disabled />
            </div>
        </div>
    </x-ui.card>
</section>
