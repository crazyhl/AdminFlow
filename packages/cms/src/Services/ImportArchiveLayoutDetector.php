<?php

namespace AdminFlow\CMS\Services;

final class ImportArchiveLayoutDetector
{
    /**
     * @param list<array{raw: string, name: string, directory: bool}> $entries
     */
    public function prefix(array $entries): string
    {
        $tops = [];
        foreach ($entries as $entry) {
            $parts = explode('/', $entry['name']);
            $tops[$parts[0]] = true;
        }

        if (count($tops) !== 1) {
            return '';
        }

        $top = (string) array_key_first($tops);
        if ($top === 'content') {
            return '';
        }

        foreach ($entries as $entry) {
            if ($entry['name'] === $top . '/content' || str_starts_with($entry['name'], $top . '/content/')) {
                return $top . '/';
            }
        }

        return '';
    }
}
