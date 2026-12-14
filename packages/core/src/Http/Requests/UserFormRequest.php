<?php

namespace AdminFlow\Core\Http\Requests;

use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Http\Responses\HtmxResponse;
use AdminFlow\Core\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class UserFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');
        return $user instanceof User ? Gate::allows('update', $user) : Gate::allows('create', User::class);
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        if ($this->routeIs('admin.users.reset-password')) {
            return ['password' => ['required', 'string', 'min:8', 'confirmed']];
        }

        $user = $this->route('user');
        $unique = Rule::unique('adminflow_users', 'email');
        if ($user instanceof User) {
            $unique->ignore($user);
        }

        $rules = [
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255', $unique],
            'role' => ['required', 'string', Rule::enum(Role::class)],
        ];
        if ($user instanceof User) {
            array_unshift($rules['role'], 'sometimes');
            return $rules;
        }

        $rules['password'] = ['required', 'string', 'min:8'];
        $rules['is_active'] = ['nullable', 'boolean'];
        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $reset = $this->routeIs('admin.users.reset-password');
        return [
            'name.required' => '请输入成员姓名',
            'name.max' => '成员姓名长度不得超过 50 个字符',
            'email.required' => '请输入登录邮箱',
            'email.email' => '邮箱格式不符合规范',
            'email.unique' => '该邮箱已被其他成员占用',
            'password.required' => $reset ? '请输入新密码' : '请输入初始密码',
            'password.min' => $reset ? '新密码长度至少需要 8 位，须包含英文字母与数字' : '新密码长度至少需要 8 位',
            'password.confirmed' => '两次输入的新密码不一致，请重新核对',
            'role.required' => '请分配预设角色',
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException($this->formError(new ValidationException($validator)));
    }

    public function formError(ValidationException $exception): Response
    {
        if (!$this->isHtmx()) {
            throw $exception;
        }

        $form = match ($this->route()->getName()) {
            'admin.users.store' => 'create',
            'admin.users.update' => 'edit',
            'admin.users.reset-password' => 'reset-password',
        };

        return HtmxResponse::validation(
            "adminflow-core::users.partials.{$form}-form",
            ['roles' => Role::cases(), 'user' => $this->route('user')],
            $exception,
            $this,
        );
    }
}
