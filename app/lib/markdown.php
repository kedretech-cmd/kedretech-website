<?php
/* Small, safe Markdown renderer for blog posts and long descriptions.
   All text is HTML-escaped first, so no raw HTML or scripts from content can reach the page.
   Supports: ## and ### headings, paragraphs, - and 1. lists, > quotes, ``` code blocks,
   `inline code`, **bold**, *italic*, [links](https://…) and ![images](https://…). */

function md_inline(string $t): string
{
    $t = e(str_replace("\x01", '', $t));
    $codes = [];
    $t = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
        $codes[] = '<code>' . $m[1] . '</code>';
        return "\x01" . (count($codes) - 1) . "\x01";
    }, $t) ?? $t;
    // Note: in single-quoted PHP strings '\\' collapses to '\', so the class below needs
    // four backslashes to reach PCRE as [/\\]. With two, \] escaped the closing bracket,
    // the pattern failed to compile, preg_replace_callback returned null and every
    // article body rendered empty (2026-12-11 regression).
    $t = preg_replace_callback('/!\[([^\]]*)\]\(((?:https?:\/\/|\/(?![\/\\\\]))[^\s)]+)\)/', fn($m) =>
        '<img src="' . $m[2] . '" alt="' . $m[1] . '" loading="lazy" decoding="async" class="img-fluid rounded-3">', $t) ?? $t;
    $t = preg_replace_callback('/\[([^\]]+)\]\(((?:https?:\/\/|\/(?![\/\\\\])|#|mailto:)[^\s)]+)\)/', function ($m) {
        $ext = preg_match('~^https?://~', html_entity_decode($m[2])) ? ' rel="noopener" target="_blank"' : '';
        return '<a href="' . $m[2] . '"' . $ext . '>' . $m[1] . '</a>';
    }, $t) ?? $t;
    $t = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $t) ?? $t;
    $t = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/s', '<em>$1</em>', $t) ?? $t;
    // Autolink the plain-text contacts articles end with ("kedre.tech | kedre.pro.et | @kedres")
    // so they are clickable. Only outside existing <a>…</a> and <img> tags; inline code is
    // already placeholder-protected above, so code samples stay untouched.
    $parts = preg_split('/(<a\b[^>]*>.*?<\/a>|<img\b[^>]*>)/s', $t, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$t];
    foreach ($parts as $i => $part) {
        if ($i % 2 === 1) continue;   // captured tag — leave as is
        $part = preg_replace('/(?<![\w@.\/-])kedre\.pro\.et(?![\w.-])/',
            '<a href="https://kedre.pro.et" rel="noopener" target="_blank">kedre.pro.et</a>', $part) ?? $part;
        $part = preg_replace('/(?<![\w@.\/-])kedre\.tech(?![\w.-])/',
            '<a href="https://kedre.tech">kedre.tech</a>', $part) ?? $part;
        $part = preg_replace('/(?<![\w@])@kedres(?![\w])/',
            '<a href="https://t.me/kedres" rel="noopener" target="_blank">@kedres</a>', $part) ?? $part;
        $parts[$i] = $part;
    }
    $t = implode('', $parts);
    return preg_replace_callback("/\x01(\d+)\x01/", fn($m) => $codes[(int)$m[1]] ?? $m[0], $t) ?? $t;
}

function md(?string $text): string
{
    // Split only on real line endings. PCRE \R without /u also matches byte 0x85 (NEL), which sits
    // inside ህ (E1 88 85), ቅ (E1 89 85) and other Ethiopic letters and used to cut them in half.
    $lines = preg_split('/\r\n|\r|\n/', str_replace("\t", '    ', (string)$text));
    $html = [];
    $para = [];
    $list = null;    // 'ul' | 'ol' while a list is open
    $item = null;    // text of the list item being built (can span wrapped lines)
    $gap = false;    // a blank line was seen since the last list item
    $inCode = false;
    $code = [];

    $flushPara = function () use (&$para, &$html) {
        if ($para) { $html[] = '<p>' . md_inline(implode(' ', $para)) . '</p>'; $para = []; }
    };
    $flushItem = function () use (&$item, &$html) {
        if ($item !== null) { $html[] = '<li>' . md_inline($item) . '</li>'; $item = null; }
    };
    $closeList = function () use (&$list, &$html, &$gap, $flushItem) {
        $flushItem();
        if ($list) { $html[] = "</$list>"; $list = null; }
        $gap = false;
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
        if ($trim === '') {
            $flushPara();
            if ($list) $gap = true;   // a blank line between items keeps the list (and its numbering) going
            continue;
        }

        if (preg_match('/^(#{2,4})\s+(.+)$/', $trim, $m)) {
            $flushPara(); $closeList();
            $lvl = strlen($m[1]);
            $id = slugify($m[2]);
            $html[] = "<h$lvl id=\"" . e($id) . "\">" . md_inline($m[2]) . "</h$lvl>";
            continue;
        }
        $type = null; $num = 1;
        if (preg_match('/^[-*+]\s+(.+)$/', $trim, $m)) $type = 'ul';
        elseif (preg_match('/^(\d{1,9})[.)]\s+(.+)$/', $trim, $m)) { $type = 'ol'; $num = (int)$m[1]; $m[1] = $m[2]; }
        if ($type) {
            $flushPara(); $flushItem();
            if ($list !== $type) {
                $closeList();
                // Keep the author's numbering when a list does not start at 1
                $html[] = $type === 'ol' && $num !== 1 ? '<ol start="' . $num . '">' : "<$type>";
                $list = $type;
            }
            $item = $m[1]; $gap = false;
            continue;
        }
        // A wrapped line right after an item (or an indented line after a blank) belongs to that item
        if ($list && $item !== null && (!$gap || preg_match('/^\s{2,}\S/', $line))) {
            $item .= ' ' . $trim; $gap = false;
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
