<x-layouts.guest title="Masuk Admin">
    <x-ui.card variant="frame">
        <x-slot:head>
            <div class="grid min-w-0 gap-1.5">
                <x-ui.tag status="warn" class="justify-self-start">Khusus admin</x-ui.tag>
                <h1 class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">Masuk sebagai admin</h1>
                <p class="m-0 text-meta text-ink-2">Untuk mengelola kelas, siswa dan guru.</p>
            </div>
        </x-slot:head>

        <form action="{{ route('login.admin.store') }}" method="POST" class="grid gap-4" novalidate>
            @csrf

            {{-- One message for the whole form: a field error would tell which accounts exist. --}}
            @if (session('error') || $errors->any())
                <x-ui.alert>{{ session('error') ?: $errors->first() }}</x-ui.alert>
            @endif

            <x-ui.input name="username" label="Email admin" value="{{ old('username') }}" inputmode="email" :error="[]"
                autocomplete="username" autocapitalize="none" spellcheck="false" />
            <x-ui.input type="password" name="password" label="Kata sandi" :error="[]" autocomplete="current-password" />

            <x-ui.button type="submit" variant="primary" size="lg" icon="lock" block>Masuk</x-ui.button>
        </form>

        <x-slot:footer>
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 rounded-ui text-meta font-semibold text-indigo-text underline underline-offset-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
                <x-ui.icon name="arrow-left" />
                Kembali ke halaman masuk siswa dan guru
            </a>
        </x-slot:footer>
    </x-ui.card>
</x-layouts.guest>
