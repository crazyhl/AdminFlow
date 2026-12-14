<?php

namespace AdminFlow\Core\Http\Controllers;

use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Http\Requests\UserFormRequest;
use AdminFlow\Core\Http\Responses\HtmxResponse;
use AdminFlow\Core\Models\User;
use AdminFlow\Core\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

final class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    /**
     * 用户管理列表页（支持关键字搜索与筛选）
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = [];
        foreach (['search', 'role', 'is_active'] as $field) {
            $value = $request->query($field);
            $filters[$field] = is_string($value) ? $value : '';
        }
        $currentLayout = $request->query('layout') === 'a' ? 'a' : 'b';
        $users = $this->userService->paginate($filters)->appends($filters + ['layout' => $currentLayout]);
        $roles = Role::cases();
        $data = compact('users', 'roles', 'filters', 'currentLayout');
        if ($request->isHtmxPartial()) {
            return view('adminflow-core::users.partials.table', $data);
        }

        return view('adminflow-core::users.index', $data + ['stats' => $this->userService->getStatistics()]);
    }

    public function store(UserFormRequest $request): Response|RedirectResponse|JsonResponse
    {
        return $this->submit($request, function () use ($request): string {
            $data = $request->validated();
            $data['is_active'] = $request->boolean('is_active');
            $user = $this->userService->create($data, Auth::guard('admin')->user());
            return "成员「{$user->name}」已成功创建";
        });
    }

    public function update(UserFormRequest $request, User $user): Response|RedirectResponse|JsonResponse
    {
        return $this->submit($request, function () use ($request, $user): string {
            $data = $request->validated();
            $role = $data['role'] ?? null;
            unset($data['role']);
            if ($role !== null && $role !== $user->role->value) {
                Gate::authorize('assignRole', $user);
                $data['role'] = $role;
            }
            $this->userService->update($user, $data, Auth::guard('admin')->user());
            return "成员「{$user->name}」资料已更新";
        });
    }

    public function resetPassword(UserFormRequest $request, User $user): Response|RedirectResponse|JsonResponse
    {
        return $this->submit($request, function () use ($request, $user): string {
            $this->userService->resetPassword($user, $request->validated('password'), Auth::guard('admin')->user());
            return "成员「{$user->name}」的密码已重置";
        });
    }

    /** @param callable(): string $operation */
    private function submit(UserFormRequest $request, callable $operation): Response|RedirectResponse|JsonResponse
    {
        try {
            $message = $operation();
        } catch (ValidationException $e) {
            return $request->formError($e);
        } catch (InvalidArgumentException $e) {
            $field = $request->routeIs('admin.users.update') ? 'email' : 'password';
            return $request->formError(ValidationException::withMessages([$field => [$e->getMessage()]]));
        }

        if ($request->isHtmx()) {
            return HtmxResponse::success($message);
        }
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        $redirect = $request->routeIs('admin.users.reset-password')
            ? redirect()->back()
            : redirect()->route('admin.users.index');
        return $redirect->with('success', $message);
    }

    /**
     * 切换成员启用/停用状态
     */
    public function toggleActive(User $user): RedirectResponse
    {
        Gate::authorize('toggleStatus', $user);

        /** @var User|null $actor */
        $actor = Auth::guard('admin')->user();

        try {
            $updated = $this->userService->toggleActive($user, $actor);
            $statusText = $updated->is_active ? '已启用' : '已停用';

            return redirect()->back()->with('success', "成员「{$user->name}」状态{$statusText}");
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * 删除成员账号
     */
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        /** @var User|null $actor */
        $actor = Auth::guard('admin')->user();

        try {
            $name = $user->name;
            $this->userService->delete($user, $actor);

            return redirect()->route('admin.users.index')->with('success', "成员「{$name}」账号已删除");
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
