<section id="comments-panel" class="space-y-5">
    <div hidden hx-get="{{ url()->full() }}" hx-trigger="commentsRefresh from:body"
         hx-target="#comments-panel" hx-swap="outerHTML" hx-replace-url="true"></div>

    <x-admin::page-header title="评论审核" description="审核访客评论、标记垃圾、保留删除占位并管理博主回复。">
        <x-slot:actions>
            <a href="{{ route('admin.cms.comments.index') }}" class="inline-flex h-8 items-center px-3 rounded-lg border border-stone-200 dark:border-stone-700 text-xs font-medium">刷新</a>
        </x-slot:actions>
    </x-admin::page-header>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-6 py-4 border-y border-stone-200/60 dark:border-stone-800">
        <div><div class="text-xs text-stone-400">待审核</div><div class="text-2xl font-serif-nordic font-bold text-amber-700 dark:text-amber-400">{{ $statistics['pending'] }}</div></div>
        <div><div class="text-xs text-stone-400">已通过</div><div class="text-2xl font-serif-nordic font-bold text-emerald-700 dark:text-emerald-400">{{ $statistics['approved'] }}</div></div>
        <div><div class="text-xs text-stone-400">垃圾评论</div><div class="text-2xl font-serif-nordic font-bold text-rose-700 dark:text-rose-400">{{ $statistics['spam'] }}</div></div>
        <div><div class="text-xs text-stone-400">已删除</div><div class="text-2xl font-serif-nordic font-bold text-stone-900 dark:text-stone-100">{{ $statistics['deleted'] }}</div></div>
    </div>

    <form id="comments-search" method="GET" action="{{ route('admin.cms.comments.index') }}"
          hx-get="{{ route('admin.cms.comments.index') }}" hx-target="#comments-panel" hx-swap="outerHTML" hx-push-url="true"
          hx-trigger="change from:select, input changed delay:300ms from:#comments-search-input, search from:#comments-search-input, submit"
          class="flex flex-wrap items-center gap-3">
        <input id="comments-search-input" type="search" name="search" value="{{ $filters['search'] }}" maxlength="100" autocomplete="off"
               placeholder="搜索昵称、正文或内容标题"
               class="w-full max-w-sm px-3 py-1.5 text-xs rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#202020]">
        <div class="w-36">
            @include('adminflow-cms::components.select', [
                'id' => 'comment-filter-status',
                'name' => 'status',
                'placeholder' => '全部状态',
                'options' => ['all' => '全部状态'] + collect($statuses)->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all(),
                'selected' => $filters['status'] ?? 'all',
                'allowEmpty' => false,
            ])
        </div>
        <button type="submit" class="inline-flex h-8 items-center px-3 rounded-lg bg-stone-200/70 dark:bg-stone-800 text-xs font-medium">筛选</button>
    </form>

    <x-admin::table-card>
        <table class="admin-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">评论内容</th>
                    <th class="px-4 py-3 font-medium">所属内容</th>
                    <th class="px-4 py-3 font-medium">作者</th>
                    <th class="px-4 py-3 font-medium">状态</th>
                    <th class="px-4 py-3 font-medium">时间</th>
                    <th class="px-4 py-3 font-medium text-right">操作</th>
                </tr>
            </thead>
            <tbody>
                @forelse($comments as $comment)
                    <tr>
                        <td class="px-4 py-3.5 max-w-xl">
                            <p class="text-stone-800 dark:text-stone-200 break-words line-clamp-3">
                                {{ $comment->status === \AdminFlow\CMS\Enums\CommentStatus::DELETED ? '该评论已删除' : $comment->body }}
                            </p>
                            @if($comment->parent)
                                <p class="mt-0.5 text-[11px] text-stone-400">回复 {{ $comment->parent->displayName() }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            @if($comment->post)
                                <a href="{{ route('admin.cms.posts.edit', $comment->post) }}" class="text-xs font-medium hover:underline break-words">{{ $comment->post->title }}</a>
                            @else
                                <span class="text-xs text-stone-400">内容已删除</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="text-xs">{{ $comment->displayName() }}</div>
                            @if($comment->isAdminReply())
                                <span class="mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded text-[11px] bg-stone-100 dark:bg-stone-800">博主</span>
                            @endif
                            @if($comment->email)
                                <div class="mt-0.5 text-[11px] text-stone-400 font-mono break-all">{{ $comment->email }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-medium {{ $comment->status->badgeColor() }}">{{ $comment->status->label() }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-[11px] text-stone-500 font-mono">{{ $comment->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            @if($comment->status !== \AdminFlow\CMS\Enums\CommentStatus::DELETED)
                                @if($comment->status !== \AdminFlow\CMS\Enums\CommentStatus::APPROVED)
                                    <form method="POST" action="{{ route('admin.cms.comments.status', $comment) }}" hx-patch="{{ route('admin.cms.comments.status', $comment) }}" hx-swap="none" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="h-8 px-1.5 text-xs hover:underline">通过</button>
                                    </form>
                                @endif
                                @if($comment->status !== \AdminFlow\CMS\Enums\CommentStatus::SPAM)
                                    <form method="POST" action="{{ route('admin.cms.comments.status', $comment) }}" hx-patch="{{ route('admin.cms.comments.status', $comment) }}" hx-swap="none" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="spam">
                                        <button type="submit" class="h-8 px-1.5 text-xs hover:underline">垃圾</button>
                                    </form>
                                @endif
                                @if($comment->status === \AdminFlow\CMS\Enums\CommentStatus::APPROVED)
                                    <button type="button" class="h-8 px-1.5 text-xs hover:underline" data-hs-overlay="#comment-reply-{{ $comment->id }}">回复</button>
                                @endif
                                <button type="button" class="h-8 px-1.5 text-xs text-rose-700 dark:text-rose-300 hover:underline" data-hs-overlay="#comment-delete-{{ $comment->id }}">删除</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-stone-500">没有匹配的评论。</td></tr>
                @endforelse
            </tbody>
        </table>

        <x-slot:footer>
            @if($comments->hasPages())
                <div hx-boost="true" hx-target="#comments-panel" hx-swap="outerHTML" hx-push-url="true" class="px-3 py-2">
                    {{ $comments->links('adminflow-core::pagination.nordic') }}
                </div>
            @else
                <p class="px-3 py-3 text-xs">共 {{ $comments->total() }} 条评论</p>
            @endif
        </x-slot:footer>
    </x-admin::table-card>

    @foreach($comments as $comment)
        @if($comment->status === \AdminFlow\CMS\Enums\CommentStatus::APPROVED)
            <x-admin::modal :id="'comment-reply-' . $comment->id" title="博主回复" :subtitle="'以 ' . (auth('admin')->user()?->name ?? '管理员') . ' 身份公开回复'">
                @include('adminflow-cms::comments.reply-form', ['comment' => $comment])
            </x-admin::modal>
        @endif
    @endforeach

    @foreach($comments as $comment)
        @if($comment->status !== \AdminFlow\CMS\Enums\CommentStatus::DELETED)
            <div hx-boost="true" hx-swap="none" hx-push-url="false">
                <x-admin::delete-dialog :id="'comment-delete-' . $comment->id"
                    :action="route('admin.cms.comments.destroy', $comment)"
                    title="删除该评论？"
                    message="删除后评论正文与公开个人信息会被清除，已公开的子回复仍保留。"
                    confirm-text="确认删除" />
            </div>
        @endif
    @endforeach
</section>
