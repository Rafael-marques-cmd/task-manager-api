<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Usuário fixo dono de todas as tarefas até existir autenticação (opção 2).
        // firstOrCreate busca pelo e-mail e só cria se não existir, então o seed pode rodar mais de uma vez.
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password'],
        );

        $tasks = [
            ['title' => 'Estudar Laravel', 'description' => 'Aprender arquitetura backend', 'status' => TaskStatus::Pending],
            ['title' => 'Configurar Docker', 'description' => 'Nginx, PHP-FPM e PostgreSQL', 'status' => TaskStatus::Done],
            ['title' => 'Criar a primeira rota', 'description' => 'GET /api/tasks', 'status' => TaskStatus::InProgress],
        ];

        foreach ($tasks as $task) {
            // A relação preenche o user_id, que de propósito não está no Fillable.
            $user->tasks()->firstOrCreate(['title' => $task['title']], $task);
        }
    }
}
