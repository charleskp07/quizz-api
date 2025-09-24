<?php

use App\Http\Controllers\Api\AnswerOptionController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\ThemeController;
use App\Http\Controllers\Api\UserAnswerController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get("/login", [AuthController::class, "tokenLogin"])->name("login");

Route::post('/login', [AuthController::class, 'login']);

Route::middleware("auth:sanctum")->group(function () {

    Route::put('/updateProfile', [AuthController::class, 'updateProfile']);
   
    Route::get('/levels', [LevelController::class, 'index']);
    Route::get('/levels/{id}', [LevelController::class, 'show']);
    Route::get('/user/level', [LevelController::class, 'getUserLevel']);

  
    Route::get('/themes', [ThemeController::class, 'index']);
    Route::get('/themes/{id}', [ThemeController::class, 'show']);
    Route::get('/levels/{levelId}/themes', [ThemeController::class, 'getByLevel']);
    Route::post('/themes/{id}/reset-progress', [ThemeController::class, 'resetProgress']);

    Route::get('/questions', [QuestionController::class, 'index']);
    Route::get('/questions/{id}', [QuestionController::class, 'show']);
    Route::get('/themes/{themeId}/questions', [QuestionController::class, 'getByTheme']);
    Route::get('/themes/{themeId}/quiz-questions', [QuestionController::class, 'getQuizQuestions']);


    Route::get('/user-answers', [UserAnswerController::class, 'index']);
    Route::post('/user-answers', [UserAnswerController::class, 'store']);
    Route::post('/user-answers/submit-quiz', [UserAnswerController::class, 'submitQuiz']);
    Route::get('/user-answers/stats', [UserAnswerController::class, 'getUserStats']);


    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::put('/user/profile', [UserController::class, 'updateProfile']);
    Route::get('/user/leaderboard', [UserController::class, 'leaderboard']);
    Route::get('/user/activity-history', [UserController::class, 'activityHistory']);
    Route::post('/user/reset-progress', [UserController::class, 'resetProgress']);

    Route::apiResource('/levels', LevelController::class);
    Route::apiResource('/themes', ThemeController::class);
    Route::apiResource('/questions', QuestionController::class);
    
    Route::post("/logout", [AuthController::class, "logout"]);
});





Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    
    // Route::apiResource('/levels', LevelController::class)->except(['index', 'show']);
    // Route::apiResource('/themes', ThemeController::class)->except(['index', 'show']);
    // Route::apiResource('/questions', QuestionController::class)->except(['index', 'show']);
    Route::apiResource('/answer-options', AnswerOptionController::class);
});