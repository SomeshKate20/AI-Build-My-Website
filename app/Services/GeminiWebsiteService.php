<?php

namespace App\Services;

use App\Models\Project;
use App\Models\WebsiteSection;
use Illuminate\Support\Facades\Http;

class GeminiWebsiteService
{
    public function generateWebsite(Project $project): void
    {
        $context = $this->buildSourceContext($project);

        $prompt = <<<PROMPT
You are an expert website builder following ONE STRICT GOLDEN RULE:
NEVER invent, guess, or hallucinate ANY fact (no fake phone numbers, fake addresses, fake prices, fake opening hours, fake testimonials, or fake team members).
Use ONLY facts explicitly present in the provided sources below.

Analyze the sources for "{$project->business_name}" in "{$project->city}" and return a strict JSON object with this exact structure:
{
  "sections": [
    {
      "section_key": "hero",
      "title": "Hero Banner",
      "content": {
        "headline": "Grounded headline based strictly on business category/offerings",
        "subheadline": "Short factual summary of what they offer in {$project->city}",
        "cta_text": "Contact Us"
      }
    },
    {
      "section_key": "about",
      "title": "About Us",
      "content": {
        "story": "Factual overview using only verified details from sources."
      }
    },
    {
      "section_key": "services",
      "title": "Services & Offerings",
      "content": {
        "items": [
          {"name": "Service/Product name", "description": "Factual description from source", "price": "Exact price if provided, otherwise null"}
        ]
      }
    },
    {
      "section_key": "contact",
      "title": "Location & Contact",
      "content": {
        "address": "Verified address or null",
        "phone": "Verified phone or null",
        "email": "Verified email or null",
        "hours": "Verified hours or null"
      }
    }
  ],
  "conflicts": [
    {
      "field_key": "phone",
      "question": "Sources list two different phone numbers. Which one should be displayed?",
      "options": ["+91 98200 11111", "+91 98211 22222"]
    }
  ],
  "missing_info": [
    {
      "field_key": "hours",
      "question": "Opening hours were not found in your sources. What are your business hours?"
    }
  ]
}

SOURCES:
{$context}
PROMPT;

        $data = $this->callGeminiJson($prompt);

        // Save generated sections
        $project->sections()->delete();
        foreach ($data['sections'] ?? [] as $index => $sec) {
            $project->sections()->create([
                'section_key' => $sec['section_key'] ?? 'custom_' . $index,
                'title'       => $sec['title'] ?? 'Section',
                'sort_order'  => $index + 1,
                'content'     => $sec['content'] ?? [],
                'is_visible'  => true,
            ]);
        }

        // Automatically attach a Gallery section if the user uploaded images
        $images = $project->sources()->where('type', 'image')->pluck('raw_input')->toArray();
        if (!empty($images)) {
            $project->sections()->create([
                'section_key' => 'gallery',
                'title'       => 'Photo Gallery',
                'sort_order'  => 5,
                'content'     => ['images' => $images],
                'is_visible'  => true,
            ]);
        }

        // Save conflicts & missing info clarifications (keep existing disambiguation records)
        $project->clarifications()->whereIn('type', ['conflict', 'missing_info'])->delete();

        foreach ($data['conflicts'] ?? [] as $conflict) {
            $project->clarifications()->create([
                'type'      => 'conflict',
                'field_key' => $conflict['field_key'] ?? 'general',
                'question'  => $conflict['question'] ?? 'Conflicting values found.',
                'options'   => $conflict['options'] ?? [],
            ]);
        }

        foreach ($data['missing_info'] ?? [] as $missing) {
            $project->clarifications()->create([
                'type'      => 'missing_info',
                'field_key' => $missing['field_key'] ?? 'general',
                'question'  => $missing['question'] ?? 'Missing business detail.',
            ]);
        }
    }

    /**
     * Regenerate a single section while respecting the Golden Rule.
     */
    public function regenerateSection(Project $project, WebsiteSection $section, ?string $instruction = null): void
    {
        $context = $this->buildSourceContext($project);
        $currentJson = json_encode($section->content, JSON_PRETTY_PRINT);

        $prompt = <<<PROMPT
Regenerate ONLY the "{$section->title}" ({$section->section_key}) section for "{$project->business_name}" in "{$project->city}".
GOLDEN RULE: NEVER invent facts. Use ONLY verified facts from the sources below.
User instruction: {$instruction}

Current section JSON:
{$currentJson}

Return ONLY valid JSON matching the exact keys of the current section JSON.

SOURCES:
{$context}
PROMPT;

        $newContent = $this->callGeminiJson($prompt);
        if (!empty($newContent)) {
            $section->update(['content' => $newContent]);
        }
    }

    private function buildSourceContext(Project $project): string
    {
        $lines = ["Business Name: {$project->business_name}", "City: {$project->city}"];

        if ($project->selected_place) {
            $lines[] = "Confirmed Google Place: " . json_encode($project->selected_place);
        }

        foreach ($project->sources()->where('status', 'parsed')->get() as $source) {
            if ($source->type !== 'image') {
                $lines[] = "--- SOURCE ({$source->type}) ---\n{$source->extracted_data}";
            }
        }

        foreach ($project->clarifications()->where('is_resolved', true)->get() as $resolved) {
            $lines[] = "--- USER CONFIRMED ({$resolved->field_key}) ---\n{$resolved->user_answer}";
        }

        return implode("\n\n", $lines);
    }

    private function callGeminiJson(string $prompt): array
    {
        $apiKey = config('services.gemini.key');
        $primaryModel = config('services.gemini.model', 'gemini-3.5-flash');

        // Exact verified models from your Google AI Studio key
        $models = array_unique([
            $primaryModel,
            'gemini-3.5-flash',
            'gemini-3.5-flash-lite',
            'gemini-3.6-flash',
            'gemini-3.7-flash',
            'gemini-flash-lite-latest',
            'gemma-4-31b-it',
        ]);

        foreach ($models as $model) {
            try {
                $payload = [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                    ],
                ];

                if (str_starts_with($model, 'gemini-')) {
                    $payload['generationConfig']['responseMimeType'] = 'application/json';
                }

                $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(8)
                    ->timeout(20)
                    ->post(
                        "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                        $payload
                    );

                if ($response->successful()) {
                    $text = $response->json('candidates.0.content.parts.0.text', '{}');
                    $text = preg_replace('/^```json\s*|\s*```$/i', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        return $decoded;
                    }
                }

                \Illuminate\Support\Facades\Log::warning("Gemini model {$model} failed", [
                    'status' => $response->status(),
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Gemini model {$model} exception: " . $e->getMessage());
            }
        }

        return [];
    }
}