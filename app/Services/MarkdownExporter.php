<?php

namespace App\Services;

/**
 * Renders an editor document as Markdown. The reverse of DocumentImporter.
 * Underline has no Markdown syntax, so it is written as <u> HTML.
 */
class MarkdownExporter
{
    /**
     * @param  array<string, mixed>  $document
     */
    public function export(array $document): string
    {
        return trim($this->blocks($document['content'] ?? []))."\n";
    }

    private function blocks(array $nodes): string
    {
        return implode("\n\n", array_filter(array_map($this->block(...), $nodes), fn ($block) => $block !== ''));
    }

    private function block(array $node): string
    {
        $children = $node['content'] ?? [];

        return match ($node['type'] ?? null) {
            'heading' => str_repeat('#', $node['attrs']['level'] ?? 1).' '.$this->inline($children),
            'paragraph' => $this->inline($children),
            'bulletList' => $this->listItems($children, fn () => '- '),
            'orderedList' => $this->listItems($children, fn (int $i) => (($node['attrs']['start'] ?? 1) + $i).'. '),
            'blockquote' => $this->prefix($this->blocks($children), '> ', '> '),
            'codeBlock' => '```'.($node['attrs']['language'] ?? '')."\n".rtrim(implode('', array_column($children, 'text')), "\n")."\n```",
            'horizontalRule' => '---',
            default => '',
        };
    }

    private function listItems(array $items, callable $marker): string
    {
        $lines = [];
        foreach (array_values($items) as $i => $item) {
            $bullet = $marker($i);
            // Continuation lines and nested lists are indented under the marker.
            $lines[] = $this->prefix($this->blocks($item['content'] ?? []), $bullet, str_repeat(' ', strlen($bullet)), "\n");
        }

        return implode("\n", $lines);
    }

    private function prefix(string $text, string $first, string $rest, string $blankLines = "\n\n"): string
    {
        $lines = explode("\n", str_replace("\n\n", $blankLines, $text));

        return implode("\n", array_map(
            fn (string $line, int $i) => rtrim(($i === 0 ? $first : $rest).$line),
            $lines,
            array_keys($lines),
        ));
    }

    private function inline(array $nodes): string
    {
        $out = '';

        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'hardBreak') {
                $out .= "  \n";

                continue;
            }
            if (($node['type'] ?? null) !== 'text') {
                continue;
            }

            $marks = array_column($node['marks'] ?? [], null, 'type');
            $text = $node['text'];

            if (isset($marks['code'])) {
                $out .= '`'.$text.'`';

                continue;
            }

            // Markers must hug the words: "**bold** " not "**bold **".
            preg_match('/^(\s*)(.*?)(\s*)$/su', $text, $parts);
            [, $lead, $core, $trail] = $parts;

            if ($core !== '') {
                $core = preg_replace('/([\\\\`*_\[\]<])/', '\\\\$1', $core);
                if (isset($marks['bold'])) {
                    $core = "**{$core}**";
                }
                if (isset($marks['italic'])) {
                    $core = "*{$core}*";
                }
                if (isset($marks['strike'])) {
                    $core = "~~{$core}~~";
                }
                if (isset($marks['underline'])) {
                    $core = "<u>{$core}</u>";
                }
                if (isset($marks['link'])) {
                    $core = "[{$core}](".$marks['link']['attrs']['href'].')';
                }
            }

            $out .= $lead.$core.$trail;
        }

        return $out;
    }
}
