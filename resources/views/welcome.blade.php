<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="TrioRCM gives credentialing teams one auditable workspace for provider applications, payer enrollments, compliance documents, and 120-day attestations.">

        <title>TrioRCM · Provider Credentialing &amp; Enrollment</title>

        @fonts

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
                body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
            </style>
        @endif

        <style>
            html { scroll-behavior: smooth; }
            @media (prefers-reduced-motion: reduce) {
                html { scroll-behavior: auto; }
            }
        </style>
    </head>
    <body class="bg-slate-50 text-slate-900 antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-blue-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
            Skip to content
        </a>

        <nav class="sticky top-0 z-50 border-b border-slate-200 bg-white/85 backdrop-blur">
            <div class="mx-auto max-w-7xl px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between gap-4">
                    <a href="/" class="flex items-center gap-2 text-lg font-semibold tracking-tight text-blue-700">
                        <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-7 shrink-0" aria-hidden="true">
                            <rect width="32" height="32" rx="9" fill="#2563eb" />
                            <path d="M9 21.5 L16 9.5 L23 21.5" stroke="white" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                            <circle cx="9" cy="21.5" r="2.7" fill="white" />
                            <circle cx="16" cy="9.5" r="2.7" fill="white" />
                            <circle cx="23" cy="21.5" r="2.7" fill="white" />
                        </svg>
                        <span>Trio<span class="text-slate-900">RCM</span></span>
                    </a>

                    <div class="hidden items-center gap-8 text-sm font-medium text-slate-600 md:flex">
                        <a href="#platform" class="transition-colors hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">Platform</a>
                        <a href="#workflow" class="transition-colors hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">Workflow</a>
                        <a href="#compliance" class="transition-colors hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">Compliance</a>
                        <a href="#how-it-works" class="transition-colors hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">How it works</a>
                    </div>

                    <div class="flex items-center gap-3">
                        @auth
                            <a href="{{ url('/admin') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">
                                Go to dashboard
                            </a>
                        @else
                            <a href="{{ route('filament.admin.auth.login') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">
                                Log in
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>

        <main id="main">
            <header class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-24">
                <div class="grid items-center gap-16 lg:grid-cols-2">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                            <span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>
                            Provider credentialing &amp; enrollment
                        </span>

                        <h1 class="mt-6 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                            Provider credentialing,
                            <span class="text-blue-700">from application to approval.</span>
                        </h1>

                        <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">
                            TrioRCM gives credentialing teams one auditable workspace for provider applications, payer enrollments, compliance documents, and 120-day attestations — so nothing falls through the cracks.
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <a href="{{ route('filament.admin.auth.login') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">
                                Log in to dashboard
                                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                            <a href="#workflow" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">
                                Explore the workflow
                            </a>
                        </div>

                        <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-slate-600">
                            <li class="flex items-center gap-2">
                                <svg class="size-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                NPI &amp; CAQH ready
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="size-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                120-day attestation cycle
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="size-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" /></svg>
                                Every action logged
                            </li>
                        </ul>
                    </div>

                    <figure class="relative" role="img" aria-label="Preview of the TrioRCM dashboard showing the payer enrollment pipeline and recent provider applications">
                        <div class="pointer-events-none absolute -inset-4 -z-10 rounded-3xl bg-blue-100/50 blur-2xl" aria-hidden="true"></div>
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5" aria-hidden="true">
                            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="size-2.5 rounded-full bg-red-400"></span>
                                    <span class="size-2.5 rounded-full bg-amber-400"></span>
                                    <span class="size-2.5 rounded-full bg-green-400"></span>
                                    <span class="ml-2 text-xs font-semibold text-slate-700">Enrollment pipeline</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-semibold uppercase tracking-wide text-emerald-700">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    Live
                                </span>
                            </div>

                            <div class="grid grid-cols-3 gap-3 border-b border-slate-200 bg-slate-50/70 px-5 py-4">
                                <div>
                                    <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Providers</p>
                                    <p class="mt-1 text-xl font-bold text-slate-900">35</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Open enrollments</p>
                                    <p class="mt-1 text-xl font-bold text-slate-900">42</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Attestations due</p>
                                    <p class="mt-1 text-xl font-bold text-amber-600">7</p>
                                </div>
                            </div>

                            <div class="space-y-4 px-5 py-5">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-slate-700">Approved</span>
                                        <span class="font-semibold text-slate-900">24</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-[62%] rounded-full bg-emerald-500"></div></div>
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-slate-700">Verification</span>
                                        <span class="font-semibold text-slate-900">9</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-[34%] rounded-full bg-amber-500"></div></div>
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-slate-700">Submitted</span>
                                        <span class="font-semibold text-slate-900">7</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-[24%] rounded-full bg-blue-500"></div></div>
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-slate-700">Intake</span>
                                        <span class="font-semibold text-slate-900">12</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-[42%] rounded-full bg-slate-400"></div></div>
                                </div>

                                <div class="rounded-xl border border-slate-200">
                                    <div class="border-b border-slate-200 px-3 py-2 text-[11px] font-semibold text-slate-700">Recent applications</div>
                                    <ul class="divide-y divide-slate-100">
                                        <li class="flex items-center justify-between gap-2 px-3 py-2.5">
                                            <div class="flex items-center gap-2">
                                                <span class="flex size-7 items-center justify-center rounded-full bg-slate-100 text-[10px] font-semibold text-slate-600">JP</span>
                                                <div>
                                                    <p class="text-[11px] font-medium text-slate-900">John Peterson</p>
                                                    <p class="text-[10px] text-slate-500">Aetna · Verification</p>
                                                </div>
                                            </div>
                                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Pending</span>
                                        </li>
                                        <li class="flex items-center justify-between gap-2 px-3 py-2.5">
                                            <div class="flex items-center gap-2">
                                                <span class="flex size-7 items-center justify-center rounded-full bg-slate-100 text-[10px] font-semibold text-slate-600">SM</span>
                                                <div>
                                                    <p class="text-[11px] font-medium text-slate-900">Sarah Mitchell</p>
                                                    <p class="text-[10px] text-slate-500">Blue Cross · Approved</p>
                                                </div>
                                            </div>
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Approved</span>
                                        </li>
                                        <li class="flex items-center justify-between gap-2 px-3 py-2.5">
                                            <div class="flex items-center gap-2">
                                                <span class="flex size-7 items-center justify-center rounded-full bg-slate-100 text-[10px] font-semibold text-slate-600">RM</span>
                                                <div>
                                                    <p class="text-[11px] font-medium text-slate-900">Robert Martinez</p>
                                                    <p class="text-[10px] text-slate-500">Cigna · Intake</p>
                                                </div>
                                            </div>
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Intake</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </figure>
                </div>

                <dl class="mt-16 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 md:grid-cols-4">
                    <div class="bg-white px-6 py-6 text-center">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Enrollment stages</dt>
                        <dd class="mt-1 text-2xl font-bold text-slate-900">5</dd>
                    </div>
                    <div class="bg-white px-6 py-6 text-center">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Document types</dt>
                        <dd class="mt-1 text-2xl font-bold text-slate-900">8</dd>
                    </div>
                    <div class="bg-white px-6 py-6 text-center">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Attestation cycle</dt>
                        <dd class="mt-1 text-2xl font-bold text-slate-900">120 days</dd>
                    </div>
                    <div class="bg-white px-6 py-6 text-center">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Activity coverage</dt>
                        <dd class="mt-1 text-2xl font-bold text-slate-900">100%</dd>
                    </div>
                </dl>
            </header>

            <section id="workflow" class="scroll-mt-20 border-y border-slate-200 bg-white py-20 lg:py-28">
                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">The application workflow</p>
                        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Every provider application, tracked stage by stage.</h2>
                        <p class="mt-4 text-lg leading-relaxed text-slate-600">Move each payer enrollment through a clear, auditable pipeline instead of chasing status across spreadsheets and inboxes.</p>
                    </div>

                    <ol class="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-5">
                        <li class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                            <span class="inline-flex size-9 items-center justify-center rounded-full bg-slate-900 text-sm font-bold text-white">1</span>
                            <h3 class="mt-4 text-base font-semibold text-slate-900">Intake</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Capture NPI, CAQH ID, specialties, licenses, and practice locations.</p>
                        </li>
                        <li class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                            <span class="inline-flex size-9 items-center justify-center rounded-full bg-amber-500 text-sm font-bold text-white">2</span>
                            <h3 class="mt-4 text-base font-semibold text-slate-900">Verification</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Validate state licenses, DEA/CDS, board certification, and malpractice coverage.</p>
                        </li>
                        <li class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                            <span class="inline-flex size-9 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">3</span>
                            <h3 class="mt-4 text-base font-semibold text-slate-900">Submitted</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Send the application to the payer with reference numbers and effective dates recorded.</p>
                        </li>
                        <li class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                            <span class="inline-flex size-9 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">4</span>
                            <h3 class="mt-4 text-base font-semibold text-slate-900">Approved</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Record approval, effective dates, and keep enrollment metadata current.</p>
                        </li>
                        <li class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                            <span class="inline-flex size-9 items-center justify-center rounded-full bg-red-600 text-sm font-bold text-white">5</span>
                            <h3 class="mt-4 text-base font-semibold text-slate-900">Denied</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Capture the decision and reason, then route the next action to a specialist.</p>
                        </li>
                    </ol>
                </div>
            </section>

            <section id="platform" class="scroll-mt-20 py-20 lg:py-28">
                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">Platform</p>
                        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">One workspace for the whole credentialing lifecycle.</h2>
                        <p class="mt-4 text-lg leading-relaxed text-slate-600">Everything your team touches during a provider application lives in a single, permissioned system.</p>
                    </div>

                    <div class="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        <article class="rounded-2xl border border-slate-200 bg-white p-7 transition-shadow hover:shadow-md motion-reduce:transition-none">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                            </div>
                            <h3 class="mt-5 text-lg font-semibold text-slate-900">Provider profiles</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">NPI, CAQH ID, taxonomy, specialties, practice locations, education, and full work history in one place.</p>
                        </article>

                        <article class="rounded-2xl border border-slate-200 bg-white p-7 transition-shadow hover:shadow-md motion-reduce:transition-none">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>
                            </div>
                            <h3 class="mt-5 text-lg font-semibold text-slate-900">Payer enrollments</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Link providers to payers and move applications through Intake, Verification, Submitted, Approved, or Denied.</p>
                        </article>

                        <article class="rounded-2xl border border-slate-200 bg-white p-7 transition-shadow hover:shadow-md motion-reduce:transition-none">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                            </div>
                            <h3 class="mt-5 text-lg font-semibold text-slate-900">Document compliance</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Track licenses, DEA/CDS, malpractice, W-9, CVs, and board certificates with automatic expiry status.</p>
                        </article>

                        <article class="rounded-2xl border border-slate-200 bg-white p-7 transition-shadow hover:shadow-md motion-reduce:transition-none">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                            </div>
                            <h3 class="mt-5 text-lg font-semibold text-slate-900">Attestation tracking</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">A 120-day cycle with reminders at 30, 14, and 7 days, plus clear Current, Due Soon, and Overdue states.</p>
                        </article>

                        <article class="rounded-2xl border border-slate-200 bg-white p-7 transition-shadow hover:shadow-md motion-reduce:transition-none">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" /></svg>
                            </div>
                            <h3 class="mt-5 text-lg font-semibold text-slate-900">Tasks &amp; assignments</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Assign specialists, auto-create follow-ups on stage changes, and see exactly what needs attention today.</p>
                        </article>

                        <article class="rounded-2xl border border-slate-200 bg-white p-7 transition-shadow hover:shadow-md motion-reduce:transition-none">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" /></svg>
                            </div>
                            <h3 class="mt-5 text-lg font-semibold text-slate-900">Audit trail</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">Every change, document view and download, and login is recorded for a complete, reviewable history.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section id="compliance" class="scroll-mt-20 border-y border-slate-200 bg-white py-20 lg:py-28">
                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <div class="grid gap-14 lg:grid-cols-2 lg:items-center">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">Compliance you can prove</p>
                            <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Know exactly what is on file — and what expires next.</h2>
                            <p class="mt-4 text-lg leading-relaxed text-slate-600">TrioRCM tracks the credentials, documents, and deadlines that keep a provider application moving, with automatic status you can trust.</p>

                            <div class="mt-8 space-y-3">
                                <div class="flex items-start gap-3">
                                    <svg class="mt-0.5 size-5 shrink-0 text-blue-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                    <p class="text-sm leading-relaxed text-slate-600"><span class="font-semibold text-slate-900">Automatic document status.</span> Valid, Expiring, Expired, Missing, and Under Review update from expiry dates.</p>
                                </div>
                                <div class="flex items-start gap-3">
                                    <svg class="mt-0.5 size-5 shrink-0 text-blue-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                    <p class="text-sm leading-relaxed text-slate-600"><span class="font-semibold text-slate-900">Encrypted sensitive fields.</span> Date of birth, SSN last four, DEA numbers, and tax IDs are encrypted at rest.</p>
                                </div>
                                <div class="flex items-start gap-3">
                                    <svg class="mt-0.5 size-5 shrink-0 text-blue-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                    <p class="text-sm leading-relaxed text-slate-600"><span class="font-semibold text-slate-900">Private document storage.</span> Files stay on a private disk and download through signed URLs only.</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-6 sm:grid-cols-2">
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Credentials tracked</h3>
                                <ul class="mt-4 space-y-2.5 text-sm text-slate-700">
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>NPI &amp; CAQH ID</li>
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>State licenses</li>
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>DEA &amp; CDS certificates</li>
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>Board certification</li>
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>Malpractice insurance</li>
                                </ul>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Documents monitored</h3>
                                <ul class="mt-4 space-y-2.5 text-sm text-slate-700">
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>Medical license</li>
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>W-9</li>
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>Board certificate</li>
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>CV &amp; work history</li>
                                    <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-600" aria-hidden="true"></span>Practice locations</li>
                                </ul>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:col-span-2">
                                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Document status at a glance</h3>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Valid</span>
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">Expiring</span>
                                    <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">Expired</span>
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Missing</span>
                                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Under review</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="how-it-works" class="scroll-mt-20 py-20 lg:py-28">
                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <div class="grid gap-14 lg:grid-cols-2 lg:items-center">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">How it works</p>
                            <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">From intake to approval, without the spreadsheet.</h2>
                            <p class="mt-4 text-lg leading-relaxed text-slate-600">A simple operating rhythm your whole team can follow from day one.</p>

                            <ol class="mt-8 space-y-6">
                                <li class="flex items-start gap-4">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700">1</span>
                                    <div>
                                        <h3 class="font-semibold text-slate-900">Add a provider</h3>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-600">Enter NPI, CAQH ID, specialties, and practice details — or import a CSV.</p>
                                    </div>
                                </li>
                                <li class="flex items-start gap-4">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700">2</span>
                                    <div>
                                        <h3 class="font-semibold text-slate-900">Track the application</h3>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-600">Move each payer enrollment through the five stages with reference numbers and effective dates attached.</p>
                                    </div>
                                </li>
                                <li class="flex items-start gap-4">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700">3</span>
                                    <div>
                                        <h3 class="font-semibold text-slate-900">Stay compliant</h3>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-600">Monitor document expiry and attestation due dates while every action stays in the audit log.</p>
                                    </div>
                                </li>
                            </ol>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Built for daily operations</h3>
                            <dl class="mt-6 divide-y divide-slate-100">
                                <div class="flex items-start justify-between gap-4 py-4">
                                    <dt class="text-sm font-medium text-slate-900">Role-based access</dt>
                                    <dd class="text-right text-sm text-slate-600">Super Admin, Admin, Manager, Specialist, Read-only</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4 py-4">
                                    <dt class="text-sm font-medium text-slate-900">Attestation reminders</dt>
                                    <dd class="text-right text-sm text-slate-600">30, 14, and 7 days before due</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4 py-4">
                                    <dt class="text-sm font-medium text-slate-900">Document expiry window</dt>
                                    <dd class="text-right text-sm text-slate-600">Flags items expiring within 60 days</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4 py-4">
                                    <dt class="text-sm font-medium text-slate-900">Audit coverage</dt>
                                    <dd class="text-right text-sm text-slate-600">Changes, downloads, and logins</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
            </section>

            <section class="pb-20 lg:pb-28">
                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <div class="rounded-3xl bg-slate-900 px-8 py-14 text-center sm:px-16">
                        <h2 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">Ready to replace the spreadsheets?</h2>
                        <p class="mx-auto mt-4 max-w-2xl text-lg leading-relaxed text-slate-300">Give your credentialing team one source of truth for every provider application, enrollment, document, and attestation.</p>
                        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                            <a href="{{ route('filament.admin.auth.login') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 motion-reduce:transition-none sm:w-auto">
                                Log in to dashboard
                                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                            </a>
                            <a href="#workflow" class="inline-flex w-full items-center justify-center rounded-lg border border-white/25 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 motion-reduce:transition-none sm:w-auto">
                                Explore the workflow
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-200 bg-white py-12">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 px-6 lg:flex-row lg:px-8">
                <div class="flex items-center gap-2 text-sm font-semibold">
                    <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-5 shrink-0" aria-hidden="true">
                        <rect width="32" height="32" rx="9" fill="#2563eb" />
                        <path d="M9 21.5 L16 9.5 L23 21.5" stroke="white" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="9" cy="21.5" r="2.7" fill="white" />
                        <circle cx="16" cy="9.5" r="2.7" fill="white" />
                        <circle cx="23" cy="21.5" r="2.7" fill="white" />
                    </svg>
                    <span>TrioRCM</span>
                </div>

                <nav class="flex flex-wrap items-center justify-center gap-6 text-sm font-medium text-slate-600" aria-label="Footer">
                    <a href="#platform" class="transition-colors hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">Platform</a>
                    <a href="#workflow" class="transition-colors hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">Workflow</a>
                    <a href="#compliance" class="transition-colors hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 motion-reduce:transition-none">Compliance</a>
                </nav>

                <div class="flex items-center gap-4 text-sm">
                    @guest
                        <a href="{{ route('filament.admin.auth.login') }}" class="font-medium text-blue-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">Log in</a>
                    @else
                        <a href="{{ url('/admin') }}" class="font-medium text-blue-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">Go to dashboard</a>
                    @endguest
                </div>
            </div>

            <p class="mt-8 text-center text-sm text-slate-500">© {{ now()->year }} TrioRCM. Provider credentialing made simple.</p>
        </footer>
    </body>
</html>
