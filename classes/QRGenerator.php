<?php

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * QRGenerator — encapsule endroid/qr-code.
 *
 * Choix de la bibliothèque : endroid/qr-code est la référence PHP pour les QR codes —
 *   - API moderne (PHP 8+, builder pattern, immutable)
 *   - support PNG + SVG natifs
 *   - logo central, marge, niveau de correction d'erreur configurable
 *   - aucun binaire externe requis (GD suffit pour PNG, rien pour SVG)
 */
final class QRGenerator
{
    /** Renvoie le binaire PNG d'un QR code (avec ou sans logo central). */
    public static function png(string $url, ?string $logoPath = null, int $size = 600): string
    {
        $builder = new Builder(
            writer: new PngWriter(),
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 16,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            logoPath: ($logoPath && is_file($logoPath)) ? $logoPath : null,
            logoResizeToWidth: (int)($size * 0.22),
            logoPunchoutBackground: true,
        );
        return $builder->build()->getString();
    }

    /** Renvoie le SVG d'un QR code. */
    public static function svg(string $url, int $size = 600): string
    {
        $builder = new Builder(
            writer: new SvgWriter(),
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 16,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );
        return $builder->build()->getString();
    }
}
