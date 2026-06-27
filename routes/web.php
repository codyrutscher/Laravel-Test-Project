<?php

use App\Http\Controllers\AttendeeController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/events')->name('home');

Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/data', [EventController::class, 'data'])->name('events.data');
Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');

Route::post('events/{event}/attendees', [AttendeeController::class, 'store'])->name('events.attendees.store');
Route::delete('events/{event}/attendees/{attendee}', [AttendeeController::class, 'destroy'])->name('events.attendees.destroy');

// Two distinct browsing experiences over the same data endpoint.
Route::get('events-visual-1', [EventController::class, 'index'])
    ->defaults('view', 'Events/VisualOne')
    ->name('events.visual1');
Route::get('events-visual-2', [EventController::class, 'index'])
    ->defaults('view', 'Events/VisualTwo')
    ->name('events.visual2');

Route::inertia('dashboard', 'Dashboard')->name('dashboard');

require __DIR__.'/settings.php';
