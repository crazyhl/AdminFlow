<x-admin::delete-dialog id="media-delete-{{ $image->id }}"
    :action="route('admin.cms.media.destroy', ['image' => $image->id])"
    title="确认删除图片？"
    :message="'「' . e($image->original_name) . '」的公开链接将失效。' .
        ($referenceCount ? '当前有 ' . $referenceCount . ' 篇内容引用此图片。' : '未发现站内引用，外部页面仍可能使用此链接。')"
    confirm-text="确认删除" />
