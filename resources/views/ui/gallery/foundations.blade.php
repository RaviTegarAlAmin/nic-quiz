{{-- Gallery section (T010): B2 tokens, type, lines and the student layout's own parts. --}}
@php
    $colourGroups = [
        'Permukaan dan tinta' => [
            ['name' => 'ground', 'class' => 'bg-ground', 'hex' => '#ECEEF2'],
            ['name' => 'sheet', 'class' => 'bg-sheet', 'hex' => '#FFFFFF'],
            ['name' => 'head', 'class' => 'bg-head', 'hex' => '#F5F6F9'],
            ['name' => 'ink', 'class' => 'bg-ink', 'hex' => '#1A2238'],
            ['name' => 'ink-2', 'class' => 'bg-ink-2', 'hex' => '#4A5168'],
            ['name' => 'rule', 'class' => 'bg-rule', 'hex' => '#CDD2DC'],
            ['name' => 'rule-soft', 'class' => 'bg-rule-soft', 'hex' => '#E3E6EC'],
        ],
        'Tindakan dan pilihan' => [
            ['name' => 'indigo', 'class' => 'bg-indigo', 'hex' => '#6546E0'],
            ['name' => 'indigo-press', 'class' => 'bg-indigo-press', 'hex' => '#5233C9'],
            ['name' => 'indigo-text', 'class' => 'bg-indigo-text', 'hex' => '#4B2FC0'],
            ['name' => 'tint', 'class' => 'bg-tint', 'hex' => '#F0ECFD'],
            ['name' => 'tint-2', 'class' => 'bg-tint-2', 'hex' => '#DED5FB'],
        ],
        'Status' => [
            ['name' => 'ok', 'class' => 'bg-ok', 'hex' => '#1E6B45'],
            ['name' => 'ok-bg', 'class' => 'bg-ok-bg', 'hex' => '#E2F2E9'],
            ['name' => 'warn', 'class' => 'bg-warn', 'hex' => '#8A5300'],
            ['name' => 'warn-bg', 'class' => 'bg-warn-bg', 'hex' => '#FBEFD9'],
            ['name' => 'bad', 'class' => 'bg-bad', 'hex' => '#B0322A'],
            ['name' => 'bad-bg', 'class' => 'bg-bad-bg', 'hex' => '#FBE5E2'],
            ['name' => 'idle', 'class' => 'bg-idle', 'hex' => '#555C70'],
            ['name' => 'idle-bg', 'class' => 'bg-idle-bg', 'hex' => '#ECEEF2'],
        ],
    ];

    // B2 type scale (tailwind.config.js fontSize); text-sm, text-lg, text-xl and text-2xl are Tailwind's own steps.
    $typeScale = [
        ['label' => 'text-clock, 52: jam ujian', 'class' => 'text-clock font-bold leading-none [font-stretch:80%]', 'sample' => '01:12:40'],
        ['label' => 'text-figure, 46: angka ringkas', 'class' => 'text-figure font-bold leading-none [font-stretch:80%]', 'sample' => '79,7'],
        ['label' => 'text-display, 40: hitung mundur', 'class' => 'text-display font-bold leading-none [font-stretch:80%]', 'sample' => '01:45:09'],
        ['label' => 'text-title, 28: judul halaman', 'class' => 'text-title font-bold leading-tight [font-stretch:85%]', 'sample' => 'Selamat pagi, Rani'],
        ['label' => 'text-2xl, 24: judul bagian', 'class' => 'text-2xl font-bold leading-tight [font-stretch:85%]', 'sample' => 'Ujian aktif'],
        ['label' => 'text-xl, 20: judul dialog', 'class' => 'text-xl font-bold leading-tight [font-stretch:85%]', 'sample' => 'Akhiri ujian sekarang?'],
        ['label' => 'text-question, 19: teks soal', 'class' => 'text-question leading-snug', 'sample' => 'Panjang sisi miringnya adalah ...'],
        ['label' => 'text-lg, 18: judul kartu', 'class' => 'text-lg font-bold leading-tight [font-stretch:85%]', 'sample' => 'Ujian yang sedang dibuka'],
        ['label' => 'text-lead, 17: pilihan jawaban, nilai', 'class' => 'text-lead leading-snug', 'sample' => '10 cm'],
        ['label' => 'text-body, 15: teks dan isian', 'class' => 'text-body', 'sample' => 'Matematika: Persamaan Linear, kelas VIII B.'],
        ['label' => 'text-control, 14.5: tombol, tab', 'class' => 'text-control font-semibold', 'sample' => 'Mulai Ujian'],
        ['label' => 'text-sm, 14: label isian, isi tabel', 'class' => 'text-sm font-semibold', 'sample' => 'Nama lengkap'],
        ['label' => 'text-small, 13.5: tombol kecil, pesan', 'class' => 'text-small', 'sample' => 'Menampilkan 1-10 dari 34 siswa'],
        ['label' => 'text-meta, 13: bantuan, label kecil', 'class' => 'text-meta font-semibold text-ink-2 [font-stretch:85%]', 'sample' => 'Batas pengerjaan'],
        ['label' => 'text-caption, 12.5: tag, kepala tabel', 'class' => 'text-caption text-ink-2', 'sample' => 'Kelas VIII B'],
    ];
@endphp

<section id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-judul" class="grid scroll-mt-20 gap-4">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="{{ $sectionId }}-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">{{ $sectionTitle }}</h2>
        <p class="m-0 max-w-[70ch] text-ink-2">Token warna, huruf, garis tinta, dan bagian tata letak siswa.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-2">
        <div class="grid content-start gap-4">
            <div class="overflow-hidden rounded-ui border-line border-ink bg-sheet shadow-offset">
                <h3 class="m-0 border-b-line-thin border-ink bg-head px-4 py-3 text-lg font-bold [font-stretch:85%]">Warna</h3>
                <div class="grid gap-5 p-4">
                    @foreach ($colourGroups as $groupLabel => $colours)
                        <div class="grid gap-2">
                            <h4 class="m-0 text-meta font-semibold text-ink-2 [font-stretch:85%]">{{ $groupLabel }}</h4>
                            <ul class="m-0 grid list-none grid-cols-2 gap-2 p-0 sm:grid-cols-4">
                                @foreach ($colours as $colour)
                                    <li class="flex items-center gap-2.5">
                                        <span aria-hidden="true" class="size-9 shrink-0 rounded-ui border-line-thin border-ink {{ $colour['class'] }}"></span>
                                        <span class="min-w-0 leading-tight">
                                            <span class="block text-sm font-semibold">{{ $colour['name'] }}</span>
                                            <span class="block text-caption text-ink-2">{{ $colour['hex'] }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="overflow-hidden rounded-ui border-line border-ink bg-sheet shadow-offset">
                <h3 class="m-0 border-b-line-thin border-ink bg-head px-4 py-3 text-lg font-bold [font-stretch:85%]">Garis, sudut, bayangan</h3>
                <ul class="m-0 grid list-none grid-cols-3 gap-3 p-4">
                    <li class="grid gap-1.5">
                        <span aria-hidden="true" class="h-12 rounded-ui border-line border-ink bg-sheet"></span>
                        <span class="text-caption text-ink-2">Garis 2px</span>
                    </li>
                    <li class="grid gap-1.5">
                        <span aria-hidden="true" class="h-12 rounded-ui border-line-thin border-ink bg-sheet"></span>
                        <span class="text-caption text-ink-2">Garis 1,5px</span>
                    </li>
                    <li class="grid gap-1.5">
                        <span aria-hidden="true" class="h-12 rounded-ui border-line border-ink bg-tint shadow-offset"></span>
                        <span class="text-caption text-ink-2">Sudut 6px, bayangan 3px</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="overflow-hidden rounded-ui border-line border-ink bg-sheet shadow-offset">
            <h3 class="m-0 border-b-line-thin border-ink bg-head px-4 py-3 text-lg font-bold [font-stretch:85%]">Huruf: Instrument Sans</h3>
            <dl class="m-0 grid items-baseline gap-x-4 gap-y-2.5 p-4 sm:grid-cols-[14rem_minmax(0,1fr)]">
                @foreach ($typeScale as $type)
                    <dt class="text-caption text-ink-2">{{ $type['label'] }}</dt>
                    <dd class="m-0 min-w-0 {{ $type['class'] }}">{{ $type['sample'] }}</dd>
                @endforeach
            </dl>
        </div>
    </div>

    <div class="overflow-hidden rounded-ui border-line border-ink bg-sheet shadow-offset">
        <h3 class="m-0 border-b-line-thin border-ink bg-head px-4 py-3 text-lg font-bold [font-stretch:85%]">Tata letak siswa</h3>
        <div class="grid gap-4 p-4 md:grid-cols-3">
            <div class="grid content-start gap-1">
                <h4 class="m-0 text-meta font-semibold text-ink-2 [font-stretch:85%]">Bilah tab</h4>
                <p class="m-0">Dashboard, Ujian, Nilai, Kelas di atas halaman. Di layar kecil tab dilipat ke tombol Menu.</p>
            </div>
            <div class="grid content-start gap-1">
                <h4 class="m-0 text-meta font-semibold text-ink-2 [font-stretch:85%]">Profil dan tautan lewati</h4>
                <p class="m-0">Nama dan kelas membuka menu profil. Tombol Tab pertama menampilkan "Lewati ke konten utama".</p>
            </div>
            <div class="grid content-start justify-items-start gap-2">
                <h4 class="m-0 text-meta font-semibold text-ink-2 [font-stretch:85%]">Area pemberitahuan</h4>
                <p class="m-0">Pemberitahuan muncul di kanan bawah dan dibacakan pembaca layar.</p>
                <button type="button"
                    x-on:click="$dispatch('toast', { type: 'ok', message: 'Jawaban tersimpan.' })"
                    class="flex h-8 items-center rounded-ui border-line-thin border-ink bg-sheet px-3 text-small font-semibold shadow-[2px_2px_0_var(--ink)] hover:bg-head focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
                    Coba pemberitahuan
                </button>
            </div>
        </div>
    </div>
</section>
