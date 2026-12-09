{{--
    Profile page (route user.profile). Every role opens it and gets the layout of its role:
    a student the student layout (below); a teacher or an admin the old layout in
    user/profile-staff until T033 moves it to the staff layout.
--}}
@if (! auth()->user()->isStudent())
    @include('user.profile-staff')
@else
    @php
        $user = auth()->user();
        $bornDate = $profile?->born_date ? \Illuminate\Support\Carbon::parse($profile->born_date)->locale('id')->translatedFormat('j F Y') : null;
        $details = [
            'NIS' => $profile?->nis,
            'Kelas' => $profile?->classroom?->name,
            'Email' => $user->getUserIdentifier(),
            'Tanggal lahir' => $bornDate,
            'Alamat' => $profile?->address,
        ];
        $needsOldPassword = ! $user->hasDefaultPassword();
    @endphp

    <x-layouts.student title="Profil saya">
        <h1 class="m-0 mb-5 text-title font-bold leading-tight [font-stretch:85%]">Profil saya</h1>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <x-ui.card id="data-diri" title="Data diri" level="2">
                <div class="mb-4 flex min-w-0 items-center gap-3">
                    <x-ui.avatar :name="$user->getUserProfileName()" size="lg" />
                    <div class="min-w-0">
                        <p class="m-0 truncate text-lead font-bold">{{ $user->getUserProfileName() }}</p>
                        <p class="m-0 text-meta text-ink-2">Siswa</p>
                    </div>
                </div>
                <dl class="m-0 grid gap-0 border-t-line-thin border-rule-soft">
                    @foreach ($details as $term => $value)
                        <div class="grid gap-0.5 border-b-line-thin border-rule-soft py-2.5 sm:grid-cols-[9rem_minmax(0,1fr)] sm:gap-3">
                            <dt class="text-meta font-semibold text-ink-2">{{ $term }}</dt>
                            <dd class="m-0 min-w-0 break-words">{{ filled($value) ? $value : 'Belum diisi' }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="m-0 mt-3 text-meta text-ink-2">Ada data yang salah? Hubungi wali kelas atau admin sekolah.</p>
            </x-ui.card>

            <x-ui.card id="ubah-kata-sandi" :title="$needsOldPassword ? 'Ubah kata sandi' : 'Buat kata sandi baru'" level="2"
                x-data="{ showPasswords: false, newPassword: '', confirmPassword: '' }">
                @unless ($needsOldPassword)
                    <x-ui.alert status="warn" :live="false" class="mb-4">
                        Kamu masih memakai kata sandi bawaan. Buat kata sandi baru agar akunmu aman.
                    </x-ui.alert>
                @endunless

                <form action="{{ route('user.password.change') }}" method="POST" class="grid gap-4">
                    @csrf
                    @method('PATCH')

                    @if ($needsOldPassword)
                        <x-ui.input type="password" name="oldpassword" id="oldpassword" label="Kata sandi lama"
                            x-bind:type="showPasswords ? 'text' : 'password'" autocomplete="current-password" required />
                    @endif
                    <x-ui.input type="password" name="newpassword" id="newpassword" label="Kata sandi baru"
                        help="6 sampai 24 karakter." x-bind:type="showPasswords ? 'text' : 'password'"
                        x-model="newPassword" autocomplete="new-password" minlength="6" maxlength="24" required />
                    <x-ui.input type="password" name="newpassword_confirmation" id="newpassword_confirmation"
                        label="Ulangi kata sandi baru" x-bind:type="showPasswords ? 'text' : 'password'"
                        x-model="confirmPassword" autocomplete="new-password" maxlength="24" required
                        x-bind:aria-invalid="(confirmPassword.length > 0 && newPassword !== confirmPassword).toString()" />
                    <p x-show="confirmPassword.length > 0 && newPassword !== confirmPassword" x-cloak role="status"
                        class="-mt-2 m-0 flex items-center gap-1.5 text-meta font-semibold text-bad">
                        <x-ui.icon name="circle-alert" />
                        Kata sandi baru dan ulangannya belum sama.
                    </p>

                    <x-ui.checkbox id="tampilkan-kata-sandi" label="Tampilkan kata sandi" x-model="showPasswords" />

                    <div class="flex justify-end">
                        <x-ui.button type="submit" variant="primary" icon="save"
                            x-bind:disabled="confirmPassword.length > 0 && newPassword !== confirmPassword">Simpan kata sandi</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </x-layouts.student>
@endif
