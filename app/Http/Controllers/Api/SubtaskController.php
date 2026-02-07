<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubtaskRequest;
use App\Http\Resources\SubtaskResource;
use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Schema(
 *     schema="Subtask",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="title", type="string", example="Review code"),
 *     @OA\Property(property="is_completed", type="boolean", example=false),
 *     @OA\Property(property="position", type="integer", example=0),
 *     @OA\Property(property="completed_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="author", ref="#/components/schemas/User"),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 */
class SubtaskController extends Controller
{
    /**
     * @OA\Get(
     *     path="/subtasks",
     *     tags={"Subtasks"},
     *     summary="Список подзадач",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="task_id", in="query", description="ID задачи", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="completed", in="query", description="Фильтр по выполненным", @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=50)),
     *     @OA\Response(response=200, description="Список подзадач")
     * )
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Subtask::query()
            ->whereHas('task.board', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->orWhereHas('members', fn($q) => $q->where('user_id', $request->user()->id));
            })
            ->with(['author']);

        if ($request->filled('task_id')) {
            $query->where('task_id', $request->task_id);
        }
        if ($request->has('completed')) {
            $query->where('is_completed', $request->boolean('completed'));
        }

        $query->orderBy('position', 'asc');
        $perPage = min($request->get('per_page', 50), 100);

        return SubtaskResource::collection($query->paginate($perPage));
    }

    /**
     * @OA\Post(
     *     path="/subtasks",
     *     tags={"Subtasks"},
     *     summary="Создать подзадачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"title", "task_id"},
     *         @OA\Property(property="title", type="string", example="New subtask"),
     *         @OA\Property(property="task_id", type="integer", example=1),
     *         @OA\Property(property="position", type="integer", example=0)
     *     )),
     *     @OA\Response(response=201, description="Подзадача создана")
     * )
     */
    public function store(SubtaskRequest $request): JsonResponse
    {
        $this->authorizeTaskAccess($request, $request->task_id);

        $subtask = Subtask::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Subtask created successfully',
            'data' => new SubtaskResource($subtask->load('author')),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/subtasks/{id}",
     *     tags={"Subtasks"},
     *     summary="Получить подзадачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Данные подзадачи")
     * )
     */
    public function show(Request $request, Subtask $subtask): SubtaskResource
    {
        $this->authorizeSubtaskAccess($request, $subtask);

        return new SubtaskResource($subtask->load(['task', 'author']));
    }

    /**
     * @OA\Put(
     *     path="/subtasks/{id}",
     *     tags={"Subtasks"},
     *     summary="Обновить подзадачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="title", type="string"),
     *         @OA\Property(property="is_completed", type="boolean"),
     *         @OA\Property(property="position", type="integer")
     *     )),
     *     @OA\Response(response=200, description="Подзадача обновлена")
     * )
     */
    public function update(SubtaskRequest $request, Subtask $subtask): JsonResponse
    {
        $this->authorizeSubtaskAccess($request, $subtask);

        $subtask->update($request->validated());

        return response()->json([
            'message' => 'Subtask updated successfully',
            'data' => new SubtaskResource($subtask),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/subtasks/{id}",
     *     tags={"Subtasks"},
     *     summary="Удалить подзадачу",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Подзадача удалена")
     * )
     */
    public function destroy(Request $request, Subtask $subtask): JsonResponse
    {
        $this->authorizeSubtaskAccess($request, $subtask);

        $subtask->delete();

        return response()->json(['message' => 'Subtask deleted successfully']);
    }

    /**
     * @OA\Post(
     *     path="/subtasks/{id}/toggle",
     *     tags={"Subtasks"},
     *     summary="Переключить статус подзадачи",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Статус изменен")
     * )
     */
    public function toggle(Request $request, Subtask $subtask): JsonResponse
    {
        $this->authorizeSubtaskAccess($request, $subtask);

        $subtask->toggle();

        return response()->json([
            'message' => $subtask->is_completed ? 'Subtask completed' : 'Subtask reopened',
            'data' => new SubtaskResource($subtask),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/subtasks/reorder",
     *     tags={"Subtasks"},
     *     summary="Изменить порядок подзадач",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="subtasks", type="array", @OA\Items(
     *             @OA\Property(property="id", type="integer"),
     *             @OA\Property(property="position", type="integer")
     *         ))
     *     )),
     *     @OA\Response(response=200, description="Порядок изменен")
     * )
     */
    public function reorder(Request $request): JsonResponse
    {
        $request->validate([
            'subtasks' => ['required', 'array'],
            'subtasks.*.id' => ['required', 'exists:subtasks,id'],
            'subtasks.*.position' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($request->subtasks as $item) {
            Subtask::where('id', $item['id'])->update(['position' => $item['position']]);
        }

        return response()->json(['message' => 'Subtasks reordered successfully']);
    }

    private function authorizeTaskAccess(Request $request, int $taskId): void
    {
        $task = Task::with('board')->findOrFail($taskId);
        if (!$task->board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this task');
        }
    }

    private function authorizeSubtaskAccess(Request $request, Subtask $subtask): void
    {
        if (!$subtask->task->board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this subtask');
        }
    }
}
