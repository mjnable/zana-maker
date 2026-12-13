<?php

declare(strict_types=1);

namespace Zana\Maker\Tests;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\TestCase;
use Zana\Maker\GeneratedFile;
use Zana\Maker\Generator;

/**
 * FE-88: the design tokens of the UI/UX standard, which make:crud writes for its back office. Their text colours
 * meet WCAG 2.2 AA in both themes, nothing is loaded from another site, and an application's own files are kept.
 */
final class DesignTokensTest extends TestCase
{
    private string $base = '';

    #[Before]
    public function createBase(): void
    {
        $this->base = str_replace('\\', '/', sys_get_temp_dir()) . '/zana-maker-tokens-' . bin2hex(random_bytes(4));
        mkdir($this->base);
    }

    #[After]
    public function removeBase(): void
    {
        exec(PHP_OS_FAMILY === 'Windows' ? 'rmdir /s /q ' . escapeshellarg(str_replace('/', '\\', $this->base)) : 'rm -rf ' . escapeshellarg($this->base));
    }

    public function testEveryTextColourMeetsWcagAaInBothThemes(): void
    {
        $css = self::stub('assets-tokens');
        $this->assertSame(1, preg_match('/^:root \{(.*?)^\}/ms', $css, $light));
        $this->assertSame(1, preg_match('/:root:not\(\[data-theme="light"\]\) \{(.*?)^  \}/ms', $css, $system));
        $this->assertSame(1, preg_match('/^:root\[data-theme="dark"\] \{(.*?)^\}/ms', $css, $forced));
        $this->assertSame(self::colours($system[1] ?? ''), self::colours($forced[1] ?? ''), 'the system dark theme and data-theme="dark" are the same');
        $this->assertSame(array_keys(self::colours($light[1] ?? '')), array_keys(self::colours($forced[1] ?? '')), 'both themes define every colour role');

        $pairs = 0;
        foreach (['light' => self::colours($light[1] ?? ''), 'dark' => self::colours($forced[1] ?? '')] as $theme => $colour) {
            $checks = [];
            foreach (['bg', 'surface', 'surface-raised'] as $background) {
                foreach (['text', 'text-muted', 'accent', 'success', 'warning', 'danger', 'info'] as $text) {
                    $checks[] = [$text, $background, 4.5];
                }
                foreach (['border-strong', 'focus'] as $boundary) {
                    $checks[] = [$boundary, $background, 3.0];   // WCAG 1.4.11: controls and focus
                }
            }
            foreach (['success', 'warning', 'danger', 'info', 'accent'] as $role) {
                $checks[] = [$role, "{$role}-subtle", 4.5];
                $checks[] = ['text', "{$role}-subtle", 4.5];
            }
            $checks[] = ['on-accent', 'accent', 4.5];
            $checks[] = ['on-accent', 'accent-hover', 4.5];
            $checks[] = ['bg', 'danger', 4.5];   // a danger button when hovered

            foreach ($checks as [$foreground, $background, $minimum]) {
                $ratio = self::contrast($colour[$foreground], $colour[$background]);
                $this->assertGreaterThanOrEqual($minimum, $ratio, sprintf('%s: %s on %s is %.2f:1', $theme, $foreground, $background, $ratio));
                $pairs++;
            }
        }
        $this->assertSame(80, $pairs);
    }

    public function testTheStylesLoadNothingFromAnotherSiteAndUseOnlyTokens(): void
    {
        foreach (['assets-tokens', 'assets-admin'] as $stub) {
            $css = self::stub($stub);
            $this->assertStringNotContainsString('@import', $css, "{$stub}: no import");
            $this->assertDoesNotMatchRegularExpression('#url\(|https?://#i', $css, "{$stub}: no font, image or style from elsewhere: the CSP holds");
        }
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', self::stub('assets-tokens'));

        $admin = self::stub('assets-admin');
        $this->assertSame(0, preg_match('/#[0-9a-f]{3,8}\b/i', $admin), 'the back office takes every colour from a token');
        preg_match_all('/var\((--[a-z0-9-]+)\)/', $admin, $used);
        preg_match_all('/^\s*(--[a-z0-9-]+):/m', self::stub('assets-tokens'), $defined);
        $this->assertSame([], array_values(array_diff(array_unique($used[1]), $defined[1])), 'every token used is defined');
        $this->assertStringContainsString(':focus-visible', $admin, 'a visible focus');
    }

    public function testMakeCrudWritesTheStylesheetsOnlyWhenTheApplicationHasNone(): void
    {
        $generator = new Generator($this->base);
        $generator->write($generator->planModule('Blog', web: true));
        $paths = static fn (array $files): array => array_map(static fn (GeneratedFile $f): string => $f->relativePath, $files);

        $first = $generator->planCrud('Blog', 'Post', ['en']);
        $this->assertContains('public/assets/tokens.css', $paths($first));
        $this->assertContains('public/assets/admin.css', $paths($first));
        $generator->write($first);
        $this->assertSame(self::stub('assets-tokens'), (string) file_get_contents("{$this->base}/public/assets/tokens.css"));

        file_put_contents("{$this->base}/public/assets/tokens.css", ':root { --color-accent: #0b5; }');
        $second = $generator->planCrud('Blog', 'Page', ['en']);
        $this->assertNotContains('public/assets/tokens.css', $paths($second), "the application's tokens are kept");
        $this->assertNotContains('public/assets/admin.css', $paths($second));
        $this->assertNotContains('modules/Blog/Resources/views/admin/layout.php', $paths($second), 'one layout, shared');
    }

    /**
     * 2.43: the back office's layout has the theme switch of the UI/UX standard (section 6): theme.js applies a saved
     * choice in <head>, before the stylesheets and without defer; theme-switch.js runs the menu. Both are written
     * when missing, an application's own kept.
     */
    public function testMakeCrudWritesTheThemeSwitch(): void
    {
        $generator = new Generator($this->base);
        $generator->write($generator->planModule('Blog', web: true));
        $paths = static fn (array $files): array => array_map(static fn (GeneratedFile $f): string => $f->relativePath, $files);

        $generator->write($generator->planCrud('Blog', 'Post', ['en']));
        $this->assertSame(self::stub('assets-theme'), str_replace("\r\n", "\n", (string) file_get_contents("{$this->base}/public/assets/theme.js")));
        $this->assertSame(self::stub('assets-theme-switch'), str_replace("\r\n", "\n", (string) file_get_contents("{$this->base}/public/assets/theme-switch.js")));

        $layout = str_replace("\r\n", "\n", (string) file_get_contents("{$this->base}/modules/Blog/Resources/views/admin/layout.php"));
        $script = strpos($layout, "<script src=\"<?= \$this->asset('assets/theme.js') ?>\"></script>");
        $this->assertNotFalse($script, 'theme.js without defer');
        $this->assertLessThan(strpos($layout, '<link rel="stylesheet"'), $script, 'before the stylesheets');
        $this->assertStringContainsString("<script src=\"<?= \$this->asset('assets/theme-switch.js') ?>\" defer></script>", $layout);
        $this->assertStringContainsString('<div class="theme-switch" data-choice="system" hidden>', $layout, 'hidden without JavaScript');
        $this->assertStringContainsString('aria-haspopup="menu" aria-expanded="false" aria-controls="theme-menu"', $layout);
        $this->assertSame(['system', 'light', 'dark'], preg_match_all('/role="menuitemradio" aria-checked="(?:true|false)" data-theme-value="([a-z]+)"/', $layout, $values) === 3 ? $values[1] : []);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=|<script>/', $layout, 'no inline script or handler: the CSP holds');

        $this->assertStringContainsString("localStorage.getItem('theme')", self::stub('assets-theme'));
        $this->assertStringContainsString("const KEY = 'theme';", self::stub('assets-theme-switch'), 'the switch saves under the key theme.js reads');
        $this->assertStringContainsString('.theme-switch[hidden], .theme-switch__menu[hidden] { display: none; }', self::stub('assets-admin'));

        file_put_contents("{$this->base}/public/assets/theme.js", '// mine');
        $second = $paths($generator->planCrud('Blog', 'Page', ['en']));
        $this->assertNotContains('public/assets/theme.js', $second, "the application's own is kept");
        $this->assertNotContains('public/assets/theme-switch.js', $second);
    }

    private static function stub(string $name): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents(dirname(__DIR__) . "/stubs/{$name}.stub"));
    }

    /**
     * @return array<string, string> Colour role => #rrggbb
     */
    private static function colours(string $block): array
    {
        preg_match_all('/--color-([a-z-]+):\s*(#[0-9a-f]{6});/', $block, $match);

        return array_combine($match[1], $match[2]);
    }

    private static function contrast(string $a, string $b): float
    {
        [$x, $y] = [self::luminance($a), self::luminance($b)];

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $channel = static function (int $offset) use ($hex): float {
            $value = hexdec(substr($hex, $offset, 2)) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $channel(1) + 0.7152 * $channel(3) + 0.0722 * $channel(5);
    }
}
