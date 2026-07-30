<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CampaignController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/emails/{id}/preview', [CampaignController::class, 'preview'])->name('emails.preview');
