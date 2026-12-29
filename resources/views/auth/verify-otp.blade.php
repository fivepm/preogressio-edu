<x-auth.layout
    title="Verifikasi Email"
    description="Masukkan kode OTP 6 digit yang dikirim ke email kamu untuk mengaktifkan akun Progressio Edu."
    max-width="max-w-md"
>
    <x-auth.card
        title="Verifikasi Kode OTP"
        subtitle="Kami telah mengirim kode 6 digit ke {{ $email }}. Kode berlaku selama 5 menit."
    >
        @if (session('status'))
            <x-auth.alert type="success" class="mb-5">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        @if (session('error'))
            <x-auth.alert type="error" class="mb-5">
                {{ session('error') }}
            </x-auth.alert>
        @endif

        <form method="POST" action="{{ route('verification.otp.verify') }}" data-loading-form class="space-y-4">
            @csrf

            <x-auth.input
                name="code"
                label="Kode OTP (6 digit)"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                placeholder="000000"
                class="text-center text-lg font-bold tracking-[0.35em] tabular-nums"
                required
                autofocus
            />

            <x-auth.button loading-text="Memverifikasi...">
                Verifikasi Email
            </x-auth.button>
        </form>

        <div class="mt-6 border-t border-line pt-5">
            <p class="mb-3 text-center text-xs text-slate-muted">
                Belum menerima email? Periksa folder spam atau kirim ulang kode setelah 60 detik.
            </p>

            <form method="POST" action="{{ route('verification.otp.resend') }}" data-loading-form>
                @csrf
                <x-auth.button
                    variant="secondary"
                    loading-text="Mengirim ulang..."
                    :disabled="$cooldown > 0"
                >
                    @if ($cooldown > 0)
                        Kirim Ulang Kode ({{ $cooldown }} detik)
                    @else
                        Kirim Ulang Kode OTP
                    @endif
                </x-auth.button>
            </form>
        </div>
    </x-auth.card>
</x-auth.layout>
