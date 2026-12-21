<?php

namespace AdminFlow\CMS\Support;

final readonly class SeoMeta
{
    /**
     * @param list<array<string, mixed>> $schemas
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public ?string $canonical,
        public ?string $robots,
        public string $ogType,
        public ?string $imageUrl,
        public ?string $imageAlt,
        public array $schemas,
    ) {}
}
