<?php

namespace Tests\Unit;

use AdminFlow\CMS\Support\HugoSummary;
use PHPUnit\Framework\TestCase;

final class HugoSummaryTest extends TestCase
{
    public function test_prefers_front_matter_summary(): void
    {
        $this->assertSame('已有摘要', HugoSummary::extract(['summary' => '已有摘要'], '正文', 150));
    }

    public function test_uses_content_before_more_marker(): void
    {
        $body = "第一段文字。\n\n<!--more-->\n后续正文";

        $this->assertSame('第一段文字。', HugoSummary::extract([], $body, 150));
    }

    public function test_skips_headings_and_fenced_code(): void
    {
        $body = "# 标题\n\n```php\necho 1;\n```\n\n第一段内容。第二段内容。";

        $this->assertStringStartsWith('第一段内容。', (string) HugoSummary::extract([], $body, 150));
    }

    public function test_returns_null_when_content_has_only_images(): void
    {
        $body = "![](https://example.com/a.png)\n\n![图](b.png)";

        $this->assertNull(HugoSummary::extract([], $body, 150));
    }
}
