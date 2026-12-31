<?php
/**
 * Validate _build/config.inc.php and print the package signature.
 *
 * Usage: php _build/ci/version.php [tag]
 *
 * With a tag, the tag must be vX.Y.Z or vX.Y.Z-<release>.
 */

$root = dirname(__DIR__, 2) . '/';
$config = require $root . '_build/config.inc.php';
$version = $config['version'];
$release = $config['release'];
$signature = $config['name_lower'] . '-' . $version . '-' . $release;
$errors = [];

$tag = isset($argv[1]) ? trim($argv[1]) : '';
if ($tag !== '') {
    if ($tag !== 'v' . $version && $tag !== 'v' . $version . '-' . $release) {
        $errors[] = "The tag {$tag} does not name version {$version}: use v{$version}.";
    }

    $changelog = (string)file_get_contents($root . 'core/components/' . $config['name_lower'] . '/docs/changelog.txt');
    if (strpos($changelog, $version) === false) {
        $errors[] = "core/components/{$config['name_lower']}/docs/changelog.txt has no section for {$version}.";
    }
}

if ($errors) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}

echo "version={$version}\n";
echo "signature={$signature}\n";
