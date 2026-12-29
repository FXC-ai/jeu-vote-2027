<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AggregateResultsController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\QuestionnaireCatalogController;
use App\Http\Controllers\QuestionnaireComparisonController;
use App\Http\Controllers\QuestionnaireEvaluationController;
use App\Http\Controllers\QuestionnaireResultsController;
use App\Http\Controllers\RoundController;
use App\Http\Controllers\SharedProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicHomeController::class)->name('home');
Route::post('/round', RoundController::class)->name('round.update');
Route::get('/candidates', [CandidateController::class, 'index'])->name('candidates.index');
Route::get('/questionnaires', QuestionnaireCatalogController::class)->name('questionnaires.index');
Route::get('/questionnaires/transversaux', [QuestionnaireCatalogController::class, 'samples'])->name('samples.index');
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

Route::get('/questionnaires/{theme}/comparison', QuestionnaireComparisonController::class)
    ->whereNumber('theme')->middleware('throttle:30,1')->name('questionnaires.comparison');
Route::get('/questionnaires/transversaux/{sample}/comparison', QuestionnaireComparisonController::class)
    ->whereNumber('sample')->middleware('throttle:30,1')->name('samples.comparison');

Route::get('/comparisons/themes/{generalTheme}', QuestionnaireComparisonController::class)
    ->whereNumber('generalTheme')->middleware('throttle:30,1')->name('comparisons.theme');
Route::get('/comparisons', QuestionnaireComparisonController::class)
    ->middleware('throttle:30,1')->name('comparisons.global');

Route::middleware(['auth', 'verified'])->group(function () {
    $evaluationRoutes = static function (string $parameter): void {
        Route::get('/{' . $parameter . '}', [QuestionnaireEvaluationController::class, 'show'])->name('show');
        Route::get('/{' . $parameter . '}/results', QuestionnaireResultsController::class)->name('results');
        Route::put('/{' . $parameter . '}/proposals', [QuestionnaireEvaluationController::class, 'rate_batch'])->name('rate_batch');
        Route::put('/{' . $parameter . '}/proposals/{proposal}', [QuestionnaireEvaluationController::class, 'rate'])->whereNumber('proposal')->name('rate');
        Route::post('/{' . $parameter . '}/validate', [QuestionnaireEvaluationController::class, 'complete'])->name('validate');
    };
    Route::prefix('questionnaires')->name('questionnaires.')->whereNumber('theme')
        ->group(fn() => $evaluationRoutes('theme'));
    Route::prefix('questionnaires/transversaux')->name('samples.')->whereNumber('sample')
        ->group(fn() => $evaluationRoutes('sample'));
    Route::get('/results', AggregateResultsController::class)->name('results.global');
    Route::get('/results/themes/{generalTheme}', AggregateResultsController::class)->name('results.theme');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

require __DIR__ . '/settings.php';
