@php
    $isMultiFactorChallenge = filled($this->userUndertakingMultiFactorAuthentication);
    $year = now()->year;
@endphp

<div class="min-h-dvh bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 lg:grid lg:grid-cols-2">
    <aside class="relative hidden overflow-hidden bg-slate-950 lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
        <div
            class="pointer-events-none absolute inset-0"
            style="background-image: radial-gradient(circle at 15% 0%, rgba(37, 99, 235, 0.42), transparent 42%), radial-gradient(circle at 100% 100%, rgba(59, 130, 246, 0.2), transparent 45%);"
            aria-hidden="true"
        ></div>

        <div
            class="pointer-events-none absolute inset-0 opacity-[0.06]"
            style="background-image: linear-gradient(to right, white 1px, transparent 1px), linear-gradient(to bottom, white 1px, transparent 1px); background-size: 56px 56px;"
            aria-hidden="true"
        ></div>

        <div class="relative flex items-center justify-between gap-6">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">
                <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-9 shrink-0" aria-hidden="true">
                    <rect width="32" height="32" rx="9" fill="#2563eb" />
                    <path d="M9 21.5 L16 9.5 L23 21.5" stroke="white" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="9" cy="21.5" r="2.7" fill="white" />
                    <circle cx="16" cy="9.5" r="2.7" fill="white" />
                    <circle cx="23" cy="21.5" r="2.7" fill="white" />
                </svg>
                <span class="text-xl font-semibold tracking-tight text-white">
                    Trio<span class="text-blue-400">RCM</span>
                </span>
            </a>

            <a
                href="{{ url('/') }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950 motion-reduce:transition-none"
            >
                Back to website
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        <div class="relative max-w-md py-16">
            <span class="inline-flex items-center gap-2 rounded-full border border-blue-400/30 bg-blue-400/10 px-3 py-1 text-xs font-semibold text-blue-200">
                <span class="size-1.5 rounded-full bg-blue-400" aria-hidden="true"></span>
                Provider credentialing &amp; enrollment
            </span>

            <p class="mt-6 text-4xl font-bold leading-tight tracking-tight text-white xl:text-5xl">
                Every credential,
                <span class="text-blue-400">accounted for.</span>
            </p>

            <p class="mt-5 text-base leading-relaxed text-slate-300">
                One auditable workspace for provider applications, payer enrollments, compliance documents, and 120-day attestations.
            </p>

            <ul class="mt-10 space-y-5">
                <li class="flex gap-4">
                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-500/15 text-blue-300 ring-1 ring-inset ring-blue-400/20">
                        <x-filament::icon icon="heroicon-o-identification" class="size-4" />
                    </span>
                    <span>
                        <span class="block text-sm font-semibold text-white">Provider applications</span>
                        <span class="mt-1 block text-sm leading-relaxed text-slate-400">NPI, CAQH, and license details in one maintained record.</span>
                    </span>
                </li>
                <li class="flex gap-4">
                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-500/15 text-blue-300 ring-1 ring-inset ring-blue-400/20">
                        <x-filament::icon icon="heroicon-o-building-office-2" class="size-4" />
                    </span>
                    <span>
                        <span class="block text-sm font-semibold text-white">Payer enrollments</span>
                        <span class="mt-1 block text-sm leading-relaxed text-slate-400">Track every submission from intake through approval.</span>
                    </span>
                </li>
                <li class="flex gap-4">
                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-500/15 text-blue-300 ring-1 ring-inset ring-blue-400/20">
                        <x-filament::icon icon="heroicon-o-shield-check" class="size-4" />
                    </span>
                    <span>
                        <span class="block text-sm font-semibold text-white">Complete audit trail</span>
                        <span class="mt-1 block text-sm leading-relaxed text-slate-400">Documents, downloads, and sign-ins are recorded for review.</span>
                    </span>
                </li>
            </ul>
        </div>

        <p class="relative flex items-center gap-2 text-xs text-slate-500">
            <x-filament::icon icon="heroicon-o-lock-closed" class="size-4" />
            Secure access for authorized credentialing teams.
        </p>
    </aside>

    <div class="flex min-h-dvh flex-col bg-slate-50 dark:bg-slate-950">
        <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 dark:border-slate-800 dark:bg-slate-900 lg:hidden">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-8 shrink-0" aria-hidden="true">
                    <rect width="32" height="32" rx="9" fill="#2563eb" />
                    <path d="M9 21.5 L16 9.5 L23 21.5" stroke="white" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="9" cy="21.5" r="2.7" fill="white" />
                    <circle cx="16" cy="9.5" r="2.7" fill="white" />
                    <circle cx="23" cy="21.5" r="2.7" fill="white" />
                </svg>
                <span class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">
                    Trio<span class="text-blue-600 dark:text-blue-400">RCM</span>
                </span>
            </a>

            <a
                href="{{ url('/') }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:text-slate-300 dark:hover:text-blue-300 dark:focus-visible:ring-offset-slate-900 motion-reduce:transition-none"
            >
                Back to site
            </a>
        </header>

        <main
            id="login-main"
            tabindex="-1"
            class="flex flex-1 items-center justify-center px-5 py-10 focus:outline-none sm:px-8 lg:px-10 xl:px-16"
        >
            <div class="w-full max-w-md">
                <div class="mb-8">
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:border-blue-900/60 dark:bg-blue-950/50 dark:text-blue-300">
                        <span class="size-1.5 rounded-full bg-blue-600 dark:bg-blue-400" aria-hidden="true"></span>
                        {{ $isMultiFactorChallenge ? 'Two-step verification' : 'Secure access' }}
                    </span>

                    <h1 class="mt-5 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                        {{ $isMultiFactorChallenge ? 'Verify your identity' : 'Welcome back' }}
                    </h1>

                    <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base dark:text-slate-400">
                        @if ($isMultiFactorChallenge)
                            Enter the verification code from your authenticator app to finish signing in.
                        @else
                            Sign in to your TrioRCM workspace to manage provider credentialing and enrollments.
                        @endif
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8 dark:border-slate-800 dark:bg-slate-900 dark:shadow-black/20">
                    {{ $this->content }}
                </div>

                <div class="mt-6 flex gap-3 rounded-xl border border-blue-100 bg-blue-50 p-4 dark:border-blue-900/60 dark:bg-blue-950/40">
                    <x-filament::icon icon="heroicon-o-shield-check" class="mt-0.5 size-4 shrink-0 text-blue-600 dark:text-blue-400" />
                    <p class="text-xs leading-relaxed text-blue-900 dark:text-blue-200">
                        Access is limited to authorized users. Every sign-in attempt is recorded in the audit trail.
                    </p>
                </div>

                <p class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
                    Need access? Contact your TrioRCM administrator.
                </p>
            </div>
        </main>

        <footer class="border-t border-slate-200 px-5 py-5 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
            &copy; {{ $year }} TrioRCM. Provider credentialing &amp; enrollment.
        </footer>
    </div>
</div>
