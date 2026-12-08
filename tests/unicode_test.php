<?php
/**
 * v2.0.1 regression test: every Ethiopic letter must pass through the blog renderer unchanged.
 * PCRE's \R (without /u) matches byte 0x85, which sits inside ህ (E1 88 85), ቅ (E1 89 85),
 * ኅ ዅ ጅ ፅ ᎅ ⶅ ⷅ ꬅ — splitting lines with it turned those letters into U+FFFD diamonds.
 * Run: php tests/unicode_test.php   (no database needed)
 */
declare(strict_types=1);
require __DIR__ . '/../app/lib/helpers.php';
require __DIR__ . '/../app/lib/markdown.php';

$ok = 0; $fail = 0;
$check = function (string $name, bool $cond) use (&$ok, &$fail) { $cond ? $ok++ : $fail++; echo ($cond ? '  ok   ' : '  FAIL ') . $name . "\n"; };

$all = '';
foreach ([[0x1200, 0x139F], [0x2D80, 0x2DDF], [0xAB00, 0xAB2F], [0x1E7E0, 0x1E7FF]] as [$a, $b])
    for ($c = $a; $c <= $b; $c++) $all .= mb_chr($c, 'UTF-8');
$letters = preg_split('//u', $all, -1, PREG_SPLIT_NO_EMPTY);

$doc = "## ርዕስ ህ ቅ\n\n$all\nህ ቅ ኅ ጅ ፅ\r\nሰላም ህ\n\n- ህዝብ\n- ቅርጽ\n\n1. ፅሁፍ\n\n> ጅማ ህ\n\n**ህ** *ቅ* `ህቅ`\n";
foreach (['md', 'paragraphs'] as $fn) {
    $html = $fn($doc);
    $check("$fn(): valid UTF-8", mb_check_encoding($html, 'UTF-8'));
    $check("$fn(): no U+FFFD", strpos($html, "\u{FFFD}") === false);
    $lost = array_filter($letters, fn($ch) => strpos($html, $ch) === false);
    $check("$fn(): all " . count($letters) . ' Ethiopic letters kept', !$lost);
}
$check('md(): ህ/ቅ in heading, list, quote, bold, code', (bool)preg_match('/<h2[^>]*>ርዕስ ህ ቅ<\/h2>/u', md("## ርዕስ ህ ቅ")) && strpos(md("- ህዝብ"), 'ህዝብ') !== false && strpos(md("> ጅማ ህ"), 'ጅማ ህ') !== false && strpos(md("**ህ**"), '<strong>ህ</strong>') !== false && strpos(md("`ህቅ`"), 'ህቅ') !== false);
$check('paragraphs(): line ending in ህ does not split the paragraph', substr_count(paragraphs("ሰላም ህ\nሌላ"), '<p>') === 1);
$check('paragraphs(): blank line still splits', substr_count(paragraphs("ህ\n\nቅ"), '<p>') === 2);
$check('lines(): ህ/ቅ kept, all line endings work', lines("a\r\nህ\rቅ\nb\n\n") === ['a', 'ህ', 'ቅ', 'b']);
$check('md(): 15 ህ/ቅ letters render with 0 diamonds', substr_count(md(str_repeat("ህ ቅ ", 7) . "ህ"), "\u{FFFD}") === 0 && mb_substr_count(md(str_repeat("ህ ቅ ", 7) . "ህ"), 'ህ') === 8);

// Ordered lists: one list, numbered 1–5, even when an item contains ህ/ቅ, items are separated by
// blank lines, or an item wraps onto a second line (used to restart as 1,2,3,4,1).
$ol = fn(string $h) => [preg_match_all('/<ol[ >]/', $h), preg_match_all('/<li>/', $h)];
$check('md(): 5-item list with ህ/ቅ stays one <ol>', $ol(md("1. መረጃ ማስገባት\n2. ጊዜ ይቆጥባል\n3. ስህተት ይቀንሳል\n4. ደህንነቱ የተጠበቀ ነው\n5. ቀላል")) === [1, 5]);
$check('md(): blank lines between items keep one list', $ol(md("1. a\n\n2. b\n\n3. c\n\n4. d\n\n5. e")) === [1, 5]);
$check('md(): wrapped item keeps one list', $ol(md("1. a\n2. b\n3. c\n4. d\nwrapped\n5. e")) === [1, 5] && strpos(md("1. d\nwrapped"), '<li>d wrapped</li>') !== false);
$check('md(): list starting at 3 keeps its number', strpos(md("3. c\n4. d"), '<ol start="3">') !== false);
$check('md(): paragraph after a list closes it', md("1. a\n\nAfter") === "<ol>\n<li>a</li>\n</ol>\n<p>After</p>");

echo "\nRESULT: $ok passed, $fail failed\n";
exit($fail ? 1 : 0);
