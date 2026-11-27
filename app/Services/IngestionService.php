<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Smalot\PdfParser\Parser;

class IngestionService
{
    /**
     * Search Google Places via Serper to check for duplicate businesses with the same name.
     */
    public function findMatchingPlaces(string $businessName, string $city): array
    {
        $response = Http::withHeaders([
            'X-API-KEY' => config('services.serper.key'),
            'Content-Type' => 'application/json',
        ])->post('https://google.serper.dev/places', [
            'q' => "{$businessName} in {$city}",
        ]);

        if ($response->failed()) {
            return [];
        }

        $places = $response->json('places', []);

        return collect($places)->take(5)->map(fn ($p) => [
            'title'       => $p['title'] ?? $businessName,
            'address'     => $p['address'] ?? 'Address not listed',
            'category'    => $p['category'] ?? 'Business',
            'phoneNumber' => $p['phoneNumber'] ?? null,
            'website'     => $p['website'] ?? null,
            'rating'      => $p['rating'] ?? null,
        ])->values()->toArray();
    }

    /**
     * Run a general web search for additional public mentions/reviews of the business.
     */
    public function ingestWebSearch(Project $project): void
    {
        $query = "{$project->business_name} {$project->city}";
        if (!empty($project->selected_place['address'])) {
            $query .= ' ' . $project->selected_place['address'];
        }

        $response = Http::withHeaders([
            'X-API-KEY' => config('services.serper.key'),
            'Content-Type' => 'application/json',
        ])->post('https://google.serper.dev/search', [
            'q' => $query,
        ]);

        if ($response->successful()) {
            $snippets = collect($response->json('organic', []))->take(5)->map(function ($item) {
                return ($item['title'] ?? '') . ': ' . ($item['snippet'] ?? '') . ' (' . ($item['link'] ?? '') . ')';
            })->implode("\n");

            $project->sources()->create([
                'type'           => 'web_search',
                'raw_input'      => $query,
                'extracted_data' => $snippets,
                'status'         => 'parsed',
            ]);
        }
    }

    /**
     * Fetch pasted URLs while gracefully handling social sites that block scraping.
     */
    public function ingestUrl(Project $project, string $url): void
    {
        $url = trim($url);
        if (!$url) return;

        // Detect social platforms known to block server-side scraping
        $blockedDomains = ['instagram.com', 'facebook.com', 'linkedin.com', 'x.com', 'twitter.com'];
        foreach ($blockedDomains as $domain) {
            if (str_contains(strtolower($url), $domain)) {
                $project->sources()->create([
                    'type'        => 'url',
                    'raw_input'   => $url,
                    'status'      => 'blocked',
                    'status_note' => "Social platform ({$domain}) blocks automated scraping. Paste your bio/posts manually or upload a screenshot.",
                ]);
                return;
            }
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; WebsiteBuilderBot/1.0)'])
                ->get($url);

            if ($response->status() === 403 || $response->status() === 999 || $response->failed()) {
                $project->sources()->create([
                    'type'        => 'url',
                    'raw_input'   => $url,
                    'status'      => 'blocked',
                    'status_note' => "Website blocked automated access (HTTP {$response->status()}). Paste the text manually if needed.",
                ]);
                return;
            }

            // Strip tags and collapse whitespace to extract readable page text
            $cleanText = preg_replace('/\s+/', ' ', strip_tags($response->body()));
            $project->sources()->create([
                'type'           => 'url',
                'raw_input'      => $url,
                'extracted_data' => mb_substr(trim($cleanText), 0, 8000),
                'status'         => 'parsed',
            ]);
        } catch (\Throwable $e) {
            $project->sources()->create([
                'type'        => 'url',
                'raw_input'   => $url,
                'status'      => 'failed',
                'status_note' => 'Could not reach URL: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Extract text from uploaded PDF brochures, menus, or price lists.
     */
    public function ingestPdf(Project $project, UploadedFile $file): void
    {
        $path = $file->store('uploads/pdfs', 'public');

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile(storage_path('app/public/' . $path));
            $text = trim($pdf->getText());

            $project->sources()->create([
                'type'           => 'pdf',
                'raw_input'      => $path,
                'extracted_data' => mb_substr($text, 0, 12000),
                'status'         => $text ? 'parsed' : 'failed',
                'status_note'    => $text ? null : 'PDF appeared scanned/empty (no selectable text).',
            ]);
        } catch (\Throwable $e) {
            $project->sources()->create([
                'type'        => 'pdf',
                'raw_input'   => $path,
                'status'      => 'failed',
                'status_note' => 'PDF parse error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Store uploaded business photos for the website gallery.
     */
    public function ingestImage(Project $project, UploadedFile $file): void
    {
        $path = $file->store('uploads/images', 'public');

        $project->sources()->create([
            'type'           => 'image',
            'raw_input'      => $path,
            'extracted_data' => $file->getClientOriginalName(),
            'status'         => 'parsed',
        ]);
    }
}