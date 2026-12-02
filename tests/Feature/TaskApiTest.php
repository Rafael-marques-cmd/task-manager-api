<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Testes de Feature da API de tarefas: cada teste faz uma requisição HTTP falsa e confere a resposta e o banco.
 * Estrutura de cada teste: cenário (dados no banco) → ação (requisição) → resultado esperado (assertions).
 */
class TaskApiTest extends TestCase
{
    // Roda as migrations no SQLite em memória (phpunit.xml) e desfaz tudo ao fim de cada teste.
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        // O TaskController::owner() procura este e-mail: sem ele, o POST responderia 404.
        $this->owner = User::factory()->create(['email' => 'test@example.com']);
    }

    public function test_lists_all_tasks(): void
    {
        Task::factory()->for($this->owner)->count(3)->create();

        $response = $this->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonCount(3)
            ->assertJsonStructure([
                '*' => ['id', 'title', 'description', 'status', 'due_date', 'created_at', 'updated_at'],
            ]);
    }

    public function test_creates_a_task_for_the_owner(): void
    {
        $response = $this->postJson('/api/tasks', [
            'title' => 'Escrever testes',
            'description' => 'Fase 11 do plano',
            'due_date' => '2026-12-20',
        ]);

        $response->assertCreated()
            ->assertJson([
                'title' => 'Escrever testes',
                'status' => 'pending',
                'due_date' => '2026-12-20',
            ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Escrever testes',
            'user_id' => $this->owner->id,
        ]);
    }

    public function test_rejects_a_task_without_title(): void
    {
        $response = $this->postJson('/api/tasks', ['description' => 'Sem título']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_rejects_invalid_status_and_date_format(): void
    {
        $response = $this->postJson('/api/tasks', [
            'title' => 'Tarefa',
            'status' => 'arquivada',
            'due_date' => '20/12/2026',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'due_date'])
            ->assertJsonMissingValidationErrors(['title']);
    }

    public function test_shows_a_task(): void
    {
        $task = Task::factory()->for($this->owner)->create();

        $response = $this->getJson("/api/tasks/{$task->id}");

        $response->assertOk()
            ->assertJson(['id' => $task->id, 'title' => $task->title]);
    }

    public function test_returns_404_for_a_missing_task(): void
    {
        $response = $this->getJson('/api/tasks/999');

        $response->assertNotFound()
            ->assertExactJson(['message' => 'Recurso não encontrado.']);
    }

    public function test_replaces_a_task(): void
    {
        $task = Task::factory()->for($this->owner)->create([
            'description' => 'Descrição antiga',
            'status' => 'pending',
        ]);

        $response = $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'Título novo',
            'status' => 'done',
        ]);

        // PUT substitui: o que não foi enviado (description, due_date) volta a ficar nulo.
        $response->assertOk()
            ->assertJson([
                'title' => 'Título novo',
                'status' => 'done',
                'description' => null,
                'due_date' => null,
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Título novo',
            'status' => 'done',
            'description' => null,
        ]);
    }

    public function test_replace_requires_status(): void
    {
        $task = Task::factory()->for($this->owner)->create();

        $response = $this->putJson("/api/tasks/{$task->id}", ['title' => 'Sem status']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_patch_changes_only_the_sent_fields(): void
    {
        $task = Task::factory()->for($this->owner)->create([
            'title' => 'Título original',
            'description' => 'Descrição mantida',
            'status' => 'pending',
            'due_date' => '2026-12-20',
        ]);

        $response = $this->patchJson("/api/tasks/{$task->id}", ['status' => 'done']);

        // Diferente do PUT: o que não foi enviado continua como estava.
        $response->assertOk()
            ->assertJson([
                'title' => 'Título original',
                'description' => 'Descrição mantida',
                'status' => 'done',
                'due_date' => '2026-12-20',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'done',
            'description' => 'Descrição mantida',
        ]);
    }

    public function test_patch_with_null_clears_an_optional_field(): void
    {
        $task = Task::factory()->for($this->owner)->create(['due_date' => '2026-12-20']);

        $response = $this->patchJson("/api/tasks/{$task->id}", ['due_date' => null]);

        // Enviar null é diferente de omitir: aqui o cliente pediu para apagar o prazo.
        $response->assertOk()->assertJson(['due_date' => null]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'due_date' => null]);
    }

    public function test_patch_rejects_empty_title_and_invalid_status(): void
    {
        $task = Task::factory()->for($this->owner)->create();

        $response = $this->patchJson("/api/tasks/{$task->id}", [
            'title' => '',
            'status' => 'arquivada',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'status']);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title]);
    }

    public function test_patch_returns_404_for_a_missing_task(): void
    {
        $this->patchJson('/api/tasks/999', ['status' => 'done'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Recurso não encontrado.']);
    }

    public function test_deletes_a_task(): void
    {
        $task = Task::factory()->for($this->owner)->create();

        $response = $this->deleteJson("/api/tasks/{$task->id}");

        $response->assertNoContent();
        $this->assertModelMissing($task);
    }

    public function test_rejects_malformed_json_with_400(): void
    {
        $response = $this->call(
            'POST',
            '/api/tasks',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: '{"title": "sem fechar',
        );

        $response->assertBadRequest()
            ->assertExactJson(['message' => 'O corpo da requisição não é um JSON válido.']);
    }
}
