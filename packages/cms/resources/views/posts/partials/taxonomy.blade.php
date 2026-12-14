    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="post-category" class="block mb-1 text-xs font-medium">主分类</label>
        @include('adminflow-cms::components.select', [
            'id' => 'post-category', 'name' => 'category_id', 'placeholder' => '未分类',
            'options' => $categories->pluck('name', 'id')->all(), 'selected' => old('category_id', $post->category_id),
        ])
    </div>
    <div>
        <label for="post-tags" class="block mb-1 text-xs font-medium">标签</label>
        <input type="hidden" name="clear_tags" value="1">
        @include('adminflow-cms::components.select', [
            'id' => 'post-tags', 'name' => 'tag_ids[]', 'placeholder' => '选择标签',
            'options' => $tags->pluck('name', 'id')->all(), 'multiple' => true,
            'selected' => old('tag_ids', old('clear_tags') ? [] : ($post->exists ? $post->tags->modelKeys() : [])),
        ])
    </div>
</div>
