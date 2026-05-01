<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\GeminiQuestionController;

Route::post('/generate-questions', [GeminiQuestionController::class, 'generate']);
