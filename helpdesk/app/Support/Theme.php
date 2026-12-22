<?php

namespace App\Support;

// Turns the colours in config/helpdesk.php (or .env) into CSS variables used by public/css/helpdesk.css.
class Theme
{
    // One colour: your own override if it is a valid #RRGGBB value, otherwise the preset's colour.
    public static function color(string $key): string
    {
        $cfg = config('helpdesk.theme');
        $preset = $cfg['presets'][$cfg['preset']] ?? reset($cfg['presets']);

        return self::hex($cfg[$key] ?? null) ?? self::hex($preset[$key] ?? null) ?? '#1F5FBF';
    }

    // The <style> contents for the page: only validated colours are ever written.
    public static function css(): string
    {
        $primary = self::color('primary');

        return ':root{'
            .'--hd-primary:'.$primary.';'
            .'--hd-primary-rgb:'.self::rgb($primary).';'
            .'--hd-navbar:'.self::color('navbar').';'
            .'--hd-bg:'.self::color('background').';'
            .'}';
    }

    private static function hex(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtoupper($value) : null;
    }

    private static function rgb(string $hex): string
    {
        return hexdec(substr($hex, 1, 2)).', '.hexdec(substr($hex, 3, 2)).', '.hexdec(substr($hex, 5, 2));
    }
}
