<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Controller;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/ajout', [Controller::class, 'create'])->name('ajout.create');
Route::post('/ajout', [Controller::class, 'store'])->name('ajout.store');

route::post('/import', [Controller::class, 'import'])->name('ajout.import');


