<?php // /unitTests/tests/ClockTest.php
// Pendule autonome : cohérence statique clock.php <-> chess-clock.js (évite un JS qui
// cherche un élément absent de la page et plante toute la pendule).

use PHPUnit\Framework\TestCase;

final class ClockTest extends TestCase
{
    private static string $html;
    private static string $js;

    public static function setUpBeforeClass(): void
    {
        self::$html = (string) file_get_contents(KCHESS_ROOT . '/php/clock.php');
        self::$js = (string) file_get_contents(KCHESS_ROOT . '/php/js/kchess/ui/chess-clock.js');
    }

    public function testEveryIdUsedByJsExistsInPage(): void
    {
        preg_match_all("/getElementById\\(\\s*'([^']+)'\\s*\\)/", self::$js, $m);
        $this->assertNotEmpty($m[1]);
        foreach (array_unique($m[1]) as $id) {
            $this->assertStringContainsString('id="' . $id . '"', self::$html, "#$id utilisé par chess-clock.js mais absent de clock.php");
        }
    }

    public function testPresetsAreValidAndUnique(): void
    {
        preg_match_all('/class="clock-preset[^"]*"\s+data-minutes="(\d+)"\s+data-increment="(\d+)"[^>]*>([^<]+)</', self::$html, $m, PREG_SET_ORDER);
        $this->assertGreaterThanOrEqual(8, count($m));
        $seen = [];
        foreach ($m as [, $min, $inc, $label]) {
            $this->assertGreaterThanOrEqual(1, (int) $min);
            $this->assertLessThanOrEqual(180, (int) $min);
            $this->assertLessThanOrEqual(60, (int) $inc);
            $this->assertSame("$min +$inc", trim($label), 'Libellé du preset incohérent');
            $this->assertArrayNotHasKey("$min:$inc", $seen, "Preset $min+$inc en double");
            $seen["$min:$inc"] = true;
        }
        $this->assertArrayHasKey('10:0', $seen, 'Le preset de repli 10+0 doit exister');
    }

    public function testClickSoundExists(): void
    {
        $this->assertMatchesRegularExpression('/data-sound-src="([^"]+)"/', self::$html);
        preg_match('/data-sound-src="([^"]+)"/', self::$html, $m);
        $this->assertFileExists(KCHESS_ROOT . '/php/' . $m[1]);
    }

    public function testLocalAssetsExist(): void
    {
        preg_match_all('/(?:src|href)="((?:js|css)\/[^"?]+)/', self::$html, $m);
        $this->assertNotEmpty($m[1]);
        foreach (array_unique($m[1]) as $asset) {
            $this->assertFileExists(KCHESS_ROOT . '/php/' . $asset);
        }
    }
}
