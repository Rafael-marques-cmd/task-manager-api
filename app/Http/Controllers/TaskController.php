<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatchTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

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
     * GET /api/tasks/{task} — consulta uma tarefa.
     * Route model binding: o Laravel busca a Task pelo id da URL; se não existir, responde 404 sozinho.
     */
    public function show(Task $task): Task
    {
        return $task;
    }

    /**
     * PUT /api/tasks/{task} — substitui uma tarefa.
     */
    public function update(UpdateTaskRequest $request, Task $task): Task
    {
        return $this->tasks->replace($task, $request->validated());
    }

    /**
     * PATCH /api/tasks/{task} — altera só os campos enviados.
     * validated() devolve apenas as chaves presentes no corpo (por causa do 'sometimes').
     */
    public function patch(PatchTaskRequest $request, Task $task): Task
    {
        return $this->tasks->update($task, $request->validated());
    }

    /**
     * DELETE /api/tasks/{task} — exclui uma tarefa. 204: deu certo e não há nada para devolver.
     */
    public function destroy(Task $task): Response
    {
        $this->tasks->delete($task);

        return response()->noContent();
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
