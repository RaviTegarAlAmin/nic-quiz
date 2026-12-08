{{-- Gallery section (T011 part C): card, tag, score-badge, stat, progress, avatar, empty-state, skeleton. --}}
@php
    $subjectAverages = [
        ['code' => 'IPA', 'name' => 'IPA', 'score' => 88.3],
        ['code' => 'BIN', 'name' => 'Bahasa Indonesia', 'score' => 86.5],
        ['code' => 'BIG', 'name' => 'Bahasa Inggris', 'score' => 80.1],
        ['code' => 'MTK', 'name' => 'Matematika', 'score' => 78.5],
        ['code' => 'IPS', 'name' => 'IPS', 'score' => 71.2],
        ['code' => 'PKN', 'name' => 'PPKn', 'score' => 58.0],
    ];

    $recentResults = [
        ['title' => 'UH Teks Eksplanasi', 'subject' => 'Bahasa Indonesia', 'score' => null, 'status' => 'none', 'tag' => 'Menunggu'],
        ['title' => 'Kuis Sistem Pernapasan', 'subject' => 'IPA', 'score' => 92.0, 'status' => 'ok', 'tag' => 'Lulus'],
        ['title' => 'UH Bab 2: Persamaan Linear', 'subject' => 'Matematika', 'score' => 64.5, 'status' => 'warn', 'tag' => 'Remedial'],
        ['title' => 'Kuis Norma dan Keadilan', 'subject' => 'PPKn', 'score' => 58.0, 'status' => 'bad', 'tag' => 'Tidak lulus'],
    ];

    $labelClass = 'm-0 text-[13px] font-semibold text-ink-2 [font-stretch:85%]';
@endphp

<section id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-judul" class="grid scroll-mt-20 gap-4">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="{{ $sectionId }}-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">{{ $sectionTitle }}</h2>
        <p class="m-0 max-w-[70ch] text-ink-2">Kartu, tag, nilai, angka ringkas, bilah kemajuan dengan garis KKM, avatar, keadaan kosong, dan kerangka saat memuat.</p>
    </div>

    {{-- Stat row --}}
    <div class="grid grid-cols-1 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat value="3" label="Ujian Mendatang" hint="terdekat besok, 07.30" :href="'#'.$sectionId" />
        <x-ui.stat value="2" label="Ujian Aktif" hint="1 dibuka, 1 ditunda" :href="'#'.$sectionId" />
        <x-ui.stat value="12" label="Ujian Selesai" hint="semester ganjil" :href="'#'.$sectionId" />
        <x-ui.stat value="79,7" label="Rata-rata nilai" hint="11 ujian dinilai, KKM 75" />
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,7fr)_minmax(0,6fr)]">
        {{-- Card with head, actions and footer; progress with KKM tick; score badges --}}
        <x-ui.card :id="$sectionId.'-rata'" title="Rata-rata per mata pelajaran" flush>
            <x-slot:actions>
                <span class="{{ $labelClass }}">Garis tegak = KKM 75</span>
            </x-slot:actions>

            <table class="w-full border-collapse">
                <caption class="sr-only">Rata-rata nilai Rani Saputri per mata pelajaran, semester ganjil</caption>
                <tbody>
                    @foreach ($subjectAverages as $average)
                        <tr @class(['border-t border-rule' => ! $loop->first])>
                            <td class="w-[58px] py-2 pl-4 align-middle"><x-ui.tag code>{{ $average['code'] }}</x-ui.tag></td>
                            <th scope="row" class="px-3 py-2 sm:whitespace-nowrap text-left align-middle text-sm font-normal">{{ $average['name'] }}</th>
                            <td class="w-full py-2 align-middle">
                                <x-ui.progress :value="$average['score']" :kkm="75" :label="'Rata-rata '.$average['name']" />
                            </td>
                            <td class="w-16 py-2 pl-3 pr-4 text-right align-middle"><x-ui.score-badge :score="$average['score']" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <x-slot:footer>
                <span>Tertinggi 88,3 (IPA). Terendah 58,0 (PPKn).</span>
                <span>2 mapel di bawah KKM</span>
            </x-slot:footer>
        </x-ui.card>

        <div class="grid content-start gap-4">
            {{-- Tags and score badges --}}
            <x-ui.card title="Tag dan nilai" variant="box">
                <div class="grid gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.tag status="ok">Lulus</x-ui.tag>
                        <x-ui.tag status="warn">Remedial</x-ui.tag>
                        <x-ui.tag status="bad">Tidak lulus</x-ui.tag>
                        <x-ui.tag>Menunggu</x-ui.tag>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.tag status="ok">Sudah dibuka</x-ui.tag>
                        <x-ui.tag status="warn">Ditunda</x-ui.tag>
                        <x-ui.tag status="none">Dijadwalkan</x-ui.tag>
                        <x-ui.tag code>MTK</x-ui.tag>
                        <x-ui.tag code>BIN</x-ui.tag>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                        <x-ui.score-badge :score="88.3" />
                        <x-ui.score-badge :score="64.5" />
                        <x-ui.score-badge :score="58" />
                        <x-ui.score-badge :score="null" />
                    </div>
                    <p class="m-0 text-[13px] text-ink-2">Di bawah KKM nilai diberi ikon panah atau tanda seru, bukan hanya warna.</p>
                </div>
            </x-ui.card>

            {{-- Progress sizes and states --}}
            <x-ui.card title="Bilah kemajuan" variant="box">
                <div class="grid gap-4">
                    <div class="grid gap-1.5">
                        <p class="{{ $labelClass }}">Di atas KKM 75: Bahasa Inggris 80,1</p>
                        <x-ui.progress :value="80.1" :kkm="75" label="Rata-rata Bahasa Inggris" />
                    </div>
                    <div class="grid gap-1.5">
                        <p class="{{ $labelClass }}">Di bawah KKM 75: IPS 71,2 (isian bergaris)</p>
                        <x-ui.progress :value="71.2" :kkm="75" label="Rata-rata IPS" />
                    </div>
                    <div class="grid gap-1.5">
                        <p class="{{ $labelClass }}">Kecil, tanpa KKM: soal terjawab</p>
                        <div class="flex items-center gap-3 text-[13.5px] text-ink-2">
                            <x-ui.progress size="sm" :value="18" :max="28" label="Soal terjawab" class="flex-1" />
                            <span class="whitespace-nowrap">18 dari 28 terjawab</span>
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <p class="{{ $labelClass }}">Kosong dan penuh</p>
                        <x-ui.progress size="sm" :value="0" label="Soal terjawab, belum mulai" />
                        <x-ui.progress size="sm" :value="100" label="Soal terjawab, semua" />
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-3">
        {{-- Card list with avatars, tags and scores --}}
        <x-ui.card title="Hasil terbaru" flush class="lg:col-span-2">
            <x-slot:actions>
                <x-ui.avatar name="Rani Saputri" size="sm" />
                <span class="text-sm font-semibold">Rani Saputri, VIII B</span>
            </x-slot:actions>

            <ul class="m-0 list-none p-0">
                @foreach ($recentResults as $result)
                    <li @class(['grid grid-cols-[minmax(0,1fr)_auto_auto] items-center gap-x-4 px-4 py-2.5', 'border-t border-rule' => ! $loop->first])>
                        <span class="min-w-0">
                            <span class="block font-semibold leading-snug">{{ $result['title'] }}</span>
                            <span class="block text-[13px] text-ink-2">{{ $result['subject'] }}</span>
                        </span>
                        <x-ui.score-badge :score="$result['score']" />
                        <x-ui.tag :status="$result['status']" class="justify-self-start">{{ $result['tag'] }}</x-ui.tag>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        {{-- Avatars --}}
        <x-ui.card title="Avatar" variant="box">
            <div class="grid gap-3">
                <div class="flex flex-wrap items-end gap-3">
                    <x-ui.avatar name="Rani Saputri" size="sm" />
                    <x-ui.avatar name="Rani Saputri" />
                    <x-ui.avatar name="Rani Saputri" size="lg" />
                    <x-ui.avatar name="Sri Wahyuni" size="lg" :decorative="false" />
                </div>
                <div class="flex items-center gap-2.5">
                    <x-ui.avatar name="Bagas Pratama" />
                    <span class="leading-tight">
                        <span class="block text-sm font-bold">Bagas Pratama</span>
                        <span class="block text-[12.5px] text-ink-2">Kelas VII A</span>
                    </span>
                </div>
                <p class="m-0 text-[13px] text-ink-2">Di samping nama, avatar disembunyikan dari pembaca layar. Sendirian, avatar membawa nama.</p>
            </div>
        </x-ui.card>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-2">
        {{-- Empty state, full and inside a card --}}
        <x-ui.empty-state title="Belum ada ujian untuk VIII B">
            Ujian muncul di sini begitu guru membukanya. Periksa lagi nanti, atau lihat jadwal di halaman Ujian.
            <x-slot:actions>
                <x-ui.link-button :href="'#'.$sectionId" variant="primary">Lihat jadwal ujian</x-ui.link-button>
            </x-slot:actions>
        </x-ui.empty-state>

        <x-ui.card title="Nilai IPS" variant="box">
            <x-ui.empty-state title="Belum ada nilai" compact>
                Nilai IPS tampil setelah ujian pertamamu dinilai guru.
            </x-ui.empty-state>
        </x-ui.card>
    </div>

    {{-- Loading: skeletons in the shape of what is coming --}}
    <div class="grid items-start gap-4 lg:grid-cols-3">
        <x-ui.card title="Ujian aktif" aria-busy="true" class="lg:col-span-2">
            <x-slot:actions>
                <span class="{{ $labelClass }}">Memuat</span>
            </x-slot:actions>
            <x-ui.skeleton label="Memuat daftar ujian aktif" class="sr-only" />
            <ul class="m-0 grid list-none gap-4 p-0" aria-hidden="true">
                @foreach ([1, 2, 3] as $row)
                    <li class="grid grid-cols-[42px_minmax(0,1fr)_64px] items-center gap-3.5">
                        <x-ui.skeleton variant="block" class="h-[26px]" />
                        <x-ui.skeleton :lines="2" />
                        <x-ui.skeleton variant="block" class="h-6" />
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        <div class="grid content-start gap-4">
            <div aria-busy="true" class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3.5 rounded-ui border-line border-ink bg-sheet px-[18px] py-3.5">
                <x-ui.skeleton variant="block" class="row-span-2 h-[46px] w-14" label="Memuat rata-rata nilai" />
                <x-ui.skeleton class="w-3/4" />
                <x-ui.skeleton class="w-1/2" />
            </div>
            <div aria-busy="true" class="flex items-center gap-2.5 rounded-ui border-line-thin border-ink bg-sheet p-3.5">
                <x-ui.skeleton variant="circle" label="Memuat profil" />
                <x-ui.skeleton :lines="2" class="flex-1" />
            </div>
        </div>
    </div>
</section>
