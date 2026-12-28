<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Tests\Unit\Core;

use KaririCode\Sanitizer\Core\ScriptAndStyle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: ScriptAndStyleTest ─────────────────────────────────────────
// Which script and style elements go, and that the work stays linear.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(ScriptAndStyle::class)]
final class ScriptAndStyleTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}> the text that is left, the text given
     */
    public static function texts(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'no element' => ['a <b>c</b> < d', 'a <b>c</b> < d'];
        yield 'other names with the same letter' => ['<span>a</span><strong>b</strong><s>', '<span>a</span><strong>b</strong><s>'];
        yield 'a script between text' => ['ac', 'a<script>b</script>c'];
        yield 'a style between text' => ['ac', 'a<style>b</style>c'];
        yield 'an empty element' => ['', '<script></script>'];
        yield 'several elements' => ['1234', '1<script>a</script>2<style>b</style>3<script>c</script>4'];
        yield 'elements side by side' => ['x', '<script>a</script><script>b</script><style>c</style><style>d</style>x'];
        yield 'any letter case, the rest as it was' => ['AçZ', 'A<SCRIPT>B</script>ç<Style>B</STYLE>Z'];
        yield 'attributes' => ['x', '<script type="a" async>b</script>x'];
        yield 'whitespace in both tags' => ['x', "<script\n\t>a</script \t\n\v\f\r>x"];
        yield 'a tag ends at its first >' => ['x', '<script a=">">b</script>x'];
        yield 'the last > of a tag is not needed' => ['<script b</script>x', '<script b</script>x'];
        yield 'the > of an end tag closes the start tag' => ['x', '<script b</script></script>x'];
        yield 'a longer name' => ['<scripts>a</script>', '<scripts>a</script>'];
        yield 'a name with a digit' => ['<style1>a</style>', '<style1>a</style>'];
        yield 'a name with an underscore' => ['<script_>a</script>', '<script_>a</script>'];
        yield 'a name that starts alike' => ['<scripp>a</script><styli>b</style>', '<scripp>a</script><styli>b</style>'];
        yield 'a hyphen ends the name' => ['x', '<script-a>b</script>x'];
        yield 'a slash ends the name' => ['x', '<script/>b</script>x'];
        yield 'an accented letter ends the name' => ['x', '<scripté>b</script>x'];
        yield 'an end tag with a longer name' => ['x', '<script>a</scripts>b</script>x'];
        yield 'an end tag with an attribute' => ['x', '<script>a</script b>c</script>x'];
        yield 'an end tag inside an unfinished one' => ['x', '<script>a</script </script>x'];
        yield 'never closed' => ['a<script>b', 'a<script>b'];
        yield 'never finished' => ['a<script', 'a<script'];
        yield 'an end tag that is never finished' => ['<script>a</script ', '<script>a</script '];
        yield 'closed by the other name' => ['<script>a</style>', '<script>a</style>'];
        yield 'an end tag before the element' => ['</script><script>a', '</script><script>a'];
        yield 'an end tag before a closed element' => ['</script>x', '</script><script>a</script>x'];
        yield 'an end tag left over' => ['</script>x', '<script>a</script></script>x'];
        yield 'a second start inside the first' => ['x', '<script>a<script>b</script>x'];
        yield 'an unclosed style around a script' => ['<style>ab', '<style>a<script>c</script>b'];
        yield 'an unclosed style that shares the > of a script' => ['<style b', '<style <script>a</script>b'];
        yield 'a style inside a script' => ['x', '<script>a<style>b</script>x'];
        yield 'elements that cross' => ['c</style>', '<script>a<style>b</script>c</style>'];
        yield 'a comment does not hide an element' => ['<!--  -->', '<!-- <script>a</script> -->'];
        yield 'a comment inside a script' => ['x', '<script><!-- a --></script>x'];
        yield 'removal may leave a new element' => ['<script>b</script>', '<scr<script>a</script>ipt>b</script>'];
        yield 'bytes that are not UTF-8' => ["\xff\xfe", "\xff<script>\xfd</script>\xfe"];
    }

    #[Test]
    #[DataProvider('texts')]
    public function closedElementsGoWithTheirContent(string $expected, string $html): void
    {
        self::assertSame($expected, ScriptAndStyle::removedFrom($html));
    }

    /**
     * A scan that starts again for each element would read more than 10^10
     * bytes here; this one reads each text a few times.
     *
     * @return iterable<string, array{string, string}> the text that is left, the text given
     */
    public static function repetitions(): iterable
    {
        foreach (['<script' => 400_000, '<script><style>' => 150_000, '<script></script ' => 150_000] as $part => $times) {
            $html = str_repeat($part, $times);

            yield $part => [$html, $html];
        }

        yield 'one end tag for all' => ['x', str_repeat('<script>', 150_000) . '</script>x'];
    }

    #[Test]
    #[DataProvider('repetitions')]
    #[Group('fail-closed')]
    public function repeatedElementsDoNotRepeatTheWork(string $expected, string $html): void
    {
        self::assertTrue(ScriptAndStyle::removedFrom($html) === $expected, 'The elements were not removed as expected.');
    }
}
