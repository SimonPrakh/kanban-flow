<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Board;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Schema(
 *     schema="Task",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="title", type="string", example="Implement feature"),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="status", type="string", enum={"todo", "in_progress", "review", "done"}, example="todo"),
 *     @OA\Property(property="priority", type="string", enum={"low", "medium", "high", "urgent"}, example="medium"),
 *     @OA\Property(property="due_date", type="string", format="date", nullable=true, example="2024-12-31"),
 *     @OA\Property(property="position", type="integer", example=0),
 *     @OA\Property(property="estimated_hours", type="integer", nullable=true, example=8),
 *     @OA\Property(property="is_completed", type="boolean", example=false),
 *     @OA\Property(property="is_overdue", type="boolean", example=false),
 *     @OA\Property(property="progress", type="integer", example=50),
 *     @OA\Property(property="subtasks_count", type="integer", example=5),
 *     @OA\Property(property="comments_count", type="integer", example=3),
 *     @OA\Property(property="author", ref="#/components/schemas/User"),
 *     @OA\Property(property="assignee", ref="#/components/schemas/User", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 */
class TaskController extends Controller
{
    /**
     * @OA\Get(
     *     path="/tasks",
     *     tags={"Tasks"},
     *     summary="Список задач",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="board_id", in="query", description="ID доски", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", description="Статус", @OA\Schema(type="string", enum={"todo", "in_progress", "review", "done"})),
     *     @OA\Parameter(name="priority", in="query", description="Приоритет", @OA\Schema(type="string", enum={"low", "medium", "high", "urgent"})),
     *     @OA\Parameter(name="assignee_id", in="query", description="ID исполнителя", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="my_tasks", in="query", description="Только мои задачи", @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="overdue", in="query", description="Только просроченные", @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="upcoming", in="query", description="Предстоящие за N дней", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search", in="query", description="Поиск", @OA\Schema(type="string")),
     *     @OA\Parameter(name="labels", in="query", description="ID меток через запятую", @OA\Schema(type="string")),
     *     @OA\Parameter(name="sort", in="query", @OA\Schema(type="string", enum={"position", "due_date", "priority", "created_at"})),
     *     @OA\Parameter(name="direction", in="query", @OA\Schema(type="string", enum={"asc", "desc"})),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=15)),
     *     @OA\Response(response=200, description="Список задач", @OA\JsonContent(type="object",
     *         @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Task"))
     *     ))
     * )
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Task::query()
            ->whereHas('board', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->orWhereHas('members', fn($q) => $q->where('user_id', $request->user()->id));
            })
            ->with(['author', 'assignee', 'labels'])
            ->withCount(['subtasks', 'comments']);

        if ($request->filled('board_id')) {
            $query->where('board_id', $request->board_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('assignee_id')) {
            $query->where('assignee_id', $request->assignee_id);
        }
        if ($request->boolean('my_tasks')) {
            $query->where('assignee_id', $request->user()->id);
        }
        if ($request->boolean('overdue')) {
            $query->overdue();
        }
        if ($request->filled('upcoming')) {
            $query->upcoming((int) $request->upcoming);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($request->filled('labels')) {
            $labelIds = explode(',', $request->labels);
            $query->whereHas('labels', fn($q) => $q->whereIn('labels.id', $labelIds));
        }

        $sortField = $request->get('sort', 'position');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = min($request->get('per_page', 15), 100);

        return TaskResource::collection($query->paginate($perPage));
    }

    /**
     * @OA\Post(
     *     path="/tasks",
     *     tags={"Tasks"},
     *     summary="Создать задачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"title", "board_id"},
     *         @OA\Property(property="title", type="string", example="New task"),
     *         @OA\Property(property="description", type="string"),
     *         @OA\Property(property="board_id", type="integer", example=1),
     *         @OA\Property(property="assignee_id", type="integer"),
     *         @OA\Property(property="status", type="string", enum={"todo", "in_progress", "review", "done"}),
     *         @OA\Property(property="priority", type="string", enum={"low", "medium", "high", "urgent"}),
     *         @OA\Property(property="due_date", type="string", format="date"),
     *         @OA\Property(property="estimated_hours", type="integer"),
     *         @OA\Property(property="labels", type="array", @OA\Items(type="integer"))
     *     )),
     *     @OA\Response(response=201, description="Задача создана"),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function store(TaskRequest $request): JsonResponse
    {
        $this->authorizeBoardAccess($request, $request->board_id);

        $task = Task::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        if ($request->has('labels')) {
            $task->labels()->sync($request->labels);
        }

        return response()->json([
            'message' => 'Task created successfully',
            'data' => new TaskResource($task->load(['author', 'assignee', 'labels'])),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/tasks/{id}",
     *     tags={"Tasks"},
     *     summary="Получить задачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Данные задачи", @OA\JsonContent(ref="#/components/schemas/Task")),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function show(Request $request, Task $task): TaskResource
    {
        $this->authorizeTaskAccess($request, $task);

        return new TaskResource(
            $task->load([
                'board', 'author', 'assignee',
                'subtasks.author', 'comments.author.roles', 'labels',
            ])->loadCount(['subtasks', 'comments'])
        );
    }

    /**
     * @OA\Put(
     *     path="/tasks/{id}",
     *     tags={"Tasks"},
     *     summary="Обновить задачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="title", type="string"),
     *         @OA\Property(property="description", type="string"),
     *         @OA\Property(property="status", type="string"),
     *         @OA\Property(property="priority", type="string"),
     *         @OA\Property(property="due_date", type="string", format="date"),
     *         @OA\Property(property="assignee_id", type="integer"),
     *         @OA\Property(property="labels", type="array", @OA\Items(type="integer"))
     *     )),
     *     @OA\Response(response=200, description="Задача обновлена")
     * )
     */
    public function update(TaskRequest $request, Task $task): JsonResponse
    {
        $this->authorizeTaskAccess($request, $task);

        $task->update($request->validated());

        if ($request->has('labels')) {
            $task->labels()->sync($request->labels);
        }

        return response()->json([
            'message' => 'Task updated successfully',
            'data' => new TaskResource($task->load(['author', 'assignee', 'labels'])),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/tasks/{id}",
     *     tags={"Tasks"},
     *     summary="Удалить задачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Задача удалена")
     * )
     */
    public function destroy(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTaskAccess($request, $task);

        $task->delete();

        return response()->json(['message' => 'Task deleted successfully']);
    }

    /**
     * @OA\Post(
     *     path="/tasks/{id}/complete",
     *     tags={"Tasks"},
     *     summary="Завершить задачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Задача завершена")
     * )
     */
    public function complete(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTaskAccess($request, $task);

        $task->complete();

        return response()->json([
            'message' => 'Task completed successfully',
            'data' => new TaskResource($task),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/tasks/{id}/reopen",
     *     tags={"Tasks"},
     *     summary="Переоткрыть задачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Задача переоткрыта")
     * )
     */
    public function reopen(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTaskAccess($request, $task);

        $task->reopen();

        return response()->json([
            'message' => 'Task reopened successfully',
            'data' => new TaskResource($task),
        ]);
    }

    private function authorizeBoardAccess(Request $request, int $boardId): void
    {
        $board = Board::findOrFail($boardId);
        if (!$board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this board');
        }
    }

    private function authorizeTaskAccess(Request $request, Task $task): void
    {
        if (!$task->board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this task');
        }
    }
}
