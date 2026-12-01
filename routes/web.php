<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');

Route::get('/styleguide', fn () => view('styleguide'))->name('styleguide');
