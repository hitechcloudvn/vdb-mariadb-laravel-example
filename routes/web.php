<?php

use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [NoteController::class, 'index'])->name('notes.index');
Route::get('/api/notes', [NoteController::class, 'search'])->name('notes.search');
Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
Route::patch('/notes/{note}/toggle', [NoteController::class, 'toggle'])->name('notes.toggle');
Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
