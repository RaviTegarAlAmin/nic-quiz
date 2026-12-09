<x-layouts.guest title="Masuk">
    <x-ui.card variant="frame">
        <x-slot:head>
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('Assets/Logo/Logo-MTs-Nurul-Islam-Cisauk.png') }}" alt="" class="size-11 shrink-0 object-contain">
                <div class="min-w-0">
                    <h1 class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">Masuk ke NIC-Quiz</h1>
                    <p class="m-0 text-meta text-ink-2">Siswa dan guru MTs Nurul Islam Cisauk</p>
                </div>
            </div>
        </x-slot:head>

        <form action="{{ route('login.store') }}" method="POST" class="grid gap-4" novalidate>
            @csrf

            {{-- One message for the whole form: a field error would tell which accounts exist. --}}
            @if (session('error') || $errors->any())
                <x-ui.alert>{{ session('error') ?: $errors->first() }}</x-ui.alert>
            @endif

            <x-ui.input name="username" label="NIS atau NIP" help="Siswa memakai NIS, guru memakai NIP." :error="[]"
                value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" />
            <x-ui.input type="password" name="password" label="Kata sandi" :error="[]" autocomplete="current-password" />

            <x-ui.button type="submit" variant="primary" size="lg" block>Masuk</x-ui.button>
        </form>

        <x-slot:footer>
            <p class="m-0 text-meta text-ink-2">
                Admin sekolah?
                <a href="{{ route('login.admin') }}" class="rounded-ui font-semibold text-indigo-text underline underline-offset-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">Masuk sebagai admin</a>
            </p>
        </x-slot:footer>
    </x-ui.card>
</x-layouts.guest>
