<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BoardRequest;
use App\Http\Resources\BoardResource;
use App\Models\Board;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Schema(
 *     schema="Board",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Project Alpha"),
 *     @OA\Property(property="description", type="string", nullable=true, example="Main project board"),
 *     @OA\Property(property="color", type="string", example="#3B82F6"),
 *     @OA\Property(property="is_archived", type="boolean", example=false),
 *     @OA\Property(property="position", type="integer", example=0),
 *     @OA\Property(property="tasks_count", type="integer", example=15),
 *     @OA\Property(property="members_count", type="integer", example=5),
 *     @OA\Property(property="owner", ref="#/components/schemas/User"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class BoardController extends Controller
{
    /**
     * @OA\Get(
     *     path="/boards",
     *     tags={"Boards"},
     *     summary="Список досок",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="archived", in="query", description="Фильтр по архивным", @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="search", in="query", description="Поиск по названию", @OA\Schema(type="string")),
     *     @OA\Parameter(name="sort", in="query", description="Поле сортировки", @OA\Schema(type="string", enum={"position", "name", "created_at"})),
     *     @OA\Parameter(name="direction", in="query", description="Направление сортировки", @OA\Schema(type="string", enum={"asc", "desc"})),
     *     @OA\Parameter(name="per_page", in="query", description="Элементов на страницу (max 100)", @OA\Schema(type="integer", default=15)),
     *     @OA\Response(response=200, description="Список досок", @OA\JsonContent(type="object",
     *         @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Board"))
     *     )),
     *     @OA\Response(response=401, description="Не авторизован")
     * )
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Board::query()
            ->where(function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->orWhereHas('members', fn($q) => $q->where('user_id', $request->user()->id));
            })
            ->withCount(['tasks', 'members']);

        if ($request->has('archived')) {
            $query->where('is_archived', $request->boolean('archived'));
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $sortField = $request->get('sort', 'position');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = min($request->get('per_page', 15), 100);

        return BoardResource::collection($query->paginate($perPage));
    }

    /**
     * @OA\Post(
     *     path="/boards",
     *     tags={"Boards"},
     *     summary="Создать доску",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name"},
     *         @OA\Property(property="name", type="string", example="New Board"),
     *         @OA\Property(property="description", type="string", example="Board description"),
     *         @OA\Property(property="color", type="string", example="#3B82F6")
     *     )),
     *     @OA\Response(response=201, description="Доска создана", @OA\JsonContent(
     *         @OA\Property(property="message", type="string"),
     *         @OA\Property(property="data", ref="#/components/schemas/Board")
     *     )),
     *     @OA\Response(response=422, description="Ошибка валидации")
     * )
     */
    public function store(BoardRequest $request): JsonResponse
    {
        $board = Board::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Board created successfully',
            'data' => new BoardResource($board->load('owner')),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/boards/{id}",
     *     tags={"Boards"},
     *     summary="Получить доску",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Данные доски", @OA\JsonContent(ref="#/components/schemas/Board")),
     *     @OA\Response(response=403, description="Нет доступа"),
     *     @OA\Response(response=404, description="Не найдено")
     * )
     */
    public function show(Request $request, Board $board): BoardResource
    {
        $this->authorizeBoard($request, $board);

        return new BoardResource(
            $board->load(['owner', 'members', 'tasks.assignee', 'labels'])
                  ->loadCount(['tasks', 'members'])
        );
    }

    /**
     * @OA\Put(
     *     path="/boards/{id}",
     *     tags={"Boards"},
     *     summary="Обновить доску",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="description", type="string"),
     *         @OA\Property(property="color", type="string"),
     *         @OA\Property(property="is_archived", type="boolean")
     *     )),
     *     @OA\Response(response=200, description="Доска обновлена"),
     *     @OA\Response(response=403, description="Нет доступа")
     * )
     */
    public function update(BoardRequest $request, Board $board): JsonResponse
    {
        $this->authorizeBoard($request, $board, true);

        $board->update($request->validated());

        return response()->json([
            'message' => 'Board updated successfully',
            'data' => new BoardResource($board),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/boards/{id}",
     *     tags={"Boards"},
     *     summary="Удалить доску",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Доска удалена"),
     *     @OA\Response(response=403, description="Нет доступа")
     * )
     */
    public function destroy(Request $request, Board $board): JsonResponse
    {
        $this->authorizeBoard($request, $board, true);

        $board->delete();

        return response()->json(['message' => 'Board deleted successfully']);
    }

    /**
     * @OA\Post(
     *     path="/boards/{id}/members",
     *     tags={"Boards"},
     *     summary="Добавить участника",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"user_id"},
     *         @OA\Property(property="user_id", type="integer", example=2),
     *         @OA\Property(property="role", type="string", enum={"viewer", "member", "admin"}, example="member")
     *     )),
     *     @OA\Response(response=200, description="Участник добавлен"),
     *     @OA\Response(response=403, description="Нет доступа")
     * )
     */
    public function addMember(Request $request, Board $board): JsonResponse
    {
        $this->authorizeBoard($request, $board, true);

        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role' => ['in:viewer,member,admin'],
        ]);

        $board->members()->syncWithoutDetaching([
            $request->user_id => ['role' => $request->get('role', 'member')],
        ]);

        return response()->json(['message' => 'Member added successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/boards/{id}/members/{user}",
     *     tags={"Boards"},
     *     summary="Удалить участника",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Участник удален"),
     *     @OA\Response(response=403, description="Нет доступа")
     * )
     */
    public function removeMember(Request $request, Board $board, int $userId): JsonResponse
    {
        $this->authorizeBoard($request, $board, true);

        $board->members()->detach($userId);

        return response()->json(['message' => 'Member removed successfully']);
    }

    private function authorizeBoard(Request $request, Board $board, bool $requireOwner = false): void
    {
        if ($requireOwner && !$board->isOwner($request->user())) {
            abort(403, 'You are not the owner of this board');
        }

        if (!$board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this board');
        }
    }
}
