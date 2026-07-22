<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StakeholderCategoryController;
use App\Http\Controllers\StakeholderController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserGuideController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    //return view('welcome');
    return view('auth.login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/user-guide', [UserGuideController::class, 'index'])->name('user-guide');

    Route::get('stakeholders/search', [StakeholderController::class, 'search'])->name('stakeholders.search');
    Route::resource('stakeholder-categories', StakeholderCategoryController::class);
    Route::resource('stakeholders', StakeholderController::class);

    Route::resource('tasks', TaskController::class);
    Route::patch('tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
    Route::patch('tasks/{task}/incomplete', [TaskController::class, 'incomplete'])->name('tasks.incomplete');
});

require __DIR__.'/auth.php';
