<?php

namespace AdminFlow\Core\Services;

final class AuditDictionary
{
    /**
     * 模块中文字典映射
     *
     * @return array<string, string>
     */
    public static function moduleDictionary(): array
    {
        return [
            'auth' => '身份认证',
            'user' => '成员管理',
            'admin' => '系统底座',
            'cms' => '创作工坊',
        ];
    }

    /**
     * 操作动作中文字典映射
     *
     * @return array<string, array{module: string, label: string, desc: string}>
     */
    public static function actionDictionary(): array
    {
        return [
            // 系统底座
            'admin.init' => [
                'module' => '系统底座',
                'label' => '系统初始化',
                'desc' => '执行管理员初始建号与安全校验',
            ],
            'core.settings.update' => [
                'module' => '系统底座',
                'label' => '更新系统设置',
                'desc' => '修改 Core 全局设置（如 ICP 备案号）',
            ],

            // 身份认证
            'auth.login_success' => [
                'module' => '身份认证',
                'label' => '登录成功',
                'desc' => '管理员成功通过身份验证并建立会话',
            ],
            'auth.login_failed' => [
                'module' => '身份认证',
                'label' => '登录失败',
                'desc' => '凭证校验未通过拒绝访问',
            ],
            'auth.login_locked' => [
                'module' => '身份认证',
                'label' => '频繁重试锁定',
                'desc' => '触发防爆破限流，锁定账号登录',
            ],
            'auth.logout' => [
                'module' => '身份认证',
                'label' => '注销登录',
                'desc' => '管理员主动退出登录，会话已销毁',
            ],

            // 成员管理
            'user.create' => [
                'module' => '成员管理',
                'label' => '创建新成员',
                'desc' => '新建后台协同账号并分配角色',
            ],
            'user.update' => [
                'module' => '成员管理',
                'label' => '编辑资料角色',
                'desc' => '修改成员姓名、邮箱或变更分配角色',
            ],
            'user.toggle_status' => [
                'module' => '成员管理',
                'label' => '变更账号状态',
                'desc' => '切换成员停用或重新启用访问权限',
            ],
            'user.reset_password' => [
                'module' => '成员管理',
                'label' => '重置登录密码',
                'desc' => '重置成员密码，强制口令脱敏',
            ],
            'user.delete' => [
                'module' => '成员管理',
                'label' => '删除成员账号',
                'desc' => '永久清除成员账号与访问权限',
            ],

            // 创作工坊 (CMS 业务)
            'cms.post.create' => [
                'module' => '创作工坊',
                'label' => '创建文章草稿',
                'desc' => '新增 Markdown 格式文章',
            ],
            'cms.post.update' => [
                'module' => '创作工坊',
                'label' => '更新文章正文',
                'desc' => '修改文章正文与元数据配置',
            ],
            'cms.post.publish' => [
                'module' => '创作工坊',
                'label' => '公开发布文章',
                'desc' => '将文章发布至前台供访客阅读',
            ],
            'cms.post.unpublish' => [
                'module' => '创作工坊',
                'label' => '下架撤回草稿',
                'desc' => '撤回已发布文章至草稿箱',
            ],
            'cms.post.delete' => [
                'module' => '创作工坊',
                'label' => '删除文章内容',
                'desc' => '永久移除文章及其关联评论',
            ],
            'cms.media.upload' => [
                'module' => '创作工坊',
                'label' => '上传图床媒体',
                'desc' => '上传并持久化图片至内置图床',
            ],
            'cms.media.delete' => [
                'module' => '创作工坊',
                'label' => '删除图床媒体',
                'desc' => '移除图床中的静态图片资源',
            ],
            'cms.comment.moderate' => [
                'module' => '创作工坊',
                'label' => '审核访客评论',
                'desc' => '批准通过、标记垃圾或删除评论',
            ],
            'cms.comments.approve' => [
                'module' => '创作工坊',
                'label' => '通过评论',
                'desc' => '审核通过访客评论并公开显示',
            ],
            'cms.comments.spam' => [
                'module' => '创作工坊',
                'label' => '标记垃圾评论',
                'desc' => '将评论移入垃圾队列，不再公开显示',
            ],
            'cms.comments.delete' => [
                'module' => '创作工坊',
                'label' => '删除评论',
                'desc' => '清除评论正文与公开个人信息，保留占位与子回复',
            ],
            'cms.comments.reply' => [
                'module' => '创作工坊',
                'label' => '博主回复评论',
                'desc' => '以管理员身份公开回复评论',
            ],
            'cms.import.batch' => [
                'module' => '创作工坊',
                'label' => 'Hugo博客迁移',
                'desc' => '执行 Hugo 外部内容批量解析导入',
            ],
            'cms.settings.update' => [
                'module' => '创作工坊',
                'label' => '更新站点设置',
                'desc' => '修改 CMS 站点资料、SEO 与备案号覆盖',
            ],
        ];
    }
}
