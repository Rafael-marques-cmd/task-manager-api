# Task Manager API

API REST para gerenciamento de tarefas, construída como projeto de estudo de **Laravel**, **PostgreSQL** e **Docker**. Não há frontend: a interação é feita via HTTP (Postman, Insomnia, curl etc.).

## Stack

| Camada         | Tecnologia                  |
| -------------- | --------------------------- |
| Linguagem      | PHP 8.4                     |
| Framework      | Laravel 13                  |
| Banco de dados | PostgreSQL 17               |
| Servidor web   | Nginx 1.27 + PHP-FPM        |
| Autenticação   | Laravel Sanctum (planejado) |
| Ambiente       | Docker Compose              |

## Arquitetura

Fluxo de uma requisição na v1 (ex.: `POST /api/tasks`):

```
curl :8080
 → nginx (container nginx)            repassa .php via FastCGI
 → PHP-FPM app:9000 → public/index.php
 → middleware do grupo api            RejectMalformedJson (400 se o JSON for ilegível)
 → routes/api.php                     POST /tasks → TaskController@store
 → StoreTaskRequest                   valida; se falhar, 422 e o controller nem roda
 → TaskController                     resolve o dono (owner()) e chama o service
 → TaskService                        regra de negócio, sem conhecer HTTP
 → Task (Eloquent) → PostgreSQL       INSERT; o banco gera o id
 → response()->json($task, 201)       casts aplicados (status string, due_date Y-m-d)
```

- **FormRequest**: valida os dados de entrada (`StoreTaskRequest`, `UpdateTaskRequest`).
- **Controller**: fino, só orquestra a requisição.
- **Service**: concentra a regra de negócio (`TaskService`).
- **Model**: Eloquent fala com o banco; não há camada de Repository na v1.

Planejado para quando a autenticação entrar: middleware Sanctum, Policy (cada usuário só acessa as próprias tarefas) e API Resource para padronizar o JSON.

## Modelo de dados

```
users 1 ──── N tasks
```

### Tabela `tasks`

| Coluna        | Tipo (PostgreSQL)              | Obrigatório | Observação                                       |
| ------------- | ------------------------------ | ----------- | ------------------------------------------------ |
| `id`          | `bigserial` (PK)               | sim         | gerado automaticamente                           |
| `user_id`     | `bigint` (FK → `users.id`)     | sim         | dono da tarefa; apagado em cascata com o usuário |
| `title`       | `varchar(255)`                 | sim         |                                                  |
| `description` | `text`                         | não         |                                                  |
| `status`      | `varchar(20)`                  | sim         | `pending` (padrão), `in_progress`, `done`        |
| `due_date`    | `date`                         | não         | prazo da tarefa                                  |
| `created_at`  | `timestamp`                    | —           | preenchido pelo Laravel                          |
| `updated_at`  | `timestamp`                    | —           | preenchido pelo Laravel                          |

Índice composto em `(user_id, status)` para a listagem "minhas tarefas por status".

## Como rodar

Pré-requisito: Docker Engine com o plugin Compose (no WSL2).

```bash
# 1. Variáveis de ambiente
cp .env.example .env

# 2. Subir os containers (app, nginx, db)
docker compose up -d --build

# 3. Dependências e chave da aplicação
docker compose exec app composer install
docker compose exec app php artisan key:generate

# 4. Criar as tabelas e os dados de exemplo
docker compose exec app php artisan migrate --seed
```

A API fica em `http://localhost:8080`.

O PostgreSQL fica exposto em `localhost:5433` (usuário, senha e banco definidos no `.env`), para acesso por um cliente como o DBeaver ou pelo `psql`:

```bash
docker compose exec db psql -U task_manager -d task_manager
```

## Comandos úteis

```bash
docker compose exec app php artisan migrate --pretend   # mostra o SQL sem executar
docker compose exec app php artisan migrate:status      # quais migrations já rodaram
docker compose exec app php artisan migrate:rollback    # desfaz o último lote
docker compose exec app php artisan db:seed             # dados de exemplo (pode rodar mais de uma vez)
docker compose exec app php artisan route:list --path=api  # rotas da API
docker compose exec app php artisan test                # roda os testes
```

## Endpoints

| Método | Rota         | Descrição        | Status |
| ------ | ------------ | ---------------- | ------ |
| GET    | `/api/tasks` | Listar tarefas   | 200    |
| POST   | `/api/tasks` | Criar tarefa     | 201 (422 se inválida) |
| GET    | `/api/tasks/{id}` | Consultar tarefa | 200 (404 se não existir) |
| PUT    | `/api/tasks/{id}` | Substituir tarefa | 200 (404 / 422) |
| PATCH  | `/api/tasks/{id}` | Alterar só os campos enviados | 200 (404 / 422) |
| DELETE | `/api/tasks/{id}` | Excluir tarefa    | 204 sem corpo (404 se não existir) |

```bash
curl -H "Accept: application/json" http://localhost:8080/api/tasks

curl -X POST -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"title":"Estudar Laravel","description":"Aprender arquitetura backend","status":"pending"}' \
  http://localhost:8080/api/tasks
```

Campos do POST: `title` (obrigatório, até 255), `description` (opcional), `status` (opcional: `pending`, `in_progress` ou `done`; padrão `pending`), `due_date` (opcional, formato `AAAA-MM-DD`). Campos fora dessa lista, como `user_id`, são ignorados.

### Formato dos erros

```jsonc
// 422 — validação
{ "message": "O campo título é obrigatório.", "errors": { "title": ["O campo título é obrigatório."] } }

// 404 — tarefa inexistente ou id não numérico (/api/tasks/abc)
{ "message": "Recurso não encontrado." }

// 405 — método não suportado na rota
{ "message": "Método HTTP não permitido nesta rota." }

// 400 — corpo que não é JSON válido
{ "message": "O corpo da requisição não é um JSON válido." }
```

## Testes

```bash
docker compose exec app php artisan test
```

- Testes de Feature em `tests/Feature/TaskApiTest.php`: listar, criar, validar (título, status, data), consultar, 404, substituir (PUT zera campos omitidos), PUT sem status, PATCH (só os campos enviados, `null` apaga, validação, 404), excluir e JSON malformado.
- Rodam em **SQLite em memória** (configurado no `phpunit.xml`) com `RefreshDatabase`: cada teste começa com o banco vazio e o PostgreSQL de desenvolvimento nunca é tocado.
- Dados falsos vêm das factories (`TaskFactory`, `UserFactory`). O `setUp()` cria o usuário fixo `test@example.com`, que o `TaskController::owner()` procura.
- **Limitação conhecida:** SQLite é mais permissivo que o PostgreSQL. Ex.: sem o `whereNumber('task')` na rota, `/api/tasks/abc` daria 500 no PostgreSQL (`invalid input syntax for type bigint`), mas 404 no SQLite — os testes não pegariam. Rodar os testes num PostgreSQL de teste seria mais fiel, porém mais lento.

## Docker

| Serviço | Imagem | Porta interna | Porta publicada | Papel |
| ------- | ------ | ------------- | --------------- | ----- |
| `nginx` | `nginx:1.27-alpine` | 80 | **8080** | recebe o HTTP e repassa o PHP |
| `app` | `task-manager-app` (`docker/php/Dockerfile`) | 9000 | — | PHP-FPM rodando o Laravel |
| `db` | `postgres:17-alpine` | 5432 | **5433** | banco de dados |

- Entre containers, os serviços se acham pelo nome (`DB_HOST=db`, `fastcgi_pass app:9000`) e pela porta **interna** — por isso `DB_PORT=5432`.
- O código entra no container por **bind mount** (`./:/var/www/html`): editou, o PHP já enxerga, sem rebuild.
- Os dados do banco ficam no volume nomeado `pgdata`.
- `restart: unless-stopped`: os containers voltam sozinhos quando o Docker Engine sobe (ex.: a VM do WSL2 desligou por inatividade), a menos que tenham sido parados com `stop`.
- O `.dockerignore` tira `.git`, `.env`, `vendor` etc. do contexto do build (o Dockerfile não copia código).

| Comando | Containers | Volume `pgdata` (dados) |
| ------- | ---------- | ----------------------- |
| `docker compose stop` | parados | mantido |
| `docker compose down` | removidos | **mantido** |
| `docker compose down -v` | removidos | **apagado** — refazer `migrate --seed` |

As variáveis `POSTGRES_*` (vindas do `.env`) só valem na primeira criação do volume: mudar a senha depois exige `down -v`.

## Decisões

- **Usuário fixo até existir autenticação.** A autenticação ficou fora da v1, mas a coluna `tasks.user_id` continua obrigatória. Por enquanto, todas as tarefas pertencem ao usuário `test@example.com`, criado pelo `DatabaseSeeder`. Quando o Sanctum entrar, o dono passa a ser `auth()->user()`.
- **Service só quando há regra.** O `TaskService` não conhece HTTP: recebe o dono e os dados já validados. Quem resolve o dono é o Controller (`TaskController::owner()`), então a troca do usuário fixo pela autenticação acontece só ali.
- **Mensagens de validação em português sem duplicar regras.** `APP_LOCALE=pt_BR` e as traduções ficam em `lang/pt_BR/validation.php` (uma mensagem por **regra** e um nome amigável por **campo**). Assim, qualquer FormRequest novo já sai em português sem repetir texto. Regras sem tradução caem no inglês.
- **`due_date` com formato fixo `Y-m-d`.** A regra `date` aceitava `05/12/2026` e gravava 12 de maio (leitura americana). Com `date_format:Y-m-d` não há ambiguidade.
- **PUT substitui, não altera parte.** No PUT, `title` e `status` são obrigatórios. `description` e `due_date` omitidos viram `null`. O `UpdateTaskRequest` estende o `StoreTaskRequest` e só muda a regra do `status`.
- **PATCH altera só o que vier.** O `PatchTaskRequest` usa `sometimes` em todas as regras: campo omitido não é validado nem alterado. Se vier, `title` e `status` não podem ser vazios; `description` e `due_date` aceitam `null`, que apaga o valor de propósito (omitir ≠ mandar `null`). O service tem um método próprio (`TaskService::update`), porque o `replace()` do PUT zera os campos omitidos. Corpo vazio (`{}`) responde 200 sem alterar nada.
- **Erros esperados x falhas inesperadas.** Não há `try/catch` nos Controllers. Erros esperados (400, 404, 405, 422) viram respostas JSON enxutas, só com `message`, mais `errors` no 422, configuradas em `bootstrap/app.php`. Falhas inesperadas (banco fora, bug) ficam com o tratamento padrão: são registradas em `storage/logs/laravel.log` e respondem 500. Com `APP_DEBUG=true` a resposta traz o trace, para desenvolver. Com `APP_DEBUG=false` (produção) responde só `"Server Error"`.
- **JSON malformado → 400.** O middleware `RejectMalformedJson` impede que um corpo ilegível seja lido como vazio e responda um 422 enganoso.
- **Rotas de API sem `install:api`.** O `routes/api.php` foi registrado manualmente em `bootstrap/app.php`. O comando `php artisan install:api` também instalaria o Sanctum, que ainda não é necessário.

## Progresso

- [x] Projeto Laravel 13 + Dockerfile PHP 8.4
- [x] Docker Compose com Nginx e PostgreSQL
- [x] Migration da tabela `tasks`
- [x] Model `Task` (enum `TaskStatus`) e relacionamento com `User`
- [x] Seeder com usuário fixo e tarefas de exemplo
- [x] `GET /api/tasks` (rota + `TaskController@index`)
- [x] Service Layer: avaliada na Fase 6 e criada só na Fase 7, junto com o POST (no GET seria só um repasse)
- [x] `POST /api/tasks` com FormRequest (`StoreTaskRequest`) e `TaskService`
- [x] Validação revisada: mensagens em português e formato de data fixo
- [x] `GET`, `PUT` e `DELETE /api/tasks/{id}` (CRUD completo)
- [x] Tratamento de erros: 400 para JSON malformado, 404 e 405 sem vazar detalhes internos, `due_date` como `AAAA-MM-DD`
- [x] Testes de feature (`TaskFactory` + `TaskApiTest`, SQLite em memória)
- [x] Docker revisado: `restart: unless-stopped`, `.dockerignore`, `APP_URL` na porta 8080
- [x] PATCH (atualização parcial: regras com `sometimes` e método próprio no service, sem zerar campos)
- [ ] Autenticação com Sanctum (fora da v1)
