<?php // /unitTests/tests/DataFilesTest.php
// Fichiers de données et de déploiement : JSON valides, secrets jamais versionnés,
// exclusions de déploiement en place (le vrai ftp-config.json n'est jamais lu).

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DataFilesTest extends TestCase
{
    public static function jsonProvider(): array
    {
        return [
            'clubs' => ['php/config/clubs.json'],
            'parties' => ['php/config/parties.json'],
            'manifest' => ['php/manifest.json'],
            'ftp example' => ['php/config/ftp-config.example.json'],
        ];
    }

    #[DataProvider('jsonProvider')]
    public function testJsonIsValid(string $rel): void
    {
        $this->assertNotEmpty(kchess_test_json($rel));
    }

    public function testFtpSecretsAreGitignored(): void
    {
        $gitignore = (string) file_get_contents(KCHESS_ROOT . '/.gitignore');
        $this->assertStringContainsString('ftp-config.json', $gitignore);
    }

    public function testDeployExcludesSensitiveFiles(): void
    {
        $example = kchess_test_json('php/config/ftp-config.example.json');
        $php = array_values(array_filter($example['sync'], static fn ($e) => ($e['local'] ?? '') === 'php/'))[0] ?? null;
        $this->assertNotNull($php, 'Entrée sync php/ absente');
        foreach (['admin.php', 'config/ftp-config.json', '_SANDBOX/', 'cache/', '_tmp_*'] as $mustExclude) {
            $this->assertContains($mustExclude, $php['exclude'], "$mustExclude doit être exclu du déploiement");
        }
    }

    public function testSensitiveFoldersAreDeniedToWeb(): void
    {
        foreach (['php/config/.htaccess', 'php/cache/.htaccess', 'php/_SANDBOX/.htaccess', 'unitTests/.htaccess'] as $rel) {
            $this->assertFileExists(KCHESS_ROOT . '/' . $rel);
        }
    }

    public function testAndroidApkIsPublishedForProfileDownload(): void
    {
        $config = json_decode((string) file_get_contents(KCHESS_ROOT . '/php/config/game-config.json'), true);
        $install = $config['install'] ?? [];
        $apk = KCHESS_ROOT . '/php/' . ($install['apk_path'] ?? '');
        $this->assertFileExists($apk);
        $this->assertSame("PK\x03\x04", (string) file_get_contents($apk, false, null, 0, 4), 'APK = archive zip');
        $this->assertStringContainsString('href="<?php echo htmlspecialchars($apkPath); ?>"', (string) file_get_contents(KCHESS_ROOT . '/php/profile.php'));
        $this->assertFileExists(KCHESS_ROOT . '/php/download/.htaccess');
        // La version affichée doit être celle de l'APK construite
        $manifest = (string) file_get_contents(KCHESS_ROOT . '/apk/AndroidManifest.xml');
        $this->assertStringContainsString('android:versionName="' . ($install['apk_version'] ?? '?') . '"', $manifest);
    }

    public function testQrLibraryIsLoadedBeforeItsInlineUse(): void
    {
        // Régression V1.9.17 : librairie chargée après le script inline => QR codes vides, sans erreur.
        $html = (string) file_get_contents(KCHESS_ROOT . '/php/profile.php');
        $lib = strpos($html, 'src="js/qrcode.min.js');
        $use = strpos($html, 'typeof qrcode');
        $this->assertIsInt($lib);
        $this->assertIsInt($use);
        $this->assertLessThan($use, $lib);
    }

    public function testBotLevelFilesExist(): void
    {
        // Les storages de progression sont indexés par numéro de level : un level ne doit pas disparaître.
        foreach ([1, 2, 3, 4, 5, 6, 7, 8, 16] as $level) {
            $this->assertFileExists(KCHESS_ROOT . "/php/js/kchess/bots/Level_$level.js");
        }
    }
}
