<?php
namespace App\Services;

class QrCodeService
{
    /**
     * Generate inline SVG QR-code visual representation for Check-in
     */
    public static function generateSvg(string $code, int $size = 180): string
    {
        // Deterministic matrix generator based on crc32 and sha256 of code
        $hash = hash('sha256', $code);
        $gridSize = 21; // standard version 1 QR size
        $cellSize = $size / $gridSize;

        $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 {$size} {$size}' width='{$size}' height='{$size}'>";
        $svg .= "<rect width='{$size}' height='{$size}' fill='#ffffff'/>";

        // Finder patterns (top-left, top-right, bottom-left)
        $svg .= self::renderFinderPattern(0, 0, $cellSize);
        $svg .= self::renderFinderPattern($gridSize - 7, 0, $cellSize);
        $svg .= self::renderFinderPattern(0, $gridSize - 7, $cellSize);

        // Data module rendering
        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                // Skip finder patterns
                if (($r < 8 && $c < 8) || ($r < 8 && $c > $gridSize - 9) || ($r > $gridSize - 9 && $c < 8)) {
                    continue;
                }

                $bitIndex = ($r * $gridSize + $c) % 64;
                $char = $hash[$bitIndex];
                if (hexdec($char) % 2 === 1) {
                    $x = $c * $cellSize;
                    $y = $r * $cellSize;
                    $svg .= "<rect x='{$x}' y='{$y}' width='{$cellSize}' height='{$cellSize}' fill='#0f172a'/>";
                }
            }
        }

        $svg .= "</svg>";
        return $svg;
    }

    private static function renderFinderPattern(int $col, int $row, float $cellSize): string
    {
        $x = $col * $cellSize;
        $y = $row * $cellSize;
        $w7 = 7 * $cellSize;
        $w5 = 5 * $cellSize;
        $w3 = 3 * $cellSize;

        $svg = "<rect x='{$x}' y='{$y}' width='{$w7}' height='{$w7}' fill='#0f172a'/>";
        $svg .= "<rect x='" . ($x + $cellSize) . "' y='" . ($y + $cellSize) . "' width='{$w5}' height='{$w5}' fill='#ffffff'/>";
        $svg .= "<rect x='" . ($x + 2 * $cellSize) . "' y='" . ($y + 2 * $cellSize) . "' width='{$w3}' height='{$w3}' fill='#0d9488'/>";
        return $svg;
    }
}

