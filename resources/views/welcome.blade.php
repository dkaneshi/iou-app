<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        @include('partials.head', ['title' => config('app.name', 'IOU Friends').' — Keep friendly loans friendly'])
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased selection:bg-emerald-200 selection:text-emerald-950 dark:bg-zinc-950 dark:text-zinc-100 dark:selection:bg-emerald-500/30 dark:selection:text-emerald-100">
        {{-- Skip link for keyboard navigation --}}
        <a
            href="#main-heading"
            class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-zinc-900 focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:outline-2 focus:outline-offset-2 focus:outline-emerald-500 dark:focus:bg-white dark:focus:text-zinc-900"
        >
            {{ __('Skip to main content') }}
        </a>

        {{-- Ambient background glow --}}
        <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 -z-10 h-[36rem] overflow-hidden">
            <div class="mx-auto h-full max-w-6xl bg-[radial-gradient(ellipse_at_top,_rgba(16,185,129,0.14),_rgba(14,165,233,0.06)_45%,_transparent_75%)] dark:bg-[radial-gradient(ellipse_at_top,_rgba(16,185,129,0.18),_rgba(14,165,233,0.08)_45%,_transparent_75%)]"></div>
        </div>

        {{-- Sticky Glass Header --}}
        <header class="sticky top-0 z-40 border-b border-zinc-200/70 bg-white/80 backdrop-blur-md dark:border-zinc-800/70 dark:bg-zinc-950/80">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-base font-semibold tracking-tight text-zinc-900 dark:text-white">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-sky-600 text-white shadow-xs">
                        <x-app-logo-icon aria-hidden="true" class="size-5 text-white" />
                    </span>
                    <span>{{ config('app.name', 'IOU Friends') }}</span>
                </a>

                <nav aria-label="{{ __('Primary') }}" class="hidden items-center gap-7 text-sm font-medium text-zinc-600 md:flex dark:text-zinc-400">
                    <a href="#how-it-works" class="transition-colors hover:text-zinc-900 dark:hover:text-white">{{ __('How it works') }}</a>
                    <a href="#features" class="transition-colors hover:text-zinc-900 dark:hover:text-white">{{ __('Features') }}</a>
                </nav>

                <div class="flex items-center gap-2.5">
                    @auth
                        <flux:button variant="primary" :href="route('dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:button>
                    @else
                        <flux:button variant="ghost" :href="route('login')" wire:navigate>
                            {{ __('Log in') }}
                        </flux:button>
                        @if (Route::has('register'))
                            <flux:button variant="primary" :href="route('register')" wire:navigate>
                                {{ __('Get Started') }}
                            </flux:button>
                        @endif
                    @endauth
                </div>
            </div>
        </header>

        <main>
            {{-- Hero Section --}}
            <section class="mx-auto max-w-6xl px-6 pt-16 pb-20 lg:pt-24 lg:pb-28">
                <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-10">
                    {{-- Left Column: Copy & CTAs --}}
                    <div class="lg:col-span-6">
                        <div class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <span aria-hidden="true" class="size-1.5 rounded-full bg-emerald-500"></span>
                            {{ __('Simple, stress-free IOU tracking for friends') }}
                        </div>

                        <h1
                            id="main-heading"
                            tabindex="-1"
                            class="mt-5 text-4xl font-bold tracking-tight text-zinc-900 focus:outline-none sm:text-5xl lg:text-[3.25rem] lg:leading-[1.1] dark:text-white"
                        >
                            {{ __('Keep friendly loans') }}
                            <span class="bg-gradient-to-r from-emerald-600 to-sky-600 bg-clip-text text-transparent dark:from-emerald-400 dark:to-sky-400">
                                {{ __('friendly.') }}
                            </span>
                        </h1>

                        <p class="mt-5 max-w-xl text-base leading-relaxed text-zinc-600 sm:text-lg dark:text-zinc-400">
                            {{ __('Record informal IOUs in seconds, let both friends confirm the details, and let gentle automatic reminders handle the follow-ups — so money never makes things awkward.') }}
                        </p>

                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            @auth
                                <flux:button variant="primary" :href="route('dashboard')" wire:navigate>
                                    {{ __('Open Dashboard') }}
                                </flux:button>
                            @else
                                <flux:button variant="primary" :href="route('register')" wire:navigate>
                                    {{ __('Create Free Account') }}
                                </flux:button>
                                <flux:button variant="outline" :href="route('auth.google.redirect')">
                                    <svg aria-hidden="true" class="me-2 size-4" viewBox="0 0 24 24">
                                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                                    </svg>
                                    {{ __('Continue with Google') }}
                                </flux:button>
                            @endauth
                        </div>

                        <ul class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                            <li class="flex items-center gap-1.5">
                                <svg aria-hidden="true" class="size-4 text-emerald-600 dark:text-emerald-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                </svg>
                                {{ __('Mutual approval') }}
                            </li>
                            <li class="flex items-center gap-1.5">
                                <svg aria-hidden="true" class="size-4 text-emerald-600 dark:text-emerald-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                </svg>
                                {{ __('Automated reminders') }}
                            </li>
                            <li class="flex items-center gap-1.5">
                                <svg aria-hidden="true" class="size-4 text-emerald-600 dark:text-emerald-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                </svg>
                                {{ __('No bank links required') }}
                            </li>
                        </ul>
                    </div>

                    {{-- Right Column: Interactive-style Dashboard Preview --}}
                    <div class="lg:col-span-6">
                        <div class="relative rounded-2xl border border-zinc-200/80 bg-white/90 p-5 shadow-xl shadow-zinc-900/5 ring-1 ring-zinc-900/5 backdrop-blur-sm dark:border-zinc-800 dark:bg-zinc-900/90 dark:shadow-black/30 dark:ring-white/5">
                            {{-- Mock Window Header --}}
                            <div class="flex items-center justify-between border-b border-zinc-200/80 pb-3.5 dark:border-zinc-800">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Your Active IOUs') }}</span>
                                    <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                        {{ __('Live view') }}
                                    </span>
                                </div>
                                <span class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white">
                                    + {{ __('New IOU') }}
                                </span>
                            </div>

                            {{-- Mini Totals --}}
                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3.5 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Money I Owe') }}</div>
                                    <div class="mt-1 text-xl font-bold tracking-tight text-zinc-900 dark:text-white">$24.50</div>
                                </div>
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3.5 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Owed to Me') }}</div>
                                    <div class="mt-1 text-xl font-bold tracking-tight text-emerald-600 dark:text-emerald-400">$35.00</div>
                                </div>
                            </div>

                            {{-- Sample IOU Cards --}}
                            <div class="mt-4 space-y-3">
                                <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-200/90 bg-amber-50/60 p-3.5 motion-safe:transition-transform motion-safe:duration-200 motion-safe:hover:-translate-y-0.5 dark:border-amber-800/60 dark:bg-amber-950/20">
                                    <div class="flex items-center gap-3">
                                        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-semibold text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">BC</span>
                                        <div>
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Ben Carter</div>
                                            <div class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Lunch tacos · Due in 2 days') }}</div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-zinc-900 dark:text-white">$24.50</div>
                                        <span class="inline-block rounded-full bg-amber-200/80 px-2 py-0.5 text-[11px] font-medium text-amber-900 dark:bg-amber-900/70 dark:text-amber-200">
                                            {{ __('Due Soon') }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200/80 bg-white p-3.5 motion-safe:transition-transform motion-safe:duration-200 motion-safe:hover:-translate-y-0.5 dark:border-zinc-800 dark:bg-zinc-950/50">
                                    <div class="flex items-center gap-3">
                                        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-purple-100 text-xs font-semibold text-purple-800 dark:bg-purple-900/60 dark:text-purple-200">AR</span>
                                        <div>
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Alex Rivera</div>
                                            <div class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Concert parking · Marked paid') }}</div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400">+$35.00</div>
                                        <span class="inline-block rounded-full bg-purple-100 px-2 py-0.5 text-[11px] font-medium text-purple-800 dark:bg-purple-900/70 dark:text-purple-200">
                                            {{ __('Confirm Paid') }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200/70 bg-zinc-50/50 p-3.5 opacity-85 dark:border-zinc-800/80 dark:bg-zinc-950/30">
                                    <div class="flex items-center gap-3">
                                        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">ML</span>
                                        <div>
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Maya Lin</div>
                                            <div class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Bowling night · Archived') }}</div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-zinc-500 line-through dark:text-zinc-400">$42.00</div>
                                        <span class="inline-block rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-medium text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">
                                            {{ __('Closed') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- How It Works --}}
            <section id="how-it-works" class="border-t border-zinc-200/70 bg-zinc-50/70 py-20 dark:border-zinc-800/70 dark:bg-zinc-900/40">
                <div class="mx-auto max-w-6xl px-6">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">{{ __('How it works') }}</p>
                        <h2 class="mt-2 text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">
                            {{ __('From lunch tab to settled in three simple steps.') }}
                        </h2>
                    </div>

                    <ol class="mt-10 grid gap-6 md:grid-cols-3">
                        <li class="rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-sm font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">01</span>
                            <h3 class="mt-4 text-base font-semibold text-zinc-900 dark:text-white">{{ __('Add your friends') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                {{ __('Find friends by username or email and connect once. IOUs are strictly between accepted friends.') }}
                            </p>
                        </li>
                        <li class="rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-sky-50 text-sm font-bold text-sky-700 dark:bg-sky-950 dark:text-sky-300">02</span>
                            <h3 class="mt-4 text-base font-semibold text-zinc-900 dark:text-white">{{ __('Create & approve') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                {{ __('Log the amount, reason, and due date. Your friend approves it with one click so both sides agree.') }}
                            </p>
                        </li>
                        <li class="rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-purple-50 text-sm font-bold text-purple-700 dark:bg-purple-950 dark:text-purple-300">03</span>
                            <h3 class="mt-4 text-base font-semibold text-zinc-900 dark:text-white">{{ __('Settle & archive') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                {{ __('Mark it paid when you send the money. Once your friend confirms receipt, it moves cleanly to your shared history.') }}
                            </p>
                        </li>
                    </ol>
                </div>
            </section>

            {{-- Features Bento Grid --}}
            <section id="features" class="py-20">
                <div class="mx-auto max-w-6xl px-6">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">{{ __('Built for real friendships') }}</p>
                        <h2 class="mt-2 text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">
                            {{ __('Everything you need, nothing you don\'t.') }}
                        </h2>
                    </div>

                    <div class="mt-10 grid gap-5 sm:grid-cols-2">
                        <div class="rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex size-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-950/70 dark:text-amber-300">
                                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                </svg>
                            </div>
                            <h3 class="mt-4 text-base font-semibold text-zinc-900 dark:text-white">{{ __('Three-stage gentle reminders') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                {{ __('Automatic email and in-app nudges 3 days before, on the due date, and 1 day after — so lenders never have to feel like they\'re nagging.') }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300">
                                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </div>
                            <h3 class="mt-4 text-base font-semibold text-zinc-900 dark:text-white">{{ __('Two-sided confirmation & notes') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                {{ __('If a transfer hasn\'t landed yet, lenders can reject closure with a quick note and return the IOU to active without any confusion.') }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex size-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700 dark:bg-sky-950/70 dark:text-sky-300">
                                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                </svg>
                            </div>
                            <h3 class="mt-4 text-base font-semibold text-zinc-900 dark:text-white">{{ __('Split dashboard at a glance') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                {{ __('See "Money I Owe" and "Money Owed to Me" side-by-side, with clear visual highlights for upcoming and overdue dates.') }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex size-10 items-center justify-center rounded-xl bg-purple-50 text-purple-700 dark:bg-purple-950/70 dark:text-purple-300">
                                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </div>
                            <h3 class="mt-4 text-base font-semibold text-zinc-900 dark:text-white">{{ __('Clean, permanent history') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                {{ __('Every closed IOU is archived for both friends with exact amounts and settlement dates — zero guesswork later.') }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Bottom CTA --}}
            <section class="mx-auto max-w-6xl px-6 pb-20">
                <div class="rounded-3xl border border-zinc-200 bg-zinc-900 px-8 py-12 text-center text-white shadow-lg sm:px-12 dark:border-zinc-800 dark:bg-zinc-900/90">
                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">
                        {{ __('Ready to keep your IOUs effortless?') }}
                    </h2>
                    <p class="mx-auto mt-3 max-w-xl text-sm text-zinc-300 sm:text-base">
                        {{ __('Sign up with email or Google in under a minute and add your first friend.') }}
                    </p>
                    <div class="mt-7 flex flex-wrap justify-center gap-3">
                        @auth
                            <flux:button variant="primary" :href="route('dashboard')" wire:navigate>
                                {{ __('Go to Dashboard') }}
                            </flux:button>
                        @else
                            <a
                                href="{{ route('register') }}"
                                wire:navigate
                                class="inline-flex items-center justify-center rounded-lg bg-emerald-500 px-5 py-2.5 text-sm font-semibold text-zinc-950 transition-colors hover:bg-emerald-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400"
                            >
                                {{ __('Create Free Account') }}
                            </a>
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                class="inline-flex items-center justify-center rounded-lg border border-zinc-700 bg-zinc-800 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-zinc-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                            >
                                {{ __('Log in') }}
                            </a>
                        @endauth
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-zinc-200/70 py-8 text-center text-xs text-zinc-500 dark:border-zinc-800/70 dark:text-zinc-400">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6">
                <span>&copy; {{ date('Y') }} {{ config('app.name', 'IOU Friends') }}.</span>
                <span>{{ __('Simple, friendly IOU tracking.') }}</span>
            </div>
        </footer>
    </body>
</html>
