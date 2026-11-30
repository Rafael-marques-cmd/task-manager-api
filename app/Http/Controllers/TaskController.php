<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

class TaskController extends Controller
{
    /**
     * GET /api/tasks — lista as tarefas.
     */
    public function index(): Collection
    {
        return Task::orderBy('id')->get();
    }
}
