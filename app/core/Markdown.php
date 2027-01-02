<?php
/**
 * Safe, zero-dependency GitHub-Flavored Markdown to HTML converter.
 * Escapes all raw HTML input to prevent XSS while rendering headings,
 * fenced code blocks, tables, blockquotes, lists, links, images, and inline styles.
 */
class Markdown
{
    public static function toHtml(string $markdown): string
    {
        return self::render($markdown, false)['html'];
    }

    /**
     * Render Markdown to HTML with unique heading IDs and an extracted
     * Table of Contents (levels 1–3) for major article sections.
     *
     * @return array{html: string, toc: array<int, array{id: string, level: int, text: string}>}
     */
    public static function toHtmlWithToc(string $markdown): array
    {
        return self::render($markdown, true);
    }

    private static function render(string $markdown, bool $collectToc): array
    {
        $markdown = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        if ($markdown === '') {
            return ['html' => '', 'toc' => []];
        }

        $lines   = explode("\n", $markdown);
        $count   = count($lines);
        $html    = [];
        $toc     = [];
        $usedIds = [];
        $i       = 0;

        while ($i < $count) {
            $line = $lines[$i];

            // Blank line
            if (trim($line) === '') {
                $i++;
                continue;
            }

            // Fenced code block: ```lang ... ```
            if (preg_match('/^```([\w+-]*)\s*$/', trim($line), $m)) {
                $lang = $m[1];
                $codeLines = [];
                $i++;
                while ($i < $count && !preg_match('/^```\s*$/', trim($lines[$i]))) {
                    $codeLines[] = $lines[$i];
                    $i++;
                }
                if ($i < $count) {
                    $i++; // skip closing ```
                }
                $escapedCode = self::escape(implode("\n", $codeLines));
                $classAttr = $lang !== '' ? ' class="language-' . self::escape($lang) . '"' : '';
                $html[] = '<pre><code' . $classAttr . '>' . $escapedCode . '</code></pre>';
                continue;
            }

            // Horizontal rule: ---, ***, ___
            if (preg_match('/^\s*([-*_])(?:\s*\1){2,}\s*$/', $line)) {
                $html[] = '<hr>';
                $i++;
                continue;
            }

            // ATX Heading: # .. ######
            if (preg_match('/^(#{1,6})\s+(.+?)\s*#*\s*$/', $line, $m)) {
                $level = strlen($m[1]);
                $rawHeading = $m[2];
                $idAttr = '';
                if ($collectToc && $level <= 3) {
                    $plainText = self::stripInlineMarkdown($rawHeading);
                    if ($plainText !== '') {
                        $slug = self::slugifyHeading($plainText, $usedIds);
                        $idAttr = ' id="' . self::escape($slug) . '"';
                        $toc[] = [
                            'id'    => $slug,
                            'level' => $level,
                            'text'  => $plainText,
                        ];
                    }
                }
                $html[] = "<h{$level}{$idAttr}>" . self::parseInline($rawHeading) . "</h{$level}>";
                $i++;
                continue;
            }

            // GFM Table: header row followed by separator row | --- | --- |
            if (
                str_contains($line, '|') &&
                ($i + 1 < $count) &&
                preg_match('/^\s*\|?(?:\s*:?-{3,}:?\s*\|)+\s*(?::?-{3,}:?\s*)?\|?\s*$/', $lines[$i + 1])
            ) {
                $headers = self::splitTableRow($line);
                $aligns  = array_map(function (string $cell): string {
                    $c = trim($cell);
                    $left  = str_starts_with($c, ':');
                    $right = str_ends_with($c, ':');
                    if ($left && $right) return 'center';
                    if ($right) return 'right';
                    if ($left) return 'left';
                    return '';
                }, self::splitTableRow($lines[$i + 1]));

                $i += 2;
                $thead = '<thead><tr>';
                foreach ($headers as $idx => $hCell) {
                    $align = $aligns[$idx] ?? '';
                    $style = $align !== '' ? ' style="text-align:' . $align . '"' : '';
                    $thead .= '<th' . $style . '>' . self::parseInline($hCell) . '</th>';
                }
                $thead .= '</tr></thead>';

                $tbodyRows = [];
                while ($i < $count && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
                    $cells = self::splitTableRow($lines[$i]);
                    $tr = '<tr>';
                    foreach ($headers as $idx => $_) {
                        $val   = $cells[$idx] ?? '';
                        $align = $aligns[$idx] ?? '';
                        $style = $align !== '' ? ' style="text-align:' . $align . '"' : '';
                        $tr .= '<td' . $style . '>' . self::parseInline($val) . '</td>';
                    }
                    $tr .= '</tr>';
                    $tbodyRows[] = $tr;
                    $i++;
                }

                $tbody = !empty($tbodyRows) ? '<tbody>' . implode('', $tbodyRows) . '</tbody>' : '';
                $html[] = '<table>' . $thead . $tbody . '</table>';
                continue;
            }

            // Blockquote: > ...
            if (preg_match('/^\s*>\s?(.*)$/', $line)) {
                $quoteLines = [];
                while ($i < $count && preg_match('/^\s*>\s?(.*)$/', $lines[$i], $qm)) {
                    $quoteLines[] = $qm[1];
                    $i++;
                }
                $html[] = '<blockquote>' . self::render(implode("\n", $quoteLines), false)['html'] . '</blockquote>';
                continue;
            }

            // Unordered list: -, *, +
            if (preg_match('/^\s*[-*+]\s+(.+)$/', $line)) {
                $items = [];
                while ($i < $count && preg_match('/^\s*[-*+]\s+(.+)$/', $lines[$i], $lm)) {
                    $itemText = $lm[1];
                    if (preg_match('/^\[([ xX])\]\s+(.+)$/', $itemText, $tm)) {
                        $checked = strtolower($tm[1]) === 'x' ? ' checked' : '';
                        $items[] = '<li><input type="checkbox" disabled' . $checked . '> ' . self::parseInline($tm[2]) . '</li>';
                    } else {
                        $items[] = '<li>' . self::parseInline($itemText) . '</li>';
                    }
                    $i++;
                }
                $html[] = '<ul>' . implode('', $items) . '</ul>';
                continue;
            }

            // Ordered list: 1. ...
            if (preg_match('/^\s*\d+\.\s+(.+)$/', $line)) {
                $items = [];
                while ($i < $count && preg_match('/^\s*\d+\.\s+(.+)$/', $lines[$i], $lm)) {
                    $items[] = '<li>' . self::parseInline($lm[1]) . '</li>';
                    $i++;
                }
                $html[] = '<ol>' . implode('', $items) . '</ol>';
                continue;
            }

            // Paragraph: collect consecutive regular lines
            $paraLines = [];
            while (
                $i < $count &&
                trim($lines[$i]) !== '' &&
                !preg_match('/^```/', trim($lines[$i])) &&
                !preg_match('/^(#{1,6})\s+/', $lines[$i]) &&
                !preg_match('/^\s*([-*_])(?:\s*\1){2,}\s*$/', $lines[$i]) &&
                !preg_match('/^\s*>\s?/', $lines[$i]) &&
                !preg_match('/^\s*[-*+]\s+/', $lines[$i]) &&
                !preg_match('/^\s*\d+\.\s+/', $lines[$i])
            ) {
                $paraLines[] = $lines[$i];
                $i++;
            }

            if (!empty($paraLines)) {
                $renderedLines = array_map([self::class, 'parseInline'], $paraLines);
                $html[] = '<p>' . implode('<br>', $renderedLines) . '</p>';
            } else {
                $i++;
            }
        }

        return [
            'html' => implode("\n", $html),
            'toc'  => $toc,
        ];
    }

    private static function stripInlineMarkdown(string $text): string
    {
        $text = preg_replace('/!\[([^\]]*)\]\([^)]+\)/', '$1', $text);
        $text = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', (string)$text);
        $text = preg_replace('/`([^`]+)`/', '$1', (string)$text);
        $text = preg_replace('/(\*\*|__|~~|\*|_)/', '', (string)$text);
        return trim(preg_replace('/\s+/', ' ', (string)$text));
    }

    private static function slugifyHeading(string $text, array &$usedIds): string
    {
        static $viMap = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
            'đ'=>'d',
        ];
        $lower = mb_strtolower($text, 'UTF-8');
        $ascii = strtr($lower, $viMap);
        $slug  = preg_replace('/[^a-z0-9]+/', '-', $ascii);
        $slug  = trim((string)$slug, '-');
        if ($slug === '') {
            $slug = 'sec';
        }
        if (mb_strlen($slug, 'UTF-8') > 64) {
            $slug = rtrim(substr($slug, 0, 64), '-');
        }
        $base = $slug;
        $n = 2;
        while (isset($usedIds[$slug])) {
            $slug = $base . '-' . $n;
            $n++;
        }
        $usedIds[$slug] = true;
        return $slug;
    }

    public static function plainExcerpt(string $markdown, int $maxChars = 160): string
    {
        $text = preg_replace('/```[\s\S]*?```/', ' ', $markdown);
        $text = preg_replace('/!\[([^\]]*)\]\([^)]+\)/', '$1', $text);
        $text = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $text);
        $text = preg_replace('/[#>*_`~|-]+/', ' ', $text);
        $text = trim(preg_replace('/\s+/', ' ', (string)$text));
        if (mb_strlen($text, 'UTF-8') <= $maxChars) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $maxChars - 1, 'UTF-8')) . '…';
    }

    private static function splitTableRow(string $row): array
    {
        $trimmed = trim($row);
        $trimmed = trim($trimmed, '|');
        return array_map('trim', explode('|', $trimmed));
    }

    private static function parseInline(string $text): string
    {
        // 1. Protect inline code spans with placeholders before escaping/formatting
        $tokens = [];
        $text = preg_replace_callback('/`([^`]+)`/', function (array $m) use (&$tokens): string {
            $key = "\x00CODE" . count($tokens) . "\x00";
            $tokens[$key] = '<code>' . self::escape($m[1]) . '</code>';
            return $key;
        }, $text);

        // 2. Protect images: ![alt](url "optional title")
        $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/', function (array $m) use (&$tokens): string {
            $url = self::sanitizeUrl($m[2], true);
            if ($url === '') {
                return self::escape($m[1]);
            }
            $alt   = self::escape($m[1]);
            $title = isset($m[3]) && $m[3] !== '' ? ' title="' . self::escape($m[3]) . '"' : '';
            $key   = "\x00IMG" . count($tokens) . "\x00";
            $tokens[$key] = '<img src="' . self::escape($url) . '" alt="' . $alt . '"' . $title . ' loading="lazy" decoding="async">';
            return $key;
        }, $text);

        // 3. Protect links: [label](url "optional title")
        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/', function (array $m) use (&$tokens): string {
            $url = self::sanitizeUrl($m[2], false);
            $label = self::formatEmphasis(self::escape($m[1]));
            if ($url === '') {
                return $label;
            }
            $title = isset($m[3]) && $m[3] !== '' ? ' title="' . self::escape($m[3]) . '"' : '';
            $isExternal = preg_match('#^https?://#i', $url) === 1;
            $extAttrs = $isExternal ? ' target="_blank" rel="noopener"' : '';
            $key = "\x00LNK" . count($tokens) . "\x00";
            $tokens[$key] = '<a href="' . self::escape($url) . '"' . $title . $extAttrs . '>' . $label . '</a>';
            return $key;
        }, $text);

        // 4. Escape remaining raw text so arbitrary HTML tags cannot execute
        $escaped = self::escape($text);

        // 5. Bare URL autolinking
        $escaped = preg_replace_callback('#(?<![">=/])\b(https?://[^\s<]+)#i', function (array $m) use (&$tokens): string {
            $rawUrl = html_entity_decode($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $cleanUrl = rtrim($rawUrl, '.,;:!?)');
            $trailing = substr($rawUrl, strlen($cleanUrl));
            $key = "\x00AUTO" . count($tokens) . "\x00";
            $tokens[$key] = '<a href="' . self::escape($cleanUrl) . '" target="_blank" rel="noopener">' . self::escape($cleanUrl) . '</a>' . self::escape($trailing);
            return $key;
        }, $escaped);

        // 6. Bold, italic, strikethrough
        $formatted = self::formatEmphasis($escaped);

        // 7. Restore placeholders
        return $tokens ? strtr($formatted, $tokens) : $formatted;
    }

    private static function formatEmphasis(string $escapedText): string
    {
        $out = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escapedText);
        $out = preg_replace('/__(.+?)__/s', '<strong>$1</strong>', $out);
        $out = preg_replace('/~~(.+?)~~/s', '<del>$1</del>', $out);
        $out = preg_replace('/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/s', '<em>$1</em>', $out);
        $out = preg_replace('/(?<![\w_])_(?!\s)(.+?)(?<!\s)_(?![\w_])/s', '<em>$1</em>', $out);
        return $out;
    }

    private static function sanitizeUrl(string $url, bool $isImage): string
    {
        $url = trim(str_replace(["\r", "\n", "\t"], '', $url));
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return str_starts_with($url, '//') ? '' : $url;
        }
        $allowed = $isImage ? '#^https?://#i' : '#^(https?://|mailto:)#i';
        return preg_match($allowed, $url) === 1 ? $url : '';
    }

    private static function escape(string $str): string
    {
        return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
