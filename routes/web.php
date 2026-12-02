<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CsvController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/csv-upload', function () {
    return view('csv-upload', [
        'data' => [],
        'charts' => [],
    ]);
})->name('csv.index');

Route::post('/csv-upload', [CsvController::class, 'uploadCsv'])->name('csv.upload');