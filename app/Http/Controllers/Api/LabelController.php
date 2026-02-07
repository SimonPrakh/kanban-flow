<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LabelRequest;
use App\Http\Resources\LabelResource;
use App\Models\Board;
use App\Models\Label;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Schema(
 *     schema="Label",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Bug"),
 *     @OA\Property(property="color", type="string", example="#EF4444"),
 *     @OA\Property(property="board_id", type="integer", example=1),
 *     @OA\Property(property="tasks_count", type="integer", example=5),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 */
class LabelController extends Controller
{
    /**
     * @OA\Get(
     *     path="/labels",
     *     tags={"Labels"},
     *     summary="Список меток",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="board_id", in="query", description="ID доски", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search", in="query", description="Поиск по названию", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=50)),
     *     @OA\Response(response=200, description="Список меток")
     * )
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Label::query()
            ->whereHas('board', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->orWhereHas('members', fn($q) => $q->where('user_id', $request->user()->id));
            })
            ->withCount('tasks');

        if ($request->filled('board_id')) {
            $query->where('board_id', $request->board_id);
        }
        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $query->orderBy('name', 'asc');
        $perPage = min($request->get('per_page', 50), 100);

        return LabelResource::collection($query->paginate($perPage));
    }

    /**
     * @OA\Post(
     *     path="/labels",
     *     tags={"Labels"},
     *     summary="Создать метку",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name", "board_id"},
     *         @OA\Property(property="name", type="string", example="Feature"),
     *         @OA\Property(property="color", type="string", example="#10B981"),
     *         @OA\Property(property="board_id", type="integer", example=1)
     *     )),
     *     @OA\Response(response=201, description="Метка создана")
     * )
     */
    public function store(LabelRequest $request): JsonResponse
    {
        $this->authorizeBoardAccess($request, $request->board_id);

        $label = Label::create($request->validated());

        return response()->json([
            'message' => 'Label created successfully',
            'data' => new LabelResource($label),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/labels/{id}",
     *     tags={"Labels"},
     *     summary="Получить метку",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Данные метки")
     * )
     */
    public function show(Request $request, Label $label): LabelResource
    {
        $this->authorizeLabelAccess($request, $label);

        return new LabelResource($label->loadCount('tasks'));
    }

    /**
     * @OA\Put(
     *     path="/labels/{id}",
     *     tags={"Labels"},
     *     summary="Обновить метку",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="color", type="string")
     *     )),
     *     @OA\Response(response=200, description="Метка обновлена")
     * )
     */
    public function update(LabelRequest $request, Label $label): JsonResponse
    {
        $this->authorizeLabelAccess($request, $label);

        $label->update($request->only(['name', 'color']));

        return response()->json([
            'message' => 'Label updated successfully',
            'data' => new LabelResource($label),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/labels/{id}",
     *     tags={"Labels"},
     *     summary="Удалить метку",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Метка удалена")
     * )
     */
    public function destroy(Request $request, Label $label): JsonResponse
    {
        $this->authorizeLabelAccess($request, $label);

        $label->delete();

        return response()->json(['message' => 'Label deleted successfully']);
    }

    private function authorizeBoardAccess(Request $request, int $boardId): void
    {
        $board = Board::findOrFail($boardId);
        if (!$board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this board');
        }
    }

    private function authorizeLabelAccess(Request $request, Label $label): void
    {
        if (!$label->board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this label');
        }
    }
}
