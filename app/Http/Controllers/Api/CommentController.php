<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Schema(
 *     schema="Comment",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="body", type="string", example="This is a comment"),
 *     @OA\Property(property="is_edited", type="boolean", example=false),
 *     @OA\Property(property="parent_id", type="integer", nullable=true),
 *     @OA\Property(property="replies_count", type="integer", example=2),
 *     @OA\Property(property="author", ref="#/components/schemas/User"),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 */
class CommentController extends Controller
{
    /**
     * @OA\Get(
     *     path="/comments",
     *     tags={"Comments"},
     *     summary="Список комментариев",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="task_id", in="query", description="ID задачи", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="root_only", in="query", description="Только корневые", @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=20)),
     *     @OA\Response(response=200, description="Список комментариев")
     * )
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Comment::query()
            ->whereHas('task.board', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->orWhereHas('members', fn($q) => $q->where('user_id', $request->user()->id));
            })
            ->with(['author'])
            ->withCount('replies');

        if ($request->filled('task_id')) {
            $query->where('task_id', $request->task_id);
        }
        if ($request->boolean('root_only')) {
            $query->whereNull('parent_id');
        }

        $query->latest();
        $perPage = min($request->get('per_page', 20), 100);

        return CommentResource::collection($query->paginate($perPage));
    }

    /**
     * @OA\Post(
     *     path="/comments",
     *     tags={"Comments"},
     *     summary="Создать комментарий",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"body", "task_id"},
     *         @OA\Property(property="body", type="string", example="My comment"),
     *         @OA\Property(property="task_id", type="integer", example=1),
     *         @OA\Property(property="parent_id", type="integer", nullable=true, description="ID родительского комментария для ответа")
     *     )),
     *     @OA\Response(response=201, description="Комментарий создан")
     * )
     */
    public function store(CommentRequest $request): JsonResponse
    {
        $this->authorizeTaskAccess($request, $request->task_id);

        $comment = Comment::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Comment created successfully',
            'data' => new CommentResource($comment->load('author')),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/comments/{id}",
     *     tags={"Comments"},
     *     summary="Получить комментарий",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Данные комментария")
     * )
     */
    public function show(Request $request, Comment $comment): CommentResource
    {
        $this->authorizeCommentAccess($request, $comment);

        return new CommentResource(
            $comment->load(['author', 'task', 'replies.author'])
                    ->loadCount('replies')
        );
    }

    /**
     * @OA\Put(
     *     path="/comments/{id}",
     *     tags={"Comments"},
     *     summary="Редактировать комментарий",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"body"},
     *         @OA\Property(property="body", type="string", example="Updated comment")
     *     )),
     *     @OA\Response(response=200, description="Комментарий обновлен"),
     *     @OA\Response(response=403, description="Можно редактировать только свои комментарии")
     * )
     */
    public function update(Request $request, Comment $comment): JsonResponse
    {
        $this->authorizeCommentAccess($request, $comment);

        if (!$comment->isAuthor($request->user())) {
            abort(403, 'You can only edit your own comments');
        }

        $request->validate(['body' => ['required', 'string', 'max:10000']]);

        $comment->edit($request->body);

        return response()->json([
            'message' => 'Comment updated successfully',
            'data' => new CommentResource($comment),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/comments/{id}",
     *     tags={"Comments"},
     *     summary="Удалить комментарий",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Комментарий удален")
     * )
     */
    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        $this->authorizeCommentAccess($request, $comment);

        if (!$comment->isAuthor($request->user()) && !$comment->task->board->isOwner($request->user())) {
            abort(403, 'You cannot delete this comment');
        }

        $comment->delete();

        return response()->json(['message' => 'Comment deleted successfully']);
    }

    /**
     * @OA\Get(
     *     path="/comments/{id}/replies",
     *     tags={"Comments"},
     *     summary="Получить ответы на комментарий",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Список ответов")
     * )
     */
    public function replies(Request $request, Comment $comment): AnonymousResourceCollection
    {
        $this->authorizeCommentAccess($request, $comment);

        $replies = $comment->replies()
            ->with('author')
            ->withCount('replies')
            ->latest()
            ->paginate(20);

        return CommentResource::collection($replies);
    }

    private function authorizeTaskAccess(Request $request, int $taskId): void
    {
        $task = Task::with('board')->findOrFail($taskId);
        if (!$task->board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this task');
        }
    }

    private function authorizeCommentAccess(Request $request, Comment $comment): void
    {
        if (!$comment->task->board->hasAccess($request->user())) {
            abort(403, 'You do not have access to this comment');
        }
    }
}
