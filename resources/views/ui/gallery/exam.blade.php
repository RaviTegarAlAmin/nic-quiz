{{-- Gallery section (T012 part C): exam/timer, countdown, question-grid, option, question-card, autosave-badge, submit-state. --}}
@php
    $totalQuestions = 28;
    $currentQuestion = 12;
    $flaggedQuestions = [9, 16, 28];

    $essayAnswer = 'Sisi terpanjang adalah 25, jadi 25² = 625. Dua sisi lainnya: 7² + 24² = 49 + 576 = 625. Karena hasilnya sama, ketiga bilangan itu memenuhi teorema Pythagoras, jadi 7, 24, dan 25 termasuk tripel Pythagoras.';

    // Saved answers: option letters, essay text. Question 28 is an essay holding only spaces,
    // so it stays unanswered; question 27 has text, so it counts as answered.
    $savedAnswers = [
        1 => 'C', 2 => 'A', 3 => 'D', 4 => 'B', 5 => 'B', 6 => 'A', 7 => 'C', 8 => 'D', 9 => 'A', 10 => 'B',
        11 => 'C', 12 => 'B', 13 => 'A', 14 => 'D', 15 => 'C', 17 => 'B', 19 => 'A', 22 => 'D',
        27 => $essayAnswer,
        28 => '   ',
    ];

    $gridItems = collect(range(1, $totalQuestions))->map(fn (int $number): array => [
        'number' => $number,
        'answer' => $savedAnswers[$number] ?? null,
        'flagged' => in_array($number, $flaggedQuestions, true),
        'current' => $number === $currentQuestion,
    ])->all();

    $answeredCount = collect($savedAnswers)->filter(fn (string $answer): bool => trim($answer) !== '')->count();
    $unansweredCount = $totalQuestions - $answeredCount;
    $essayWordCount = count(preg_split('/\s+/u', trim($essayAnswer)));

    $labelClass = 'm-0 text-meta font-semibold text-ink-2 [font-stretch:85%]';
    $navClass = 'ml-auto flex gap-2.5 max-sm:ml-0 max-sm:w-full max-sm:[&>*]:flex-1';
@endphp

<section id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-judul" class="grid scroll-mt-20 gap-4">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="{{ $sectionId }}-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">{{ $sectionTitle }}</h2>
        <p class="m-0 max-w-[70ch] text-ink-2">Halaman ujian dari komponen ujian: soal di kiri, waktu, daftar soal dan kirim di kanan. Nomor di daftar soal membuka kartu soalnya sendiri, juga soal esai.</p>
    </div>

    {{-- The exam page, as in the mockup --}}
    <div class="min-w-0 overflow-hidden rounded-ui border-line border-ink bg-sheet shadow-offset">
        <div class="flex flex-wrap items-center gap-x-[18px] gap-y-2 border-b-line border-ink px-3 py-2.5 md:min-h-[60px] md:px-5">
            <div class="flex min-w-0 items-center gap-2.5">
                <x-ui.tag code>MTK</x-ui.tag>
                <h3 class="m-0 text-lead font-bold leading-tight [font-stretch:85%] md:truncate md:text-question">UH Bab 3: Teorema Pythagoras</h3>
            </div>
            <span class="whitespace-nowrap text-small text-ink-2 max-md:hidden">Bu Sri Wahyuni, VIII B</span>
            <x-ui.exam.autosave-badge state="saved" time="09.41" class="md:ml-auto" />
            <x-ui.avatar name="Rani Saputri" class="max-md:ml-auto" />
        </div>

        <div class="grid items-start gap-5 bg-ground p-3 md:p-5 lg:grid-cols-[minmax(0,1fr)_330px]">
            <div class="grid min-w-0 gap-5">
                <x-ui.exam.question-card :number="12" :total="$totalQuestions" type="multiple_choice" :level="4">
                    <x-slot:question>Sebuah segitiga siku-siku memiliki sisi siku-siku 6 cm dan 8 cm. Panjang sisi miringnya adalah ...</x-slot:question>
                    <x-slot:actions>
                        <x-ui.button size="sm" icon="bookmark" :pressed="false">Tandai soal</x-ui.button>
                    </x-slot:actions>

                    <x-ui.exam.option letter="A" name="jawaban-12" value="A">7 cm</x-ui.exam.option>
                    <x-ui.exam.option letter="B" name="jawaban-12" value="B" checked>10 cm</x-ui.exam.option>
                    <x-ui.exam.option letter="C" name="jawaban-12" value="C">12 cm</x-ui.exam.option>
                    <x-ui.exam.option letter="D" name="jawaban-12" value="D">14 cm</x-ui.exam.option>

                    <x-slot:footer>
                        <x-ui.button variant="ghost" icon="x">Hapus pilihan</x-ui.button>
                        <div class="{{ $navClass }}">
                            <x-ui.button icon="arrow-left">Kembali</x-ui.button>
                            <x-ui.button variant="primary" icon-end="arrow-right">Lanjut</x-ui.button>
                        </div>
                    </x-slot:footer>
                </x-ui.exam.question-card>

                <div class="flex items-center gap-3 px-0.5 text-small text-ink-2">
                    <span class="whitespace-nowrap">{{ $answeredCount }} dari {{ $totalQuestions }} soal terjawab</span>
                    <x-ui.progress size="sm" :value="$answeredCount" :max="$totalQuestions" label="Soal terjawab" :value-text="$answeredCount.' dari '.$totalQuestions.' soal terjawab'" />
                </div>

                <p class="{{ $labelClass }} -mb-2.5">Pilihan ganda belum dijawab dan ditandai (soal 16)</p>
                <x-ui.exam.question-card :number="16" :total="$totalQuestions" type="multiple_choice" :level="4">
                    <x-slot:question>Sebuah tangga sepanjang 5 m disandarkan pada tembok. Jarak kaki tangga ke tembok 3 m. Tinggi ujung atas tangga dari lantai adalah ...</x-slot:question>
                    <x-slot:actions>
                        <x-ui.button size="sm" icon="bookmark" :pressed="true">Tandai soal</x-ui.button>
                    </x-slot:actions>

                    <x-ui.exam.option letter="A" name="jawaban-16" value="A">2 m</x-ui.exam.option>
                    <x-ui.exam.option letter="B" name="jawaban-16" value="B">3 m</x-ui.exam.option>
                    <x-ui.exam.option letter="C" name="jawaban-16" value="C">4 m</x-ui.exam.option>
                    <x-ui.exam.option letter="D" name="jawaban-16" value="D">8 m</x-ui.exam.option>
                </x-ui.exam.question-card>

                <p class="{{ $labelClass }} -mb-2.5">Esai dengan jawaban, sedang disimpan (soal 27, terhitung dijawab)</p>
                <x-ui.exam.question-card :number="27" :total="$totalQuestions" type="essay" :level="4">
                    <x-slot:question>Jelaskan mengapa 7, 24, dan 25 termasuk tripel Pythagoras. Tuliskan langkah perhitunganmu.</x-slot:question>
                    <x-slot:actions>
                        <x-ui.exam.autosave-badge state="saving" />
                    </x-slot:actions>

                    <x-ui.textarea id="jawaban-27" name="jawaban-27" label="Jawaban soal 27" hide-label>{{ $essayAnswer }}</x-ui.textarea>
                    <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 text-meta text-ink-2">
                        <span>{{ $essayWordCount }} kata</span>
                        <span>Jawaban esai diperiksa dan dinilai oleh guru.</span>
                    </div>
                </x-ui.exam.question-card>

                <p class="{{ $labelClass }} -mb-2.5">Esai kosong, ditandai (soal 28, belum dijawab)</p>
                <x-ui.exam.question-card :number="28" :total="$totalQuestions" type="essay" :level="4">
                    <x-slot:question>Layar televisi berukuran 40 inci, yaitu panjang diagonalnya. Jika lebar layar 32 inci, hitunglah tinggi layar tersebut.</x-slot:question>
                    <x-slot:actions>
                        <x-ui.exam.autosave-badge state="saved" saved-text="Tersimpan" time="09.38" />
                        <x-ui.button size="sm" icon="bookmark" :pressed="true">Tandai soal</x-ui.button>
                    </x-slot:actions>

                    <x-ui.textarea id="jawaban-28" name="jawaban-28" label="Jawaban soal 28" hide-label placeholder="Tulis jawabanmu di sini." />
                    <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 text-meta text-ink-2">
                        <span>0 kata</span>
                        <span>Terhitung dijawab setelah ada isinya.</span>
                    </div>

                    <x-slot:footer>
                        <div class="{{ $navClass }}">
                            <x-ui.button icon="arrow-left">Kembali</x-ui.button>
                            <x-ui.button variant="primary" icon-end="arrow-right" disabled>Lanjut</x-ui.button>
                        </div>
                    </x-slot:footer>
                </x-ui.exam.question-card>
            </div>

            <aside class="grid min-w-0 gap-4 max-lg:order-first" aria-label="Waktu dan daftar soal">
                <x-ui.exam.timer :id="$sectionId.'-waktu'" :seconds="4360" :total="5400" started="09.22" ends="10.52" :level="4" />
                <x-ui.exam.question-grid :id="$sectionId.'-daftar'" :items="$gridItems" :level="4" />
                <x-ui.exam.submit-state :unanswered="$unansweredCount">
                    <x-ui.button variant="primary" size="lg" block icon="send">Selesai &amp; Kirim</x-ui.button>
                </x-ui.exam.submit-state>
            </aside>
        </div>
    </div>

    {{-- Other states --}}
    <div class="grid items-start gap-4 lg:grid-cols-2">
        <x-ui.card :id="$sectionId.'-waktu-keadaan'" title="Sisa waktu">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-1.5">
                    <p class="{{ $labelClass }}">Hampir habis (4 menit)</p>
                    <x-ui.exam.timer :seconds="240" :total="5400" started="09.22" ends="10.52" title="Sisa waktu" :level="4" />
                </div>
                <div class="grid content-start gap-1.5">
                    <p class="{{ $labelClass }}">Habis</p>
                    <x-ui.exam.timer :seconds="0" :total="5400" started="09.22" ends="10.52" title="Sisa waktu" :level="4" />
                </div>
                <div class="grid content-start gap-1.5 sm:col-span-2">
                    <p class="{{ $labelClass }}">Ringkas, untuk bilah atas (biasa, hampir habis)</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.exam.timer compact :seconds="4360" :total="5400" />
                        <x-ui.exam.timer compact :seconds="240" :total="5400" />
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card :id="$sectionId.'-hitung-mundur'" title="Hitung mundur">
            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <p class="{{ $labelClass }}">Berjalan (detik berkurang sendiri)</p>
                    <div class="rounded-ui border-line-thin border-ink bg-tint px-5 py-4">
                        <x-ui.exam.countdown :until="now()->addMinutes(130)" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-1.5">
                        <p class="{{ $labelClass }}">Segera ditutup</p>
                        <div class="rounded-ui border-line-thin border-ink bg-tint px-5 py-4">
                            <x-ui.exam.countdown :seconds="754" />
                        </div>
                    </div>
                    <div class="grid content-start gap-1.5">
                        <p class="{{ $labelClass }}">Sudah lewat</p>
                        <div class="rounded-ui border-line-thin border-ink bg-tint px-5 py-4">
                            <x-ui.exam.countdown :seconds="0" />
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card :id="$sectionId.'-simpan'" title="Status simpan">
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.exam.autosave-badge state="saved" time="09.41" />
                <x-ui.exam.autosave-badge state="saving" />
                <x-ui.exam.autosave-badge state="error" />
            </div>
        </x-ui.card>

        <x-ui.card :id="$sectionId.'-pilihan'" title="Pilihan jawaban">
            <div class="grid gap-4 sm:grid-cols-2">
                <div role="radiogroup" aria-label="Contoh keadaan pilihan" class="grid content-start gap-2.5">
                    <p class="{{ $labelClass }}">Biasa, disorot, fokus, dipilih</p>
                    <x-ui.exam.option letter="A" name="contoh-opsi" value="A">√100 = 10</x-ui.exam.option>
                    <x-ui.exam.option letter="B" name="contoh-opsi" value="B" preview="hover">√144 = 12</x-ui.exam.option>
                    <x-ui.exam.option letter="C" name="contoh-opsi" value="C" preview="focus">√169 = 13</x-ui.exam.option>
                    <x-ui.exam.option letter="D" name="contoh-opsi" value="D" checked>√225 = 15</x-ui.exam.option>
                </div>
                <div role="radiogroup" aria-label="Contoh pilihan setelah ujian dikirim" class="grid content-start gap-2.5">
                    <p class="{{ $labelClass }}">Setelah dikirim (tidak bisa diubah)</p>
                    <x-ui.exam.option letter="A" name="contoh-opsi-kunci" value="A" disabled>3, 4, 5</x-ui.exam.option>
                    <x-ui.exam.option letter="B" name="contoh-opsi-kunci" value="B" disabled checked>5, 12, 13</x-ui.exam.option>
                    <x-ui.exam.option letter="C" name="contoh-opsi-kunci" value="C" disabled>6, 8, 11</x-ui.exam.option>
                </div>
            </div>
        </x-ui.card>
    </div>

    <x-ui.card :id="$sectionId.'-kirim'" title="Kirim ujian">
        <div class="grid items-start gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div class="grid content-start gap-1.5">
                <p class="{{ $labelClass }}">Semua soal dijawab</p>
                <x-ui.exam.submit-state :unanswered="0">
                    <x-ui.button variant="primary" size="lg" block icon="send">Selesai &amp; Kirim</x-ui.button>
                </x-ui.exam.submit-state>
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $labelClass }}">Konfirmasi</p>
                <x-ui.exam.submit-state state="confirm" :unanswered="$unansweredCount">
                    <x-ui.button size="sm" class="flex-1">Batal</x-ui.button>
                    <x-ui.button variant="primary" size="sm" class="flex-1">Konfirmasi</x-ui.button>
                </x-ui.exam.submit-state>
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $labelClass }}">Waktu habis</p>
                <x-ui.exam.submit-state state="times-up">
                    <x-ui.button variant="primary" size="sm" class="flex-1" icon="send">Kirim sekarang</x-ui.button>
                </x-ui.exam.submit-state>
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $labelClass }}">Sedang mengirim</p>
                <x-ui.exam.submit-state state="submitting" />
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $labelClass }}">Terkirim</p>
                <x-ui.exam.submit-state state="success" :redirect-seconds="5">
                    <x-ui.link-button href="#{{ $sectionId }}" size="sm" class="flex-1">Ke daftar ujian</x-ui.link-button>
                </x-ui.exam.submit-state>
            </div>
            <div class="grid content-start gap-1.5">
                <p class="{{ $labelClass }}">Gagal terkirim</p>
                <x-ui.exam.submit-state state="failed">
                    <x-ui.button variant="primary" size="sm" class="flex-1" icon="refresh-cw">Coba lagi</x-ui.button>
                </x-ui.exam.submit-state>
            </div>
        </div>
    </x-ui.card>
</section>
