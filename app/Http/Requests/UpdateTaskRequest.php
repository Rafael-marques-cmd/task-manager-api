<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * PUT substitui a tarefa inteira: reaproveita as regras do POST, mas o status passa a ser obrigatório
 * (no POST ele tinha padrão; numa substituição, o cliente precisa dizer o estado da tarefa).
 */
class UpdateTaskRequest extends StoreTaskRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ];
    }
}
