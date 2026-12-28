<?php

namespace AdminFlow\CMS\Support;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Block\AbstractBlock;

final class SourceLineExtension implements ExtensionInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, static function (DocumentParsedEvent $event): void {
            foreach ($event->getDocument()->children() as $node) {
                if (!$node instanceof AbstractBlock) {
                    continue;
                }

                $startLine = $node->getStartLine();
                if ($startLine === null) {
                    continue;
                }

                $node->data->set('attributes.data-source-line', (string) $startLine);
            }
        });
    }
}
