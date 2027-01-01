<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Seo;

/**
 * Safe JSON-LD encoding for Fluid templates (no broken JSON from quotes/newlines).
 */
final class StructuredDataEncoder
{
    public static function encode(mixed $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return str_replace('</', '<\/', $json);
    }
}