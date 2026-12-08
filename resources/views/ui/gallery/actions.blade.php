{{--
    Gallery section (T011 part A): button, link-button, icon-button, icon.
    Hover, focus and pressed cannot be held in a screenshot, so those rows force the state with
    gallery-only classes (marked "dipaksa"); the live buttons below them behave normally.
--}}
@php
    $variants = [
        'primary' => ['label' => 'Utama', 'text' => 'Mulai Ujian', 'icon' => 'play', 'hover' => '!bg-indigo-press'],
        'secondary' => ['label' => 'Kedua', 'text' => 'Lihat Nilai', 'icon' => 'file-chart-column', 'hover' => '!bg-head'],
        'danger' => ['label' => 'Bahaya', 'text' => 'Hapus Jawaban', 'icon' => 'trash', 'hover' => '!bg-bad-bg'],
        'ghost' => ['label' => 'Tanpa garis', 'text' => 'Hapus pilihan', 'icon' => 'x', 'hover' => '!border-rule !bg-head'],
    ];

    $focusClass = 'outline outline-2 outline-offset-2 outline-indigo';
    $pressClass = '!translate-x-[2px] !translate-y-[2px] !shadow-none';

    $iconNames = [
        'layout-dashboard', 'book-open-check', 'file-chart-column', 'graduation-cap', 'school', 'users', 'user',
        'clock', 'timer', 'calendar', 'play', 'pause', 'send', 'save', 'cloud-check', 'check', 'list-checks',
        'bookmark', 'flag', 'circle-alert', 'circle-check', 'circle-question-mark', 'triangle-alert', 'info', 'bell', 'lock',
        'search', 'funnel', 'plus', 'pencil', 'square-pen', 'trash', 'trash-2', 'x', 'copy', 'printer',
        'file-up', 'file-down', 'upload', 'download', 'external-link', 'refresh-cw', 'rotate-ccw', 'arrow-right-left',
        'arrow-left', 'arrow-right', 'chevron-left', 'chevron-right', 'chevron-up', 'chevron-down',
        'menu', 'ellipsis-vertical', 'eye', 'eye-off', 'settings', 'log-out', 'inbox', 'book', 'loader-circle',
    ];

    $labelClass = 'text-[13px] font-semibold text-ink-2 [font-stretch:85%]';
    $codeClass = 'm-0 whitespace-pre-wrap break-words rounded-ui border-line-thin border-rule bg-head px-3 py-2 text-[13px] leading-relaxed';
@endphp

<section id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-judul" class="grid scroll-mt-20 gap-4">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="{{ $sectionId }}-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">{{ $sectionTitle }}</h2>
        <p class="m-0 max-w-[70ch] text-ink-2">Indigo untuk tindakan utama, garis tinta untuk yang lain, merah hanya untuk menghapus.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        {{-- Variants in every state --}}
        <x-ui.card title="Tombol: jenis dan keadaan">
            <dl class="m-0 grid gap-4">
                <div class="grid gap-2 sm:grid-cols-[7rem_minmax(0,1fr)] sm:items-center">
                    <dt class="{{ $labelClass }}">Biasa</dt>
                    <dd class="m-0 flex flex-wrap gap-3">
                        @foreach ($variants as $variant => $sample)
                            <x-ui.button :variant="$variant" :icon="$sample['icon']">{{ $sample['text'] }}</x-ui.button>
                        @endforeach
                    </dd>
                </div>
                <div class="grid gap-2 sm:grid-cols-[7rem_minmax(0,1fr)] sm:items-center">
                    <dt class="{{ $labelClass }}">Hover (dipaksa)</dt>
                    <dd class="m-0 flex flex-wrap gap-3">
                        @foreach ($variants as $variant => $sample)
                            <x-ui.button :variant="$variant" :icon="$sample['icon']" :class="$sample['hover']" tabindex="-1">{{ $sample['text'] }}</x-ui.button>
                        @endforeach
                    </dd>
                </div>
                <div class="grid gap-2 sm:grid-cols-[7rem_minmax(0,1fr)] sm:items-center">
                    <dt class="{{ $labelClass }}">Fokus (dipaksa)</dt>
                    <dd class="m-0 flex flex-wrap gap-3">
                        @foreach ($variants as $variant => $sample)
                            <x-ui.button :variant="$variant" :icon="$sample['icon']" :class="$focusClass" tabindex="-1">{{ $sample['text'] }}</x-ui.button>
                        @endforeach
                    </dd>
                </div>
                <div class="grid gap-2 sm:grid-cols-[7rem_minmax(0,1fr)] sm:items-center">
                    <dt class="{{ $labelClass }}">Ditekan (dipaksa)</dt>
                    <dd class="m-0 flex flex-wrap gap-3">
                        @foreach ($variants as $variant => $sample)
                            <x-ui.button :variant="$variant" :icon="$sample['icon']" :class="$variant === 'ghost' ? $sample['hover'] : $pressClass.' '.$sample['hover']" tabindex="-1">{{ $sample['text'] }}</x-ui.button>
                        @endforeach
                    </dd>
                </div>
                <div class="grid gap-2 sm:grid-cols-[7rem_minmax(0,1fr)] sm:items-center">
                    <dt class="{{ $labelClass }}">Nonaktif</dt>
                    <dd class="m-0 flex flex-wrap gap-3">
                        @foreach ($variants as $variant => $sample)
                            <x-ui.button :variant="$variant" :icon="$sample['icon']" disabled>{{ $sample['text'] }}</x-ui.button>
                        @endforeach
                    </dd>
                </div>
                <div class="grid gap-2 sm:grid-cols-[7rem_minmax(0,1fr)] sm:items-center">
                    <dt class="{{ $labelClass }}">Memuat</dt>
                    <dd class="m-0 flex flex-wrap gap-3">
                        <x-ui.button variant="primary" icon="send" loading loading-text="Mengirim...">Kirim Jawaban</x-ui.button>
                        <x-ui.button icon="save" loading loading-text="Menyimpan...">Simpan</x-ui.button>
                        <x-ui.button variant="danger" icon="trash" loading loading-text="Menghapus...">Hapus Jawaban</x-ui.button>
                        <x-ui.button variant="ghost" loading>Muat ulang</x-ui.button>
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        <div class="grid content-start gap-4">
            {{-- Sizes, icon placement, toggle --}}
            <x-ui.card title="Ukuran dan isi">
                <div class="grid gap-4">
                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Kecil, sedang, besar</span>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-ui.button size="sm" variant="primary">Mulai</x-ui.button>
                            <x-ui.button variant="primary" icon="play">Mulai Ujian</x-ui.button>
                            <x-ui.button size="lg" variant="primary" icon="play">Mulai Ujian</x-ui.button>
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Ikon di depan dan di belakang</span>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-ui.button icon="arrow-left">Kembali</x-ui.button>
                            <x-ui.button variant="primary" icon-end="arrow-right">Lanjut</x-ui.button>
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Sakelar: belum dan sudah ditandai</span>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-ui.button size="sm" icon="bookmark" :pressed="false">Tandai soal</x-ui.button>
                            <x-ui.button size="sm" icon="bookmark" :pressed="true">Ditandai</x-ui.button>
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Selebar wadah</span>
                        <x-ui.button size="lg" variant="primary" icon="send" block>Selesai &amp; Kirim</x-ui.button>
                    </div>
                </div>
            </x-ui.card>

            {{-- Links styled as buttons --}}
            <x-ui.card title="Tautan berbentuk tombol">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Utama</span>
                        <x-ui.link-button href="#{{ $sectionId }}" variant="primary" icon="play">Mulai</x-ui.link-button>
                    </div>
                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Kedua, kecil</span>
                        <x-ui.link-button href="#{{ $sectionId }}" size="sm" icon-end="arrow-right">Lihat semua nilai</x-ui.link-button>
                    </div>
                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Nonaktif</span>
                        <x-ui.link-button href="#{{ $sectionId }}" icon="lock" disabled>Belum dibuka</x-ui.link-button>
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
        <div class="grid content-start gap-4">
            {{-- Icon buttons --}}
            <x-ui.card title="Tombol ikon">
                <div class="grid gap-4">
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="grid justify-items-start gap-1.5">
                            <span class="{{ $labelClass }}">Biasa</span>
                            <x-ui.icon-button icon="pencil" label="Sunting soal" />
                        </div>
                        <div class="grid justify-items-start gap-1.5">
                            <span class="{{ $labelClass }}">Hover</span>
                            <x-ui.icon-button icon="pencil" label="Sunting soal" class="!border-ink !bg-head" tabindex="-1" />
                        </div>
                        <div class="grid justify-items-start gap-1.5">
                            <span class="{{ $labelClass }}">Hapus, hover</span>
                            <x-ui.icon-button icon="trash" tone="danger" label="Hapus soal" class="!border-bad !bg-bad-bg !text-bad" tabindex="-1" />
                        </div>
                        <div class="grid justify-items-start gap-1.5">
                            <span class="{{ $labelClass }}">Fokus</span>
                            <x-ui.icon-button icon="x" label="Tutup panel" :class="$focusClass" tabindex="-1" />
                        </div>
                        <div class="grid justify-items-start gap-1.5">
                            <span class="{{ $labelClass }}">Ditandai</span>
                            <x-ui.icon-button icon="bookmark" label="Tandai soal" :pressed="true" />
                        </div>
                        <div class="grid justify-items-start gap-1.5">
                            <span class="{{ $labelClass }}">Nonaktif</span>
                            <x-ui.icon-button icon="printer" label="Cetak hasil" disabled />
                        </div>
                        <div class="grid justify-items-start gap-1.5">
                            <span class="{{ $labelClass }}">Memuat</span>
                            <x-ui.icon-button icon="refresh-cw" label="Muat ulang" loading />
                        </div>
                        <div class="grid justify-items-start gap-1.5">
                            <span class="{{ $labelClass }}">Sedang, 38</span>
                            <x-ui.icon-button icon="search" label="Cari ujian" size="md" />
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Dalam baris daftar</span>
                        <div class="flex items-center justify-between gap-3 rounded-ui border-line-thin border-ink px-3 py-2">
                            <div class="min-w-0 leading-tight">
                                <span class="block truncate font-semibold">Rani Saputri</span>
                                <span class="block text-[13px] text-ink-2">VIII B, NIS 2024081210</span>
                            </div>
                            <div class="flex shrink-0 gap-1.5">
                                <x-ui.icon-button icon="pencil" label="Sunting Rani Saputri" />
                                <x-ui.icon-button icon="trash" tone="danger" label="Hapus Rani Saputri" />
                            </div>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            {{-- Live behaviour: Alpine runs in the gallery; Livewire usage is shown as code --}}
            <x-ui.card title="Livewire dan Alpine">
                <div class="grid gap-4">
                    <div class="grid gap-1.5">
                        <span class="{{ $labelClass }}">Coba klik: memuat 2 detik, lalu kembali</span>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-ui.button variant="primary" icon="save" loading-text="Menyimpan..."
                                x-data="{ saving: false }"
                                x-on:click="saving = true; setTimeout(() => saving = false, 2000)"
                                x-bind:data-loading="saving" x-bind:disabled="saving">Simpan Jawaban</x-ui.button>
                            <x-ui.button size="sm" icon="bookmark"
                                x-data="{ flagged: false }"
                                x-on:click="flagged = ! flagged"
                                x-bind:aria-pressed="flagged.toString()">Tandai soal</x-ui.button>
                        </div>
                    </div>
                    <pre class="{{ $codeClass }}"><code>&lt;x-ui.button variant="primary" icon="send"
    wire:click="kirim" wire:target="kirim"
    wire:loading.attr="disabled" wire:loading.class="is-loading"
    loading-text="Mengirim..."&gt;Kirim Jawaban&lt;/x-ui.button&gt;</code></pre>
                    <pre class="{{ $codeClass }}"><code>&lt;x-ui.icon-button icon="x" label="Tutup panel"
    x-on:click="open = false" /&gt;</code></pre>
                </div>
            </x-ui.card>
        </div>

        {{-- Icons --}}
        <x-ui.card title="Ikon (Lucide)">
            <div class="grid gap-4">
                <div class="flex flex-wrap items-end gap-x-6 gap-y-3">
                    <div class="grid justify-items-start gap-1.5">
                        <span class="{{ $labelClass }}">Ukuran 14, 16, 18, 24</span>
                        <div class="flex items-center gap-3">
                            <x-ui.icon name="clock" size="xs" />
                            <x-ui.icon name="clock" size="sm" />
                            <x-ui.icon name="clock" />
                            <x-ui.icon name="clock" size="lg" />
                        </div>
                    </div>
                    <div class="grid justify-items-start gap-1.5">
                        <span class="{{ $labelClass }}">Terisi</span>
                        <div class="flex items-center gap-3 text-warn">
                            <x-ui.icon name="bookmark" filled />
                            <x-ui.icon name="flag" filled />
                        </div>
                    </div>
                    <div class="grid justify-items-start gap-1.5">
                        <span class="{{ $labelClass }}">Mengikuti warna teks</span>
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-ok"><x-ui.icon name="circle-check" size="sm" />Tersimpan</span>
                            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-bad"><x-ui.icon name="circle-alert" size="sm" />Gagal</span>
                        </div>
                    </div>
                    <div class="grid justify-items-start gap-1.5">
                        <span class="{{ $labelClass }}">Berarti sendiri</span>
                        <x-ui.icon name="lock" label="Ujian terkunci" />
                    </div>
                </div>

                <ul class="m-0 grid list-none grid-cols-2 gap-x-3 gap-y-1 p-0 sm:grid-cols-3 xl:grid-cols-4">
                    @foreach ($iconNames as $iconName)
                        <li class="flex min-w-0 items-center gap-2 py-1">
                            <x-ui.icon :name="$iconName" />
                            <span class="truncate text-[12.5px] text-ink-2">{{ $iconName }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </x-ui.card>
    </div>
</section>
