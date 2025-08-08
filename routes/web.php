<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\XeroController;

Route::get('/', [XeroController::class, 'index'])->name('home');

// Xero OAuth flow
Route::get('/xero/connect', [XeroController::class, 'connect'])->name('xero.connect');
Route::get('/xero/callback', [XeroController::class, 'callback'])->name('xero.callback');
Route::get('/xero/invoices', [XeroController::class, 'invoices'])->name('xero.invoices');
