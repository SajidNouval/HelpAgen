@php
    $notifications = collect([
        ['type' => 'success', 'message' => session('success')],
        ['type' => 'error', 'message' => session('error')],
        ['type' => 'info', 'message' => session('info')],
    ])->filter(fn ($notification) => filled($notification['message']));

    $statusMessages = [
        'profile-updated' => 'Profil berhasil diperbarui.',
        'password-updated' => 'Kata sandi berhasil diperbarui.',
        'verification-link-sent' => 'Tautan verifikasi berhasil dikirim.',
    ];

    if (session('status')) {
        $notifications->push([
            'type' => 'success',
            'message' => $statusMessages[session('status')] ?? session('status'),
        ]);
    }

    $errorMessages = collect($errors->getBags())
        ->flatMap(fn ($bag) => $bag->all())
        ->unique()
        ->values();

    if ($errorMessages->isNotEmpty()) {
        $notifications->push([
            'type' => 'error',
            'message' => 'Periksa kembali data yang dimasukkan. '.$errorMessages->implode(' '),
        ]);
    }
@endphp

<div class="pointer-events-none fixed right-4 top-4 z-[200] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2 sm:right-6 sm:top-6" aria-live="polite" aria-atomic="false">
    @foreach ($notifications as $notification)
        <div class="app-toast pointer-events-auto translate-y-0 rounded-xl border px-4 py-3 text-sm shadow-lg transition duration-300 {{ $notification['type'] === 'success' ? 'border-emerald-200 bg-white text-emerald-800' : ($notification['type'] === 'error' ? 'border-rose-200 bg-white text-rose-800' : 'border-sky-200 bg-white text-sky-800') }}" role="alert">
            {{ $notification['message'] }}
        </div>
    @endforeach
</div>

<div data-global-confirmation class="fixed inset-0 z-[250] hidden items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true" aria-labelledby="global-confirmation-title">
    <section class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl">
        <h2 id="global-confirmation-title" class="text-base font-semibold text-gray-900">Konfirmasi?</h2>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-confirm-no class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Tidak</button>
            <button type="button" data-confirm-yes class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Iya</button>
        </div>
    </section>
</div>
