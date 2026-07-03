<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CampaignController;

Route::get('/customers', [CustomerController::class, 'index']);

Route::get('/campaigns', [CampaignController::class, 'index']);
Route::post('/campaigns', [CampaignController::class, 'store']);
Route::get('/campaigns/{id}', [CampaignController::class, 'show']);
Route::get('/campaigns/{campaignId}/recipients', [CampaignController::class, 'recipients']);

Route::post('/campaigns/{campaign}/send', [CampaignController::class, 'send']);
Route::get('/campaigns/{campaign}/progress', [CampaignController::class, 'progress']);
