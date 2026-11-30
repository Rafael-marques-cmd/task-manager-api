<?php

/*
 * Mensagens de validação em português, válidas para todos os FormRequests.
 * Só as regras usadas no projeto: o que faltar cai no inglês (APP_FALLBACK_LOCALE).
 */

return [
    'date_format' => 'O campo :attribute deve estar no formato :format.',
    'enum' => 'O valor informado em :attribute é inválido.',
    'max' => [
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser um texto.',

    // Nome amigável de cada campo, usado no lugar de :attribute.
    'attributes' => [
        'title' => 'título',
        'description' => 'descrição',
        'status' => 'status',
        'due_date' => 'data de vencimento',
    ],
];
