<?php

declare(strict_types=1);

use MonkeysLegion\DevServer\FileWatcher;
use PHPUnit\Framework\TestCase;

final class FileWatcherTest extends TestCase
{
    public function testReportsNewWatchedFilesButIgnoresOtherExtensions(): void
    {
        $this->expectOutputRegex('/Watching 1 files.*New file: added\.php/s');
        $directory = sys_get_temp_dir() . '/ml-watch-' . bin2hex(random_bytes(12));
        self::assertTrue(mkdir($directory));
        try {
            file_put_contents("$directory/initial.php", '<?php');
            $watcher = new FileWatcher([$directory], ['php']);
            $scan = new ReflectionMethod(FileWatcher::class, 'scanFiles');
            $changed = new ReflectionMethod(FileWatcher::class, 'hasChanges');
            $scan->invoke($watcher);
            self::assertFalse($changed->invoke($watcher));
            file_put_contents("$directory/ignored.txt", 'ignored');
            self::assertFalse($changed->invoke($watcher));
            file_put_contents("$directory/added.php", '<?php');
            self::assertTrue($changed->invoke($watcher));
        } finally {
            foreach (glob("$directory/*") ?: [] as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
