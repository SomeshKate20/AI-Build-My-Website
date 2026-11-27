<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectClarification;
use App\Models\WebsiteSection;
use App\Services\GeminiWebsiteService;
use App\Services\IngestionService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WebsiteBuilderController extends Controller
{
    public function __construct(
        private IngestionService $ingestion,
        private GeminiWebsiteService $gemini
    ) {}

    /**
     * Show the initial input form + recent projects list.
     */
    public function create()
    {
        $recentProjects = Project::latest()->take(6)->get();
        return view('create', compact('recentProjects'));
    }

    /**
     * Ingest all user inputs, check for duplicate businesses, and generate initial site.
     */
    public function store(Request $request)
    {
        $request->validate([
            'business_name' => 'required|string|max:150',
            'city'          => 'required|string|max:100',
            'urls'          => 'nullable|string',
            'notes'         => 'nullable|string',
            'pdfs.*'        => 'nullable|file|mimes:pdf|max:10240',
            'photos.*'      => 'nullable|image|max:5120',
        ]);

        $slug = Str::slug($request->business_name . '-' . $request->city) . '-' . Str::lower(Str::random(4));

        $project = Project::create([
            'slug'          => $slug,
            'business_name' => $request->business_name,
            'city'          => $request->city,
            'status'        => 'draft',
            'theme'         => $request->input('theme', 'modern'),
        ]);

        // 1. Save manual notes/bio if provided
        if ($request->filled('notes')) {
            $project->sources()->create([
                'type'           => 'text',
                'raw_input'      => 'Owner Notes / Bio',
                'extracted_data' => $request->notes,
                'status'         => 'parsed',
            ]);
        }

        // 2. Parse pasted URLs (handles social media scraping blocks gracefully)
        if ($request->filled('urls')) {
            $urls = preg_split('/[\r\n,]+/', $request->urls);
            foreach ($urls as $url) {
                if (trim($url)) {
                    $this->ingestion->ingestUrl($project, trim($url));
                }
            }
        }

        // 3. Parse uploaded PDFs (brochures, menus, price lists)
        if ($request->hasFile('pdfs')) {
            foreach ($request->file('pdfs') as $pdf) {
                $this->ingestion->ingestPdf($project, $pdf);
            }
        }

        // 4. Store uploaded photos
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $this->ingestion->ingestImage($project, $photo);
            }
        }

        // 5. Edge Case Check: Multiple businesses with the same name in that city
        $places = $this->ingestion->findMatchingPlaces($project->business_name, $project->city);

        if (count($places) > 1) {
            $project->update(['status' => 'needs_clarification']);
            $project->clarifications()->create([
                'type'      => 'disambiguation',
                'field_key' => 'business_identity',
                'question'  => "We found multiple businesses named \"{$project->business_name}\" in {$project->city}. Which one is yours?",
                'options'   => $places,
            ]);

            // Still run an initial generation from uploaded files/notes while awaiting confirmation
            $this->gemini->generateWebsite($project);

            return redirect()->route('projects.edit', $project)
                ->with('info', 'Multiple matching businesses found! Confirm yours below to pull accurate web details.');
        }

        // Single or zero exact Google Places match
        if (count($places) === 1) {
            $project->update(['selected_place' => $places[0]]);
        }

        $this->ingestion->ingestWebSearch($project);
        $this->gemini->generateWebsite($project);

        return redirect()->route('projects.edit', $project)
            ->with('success', 'Website draft generated! Review any alerts or edit sections below.');
    }

    /**
     * Show the interactive website studio editor.
     */
    public function edit(Project $project)
    {
        $project->load(['sources', 'clarifications', 'sections']);
        return view('editor', compact('project'));
    }

    /**
     * Handle user selecting the right business when duplicates exist.
     */
    public function disambiguate(Request $request, Project $project)
    {
        $request->validate([
            'clarification_id' => 'required|exists:project_clarifications,id',
            'place_index'      => 'required',
        ]);

        $clarification = ProjectClarification::findOrFail($request->clarification_id);
        $options = $clarification->options ?? [];

        if ($request->place_index === 'none') {
            $clarification->update([
                'user_answer' => 'None of the listed Google businesses match.',
                'is_resolved' => true,
            ]);
        } else {
            $chosen = $options[(int) $request->place_index] ?? null;
            if ($chosen) {
                $project->update(['selected_place' => $chosen]);
                $clarification->update([
                    'user_answer' => ($chosen['title'] ?? '') . ' — ' . ($chosen['address'] ?? ''),
                    'is_resolved' => true,
                ]);
            }
        }

        $project->update(['status' => 'draft']);
        $this->ingestion->ingestWebSearch($project);
        $this->gemini->generateWebsite($project);

        return redirect()->route('projects.edit', $project)
            ->with('success', 'Business identity confirmed and website updated!');
    }

    /**
     * Resolve a data conflict (e.g., two phone numbers) or supply missing info.
     */
    public function resolveClarification(Request $request, Project $project, ProjectClarification $clarification)
    {
        $request->validate(['answer' => 'required|string|max:1000']);

        $clarification->update([
            'user_answer' => $request->answer,
            'is_resolved' => true,
        ]);

        // Re-synthesize sections with the verified answer
        $this->gemini->generateWebsite($project);

        return redirect()->route('projects.edit', $project)
            ->with('success', 'Answer saved and applied to your website!');
    }

    /**
     * Allow user to paste missing text (e.g., after Instagram/Facebook blocks scraping).
     */
    public function addExtraSource(Request $request, Project $project)
    {
        $request->validate(['extra_text' => 'required|string|max:10000']);

        $project->sources()->create([
            'type'           => 'text',
            'raw_input'      => 'Added Manually in Editor',
            'extracted_data' => $request->extra_text,
            'status'         => 'parsed',
        ]);

        $this->gemini->generateWebsite($project);

        return redirect()->route('projects.edit', $project)
            ->with('success', 'New details added and website regenerated!');
    }

    /**
     * Save manual inline edits to a section.
     */
    public function updateSection(Request $request, WebsiteSection $section)
    {
        $content = $request->input('content', []);
        $section->update([
            'title'      => $request->input('title', $section->title),
            'content'    => $content,
            'is_visible' => $request->boolean('is_visible', true),
        ]);

        return redirect()->route('projects.edit', $section->project_id)
            ->with('success', "Saved changes to \"{$section->title}\".");
    }

    /**
     * Regenerate a single section with AI using an optional custom instruction.
     */
    public function regenerateSection(Request $request, WebsiteSection $section)
    {
        $instruction = $request->input('instruction', 'Make it clearer and more engaging while keeping every fact accurate.');
        $this->gemini->regenerateSection($section->project, $section, $instruction);

        return redirect()->route('projects.edit', $section->project_id)
            ->with('success', "Regenerated \"{$section->title}\"!");
    }

    /**
     * Publish the website and switch theme if updated.
     */
    public function publish(Request $request, Project $project)
    {
        $project->update([
            'status' => 'published',
            'theme'  => $request->input('theme', $project->theme),
        ]);

        return redirect()->route('projects.edit', $project)
            ->with('success', 'Website is now LIVE at ' . route('projects.public', $project->slug));
    }

    /**
     * Render the public, shareable website at /s/{slug}.
     */
    public function publicSite(string $slug)
    {
        $project = Project::where('slug', $slug)
            ->where('status', 'published')
            ->with(['sections' => fn ($q) => $q->where('is_visible', true)])
            ->firstOrFail();

        return view('public-site', compact('project'));
    }
}