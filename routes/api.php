<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// Rotas deste arquivo recebem o prefixo /api (configurado em bootstrap/app.php).
Route::get('/tasks', [TaskController::class, 'index']);
Route::post('/tasks', [TaskController::class, 'store']);
// whereNumber: "/tasks/abc" nem casa com a rota (404), em vez de chegar ao PostgreSQL e virar 500.
Route::get('/tasks/{task}', [TaskController::class, 'show'])->whereNumber('task');
Route::put('/tasks/{task}', [TaskController::class, 'update'])->whereNumber('task');
Route::patch('/tasks/{task}', [TaskController::class, 'patch'])->whereNumber('task');
Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task');
