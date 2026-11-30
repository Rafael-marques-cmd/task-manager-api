<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// Rotas deste arquivo recebem o prefixo /api (configurado em bootstrap/app.php).
Route::get('/tasks', [TaskController::class, 'index']);
Route::post('/tasks', [TaskController::class, 'store']);
