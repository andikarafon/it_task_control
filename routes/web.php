<?php

use App\Http\Controllers\Project\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::resource('projects', ProjectController::class)
        ->except(['destroy']);

    Route::patch('/projects/{project}/status', [ProjectController::class, 'changeStatus'])
        ->name('projects.change-status');
});
