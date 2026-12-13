<?php

namespace Tests\Unit;

use AdminFlow\CMS\Support\HugoFrontMatter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HugoFrontMatterTest extends TestCase
{
    public function test_parses_inline_and_block_yaml_lists(): void
    {
        $inline = "---\ntitle: Hello\ntags: [Laravel, PHP]\n---\n\n正文";
        $parsed = HugoFrontMatter::parse($inline);

        $this->assertSame('Hello', $parsed['attributes']['title']);
        $this->assertSame(['Laravel', 'PHP'], $parsed['attributes']['tags']);
        $this->assertSame('正文', $parsed['body']);

        $block = "---\ntitle: Hello\ntags:\n  - Laravel\n  - PHP\n---\n\n正文";
        $this->assertSame(['Laravel', 'PHP'], HugoFrontMatter::parse($block)['attributes']['tags']);
    }

    public function test_keeps_horizontal_rules_inside_body(): void
    {
        $contents = "---\ntitle: Hello\n---\n\n第一段\n\n---\n\n第二段";
        $parsed = HugoFrontMatter::parse($contents);

        $this->assertSame("第一段\n\n---\n\n第二段", $parsed['body']);
    }

    public function test_handles_crlf_and_utf8_bom(): void
    {
        $contents = "\xEF\xBB\xBF---\r\ntitle: Hello\r\n---\r\n\r\n正文";
        $parsed = HugoFrontMatter::parse($contents);

        $this->assertSame('Hello', $parsed['attributes']['title']);
        $this->assertSame('正文', $parsed['body']);
    }

    public function test_rejects_non_yaml_front_matter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('仅支持 YAML front matter');

        HugoFrontMatter::parse("+++\ntitle = \"Hello\"\n+++\n\n正文");
    }

    public function test_rejects_missing_front_matter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('缺少 YAML front matter');

        HugoFrontMatter::parse('没有 front matter 的正文');
    }
}
