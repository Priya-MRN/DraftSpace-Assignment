<?php

namespace App\Services;

use Illuminate\Support\Str;
use Tiptap\Editor;
use Tiptap\Extensions\StarterKit;
use Tiptap\Marks\Link;
use Tiptap\Marks\Underline;

/**
 * Turns an uploaded .txt or .md file into an editor document.
 */
class DocumentImporter
{
    public const EXTENSIONS = ['txt', 'md', 'markdown'];

    public const MAX_KILOBYTES = 1024;

    /**
     * @return array<string, mixed>
     */
    public function import(string $text, string $extension): array
    {
        $text = $this->normalise($text);

        return strtolower($extension) === 'txt'
            ? $this->fromPlainText($text)
            : $this->fromMarkdown($text);
    }

    /**
     * Blank lines separate paragraphs; single line breaks are kept.
     *
     * @return array<string, mixed>
     */
    public function fromPlainText(string $text): array
    {
        $paragraphs = [];

        foreach (preg_split('/\n{2,}/', trim($text)) as $block) {
            $content = [];
            foreach (explode("\n", $block) as $i => $line) {
                if ($i > 0) {
                    $content[] = ['type' => 'hardBreak'];
                }
                if ($line !== '') {
                    $content[] = ['type' => 'text', 'text' => $line];
                }
            }
            if ($content !== []) {
                $paragraphs[] = ['type' => 'paragraph', 'content' => $content];
            }
        }

        return TiptapContent::clean(['type' => 'doc', 'content' => $paragraphs]);
    }

    /**
     * Markdown -> HTML (raw HTML stripped) -> editor JSON. Elements the editor
     * has no node for, such as tables and images, are dropped.
     *
     * @return array<string, mixed>
     */
    public function fromMarkdown(string $markdown): array
    {
        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
        ]);

        $editor = new Editor([
            'extensions' => [new StarterKit, new Underline, new Link],
        ]);

        return TiptapContent::clean($editor->setContent($html)->getDocument());
    }

    private function normalise(string $text): string
    {
        // Drop a UTF-8 byte order mark and use \n line endings throughout.
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);

        return str_replace(["\r\n", "\r"], "\n", $text);
    }
}
