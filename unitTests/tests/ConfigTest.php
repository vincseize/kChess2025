<?php // /unitTests/tests/ConfigTest.php
// game-config.json + config-loader.php : version, langues, thème, traductions.

use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    private static array $config;

    public static function setUpBeforeClass(): void
    {
        $_GET = $_COOKIE = [];
        self::$config = loadGameConfig();
    }

    public function testGameConfigIsValidJson(): void
    {
        $raw = kchess_test_json('php/config/game-config.json');
        $this->assertSame('CharlyChess', $raw['app_name'] ?? null);
    }

    public function testVersionIsSemver(): void
    {
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', (string) self::$config['version']);
    }

    public function testDefaultLangIsAvailable(): void
    {
        $this->assertContains(self::$config['default_lang'], self::$config['available_langs']);
    }

    public function testEveryAvailableLangIsLoaded(): void
    {
        foreach (self::$config['available_langs'] as $code) {
            $this->assertFileExists(KCHESS_ROOT . "/lang/$code.json");
            $this->assertArrayHasKey($code, self::$config['lang'], "Langue $code non chargée");
            $this->assertNotEmpty(self::$config['lang'][$code]);
        }
    }

    public function testCurrentLangDefaultsToDefaultLang(): void
    {
        $this->assertSame(self::$config['default_lang'], self::$config['current_lang']);
    }

    public function testPreferredLanguageFromGetAndInvalidValue(): void
    {
        $config = ['available_langs' => ['fr', 'en'], 'default_lang' => 'fr'];
        $_COOKIE = ['charlychess_lang' => 'en']; // évite setcookie() en CLI
        $_GET = ['lang' => 'en'];
        $this->assertSame('en', getPreferredLanguage($config));
        $_GET = ['lang' => 'xx'];
        $_COOKIE = [];
        $this->assertSame('fr', getPreferredLanguage($config));
        $_GET = [];
    }

    public function testTranslationFallsBackToFrenchThenKey(): void
    {
        $config = ['lang' => ['fr' => ['a' => 'A-fr', 'b' => 'B-fr'], 'en' => ['a' => 'A-en']]];
        $this->assertSame('A-en', getTranslation('a', 'en', $config));
        $this->assertSame('B-fr', getTranslation('b', 'en', $config));
        $this->assertSame('missing_key', getTranslation('missing_key', 'en', $config));
    }

    public function testThemeCssVariablesOnlyAcceptHexColors(): void
    {
        $css = getThemeCssVariables(['colors' => ['primary' => '#10B981', 'surface' => 'red;}body{x', 'text' => '#fff']]);
        $this->assertStringContainsString('--primary-color: #10B981;', $css);
        $this->assertStringContainsString('--site-text: #fff;', $css);
        $this->assertStringNotContainsString('red', $css);
    }

    public function testConfiguredColorsAreAllValidHex(): void
    {
        foreach (self::$config['colors'] ?? [] as $key => $color) {
            if (is_string($color) && str_starts_with($color, '#')) {
                $this->assertMatchesRegularExpression('/^#[0-9a-fA-F]{3}(?:[0-9a-fA-F]{3})?$/', $color, "colors.$key");
            }
        }
    }
}
