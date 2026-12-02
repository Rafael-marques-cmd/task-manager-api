<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Regras de negócio das tarefas. Não conhece HTTP: recebe dados já validados e o dono já resolvido.
 */
class TaskService
{
    /**
     * @return Collection<int, Task>
     */
    public function list(): Collection
    {
        return Task::orderBy('id')->get();
    }

    /**
     * @param  array{title: string, description?: string|null, status?: string, due_date?: string|null}  $data
     */
    public function create(User $owner, array $data): Task
    {
        // A relação preenche o user_id; o cliente nunca escolhe o dono.
        return $owner->tasks()->create($data);
    }

    /**
     * Substitui a tarefa (semântica de PUT): campo opcional omitido volta a ficar sem valor.
     *
     * @param  array{title: string, status: string, description?: string|null, due_date?: string|null}  $data
     */
    public function replace(Task $task, array $data): Task
    {
        $task->update([
            'description' => null,
            'due_date' => null,
            ...$data,
        ]);

        return $task;
    }

    /**
     * Altera só os campos recebidos (semântica de PATCH). Diferente do replace(), não zera nada:
     * o que não está em $data continua como estava no banco.
     *
     * @param  array{title?: string, status?: string, description?: string|null, due_date?: string|null}  $data
     */
    public function update(Task $task, array $data): Task
    {
        $task->update($data);

        return $task;
    }

    /**
     * Exclui a tarefa definitivamente (sem lixeira/soft delete na v1).
     */
    public function delete(Task $task): void
    {
        $task->delete();
    }
}
