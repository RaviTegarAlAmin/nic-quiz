{{--
    Add-exam form (App\Livewire\Exam\AddExam), B2 "Tinta". Rendered inside the "tambah-ujian"
    dialog of the exam list (exam/teacher) and inside the card of the new-exam page (exam/create).
    The names the class reads are kept: title (wire:model.blur), courseId (wire:model) and the
    addExam action, now fired by the form's submit so Enter in the title field submits too.
    $courses: the subjects the teacher teaches (passed to mount by both pages).
--}}
@php
    $courseOptions = collect($courses)->mapWithKeys(fn ($course): array => [$course->id => $course->name])->all();
@endphp

<form wire:submit="addExam" novalidate class="grid min-w-0 gap-4">
    <x-ui.input wire:model.blur="title" id="judul-ujian-baru" label="Judul ujian" required autocomplete="off"
        placeholder="Contoh: Ulangan Harian Bab 3 Gaya dan Gerak"
        help="Minimal 5 karakter, dan belum dipakai ujian lain." />

    <x-ui.select wire:model="courseId" id="mapel-ujian-baru" label="Mata pelajaran" required
        :options="$courseOptions" placeholder="Pilih mata pelajaran"
        :help="$courseOptions === [] ? 'Anda belum mengajar mapel apa pun. Mapel yang Anda ajar diatur oleh admin sekolah.' : 'Hanya mapel yang Anda ajar.'" />

    <p class="m-0 text-sm text-ink-2">Soal ditambahkan setelah ujian dibuat, di halaman sunting ujian.</p>

    <div class="flex justify-end">
        <x-ui.button type="submit" variant="primary" icon="plus" loading-text="Membuat ujian..."
            wire:target="addExam" wire:loading.attr="disabled" wire:loading.class="is-loading">
            Buat ujian
        </x-ui.button>
    </div>
</form>
