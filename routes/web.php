<?php

use App\Http\Controllers\JiraTestController;
use App\Http\Controllers\JiraTicketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TimeEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $user = request()->user();
    $todayEntries = $user->timeEntries()->where('date', today())->orderByDesc('created_at')->get();
    $totalSecondsToday = $todayEntries->sum('time_spent_seconds');
    return view('dashboard', [
        'todayEntries' => $todayEntries,
        'totalSecondsToday' => $totalSecondsToday,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/jira-token', [ProfileController::class, 'updateJiraToken'])->name('profile.jira-token.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/jira-test', JiraTestController::class)->name('jira.test');
    Route::get('/api/jira-tickets', [JiraTicketController::class, 'index'])->name('jira.tickets.index');
    Route::get('/api/jira-tickets/search', [JiraTicketController::class, 'search'])->name('jira.tickets.search');

    Route::get('/time-entries', [TimeEntryController::class, 'index'])->name('time-entries.index');
    Route::post('/time-entries', [TimeEntryController::class, 'store'])->name('time-entries.store');
    Route::delete('/time-entries/{timeEntry}', [TimeEntryController::class, 'destroy'])->name('time-entries.destroy');
});

require __DIR__.'/auth.php';
