<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

// Only the classes under test, plus a stub for the one Omeka dependency.
spl_autoload_register(function ($class) {
    $prefix = 'IopnBranding\\';
    if (0 !== strncmp($class, $prefix, strlen($prefix))) {
        return;
    }
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require __DIR__ . '/OmekaSettingsStub.php';

$failures = 0;
$assertions = 0;

function assertSame($expected, $actual, $message)
{
    global $failures, $assertions;
    $assertions++;
    if ($expected !== $actual) {
        $failures++;
        fwrite(STDERR, sprintf(
            "FAIL: %s\n  expected: %s\n  actual:   %s\n",
            $message,
            var_export($expected, true),
            var_export($actual, true)
        ));
    }
}

function assertTrue($actual, $message)
{
    assertSame(true, (bool) $actual, $message);
}

function finish()
{
    global $failures, $assertions;
    if ($failures > 0) {
        fwrite(STDERR, sprintf("%d of %d assertions failed.\n", $failures, $assertions));
        exit(1);
    }
    echo sprintf("%d assertions passed.\n", $assertions);
}
