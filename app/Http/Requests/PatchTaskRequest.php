<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * PATCH altera só o que vier no corpo: campo omitido significa "não mexer".
 * 'sometimes' valida o campo apenas se a chave estiver presente; o resto da regra vale quando ela vem.
 */
class PatchTaskRequest extends StoreTaskRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Se vier, não pode ser vazio nem nulo: tarefa sem título não existe.
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            // Se vier null, apaga de propósito (diferente de omitir, que mantém).
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::enum(TaskStatus::class)],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ];
    }
}
