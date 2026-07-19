<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StakeholderCategoryController;
use App\Http\Controllers\StakeholderController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('stakeholders/search', [StakeholderController::class, 'search'])->name('stakeholders.search');
    Route::resource('stakeholder-categories', StakeholderCategoryController::class);
    Route::resource('stakeholder-categories.stakeholders', StakeholderController::class)->shallow();

    Route::resource('tasks', TaskController::class);
    Route::patch('tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
});

require __DIR__.'/auth.php';
