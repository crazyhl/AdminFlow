<?php

namespace Tests\Unit;

use AdminFlow\CMS\Support\HugoSlugger;
use PHPUnit\Framework\TestCase;

final class HugoSluggerTest extends TestCase
{
    public function test_generates_hugo_compatible_slugs(): void
    {
        $this->assertSame('浅谈aopioc', HugoSlugger::slug('浅谈AOP、IOC'));
        $this->assertSame('2026new-year-plan', HugoSlugger::slug('2026—new-year-plan'));
        $this->assertSame(
            'set-default-format-globally-for-datetime-fields-in-filament-table.',
            HugoSlugger::slug('set-default-format-globally-for-datetime-fields-in-filament-table.'),
        );
        $this->assertSame('2021年02月25日-最近的思考', HugoSlugger::slug('2021年02月25日 最近的思考'));
        $this->assertSame('lets-build', HugoSlugger::slug("Let's Build"));
        $this->assertSame('a-b', HugoSlugger::slug('  A  B  '));
        $this->assertSame('运维', HugoSlugger::slug('运维'));
        $this->assertSame('', HugoSlugger::slug('!!!'));
    }
}
