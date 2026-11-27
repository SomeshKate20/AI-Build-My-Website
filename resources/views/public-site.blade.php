<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $project->business_name }} — {{ $project->city }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
@php
    $themeStyles = match($project->theme) {
        'warm' => [
            'bg'     => 'bg-amber-50/40 text-stone-900',
            'nav'    => 'bg-white/90 border-amber-200/70 text-stone-900',
            'hero'   => 'bg-amber-900 text-amber-50',
            'accent' => 'bg-amber-600 hover:bg-amber-700 text-white',
            'badge'  => 'text-amber-700',
            'card'   => 'bg-white border-amber-200/80 text-stone-900',
            'muted'  => 'text-stone-600',
            'border' => 'border-amber-200/60',
        ],
        'minimal' => [
            'bg'     => 'bg-white text-neutral-900',
            'nav'    => 'bg-white/95 border-neutral-200 text-neutral-900',
            'hero'   => 'bg-neutral-950 text-white',
            'accent' => 'bg-neutral-900 hover:bg-neutral-800 text-white',
            'badge'  => 'text-neutral-500',
            'card'   => 'bg-neutral-50 border-neutral-200 text-neutral-900',
            'muted'  => 'text-neutral-600',
            'border' => 'border-neutral-200',
        ],
        'emerald' => [
            'bg'     => 'bg-emerald-50/30 text-slate-900',
            'nav'    => 'bg-white/90 border-emerald-200/70 text-slate-900',
            'hero'   => 'bg-emerald-950 text-emerald-50',
            'accent' => 'bg-emerald-600 hover:bg-emerald-700 text-white',
            'badge'  => 'text-emerald-700',
            'card'   => 'bg-white border-emerald-200/80 text-slate-900',
            'muted'  => 'text-slate-600',
            'border' => 'border-emerald-200/60',
        ],
        'luxury' => [
            'bg'     => 'bg-zinc-950 text-zinc-100',
            'nav'    => 'bg-zinc-950/90 border-zinc-800 text-zinc-100',
            'hero'   => 'bg-gradient-to-br from-zinc-900 via-neutral-900 to-black text-amber-100 border-b border-amber-500/20',
            'accent' => 'bg-amber-500 hover:bg-amber-400 text-zinc-950',
            'badge'  => 'text-amber-400',
            'card'   => 'bg-zinc-900 border-zinc-800 text-zinc-100',
            'muted'  => 'text-zinc-400',
            'border' => 'border-zinc-800',
        ],
        'coastal' => [
            'bg'     => 'bg-sky-50/40 text-slate-900',
            'nav'    => 'bg-white/90 border-sky-200/70 text-slate-900',
            'hero'   => 'bg-cyan-950 text-cyan-50',
            'accent' => 'bg-teal-600 hover:bg-teal-700 text-white',
            'badge'  => 'text-teal-700',
            'card'   => 'bg-white border-sky-200/80 text-slate-900',
            'muted'  => 'text-slate-600',
            'border' => 'border-sky-200/60',
        ],
        'sunset' => [
            'bg'     => 'bg-rose-50/30 text-stone-900',
            'nav'    => 'bg-white/90 border-rose-200/70 text-stone-900',
            'hero'   => 'bg-gradient-to-r from-rose-900 to-orange-900 text-rose-50',
            'accent' => 'bg-rose-600 hover:bg-rose-700 text-white',
            'badge'  => 'text-rose-600',
            'card'   => 'bg-white border-rose-200/80 text-stone-900',
            'muted'  => 'text-stone-600',
            'border' => 'border-rose-200/60',
        ],
        default => [
            'bg'     => 'bg-slate-50 text-slate-900',
            'nav'    => 'bg-white/90 border-slate-200/70 text-slate-900',
            'hero'   => 'bg-indigo-950 text-white',
            'accent' => 'bg-indigo-600 hover:bg-indigo-700 text-white',
            'badge'  => 'text-indigo-600',
            'card'   => 'bg-white border-slate-200 text-slate-900',
            'muted'  => 'text-slate-600',
            'border' => 'border-slate-200/60',
        ],
    };
@endphp
<body class="{{ $themeStyles['bg'] }} min-h-screen flex flex-col">
    <!-- Navigation -->
    <nav class="bg-white/90 backdrop-blur border-b border-slate-200/70 sticky top-0 z-20">
        <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
            <span class="font-extrabold text-xl tracking-tight">{{ $project->business_name }}</span>
            <div class="hidden sm:flex items-center gap-6 text-sm font-medium text-slate-600">
                @foreach ($project->sections as $sec)
                    @if ($sec->section_key !== 'hero')
                        <a href="#sec-{{ $sec->section_key }}" class="hover:text-slate-900">{{ $sec->title }}</a>
                    @endif
                @endforeach
            </div>
            <a href="#sec-contact" class="{{ $themeStyles['accent'] }} text-xs font-semibold px-4 py-2 rounded-lg transition">
                Get in Touch
            </a>
        </div>
    </nav>

    <main class="flex-1">
        @foreach ($project->sections as $section)
            @php $c = $section->content ?? []; @endphp

            @if ($section->section_key === 'hero')
                <section class="{{ $themeStyles['hero'] }} py-20 sm:py-28 px-6">
                    <div class="max-w-4xl mx-auto text-center">
                        <p class="uppercase tracking-widest text-xs font-bold opacity-75 mb-3">{{ $project->city }}</p>
                        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                            {{ $c['headline'] ?? $project->business_name }}
                        </h1>
                        @if (!empty($c['subheadline']))
                            <p class="mt-5 text-base sm:text-lg opacity-85 max-w-2xl mx-auto leading-relaxed">
                                {{ $c['subheadline'] }}
                            </p>
                        @endif
                        <div class="mt-8">
                            <a href="#sec-contact" class="{{ $themeStyles['accent'] }} inline-block font-semibold px-7 py-3.5 rounded-xl shadow-lg transition">
                                {{ $c['cta_text'] ?? 'Contact Us' }}
                            </a>
                        </div>
                    </div>
                </section>

            @elseif ($section->section_key === 'about')
                <section id="sec-about" class="py-16 px-6">
                    <div class="max-w-4xl mx-auto">
                        <span class="text-xs font-bold uppercase tracking-wider {{ $themeStyles['badge'] }}">{{ $section->title }}</span>
                        <h2 class="text-2xl sm:text-3xl font-bold mt-1">About {{ $project->business_name }}</h2>
                        <p class="mt-4 text-base sm:text-lg text-slate-600 leading-relaxed whitespace-pre-line">
                            {{ $c['story'] ?? '' }}
                        </p>
                    </div>
                </section>

            @elseif ($section->section_key === 'services' && !empty($c['items']))
                <section id="sec-services" class="py-16 px-6 border-t border-slate-200/60">
                    <div class="max-w-6xl mx-auto">
                        <span class="text-xs font-bold uppercase tracking-wider {{ $themeStyles['badge'] }}">What We Offer</span>
                        <h2 class="text-2xl sm:text-3xl font-bold mt-1 mb-8">{{ $section->title }}</h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach ($c['items'] as $item)
                                <div class="{{ $themeStyles['card'] }} border rounded-2xl p-6 shadow-sm flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <h3 class="font-bold text-lg">{{ $item['name'] ?? '' }}</h3>
                                            @if (!empty($item['price']))
                                                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 shrink-0">
                                                    {{ $item['price'] }}
                                                </span>
                                            @endif
                                        </div>
                                        @if (!empty($item['description']))
                                            <p class="mt-2.5 text-sm text-slate-600 leading-relaxed">{{ $item['description'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

            @elseif ($section->section_key === 'gallery' && !empty($c['images']))
                <section id="sec-gallery" class="py-16 px-6 border-t border-slate-200/60">
                    <div class="max-w-6xl mx-auto">
                        <span class="text-xs font-bold uppercase tracking-wider {{ $themeStyles['badge'] }}">Photos</span>
                        <h2 class="text-2xl sm:text-3xl font-bold mt-1 mb-8">{{ $section->title }}</h2>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                            @foreach ($c['images'] as $img)
                                <div class="rounded-2xl overflow-hidden shadow-sm aspect-square bg-slate-200">
                                    <img src="{{ asset('storage/' . $img) }}" alt="{{ $project->business_name }}" class="w-full h-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

            @elseif ($section->section_key === 'contact')
                <section id="sec-contact" class="py-16 px-6 border-t border-slate-200/60">
                    <div class="max-w-4xl mx-auto {{ $themeStyles['card'] }} border rounded-3xl p-8 sm:p-10 shadow-sm">
                        <span class="text-xs font-bold uppercase tracking-wider {{ $themeStyles['badge'] }}">Visit or Reach Out</span>
                        <h2 class="text-2xl sm:text-3xl font-bold mt-1 mb-6">{{ $section->title }}</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                            @if (!empty($c['address']))
                                <div>
                                    <div class="font-bold text-slate-400 uppercase text-xs">Address</div>
                                    <p class="mt-1 font-medium text-slate-800">{{ $c['address'] }}</p>
                                </div>
                            @endif

                            @if (!empty($c['phone']))
                                <div>
                                    <div class="font-bold text-slate-400 uppercase text-xs">Phone</div>
                                    <p class="mt-1 font-medium text-slate-800">
                                        <a href="tel:{{ $c['phone'] }}" class="hover:underline">{{ $c['phone'] }}</a>
                                    </p>
                                </div>
                            @endif

                            @if (!empty($c['email']))
                                <div>
                                    <div class="font-bold text-slate-400 uppercase text-xs">Email</div>
                                    <p class="mt-1 font-medium text-slate-800">
                                        <a href="mailto:{{ $c['email'] }}" class="hover:underline">{{ $c['email'] }}</a>
                                    </p>
                                </div>
                            @endif

                            @if (!empty($c['hours']))
                                <div>
                                    <div class="font-bold text-slate-400 uppercase text-xs">Opening Hours</div>
                                    <p class="mt-1 font-medium text-slate-800">{{ $c['hours'] }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    <footer class="border-t border-slate-200/70 py-8 px-6 text-center text-xs text-slate-500">
        © {{ date('Y') }} {{ $project->business_name }} · {{ $project->city }}. Built with AI Builds My Website.
    </footer>
</body>
</html>