<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Task Manager API",
 *     description="RESTful API для управления задачами, досками, подзадачами и комментариями",
 *     @OA\Contact(email="admin@taskmanager.com", name="API Support"),
 *     @OA\License(name="MIT", url="https://opensource.org/licenses/MIT")
 * )
 *
 * @OA\Server(url="/api", description="API Server")
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Введите токен полученный при логине"
 * )
 *
 * @OA\Tag(name="Auth", description="Аутентификация")
 * @OA\Tag(name="Boards", description="Управление досками")
 * @OA\Tag(name="Tasks", description="Управление задачами")
 * @OA\Tag(name="Subtasks", description="Управление подзадачами")
 * @OA\Tag(name="Comments", description="Комментарии к задачам")
 * @OA\Tag(name="Labels", description="Метки для задач")
 *
 * @OA\Schema(
 *     schema="Error",
 *     @OA\Property(property="message", type="string", example="Unauthenticated.")
 * )
 * @OA\Schema(
 *     schema="ValidationError",
 *     @OA\Property(property="message", type="string", example="The given data was invalid."),
 *     @OA\Property(property="errors", type="object")
 * )
 * @OA\Schema(
 *     schema="SuccessMessage",
 *     @OA\Property(property="message", type="string", example="Operation successful")
 * )
 */
class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;
}
