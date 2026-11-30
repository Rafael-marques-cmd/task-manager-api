<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

class TaskController extends Controller
{
    public function __construct(private TaskService $tasks) {}

    /**
     * GET /api/tasks — lista as tarefas.
     */
    public function index(): Collection
    {
        return $this->tasks->list();
    }

    /**
     * POST /api/tasks — cria uma tarefa.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->tasks->create($this->owner(), $request->validated());

        return response()->json($task, 201);
    }

    /**
     * Dono das tarefas enquanto não há autenticação (opção 2: usuário fixo criado pelo DatabaseSeeder).
     * Único ponto a trocar por auth()->user() quando o Sanctum entrar.
     */
    private function owner(): User
    {
        return User::where('email', 'test@example.com')->firstOrFail();
    }
}
