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
}
