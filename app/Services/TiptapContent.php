<?php

namespace App\Services;

/**
 * Keeps stored documents inside the schema the editor supports.
 *
 * The browser editor is not trusted: anyone with edit access can post any JSON
 * to the save endpoint, and the Markdown importer produces loosely shaped
 * trees. So this both filters (unknown nodes, marks and unsafe link targets are
 * dropped) and repairs structure (every node ends up where the editor's schema
 * allows it), so a stored document can always be opened and edited.
 */
class TiptapContent
{
    /** Nodes whose children are blocks. */
    private const CONTAINERS = ['doc', 'blockquote', 'listItem'];

    private const LISTS = ['bulletList', 'orderedList'];

    /** Nodes whose children are inline. */
    private const TEXTBLOCKS = ['paragraph', 'heading'];

    private const INLINE = ['text', 'hardBreak'];

    private const BLOCKS = ['paragraph', 'heading', 'bulletList', 'orderedList', 'blockquote', 'codeBlock', 'horizontalRule'];

    private const MARKS = ['bold', 'italic', 'underline', 'strike', 'code', 'link'];

    public const LINK_PROTOCOLS = ['http', 'https', 'mailto'];

    private const MAX_DEPTH = 40;

    public static function emptyDocument(): array
    {
        return ['type' => 'doc', 'content' => [['type' => 'paragraph']]];
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public static function clean(array $document): array
    {
        if (($document['type'] ?? null) !== 'doc') {
            return self::emptyDocument();
        }

        $blocks = self::blockChildren($document['content'] ?? [], 0);

        return $blocks === [] ? self::emptyDocument() : ['type' => 'doc', 'content' => $blocks];
    }

    /**
     * Children for a block container: blocks are kept, and runs of stray
     * inline nodes are wrapped in a paragraph.
     */
    private static function blockChildren(mixed $nodes, int $depth): array
    {
        $blocks = [];
        $run = [];

        $flush = function () use (&$blocks, &$run) {
            if ($run !== []) {
                $blocks[] = ['type' => 'paragraph', 'content' => $run];
                $run = [];
            }
        };

        foreach (is_array($nodes) ? $nodes : [] as $node) {
            $type = is_array($node) ? ($node['type'] ?? null) : null;

            if (in_array($type, self::INLINE, true)) {
                if ($inline = self::inlineNode($node)) {
                    $run[] = $inline;
                }
            } elseif (in_array($type, self::BLOCKS, true)) {
                $flush();
                if ($block = self::blockNode($node, $depth + 1)) {
                    $blocks[] = $block;
                }
            } elseif ($type === 'listItem') {
                // A list item outside a list: keep its content.
                $flush();
                array_push($blocks, ...self::blockChildren($node['content'] ?? [], $depth + 1));
            }
        }
        $flush();

        return $blocks;
    }

    private static function blockNode(array $node, int $depth): ?array
    {
        if ($depth > self::MAX_DEPTH) {
            return null;
        }

        $type = $node['type'];
        $children = $node['content'] ?? [];

        if (in_array($type, self::TEXTBLOCKS, true)) {
            $clean = ['type' => $type];
            if ($type === 'heading') {
                $clean['attrs'] = ['level' => max(1, min(3, (int) ($node['attrs']['level'] ?? 1)))];
            }
            if ($inline = self::inlineChildren($children)) {
                $clean['content'] = $inline;
            }

            return $clean;
        }

        if (in_array($type, self::LISTS, true)) {
            $items = [];
            foreach (is_array($children) ? $children : [] as $child) {
                // Anything that is not a list item becomes one.
                $source = (is_array($child) && ($child['type'] ?? null) === 'listItem') ? ($child['content'] ?? []) : [$child];
                $content = self::blockChildren($source, $depth + 1);
                // The editor requires a list item to start with a paragraph.
                if (($content[0]['type'] ?? null) !== 'paragraph') {
                    array_unshift($content, ['type' => 'paragraph']);
                }
                $items[] = ['type' => 'listItem', 'content' => $content];
            }
            if ($items === []) {
                return null;
            }

            $clean = ['type' => $type];
            if ($type === 'orderedList') {
                $clean['attrs'] = ['start' => max(0, (int) ($node['attrs']['start'] ?? 1))];
            }

            return $clean + ['content' => $items];
        }

        if ($type === 'blockquote') {
            $content = self::blockChildren($children, $depth);

            return $content === [] ? null : ['type' => 'blockquote', 'content' => $content];
        }

        if ($type === 'codeBlock') {
            $text = '';
            foreach (is_array($children) ? $children : [] as $child) {
                $text .= is_string($child['text'] ?? null) ? $child['text'] : '';
            }
            $text = self::text($text);
            $language = $node['attrs']['language'] ?? null;

            return array_filter([
                'type' => 'codeBlock',
                'attrs' => ['language' => is_string($language) && preg_match('/^[\w+#-]{1,32}$/', $language) ? $language : null],
                'content' => $text === '' ? null : [['type' => 'text', 'text' => $text]],
            ]);
        }

        return ['type' => 'horizontalRule'];
    }

    private static function inlineChildren(mixed $nodes): array
    {
        return array_values(array_filter(array_map(self::inlineNode(...), is_array($nodes) ? $nodes : [])));
    }

    private static function inlineNode(mixed $node): ?array
    {
        if (! is_array($node)) {
            return null;
        }

        if (($node['type'] ?? null) === 'hardBreak') {
            return ['type' => 'hardBreak'];
        }

        if (($node['type'] ?? null) !== 'text' || ! is_string($node['text'] ?? null)) {
            return null;
        }

        $text = self::text($node['text']);
        if ($text === '') {
            return null;
        }

        $clean = ['type' => 'text', 'text' => $text];
        $marks = [];
        foreach (is_array($node['marks'] ?? null) ? $node['marks'] : [] as $mark) {
            if ($mark = self::mark($mark)) {
                $marks[$mark['type']] = $mark; // one of each type
            }
        }
        if ($marks !== []) {
            $clean['marks'] = array_values($marks);
        }

        return $clean;
    }

    /** NUL bytes cannot be stored in PostgreSQL text or JSON columns. */
    private static function text(string $text): string
    {
        return str_replace("\0", '', $text);
    }

    private static function mark(mixed $mark): ?array
    {
        if (! is_array($mark) || ! in_array($mark['type'] ?? null, self::MARKS, true)) {
            return null;
        }

        if ($mark['type'] !== 'link') {
            return ['type' => $mark['type']];
        }

        $href = $mark['attrs']['href'] ?? null;
        $scheme = is_string($href) ? strtolower((string) parse_url(trim($href), PHP_URL_SCHEME)) : '';

        if (! in_array($scheme, self::LINK_PROTOCOLS, true)) {
            return null;
        }

        return ['type' => 'link', 'attrs' => [
            'href' => trim($href),
            'target' => '_blank',
            'rel' => 'noopener noreferrer nofollow',
        ]];
    }
}
