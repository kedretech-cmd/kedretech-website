<?php
/* Small, safe Markdown renderer for blog posts and long descriptions.
   All text is HTML-escaped first, so no raw HTML or scripts from content can reach the page.
   Supports: ## and ### headings, paragraphs, - and 1. lists, > quotes, ``` code blocks,
   `inline code`, **bold**, *italic*, [links](https://…) and ![images](https://…). */

function md_inline(string $t): string
{
    $t = e($t);
    $codes = [];
    $t = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
        $codes[] = '<code>' . $m[1] . '</code>';
        return "\x01" . (count($codes) - 1) . "\x01";
    }, $t);
    $t = preg_replace_callback('/!\[([^\]]*)\]\(((?:https?:\/\/|\/)[^\s)]+)\)/', fn($m) =>
        '<img src="' . $m[2] . '" alt="' . $m[1] . '" loading="lazy" class="img-fluid rounded-3">', $t);
    $t = preg_replace_callback('/\[([^\]]+)\]\(((?:https?:\/\/|\/|#|mailto:)[^\s)]+)\)/', function ($m) {
        $ext = preg_match('~^https?://~', html_entity_decode($m[2])) ? ' rel="noopener" target="_blank"' : '';
        return '<a href="' . $m[2] . '"' . $ext . '>' . $m[1] . '</a>';
    }, $t);
    $t = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $t);
    $t = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/s', '<em>$1</em>', $t);
    return preg_replace_callback("/\x01(\d+)\x01/", fn($m) => $codes[(int)$m[1]], $t);
}

function md(?string $text): string
{
    $lines = preg_split('/\r\n|\r|\n/', str_replace("\t", '    ', (string)$text));
    $html = [];
    $para = [];
    $list = null; // 'ul' | 'ol'
    $inCode = false;
    $code = [];

    $flushPara = function () use (&$para, &$html) {
        if ($para) { $html[] = '<p>' . md_inline(implode(' ', $para)) . '</p>'; $para = []; }
    };
    $closeList = function () use (&$list, &$html) {
        if ($list) { $html[] = "</$list>"; $list = null; }
    };

    foreach ($lines as $line) {
        if (preg_match('/^```/', trim($line))) {
            if ($inCode) {
                $html[] = '<pre><code>' . e(implode("\n", $code)) . '</code></pre>';
                $code = []; $inCode = false;
            } else {
                $flushPara(); $closeList(); $inCode = true;
            }
            continue;
        }
        if ($inCode) { $code[] = $line; continue; }

        $trim = trim($line);
        if ($trim === '') { $flushPara(); $closeList(); continue; }

        if (preg_match('/^(#{2,4})\s+(.+)$/', $trim, $m)) {
            $flushPara(); $closeList();
            $lvl = strlen($m[1]);
            $id = slugify($m[2]);
            $html[] = "<h$lvl id=\"" . e($id) . "\">" . md_inline($m[2]) . "</h$lvl>";
            continue;
        }
        $type = null;
        if (preg_match('/^[-*]\s+(.+)$/', $trim, $m)) $type = 'ul';
        elseif (preg_match('/^\d+[.)]\s+(.+)$/', $trim, $m)) $type = 'ol';
        if ($type) {
            $flushPara();
            if ($list !== $type) { $closeList(); $html[] = "<$type>"; $list = $type; }
            $html[] = '<li>' . md_inline($m[1]) . '</li>';
            continue;
        }
        if (preg_match('/^>\s?(.*)$/', $trim, $m)) {
            $flushPara(); $closeList();
            $html[] = '<blockquote>' . md_inline($m[1]) . '</blockquote>';
            continue;
        }
        $closeList();
        $para[] = $trim;
    }
    if ($inCode) $html[] = '<pre><code>' . e(implode("\n", $code)) . '</code></pre>';
    $flushPara(); $closeList();
    return implode("\n", $html);
}

/** Plain paragraphs (for descriptions): escapes and keeps line breaks. */
function paragraphs(?string $text): string
{
    $out = '';
    foreach (preg_split('/(?:\r\n|\r|\n){2,}/', trim((string)$text)) as $p) {
        if (trim($p) !== '') $out .= '<p>' . nl2br(e(trim($p))) . '</p>';
    }
    return $out;
}
