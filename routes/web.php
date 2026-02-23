<?php

use App\Http\Controllers\InvoicePdfController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/invoice/{invoice}/pdf', [InvoicePdfController::class, 'download'])
    ->name('invoice.pdf')
    ->middleware(Authenticate::class);
