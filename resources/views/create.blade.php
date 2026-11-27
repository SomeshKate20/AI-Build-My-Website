<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Builds My Website — Create</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-5xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="bg-indigo-600 text-white font-bold px-2.5 py-1 rounded-lg text-sm">AI</span>
                <span class="font-bold text-lg tracking-tight">AI Builds My Website</span>
            </div>
            <span class="text-xs font-medium text-slate-500 bg-slate-100 px-3 py-1 rounded-full">Zero Hallucination Engine</span>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 py-10">
        <div class="text-center mb-10">
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">Turn what you have into a live website.</h1>
            <p class="mt-3 text-slate-600 max-w-2xl mx-auto">Share your business name, city, links, PDF brochures, price lists, or photos. We verify sources, flag conflicts, and never invent facts.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('projects.store') }}" method="POST" enctype="multipart/form-data"
              onsubmit="document.getElementById('submitBtn').disabled=true; document.getElementById('submitBtn').innerText='Analyzing Sources & Building Site...';"
              class="bg-white shadow-sm border border-slate-200 rounded-2xl p-6 sm:p-8 space-y-6">
            @csrf

            <!-- Required Core -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Business Name *</label>
                    <input type="text" name="business_name" value="{{ old('business_name') }}" required
                           placeholder="e.g. Subko Coffee or Dr. Sharma Dental Clinic"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">City *</label>
                    <input type="text" name="city" value="{{ old('city') }}" required
                           placeholder="e.g. Mumbai"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                </div>
            </div>

            <!-- Links -->
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Website, Google Business, or Social Links (optional)</label>
                <textarea name="urls" rows="3"
                          placeholder="Paste one URL per line (e.g. https://instagram.com/yourpage, Google Maps link, Zomato/Justdial page)"
                          class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">{{ old('urls') }}</textarea>
                <p class="text-xs text-slate-500 mt-1">If Instagram/Facebook blocks automated reading, we will notify you so you can paste your bio manually.</p>
            </div>

            <!-- Files: PDFs & Photos -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="border border-dashed border-slate-300 rounded-xl p-4 bg-slate-50/60">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">PDF Brochures / Price Lists / Menus</label>
                    <input type="file" name="pdfs[]" accept="application/pdf" multiple
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="text-xs text-slate-500 mt-1.5">Up to 10MB per PDF. Extracts services & pricing.</p>
                </div>

                <div class="border border-dashed border-slate-300 rounded-xl p-4 bg-slate-50/60">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Business Photos</label>
                    <input type="file" name="photos[]" accept="image/*" multiple
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                    <p class="text-xs text-slate-500 mt-1.5">JPG/PNG/WebP. Added directly to your site gallery.</p>
                </div>
            </div>

            <!-- Extra Notes -->
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Additional Notes / Bio / Hours / Phone (optional)</label>
                <textarea name="notes" rows="3"
                          placeholder="Paste anything else you want on the site (e.g. WhatsApp number, timings, specialties)..."
                          class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">{{ old('notes') }}</textarea>
            </div>

            <!-- Theme Selector -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2 border-t border-slate-100">
                <div class="flex items-center gap-3">
                    <label class="text-sm font-semibold text-slate-700">Visual Style:</label>
                    <select name="theme" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                        <option value="modern">Modern Indigo (Tech / Agency)</option>
                        <option value="warm">Warm Hospitality (Cafe / Bakery)</option>
                        <option value="minimal">Minimal Monochrome (Studio / Portfolio)</option>
                        <option value="emerald">Emerald Wellness (Clinic / Spa / Organic)</option>
                        <option value="luxury">Midnight Luxury (Fine Dining / Salon / Real Estate)</option>
                        <option value="coastal">Coastal Teal (Travel / Fitness / Consulting)</option>
                        <option value="sunset">Sunset Bistro (Restaurant / Events / Retail)</option>
                    </select>
                </div>

                <button id="submitBtn" type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-3 rounded-xl shadow-sm transition cursor-pointer">
                    Generate My Website →
                </button>
            </div>
        </form>

        @if ($recentProjects->count())
            <div class="mt-12">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-4">Recent Projects in MySQL</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach ($recentProjects as $proj)
                        <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="font-bold text-slate-800 truncate">{{ $proj->business_name }}</h3>
                                    <span class="text-[11px] px-2 py-0.5 rounded-full font-medium {{ $proj->status === 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ $proj->status }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $proj->city }}</p>
                            </div>
                            <div class="mt-4 flex items-center gap-3 text-xs font-semibold">
                                <a href="{{ route('projects.edit', $proj) }}" class="text-indigo-600 hover:underline">Open Studio</a>
                                @if ($proj->status === 'published')
                                    <a href="{{ route('projects.public', $proj->slug) }}" target="_blank" class="text-emerald-600 hover:underline">Live Site ↗</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </main>
</body>
</html>