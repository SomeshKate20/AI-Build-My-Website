<?php

use App\Http\Controllers\WebsiteBuilderController;
use Illuminate\Support\Facades\Route;

// 1. Home / Input Wizard
Route::get('/', [WebsiteBuilderController::class, 'create'])->name('projects.create');
Route::post('/projects', [WebsiteBuilderController::class, 'store'])->name('projects.store');

// 2. Studio Editor & Edge-Case Resolution
Route::get('/projects/{project}/edit', [WebsiteBuilderController::class, 'edit'])->name('projects.edit');
Route::post('/projects/{project}/disambiguate', [WebsiteBuilderController::class, 'disambiguate'])->name('projects.disambiguate');
Route::post('/projects/{project}/clarify/{clarification}', [WebsiteBuilderController::class, 'resolveClarification'])->name('projects.clarify');
Route::post('/projects/{project}/add-source', [WebsiteBuilderController::class, 'addExtraSource'])->name('projects.add-source');

// 3. Section Editing, Regeneration & Publishing
Route::patch('/sections/{section}', [WebsiteBuilderController::class, 'updateSection'])->name('sections.update');
Route::post('/sections/{section}/regenerate', [WebsiteBuilderController::class, 'regenerateSection'])->name('sections.regenerate');
Route::post('/projects/{project}/publish', [WebsiteBuilderController::class, 'publish'])->name('projects.publish');

// 4. Live Public Website URL
Route::get('/s/{slug}', [WebsiteBuilderController::class, 'publicSite'])->name('projects.public');