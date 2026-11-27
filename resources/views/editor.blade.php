<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Studio — {{ $project->business_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen pb-20">
    <!-- Top Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('projects.create') }}" class="text-sm text-slate-500 hover:text-slate-800">← New</a>
                <span class="text-slate-300">|</span>
                <div>
                    <h1 class="font-bold text-slate-900 leading-tight">{{ $project->business_name }}</h1>
                    <p class="text-xs text-slate-500">{{ $project->city }} · Status: <span class="font-semibold uppercase">{{ $project->status }}</span></p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @if ($project->status === 'published')
                    <a href="{{ route('projects.public', $project->slug) }}" target="_blank"
                       class="text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-3.5 py-2 rounded-lg hover:bg-emerald-100">
                        View Live Site (/s/{{ $project->slug }}) ↗
                    </a>
                @endif

                <form action="{{ route('projects.publish', $project) }}" method="POST" class="flex items-center gap-2">
                    @csrf
                    <select name="theme" class="text-xs border border-slate-300 rounded-lg px-2.5 py-2 bg-white">
                        <option value="modern" @selected($project->theme === 'modern')>Modern Indigo</option>
                        <option value="warm" @selected($project->theme === 'warm')>Warm Hospitality</option>
                        <option value="minimal" @selected($project->theme === 'minimal')>Minimal Monochrome</option>
                        <option value="emerald" @selected($project->theme === 'emerald')>Emerald Wellness</option>
                        <option value="luxury" @selected($project->theme === 'luxury')>Midnight Luxury</option>
                        <option value="coastal" @selected($project->theme === 'coastal')>Coastal Teal</option>
                        <option value="sunset" @selected($project->theme === 'sunset')>Sunset Bistro</option>
                    </select>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm cursor-pointer">
                        {{ $project->status === 'published' ? 'Update & Republish' : 'Publish Website' }}
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-6 pt-6 space-y-6">
        <!-- Flash Messages -->
        @foreach (['success' => 'emerald', 'info' => 'indigo'] as $key => $color)
            @if (session($key))
                <div class="bg-{{ $color }}-50 border border-{{ $color }}-200 text-{{ $color }}-800 px-4 py-3 rounded-xl text-sm font-medium">
                    {{ session($key) }}
                </div>
            @endif
        @endforeach

        <!-- EDGE CASE 1: Duplicate Business Disambiguation -->
        @php
            $disambiguation = $project->clarifications->where('type', 'disambiguation')->where('is_resolved', false)->first();
        @endphp
        @if ($disambiguation)
            <div class="bg-amber-50 border-2 border-amber-400 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-2 text-amber-800 font-bold text-base">
                    <span>⚠️ Multiple Businesses Found — Confirm Your Identity</span>
                </div>
                <p class="text-sm text-amber-900 mt-1">{{ $disambiguation->question }}</p>

                <form action="{{ route('projects.disambiguate', $project) }}" method="POST" class="mt-4 space-y-2.5">
                    @csrf
                    <input type="hidden" name="clarification_id" value="{{ $disambiguation->id }}">
                    @foreach ($disambiguation->options ?? [] as $idx => $place)
                        <label class="flex items-start gap-3 p-3 bg-white border border-amber-200 rounded-xl cursor-pointer hover:border-amber-500">
                            <input type="radio" name="place_index" value="{{ $idx }}" required class="mt-1">
                            <div class="text-sm">
                                <div class="font-bold text-slate-900">{{ $place['title'] }} <span class="text-xs font-normal text-slate-500">({{ $place['category'] }})</span></div>
                                <div class="text-slate-600 text-xs">{{ $place['address'] }} @if(!empty($place['phoneNumber'])) · {{ $place['phoneNumber'] }} @endif</div>
                            </div>
                        </label>
                    @endforeach
                    <label class="flex items-center gap-3 p-3 bg-white border border-amber-200 rounded-xl cursor-pointer hover:border-amber-500">
                        <input type="radio" name="place_index" value="none" required>
                        <span class="text-sm text-slate-700 font-medium">None of these — use only my uploaded files/notes</span>
                    </label>
                    <button type="submit" class="mt-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold px-5 py-2.5 rounded-xl cursor-pointer">
                        Confirm Business & Sync Details
                    </button>
                </form>
            </div>
        @endif

        <!-- EDGE CASE 2 & GOLDEN RULE: Conflicts & Missing Info -->
        @php
            $openQuestions = $project->clarifications->whereIn('type', ['conflict', 'missing_info'])->where('is_resolved', false);
        @endphp
        @if ($openQuestions->count())
            <div class="bg-white border border-rose-200 rounded-2xl p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-bold text-rose-700">Golden Rule Check — Clarify Conflicts or Missing Facts ({{ $openQuestions->count() }})</h2>
                    <p class="text-xs text-slate-500">We never guess missing details or silently pick between conflicting sources. Confirm below to update your site.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($openQuestions as $item)
                        <form action="{{ route('projects.clarify', [$project, $item]) }}" method="POST"
                              class="border border-slate-200 rounded-xl p-4 bg-slate-50 space-y-2.5">
                            @csrf
                            <span class="inline-block text-[10px] font-bold uppercase px-2 py-0.5 rounded {{ $item->type === 'conflict' ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-700' }}">
                                {{ $item->type === 'conflict' ? 'Source Conflict: ' . $item->field_key : 'Missing Info: ' . $item->field_key }}
                            </span>
                            <p class="text-sm font-medium text-slate-800">{{ $item->question }}</p>

                            @if (!empty($item->options))
                                <div class="space-y-1.5">
                                    @foreach ($item->options as $opt)
                                        <label class="flex items-center gap-2 text-xs bg-white border border-slate-200 px-3 py-2 rounded-lg cursor-pointer">
                                            <input type="radio" name="answer" value="{{ $opt }}" required>
                                            <span>{{ $opt }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <input type="text" name="answer" required placeholder="Enter verified {{ $item->field_key }}..."
                                       class="w-full text-xs border border-slate-300 rounded-lg px-3 py-2 bg-white">
                            @endif

                            <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-3.5 py-1.5 rounded-lg cursor-pointer">
                                Apply Answer
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left Sidebar: Ingestion Audit & Blocked Social Links -->
            <aside class="lg:col-span-4 space-y-6">
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                    <h2 class="font-bold text-sm text-slate-800 mb-3">Ingested Sources ({{ $project->sources->count() }})</h2>
                    <div class="space-y-2.5">
                        @foreach ($project->sources as $source)
                            <div class="p-3 rounded-xl border text-xs {{ $source->status === 'parsed' ? 'bg-slate-50 border-slate-200' : 'bg-amber-50 border-amber-300' }}">
                                <div class="flex items-center justify-between font-semibold">
                                    <span class="uppercase text-[11px] text-slate-600">{{ $source->type }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $source->status === 'parsed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-200 text-amber-900' }}">
                                        {{ $source->status }}
                                    </span>
                                </div>
                                <p class="text-slate-700 truncate mt-1">{{ $source->raw_input }}</p>
                                @if ($source->status_note)
                                    <p class="text-amber-800 mt-1 font-medium">{{ $source->status_note }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Fallback box for blocked social media links -->
                    <form action="{{ route('projects.add-source', $project) }}" method="POST" class="mt-4 pt-4 border-t border-slate-100 space-y-2">
                        @csrf
                        <label class="block text-xs font-bold text-slate-700">Add Missing Info / Paste Blocked Social Bio</label>
                        <textarea name="extra_text" rows="3" required placeholder="Paste Instagram bio, menu items, or missing details here..."
                                  class="w-full text-xs border border-slate-300 rounded-xl p-2.5"></textarea>
                        <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold py-2 rounded-lg cursor-pointer">
                            + Add Source & Re-Sync
                        </button>
                    </form>
                </div>
            </aside>

            <!-- Right Column: Editable & Regeneratable Website Sections -->
            <div class="lg:col-span-8 space-y-5">
                @foreach ($project->sections as $section)
                    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">{{ $section->section_key }}</span>
                                <h3 class="text-lg font-bold text-slate-900">{{ $section->title }}</h3>
                            </div>

                            <!-- Single-Section AI Regenerate -->
                            <form action="{{ route('sections.regenerate', $section) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                <input type="text" name="instruction" placeholder="Optional tweak (e.g. shorter, punchier)..."
                                       class="text-xs border border-slate-300 rounded-lg px-3 py-1.5 w-48 sm:w-60">
                                <button type="submit" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-semibold px-3 py-1.5 rounded-lg cursor-pointer">
                                    ↻ Regenerate
                                </button>
                            </form>
                        </div>

                        <!-- Inline Edit Form -->
                        <form action="{{ route('sections.update', $section) }}" method="POST" class="mt-4 space-y-4">
                            @csrf
                            @method('PATCH')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Section Title</label>
                                    <input type="text" name="title" value="{{ $section->title }}"
                                           class="w-full text-sm border border-slate-300 rounded-lg px-3 py-2">
                                </div>
                                <div class="flex items-end pb-2">
                                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="is_visible" value="1" @checked($section->is_visible)>
                                        Show section on published site
                                    </label>
                                </div>
                            </div>

                            @if ($section->section_key === 'services')
                                <div class="space-y-3">
                                    <label class="block text-xs font-semibold text-slate-600">Services / Products</label>
                                    @foreach ($section->content['items'] ?? [] as $i => $item)
                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-200">
                                            <input type="text" name="content[items][{{ $i }}][name]" value="{{ $item['name'] ?? '' }}" placeholder="Name"
                                                   class="sm:col-span-4 text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold">
                                            <input type="text" name="content[items][{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description"
                                                   class="sm:col-span-6 text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white">
                                            <input type="text" name="content[items][{{ $i }}][price]" value="{{ $item['price'] ?? '' }}" placeholder="Price (optional)"
                                                   class="sm:col-span-2 text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white">
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($section->section_key === 'gallery')
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    @foreach ($section->content['images'] ?? [] as $img)
                                        <div class="relative rounded-xl overflow-hidden border border-slate-200 aspect-square">
                                            <img src="{{ asset('storage/' . $img) }}" class="w-full h-full object-cover">
                                            <input type="hidden" name="content[images][]" value="{{ $img }}">
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                @foreach ($section->content ?? [] as $field => $val)
                                    @if (is_string($val) || is_null($val))
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 capitalize mb-1">{{ str_replace('_', ' ', $field) }}</label>
                                            @if (strlen((string) $val) > 90)
                                                <textarea name="content[{{ $field }}]" rows="3"
                                                          class="w-full text-sm border border-slate-300 rounded-lg px-3 py-2">{{ $val }}</textarea>
                                            @else
                                                <input type="text" name="content[{{ $field }}]" value="{{ $val }}"
                                                       placeholder="Not verified yet — enter if available"
                                                       class="w-full text-sm border border-slate-300 rounded-lg px-3 py-2">
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                            @endif

                            <div class="flex justify-end">
                                <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2 rounded-lg cursor-pointer">
                                    Save Section Changes
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </main>
</body>
</html>