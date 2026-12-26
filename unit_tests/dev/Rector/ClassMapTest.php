<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/dev/rector/build-class-map.php';

/**
 * The #635 class map (dev/rector/class-map.php) lists every w2p_* class in
 * classes/w2p, with the Web2project\ name the PSR-4 plan gives it.
 *
 * Once #635 moves the classes, the new names exist and the map has done its
 * job: remove this test and dev/rector with that change.
 */
final class ClassMapTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    public function testTheCommittedMapIsCurrent(): void
    {
        $built = w2p_rector_class_map_source(w2p_rector_class_map(self::ROOT . '/classes/w2p'));

        $this->assertSame(
            $built,
            file_get_contents(self::ROOT . '/dev/rector/class-map.php'),
            'Rebuild it: php dev/rector/build-class-map.php'
        );
    }

    public function testEveryOldNameLoadsAndEveryNewNameIsFree(): void
    {
        /** @var array<string, string> $map */
        $map = require self::ROOT . '/dev/rector/class-map.php';

        $this->assertGreaterThan(70, count($map));
        $this->assertSame(count($map), count(array_unique($map)), 'two classes would get the same name');
        foreach ($map as $old => $new) {
            $this->assertStringStartsWith('w2p_', $old);
            $this->assertSame('Web2project\\' . str_replace('_', '\\', substr($old, 4)), $new);
            $this->assertFalse(class_exists($new) || interface_exists($new), $new . ' is already taken');
        }
        $this->assertSame('Web2project\\Core\\CAppUI', $map['w2p_Core_CAppUI']);
        $this->assertSame('Web2project\\Exceptions\\FileSystem', $map['w2p_Exceptions_FileSystem']);
    }
}
