<?php // /unitTests/tests/LangTest.php
// /lang/*.json : JSON valide, mêmes clés que fr.json (référence), aucune valeur vide.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LangTest extends TestCase
{
    /** Clés "a.b.c" de toutes les feuilles d'un tableau. */
    private static function flatKeys(array $data, string $prefix = ''): array
    {
        $keys = [];
        foreach ($data as $k => $v) {
            $path = $prefix === '' ? (string) $k : "$prefix.$k";
            if (is_array($v) && $v !== [] && !array_is_list($v)) {
                $keys = array_merge($keys, self::flatKeys($v, $path));
            } else {
                $keys[$path] = $v;
            }
        }
        return $keys;
    }

    public static function langProvider(): array
    {
        $codes = kchess_test_json('php/config/game-config.json')['available_langs'];
        return array_combine($codes, array_map(static fn ($c) => [$c], $codes));
    }

    #[DataProvider('langProvider')]
    public function testSameKeysAsFrench(string $code): void
    {
        $ref = self::flatKeys(kchess_test_json('lang/fr.json'));
        $lang = self::flatKeys(kchess_test_json("lang/$code.json"));
        $this->assertSame([], array_values(array_diff(array_keys($ref), array_keys($lang))), "$code.json : clés manquantes");
        $this->assertSame([], array_values(array_diff(array_keys($lang), array_keys($ref))), "$code.json : clés en trop");
    }

    #[DataProvider('langProvider')]
    public function testNoEmptyStrings(string $code): void
    {
        $empty = array_keys(array_filter(
            self::flatKeys(kchess_test_json("lang/$code.json")),
            static fn ($v) => is_string($v) && trim($v) === ''
        ));
        $this->assertSame([], $empty, "$code.json : valeurs vides");
    }
}
