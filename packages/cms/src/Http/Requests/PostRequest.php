<?php

namespace AdminFlow\CMS\Http\Requests;

use AdminFlow\CMS\Enums\PostStatus;
use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\TaxonomyTerm;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class PostRequest extends FormRequest
{
    /**
     * 判断用户是否有权限发起此请求
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 验证规则
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $post = $this->route('post');
        $postId = is_object($post) ? $post->id : $post;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('cms_posts', 'slug')->ignore($postId),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists(TaxonomyTerm::class, 'id')->where('kind', TaxonomyTerm::CATEGORY),
            ],
            'tag_ids' => ['sometimes', 'array', 'list', 'max:100'],
            'tag_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists(TaxonomyTerm::class, 'id')->where('kind', TaxonomyTerm::TAG),
            ],
            'clear_tags' => ['sometimes', 'boolean'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:250'],
            'body_markdown' => ['required', 'string'],
            'cover_image_url' => ['nullable', 'string', 'max:255'],
            'cover_media_id' => ['nullable', 'uuid', 'exists:cms_media,id'],
            'cover_focus_x' => ['nullable', 'integer', 'between:0,100'],
            'cover_focus_y' => ['nullable', 'integer', 'between:0,100'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'remove_cover' => ['nullable', 'boolean'],
            'type' => ['required', Rule::enum(PostType::class)],
            'status' => ['required', Rule::enum(PostStatus::class)],
            'published_at' => ['nullable', 'date'],
            'is_pinned' => ['nullable', 'boolean'],
            'allow_comments' => ['nullable', 'boolean'],
            'lock_version' => $this->isMethod('POST') && !$postId ? ['nullable', 'integer'] : ['required', 'integer'],
        ];
    }

    /**
     * 自定义验证消息
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => '所选分类已不可用，请重新选择。',
            'tag_ids.*.exists' => '所选标签已不可用，请重新选择。',
            'title.required' => '文章标题不能为空',
            'title.max' => '文章标题不能超过 255 个字符',
            'seo_title.max' => 'SEO 标题不能超过 120 个字符',
            'seo_description.max' => 'SEO 描述不能超过 250 个字符',
            'slug.unique' => '该固定链接已存在，请更换',
            'cover_image_url.max' => '封面图片链接不能超过 255 个字符',
            'cover_media_id.uuid' => '封面媒体标识格式不正确。',
            'cover_media_id.exists' => '所选封面图片已不可用，请重新选择。',
            'cover_focus_x.between' => '封面横向焦点必须在 0–100 之间。',
            'cover_focus_y.between' => '封面纵向焦点必须在 0–100 之间。',
            'cover_alt.max' => '封面替代文本不能超过 255 个字符。',
            'body_markdown.required' => 'Markdown 正文不能为空',
            'lock_version.required' => '缺少版本号，无法进行并发安全校验',
            'type.required' => '内容类型必须指定',
            'status.required' => '发布状态必须指定',
            'published_at.date' => '发布时间格式不正确',
        ];
    }

    /**
     * 处理验证失败：针对 HTMX 异步请求返回局部错误卡片及全局 Toast
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->isHtmx()) {
            $view = view('adminflow-cms::posts.partials.alert-errors', [
                'errors' => $validator->errors()->all(),
            ])->render();

            $firstError = $validator->errors()->first();

            throw new HttpResponseException(response($view, Response::HTTP_UNPROCESSABLE_ENTITY)->header(
                'HX-Trigger',
                (string) json_encode([
                    'showToast' => [
                        'message' => $firstError ?? '表单校验未通过，请检查错误提示',
                        'type' => 'error',
                    ],
                ], JSON_THROW_ON_ERROR),
            ));
        }

        parent::failedValidation($validator);
    }
}
