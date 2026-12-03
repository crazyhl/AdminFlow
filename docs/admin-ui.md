# 后台界面尺寸与间距规范

适用于 AdminFlow 后台 Core 和各业务插件。沿用已选定的 Nordic Minimal 样式、深浅色模式和 Tailwind CSS + Preline UI。新增页面优先复用现有 Blade 组件及下文的尺寸。

## 字号与页面间距

| 用途 | 基准 |
| --- | --- |
| 页面标题 | 使用 `<x-admin::page-header>`，标题为 `text-xl font-serif-nordic font-bold`，即 20px |
| 页面说明、表头、表格正文、页签 | `text-xs`，即 12px |
| 表单标题、标签、输入内容、下拉选项和校验提示 | `text-xs`，即 12px。分组标题使用 `font-semibold` |
| 固定链接、标识、链接类型等次要信息 | `text-[11px]`，用深浅模式对应的浅一层字色。标识和固定链接可用 `font-mono` |
| 共用弹窗标题 | 复用 `<x-admin::modal>` 的 `text-sm font-semibold`，即 14px |
| 页面内标题、工具栏、表格等主要区块 | 复用现有布局。管理页区块常用 `space-y-5` 或 `space-y-6` |
| 页头按钮组 | 使用 `<x-admin::page-header>` 的 actions 插槽，组内间距由组件统一设为 `gap-3` |

## 按钮

| 用途 | 基准 |
| --- | --- |
| 新建、保存等主按钮 | `inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-medium`。单行高度 32px，图标也用 `text-xs` |
| 取消、搜索等次按钮 | `inline-flex h-8 items-center px-3 rounded-lg text-xs font-medium`，高度 32px。边框和文字色沿用现有后台 |
| 表格中的文字操作和方形图标操作 | 文字操作使用 `h-8 text-xs`，方形图标按钮使用 `size-8`。仅含图标的按钮提供 `aria-label` |
| 表格内的状态标签 | 优先使用 `<x-admin::badge>`，字号 11px，内边距 `px-1.5 py-0.5`。标签兼作启停开关时，外层按钮保留 `h-8` 点击区和键盘焦点样式 |

主按钮的实际字号、行高及内边距以文章列表的「撰写新文章 / 页面」为参照。组合工具栏应检查窄屏换行，确保按钮文案可读。删除等操作复用项目确认组件。

## 表格

- 容器使用 `<x-admin::table-card>`，表格应用 `admin-table`。共用样式定义在 [后台样式入口](../resources/css/app.css)，负责字号、默认文字色、表头底色、分隔线和行悬停。分页和统计区使用组件的 footer 插槽，独立底栏应用 `admin-table-footer`。
- 表头浅色底用 `stone-100/60`，文字用 `stone-600`；深色底用 `stone-800/40`，文字用 `stone-400`。表头分隔线为浅色 `stone-200/70` 和深色 `stone-800`，数据行分隔为浅色 `stone-200/60` 和深色 `stone-800`。
- 桌面表头单元格用 `px-4 py-3`，数据单元格用 `px-4 py-3.5`，操作列右对齐。主字段用 `font-medium`，次要信息放在主字段下方，常用 `mt-0.5`。状态标签、链接和警示沿用各自的语义色。
- 手机端保留可操作性。宽表可使用容器横向滚动，已采用分行展示的页面继续使用自己的窄屏布局。检查长标题、长链接和操作列。

## 表单与弹窗

- 表单字段组之间通常用 `gap-4` 或 `space-y-4`，标签与控件间用 `mb-1`。弹窗表单正文常用 `p-6`，设置页分组常用 `p-5`。
- 普通输入框沿用 `rounded-lg border` 与内边距 `px-3 py-2`，列表搜索框按现有工具栏密度使用 `py-1.5`。辅助和校验文字保留在对应字段附近。
- 同一位置互相切换的控件应等高。目前导航编辑的「选择内容」与「外部链接」均使用 `h-11`，即 44px。下拉浮层展开时保持弹窗尺寸稳定，箭头留在触发按钮内，列表选中项用勾选标记。
- 弹窗表单复用共用关闭行为。取消、关闭和 Esc 后，新建表单恢复初值，编辑表单恢复打开时的已保存值。局部校验错误保留在本次编辑中，重新打开时清除。

## 实现参照

- [文章列表主按钮](../packages/cms/resources/views/posts/index.blade.php)和[文章表格](../packages/cms/resources/views/posts/partials/table.blade.php)
- [成员管理页面](../packages/core/resources/views/users/index.blade.php)
- [分类标签列表](../packages/cms/resources/views/taxonomy/panel.blade.php)、[站点设置表单](../packages/cms/resources/views/site/settings-form.blade.php)和[导航管理列表](../packages/cms/resources/views/site/navigation-panel.blade.php)
- [共用页头](../packages/core/resources/views/components/page-header.blade.php)、[表格容器](../packages/core/resources/views/components/table-card.blade.php)和[弹窗](../packages/core/resources/views/components/modal.blade.php)
