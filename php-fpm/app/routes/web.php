<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\QuestionnaireCatalogController;
use App\Http\Controllers\QuestionnaireEvaluationController;
use App\Http\Controllers\QuestionnaireResultsController;
use App\Http\Controllers\SharedProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicHomeController::class)->name('home');
Route::get('/candidates', [CandidateController::class, 'index'])->name('candidates.index');
Route::get('/questionnaires', QuestionnaireCatalogController::class)->name('questionnaires.index');
Route::get('/faq', FaqController::class)->name('faq');
Route::get('/about', AboutController::class)->name('about');
Route::get('/contact', [ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

Route::get('/shared-profile', [SharedProfileController::class, 'show'])->name('shared-profile.show');
Route::post('/shared-profile', [SharedProfileController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('shared-profile.store');
Route::delete('/shared-profile', [SharedProfileController::class, 'destroy'])->name('shared-profile.destroy');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('questionnaires/{theme}', [QuestionnaireEvaluationController::class, 'show'])->name('questionnaires.show');
    Route::get('questionnaires/{theme}/results', QuestionnaireResultsController::class)->name('questionnaires.results');
    Route::put('questionnaires/{theme}/proposals', [QuestionnaireEvaluationController::class, 'rate_batch'])->name('questionnaires.rate_batch');
    Route::put('questionnaires/{theme}/proposals/{proposal}', [QuestionnaireEvaluationController::class, 'rate'])->whereNumber('proposal')->name('questionnaires.rate');
    Route::post('questionnaires/{theme}/validate', [QuestionnaireEvaluationController::class, 'complete'])->name('questionnaires.validate');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

require __DIR__.'/settings.php';
