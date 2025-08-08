<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\XeroController;
use App\Http\Controllers\RfmController;

Route::get('/', [XeroController::class, 'index'])->name('home');

// Xero OAuth flow
Route::get('/xero/connect', [XeroController::class, 'connect'])->name('xero.connect');
Route::get('/xero/callback', [XeroController::class, 'callback'])->name('xero.callback');
Route::get('/xero/invoices', [XeroController::class, 'invoices'])->name('xero.invoices');
Route::get('/xero/debug', [XeroController::class, 'debug'])->name('xero.debug');
Route::post('/xero/disconnect', [XeroController::class, 'disconnect'])->name('xero.disconnect');
Route::post('/xero/import-12m', [XeroController::class, 'importLast12Months'])->name('xero.import12m');

// RFM quick view
Route::get('/rfm', [RfmController::class, 'index'])->name('rfm.index');
