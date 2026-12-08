{{--
    Gallery section (T012 part A): tabs, table, pagination, alert.
    Hover and focus cannot be held in a screenshot, so those examples force the state with the
    components' gallery-only preview options (marked "dipaksa"); the live examples behave normally.
--}}
@php
    $examFilters = [
        'all' => ['label' => 'Semua', 'count' => 5],
        'live' => ['label' => 'Berlangsung', 'count' => 2],
        'soon' => ['label' => 'Akan Datang', 'count' => 3],
    ];

    $exams = [
        ['code' => 'MTK', 'title' => 'UH Bab 3: Bangun Ruang Sisi Datar', 'detail' => 'Berakhir 12.40, 90 menit', 'kind' => 'live'],
        ['code' => 'IPA', 'title' => 'Kuis Sistem Pernapasan', 'detail' => 'Berakhir 13.00, dihentikan pengawas', 'kind' => 'live'],
        ['code' => 'BIN', 'title' => 'UH Teks Eksplanasi', 'detail' => 'Rabu, 9 Des, 07.30, 60 menit', 'kind' => 'soon'],
        ['code' => 'IPS', 'title' => 'Kuis Kegiatan Ekonomi', 'detail' => 'Jumat, 11 Des, 09.00, 45 menit', 'kind' => 'soon'],
        ['code' => 'PKN', 'title' => 'UH Norma dan Keadilan', 'detail' => 'Senin, 14 Des, 10.15, 45 menit', 'kind' => 'soon'],
    ];

    $gradeSections = [
        'ringkasan' => ['label' => 'Ringkasan', 'icon' => 'layout-dashboard'],
        'mapel' => ['label' => 'Per mapel', 'icon' => 'book', 'count' => 6],
        'remedial' => ['label' => 'Remedial', 'icon' => 'rotate-ccw', 'count' => 1],
        'arsip' => ['label' => 'Arsip', 'icon' => 'lock', 'disabled' => true],
    ];

    $tabStates = [
        ['label' => 'Biasa', 'tabs' => ['a' => 'Semua', 'b' => 'Berlangsung', 'c' => 'Akan Datang']],
        ['label' => 'Hover (dipaksa)', 'tabs' => ['a' => 'Semua', 'b' => ['label' => 'Berlangsung', 'preview' => 'hover'], 'c' => 'Akan Datang']],
        ['label' => 'Fokus keyboard (dipaksa)', 'tabs' => ['a' => 'Semua', 'b' => ['label' => 'Berlangsung', 'preview' => 'focus'], 'c' => 'Akan Datang']],
        ['label' => 'Satu tab nonaktif', 'tabs' => ['a' => 'Semua', 'b' => 'Berlangsung', 'c' => ['label' => 'Selesai', 'disabled' => true]]],
    ];

    $latestResults = [
        ['title' => 'UH Teks Eksplanasi', 'subject' => 'Bahasa Indonesia', 'finished' => '8 Des 2026, 07.32', 'score' => null, 'status' => 'none', 'tag' => 'Menunggu'],
        ['title' => 'Kuis Sistem Pernapasan', 'subject' => 'IPA', 'finished' => '6 Des 2026, 09.40', 'score' => 92.0, 'status' => 'ok', 'tag' => 'Lulus'],
        ['title' => 'UH Bab 2: Persamaan Linear', 'subject' => 'Matematika', 'finished' => '3 Des 2026, 08.55', 'score' => 64.5, 'status' => 'warn', 'tag' => 'Remedial'],
        ['title' => 'Kuis Kegiatan Ekonomi', 'subject' => 'IPS', 'finished' => '1 Des 2026, 13.20', 'score' => 85.0, 'status' => 'ok', 'tag' => 'Lulus'],
        ['title' => 'UH Norma dan Keadilan', 'subject' => 'PPKn', 'finished' => '30 Nov 2026, 10.05', 'score' => 58.0, 'status' => 'bad', 'tag' => 'Tidak lulus'],
    ];

    $studentRows = [
        ['state' => 'Biasa', 'name' => 'Bagas Pratama', 'nis' => '2024011203', 'status' => 'ok', 'tag' => 'Aktif', 'selected' => false, 'preview' => null],
        ['state' => 'Hover (dipaksa)', 'name' => 'Fajar Hidayat', 'nis' => '2024011206', 'status' => 'none', 'tag' => 'Nonaktif', 'selected' => false, 'preview' => 'hover'],
        ['state' => 'Dipilih', 'name' => 'Aulia Rahma', 'nis' => '2024011202', 'status' => 'warn', 'tag' => 'Belum login', 'selected' => true, 'preview' => null],
        ['state' => 'Dipilih, hover (dipaksa)', 'name' => 'Citra Ayu Lestari', 'nis' => '2024011204', 'status' => 'warn', 'tag' => 'Belum login', 'selected' => true, 'preview' => 'hover'],
    ];

    $pagerUrl = '#'.$sectionId.'-hal-{page}';
    $labelClass = 'm-0 text-[13px] font-semibold text-ink-2 [font-stretch:85%]';
@endphp

<section id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-judul" class="grid scroll-mt-20 gap-4">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="{{ $sectionId }}-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">{{ $sectionTitle }}</h2>
        <p class="m-0 max-w-[70ch] text-ink-2">Tab penyaring dan tab bagian, tabel dengan baris dipilih, kosong dan memuat, halaman, dan pesan peringatan.</p>
    </div>

    {{-- Tabs: live filter in a card head (mockup "Ujian Aktif") and section tabs with a panel --}}
    <div class="grid min-w-0 items-start gap-4 lg:grid-cols-2 [&>*]:min-w-0">
        <div x-data="{ filter: 'all' }" class="min-w-0">
            <x-ui.card :id="$sectionId.'-ujian'" title="Ujian Aktif" flush>
                <x-slot:actions>
                    <x-ui.tabs :id="$sectionId.'-saring'" label="Saring ujian" :tabs="$examFilters" selected="all"
                        :controls="$sectionId.'-daftar'" x-model="filter" />
                </x-slot:actions>

                <ul id="{{ $sectionId }}-daftar" class="m-0 list-none p-0">
                    @foreach ($exams as $exam)
                        <li x-show="filter === 'all' || filter === '{{ $exam['kind'] }}'"
                            class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3.5 border-t border-rule px-4 py-2.5 first:border-t-0">
                            <x-ui.tag code>{{ $exam['code'] }}</x-ui.tag>
                            <span class="min-w-0">
                                <span class="block font-semibold leading-snug">{{ $exam['title'] }}</span>
                                <span class="block text-[13px] text-ink-2">{{ $exam['detail'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>

        <x-ui.card title="Tab bagian halaman" variant="box">
            <x-ui.tabs :id="$sectionId.'-nilai'" label="Bagian nilai Rani Saputri" :tabs="$gradeSections" selected="ringkasan" variant="line">
                <p x-show="selected === 'ringkasan'" class="m-0 text-sm">Rata-rata semester ganjil 79,7 dari 11 ujian yang sudah dinilai. KKM 75.</p>
                <p x-show="selected === 'mapel'" class="m-0 text-sm">Enam mata pelajaran: IPA, Bahasa Indonesia, Bahasa Inggris, Matematika, IPS, dan PPKn.</p>
                <p x-show="selected === 'remedial'" class="m-0 text-sm">UH Bab 2: Persamaan Linear, nilai 64,5. Remedial Kamis, 10 Des, 13.00.</p>
            </x-ui.tabs>
            <p class="mb-0 mt-3 text-[13px] text-ink-2">Panah kiri dan kanan berpindah tab, Home dan End ke ujung. Tab "Arsip" nonaktif dan dilewati.</p>
        </x-ui.card>
    </div>

    <x-ui.card title="Keadaan tab" variant="box">
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($tabStates as $state)
                <div class="grid content-start gap-1.5">
                    <p class="{{ $labelClass }}">Segmen: {{ $state['label'] }}</p>
                    <x-ui.tabs :id="$sectionId.'-seg-'.$loop->index" :label="'Contoh tab, '.$state['label']" :tabs="$state['tabs']" selected="a" />
                </div>
            @endforeach
            @foreach ($tabStates as $state)
                <div class="grid content-start gap-1.5">
                    <p class="{{ $labelClass }}">Garis: {{ $state['label'] }}</p>
                    <x-ui.tabs :id="$sectionId.'-garis-'.$loop->index" :label="'Contoh tab garis, '.$state['label']" :tabs="$state['tabs']" selected="a" variant="line" />
                </div>
            @endforeach
            <div class="grid content-start gap-1.5 md:col-span-2">
                <p class="{{ $labelClass }}">Selebar wadah (ponsel, kepala kartu sempit)</p>
                <x-ui.tabs :id="$sectionId.'-penuh'" label="Saring ujian, selebar wadah" :tabs="$examFilters" selected="live" block />
            </div>
        </div>
    </x-ui.card>

    {{-- Table: results with a scroll region, row states, empty and loading --}}
    <x-ui.card :id="$sectionId.'-nilai-terbaru'" title="Nilai terbaru" flush>
        <x-slot:actions>
            <x-ui.link-button :href="'#'.$sectionId" size="sm">Lihat semua nilai</x-ui.link-button>
        </x-slot:actions>

        <x-ui.table caption="Nilai terbaru Rani Saputri, VIII B" min-width="640px" :framed="false">
            <x-slot:head>
                <th scope="col">Nama ujian</th>
                <th scope="col">Mata pelajaran</th>
                <th scope="col">Waktu selesai</th>
                <th scope="col" class="text-right">Nilai</th>
                <th scope="col">Status</th>
            </x-slot:head>
            @foreach ($latestResults as $result)
                <tr>
                    <th scope="row">{{ $result['title'] }}</th>
                    <td>{{ $result['subject'] }}</td>
                    <td class="whitespace-nowrap">{{ $result['finished'] }}</td>
                    <td class="text-right"><x-ui.score-badge :score="$result['score']" /></td>
                    <td><x-ui.tag :status="$result['status']">{{ $result['tag'] }}</x-ui.tag></td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <div class="grid min-w-0 gap-1.5">
        <p class="{{ $labelClass }}">Baris tabel: biasa, hover, dipilih (centang, bukan hanya warna)</p>
        <x-ui.table caption="Keadaan baris tabel siswa kelas VIII B" min-width="620px" dense>
            <x-slot:head>
                <th scope="col">Keadaan</th>
                <th scope="col" class="w-10"><span class="sr-only">Pilih</span></th>
                <th scope="col">Nama</th>
                <th scope="col">NIS</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-right">Aksi</th>
            </x-slot:head>
            @foreach ($studentRows as $row)
                <tr @if ($row['selected']) data-selected @endif @if ($row['preview']) data-preview="{{ $row['preview'] }}" @endif>
                    <td class="w-44 text-[12.5px] font-semibold text-ink-2">{{ $row['state'] }}</td>
                    <td><x-ui.checkbox :id="$sectionId.'-pilih-'.$row['nis']" :checked="$row['selected']" :aria-label="'Pilih '.$row['name']" /></td>
                    <th scope="row" class="whitespace-nowrap">{{ $row['name'] }}</th>
                    <td>{{ $row['nis'] }}</td>
                    <td><x-ui.tag :status="$row['status']">{{ $row['tag'] }}</x-ui.tag></td>
                    <td>
                        <div class="flex justify-end gap-1.5">
                            <x-ui.icon-button icon="pencil" :label="'Sunting '.$row['name']" />
                            <x-ui.icon-button icon="trash" tone="danger" :label="'Hapus '.$row['name']" />
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>

    <div class="grid min-w-0 items-start gap-4 lg:grid-cols-2 [&>*]:min-w-0">
        <div class="grid min-w-0 gap-1.5">
            <p class="{{ $labelClass }}">Kosong</p>
            <x-ui.table caption="Siswa kelas VIII B yang cocok dengan pencarian" min-width="420px">
                <x-slot:head>
                    <th scope="col">Nama</th>
                    <th scope="col">NIS</th>
                    <th scope="col">Status</th>
                </x-slot:head>
                <x-slot:empty>Tidak ada siswa dengan nama atau NIS "Yoga" di VIII B. Coba kata lain atau pilih kelas lain.</x-slot:empty>
            </x-ui.table>
        </div>

        <div class="grid min-w-0 gap-1.5">
            <p class="{{ $labelClass }}">Memuat (baris diredupkan, aria-busy)</p>
            <x-ui.table caption="Nilai Kuis Sistem Pernapasan, kelas VIII B" min-width="420px" loading>
                <x-slot:head>
                    <th scope="col">Nama</th>
                    <th scope="col" class="text-right">Nilai</th>
                    <th scope="col">Status</th>
                </x-slot:head>
                <tr><th scope="row">Rani Saputri</th><td class="text-right"><x-ui.score-badge :score="92" /></td><td><x-ui.tag status="ok">Lulus</x-ui.tag></td></tr>
                <tr><th scope="row">Bagas Pratama</th><td class="text-right"><x-ui.score-badge :score="70.5" /></td><td><x-ui.tag status="warn">Remedial</x-ui.tag></td></tr>
                <x-slot:foot>
                    <tr><th scope="row">Rata-rata kelas</th><td class="text-right">81,3</td><td></td></tr>
                </x-slot:foot>
            </x-ui.table>
        </div>
    </div>

    {{-- Pagination --}}
    <x-ui.card title="Halaman" variant="box">
        <div class="grid gap-4">
            <div class="grid min-w-0 gap-1.5">
                <p class="{{ $labelClass }}">Halaman pertama (sebelumnya nonaktif)</p>
                <x-ui.pagination :current="1" :last="4" :total="34" :per-page="10" :url="$pagerUrl" item-label="siswa" />
            </div>
            <div class="grid min-w-0 gap-1.5">
                <p class="{{ $labelClass }}">Di tengah deret panjang (dilipat)</p>
                <x-ui.pagination :current="6" :last="12" :total="118" :per-page="10" :url="$pagerUrl" item-label="soal" />
            </div>
            <div class="grid min-w-0 gap-1.5">
                <p class="{{ $labelClass }}">Halaman terakhir (berikutnya nonaktif)</p>
                <x-ui.pagination :current="4" :last="4" :total="34" :per-page="10" :url="$pagerUrl" item-label="siswa" />
            </div>
            <div class="grid min-w-0 gap-1.5">
                <p class="{{ $labelClass }}">Livewire (tombol gotoPage), sedang memuat</p>
                <x-ui.pagination :current="2" :last="4" :total="34" :per-page="10" item-label="siswa" livewire loading />
            </div>
            <div class="grid min-w-0 gap-1.5">
                <p class="{{ $labelClass }}">Satu halaman (hanya ringkasan)</p>
                <x-ui.pagination :current="1" :last="1" :total="7" :per-page="10" item-label="ujian" />
            </div>
        </div>
    </x-ui.card>

    {{-- Alerts --}}
    <div class="grid min-w-0 items-start gap-4 lg:grid-cols-2 [&>*]:min-w-0">
        <div class="grid content-start gap-3">
            <x-ui.alert :live="false">Periksa 1 isian sebelum menyimpan.</x-ui.alert>
            <x-ui.alert status="bad" title="Data siswa belum tersimpan" :live="false"
                :messages="['Alamat terlalu pendek. Tulis minimal 5 karakter.', 'Tanggal lahir tidak sesuai. Pakai format 12/08/2012.']" />
            <x-ui.alert status="warn" title="Ujian ditunda pengawas" :live="false">
                Jawabanmu sampai soal 18 sudah tersimpan. Tunggu sampai pengawas membuka lagi; waktu tidak berjalan selama ditunda.
            </x-ui.alert>
        </div>
        <div class="grid content-start gap-3">
            <x-ui.alert status="ok" dismissible :live="false">Nilai UH Bab 2: Persamaan Linear sudah dibuka.</x-ui.alert>
            <x-ui.alert status="info" title="Remedial Matematika" :live="false">
                Kamis, 10 Des, 13.00 di ruang VIII B. Bawa catatan Bab 2.
                <x-slot:actions>
                    <x-ui.link-button :href="'#'.$sectionId" size="sm">Lihat jadwal</x-ui.link-button>
                </x-slot:actions>
            </x-ui.alert>
            <p class="m-0 text-[13px] text-ink-2">Setiap status punya ikon dan kata tersembunyi untuk pembaca layar ("Kesalahan:", "Peringatan:"), jadi tidak bergantung pada warna.</p>
        </div>
    </div>
</section>
