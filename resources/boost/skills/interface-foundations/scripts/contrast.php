<?php

declare(strict_types=1);

function fail(string $message): never
{
    fwrite(STDERR, "{$message}\n");

    exit(2);
}

function number(string $value, float $whole): float
{
    if (str_ends_with($value, '%')) {
        return (float) rtrim($value, '%') / 100;
    }

    return (float) $value / $whole;
}

function encode(float $linear): float
{
    $value = max(0.0, min(1.0, $linear));

    if ($value <= 0.0031308) {
        return 12.92 * $value;
    }

    return 1.055 * ($value ** (1 / 2.4)) - 0.055;
}

function fromHex(string $hex): array
{
    if (in_array(strlen($hex), [3, 4], true)) {
        $hex = implode('', array_map(fn (string $digit): string => $digit . $digit, str_split($hex)));
    }

    $channels = array_map(fn (string $pair): float => hexdec($pair) / 255, str_split($hex, 2));

    return [$channels[0], $channels[1], $channels[2], $channels[3] ?? 1.0];
}

function fromOklch(float $lightness, float $chroma, float $hue, float $alpha): array
{
    $a = $chroma * cos(deg2rad($hue));
    $b = $chroma * sin(deg2rad($hue));

    $long = ($lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
    $medium = ($lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
    $short = ($lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

    return [
        encode(4.0767416621 * $long - 3.3077115913 * $medium + 0.2309699292 * $short),
        encode(-1.2684380046 * $long + 2.6097574011 * $medium - 0.3413193965 * $short),
        encode(-0.0041960863 * $long - 0.7034186147 * $medium + 1.7076147010 * $short),
        $alpha,
    ];
}

function parse(string $color): array
{
    $value = strtolower(trim($color));

    if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $value, $match) === 1) {
        return fromHex($match[1]);
    }

    if (preg_match('/^(rgba?|oklch)\((.+)\)$/', $value, $match) !== 1) {
        fail("Can not read the color: {$color}. Use #rgb, #rrggbb, #rrggbbaa, rgb() or oklch().");
    }

    $parts = preg_split('/[\s,\/]+/', trim($match[2]));

    if (count($parts) < 3 || count($parts) > 4) {
        fail("Can not read the color: {$color}.");
    }

    $alpha = isset($parts[3]) ? number($parts[3], 1) : 1.0;

    if ($match[1] === 'oklch') {
        return fromOklch(number($parts[0], 1), (float) $parts[1], (float) $parts[2], $alpha);
    }

    return [number($parts[0], 255), number($parts[1], 255), number($parts[2], 255), $alpha];
}

function over(array $top, array $bottom): array
{
    return [
        $top[0] * $top[3] + $bottom[0] * (1 - $top[3]),
        $top[1] * $top[3] + $bottom[1] * (1 - $top[3]),
        $top[2] * $top[3] + $bottom[2] * (1 - $top[3]),
        1.0,
    ];
}

function luminance(array $color): float
{
    [$red, $green, $blue] = array_map(function (float $channel): float {
        if ($channel <= 0.04045) {
            return $channel / 12.92;
        }

        return (($channel + 0.055) / 1.055) ** 2.4;
    }, array_slice($color, 0, 3));

    return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
}

function hex(array $color): string
{
    return sprintf('#%02x%02x%02x', ...array_map(
        fn (float $channel): int => (int) round($channel * 255),
        array_slice($color, 0, 3),
    ));
}

if ($argc < 3 || $argc > 4) {
    fail("Usage: php contrast.php <foreground> <background> [<behind a translucent background>]\nColors: #rgb, #rrggbb, #rrggbbaa, rgb() or oklch(), each in quotes.");
}

$background = parse($argv[2]);

if ($background[3] < 1 && $argc !== 4) {
    fail('The background is translucent. Add the color behind it as a third argument.');
}

if ($background[3] < 1) {
    $background = over($background, over(parse($argv[3]), [1.0, 1.0, 1.0, 1.0]));
}

$foreground = over(parse($argv[1]), $background);

$lighter = max(luminance($foreground), luminance($background));
$darker = min(luminance($foreground), luminance($background));
$ratio = floor(($lighter + 0.05) / ($darker + 0.05) * 100) / 100;

echo 'Contrast of ' . hex($foreground) . ' on ' . hex($background) . ': ' . number_format($ratio, 2) . ":1\n";
echo 'Text, needs 4.5:1: ' . ($ratio >= 4.5 ? 'pass' : 'fail') . "\n";
echo 'Large text, icons and parts of controls, need 3:1: ' . ($ratio >= 3 ? 'pass' : 'fail') . "\n";
echo 'Small text on custom colors, target of 7:1: ' . ($ratio >= 7 ? 'reached' : 'not reached') . "\n";
