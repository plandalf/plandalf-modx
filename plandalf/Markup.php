<?php
namespace Plandalf;

final class Markup
{
    private static function escape($value)
    {
        // Keep user text literal through subsequent MODX parser passes.
        return str_replace(['[', ']'], ['&#91;', '&#93;'],
            htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }

    public static function render($type, array $props, $defaultMode)
    {
        $slug = trim($props['slug'] ?? '');
        if ($slug === '') {
            return '';
        }
        $mode = $props['mode'] ?? '';
        if (!in_array($mode, ['live', 'test'], true)) {
            $mode = $defaultMode === 'test' ? 'test' : 'live';
        }
        $frame = $props['frame'] ?? '';
        $tag = 'div';
        $text = '';
        if ($type === 'Timer') {
            $attributes = [
                'data-plandalf-promo' => $slug,
                'data-plandalf-frame' => in_array($frame, ['inline', 'bar', 'banner'], true) ? $frame : 'inline',
            ];
        } elseif ($type === 'Embed') {
            $attributes = ['data-plandalf-mount' => $slug, 'data-plandalf-mode' => $mode];
        } else {
            $tag = 'button';
            $text = self::escape($props['label'] ?? 'Buy now');
            $attributes = [
                'type' => 'button',
                'class' => $props['class'] ?? 'btn btn-primary',
                'data-plandalf-present' => $slug,
                'data-plandalf-mode' => $mode,
                'data-plandalf-frame' => in_array($frame, ['modal', 'slideout', 'bottom', 'fullscreen'], true)
                    ? $frame : 'modal',
                'data-plandalf-size' => $props['size'] ?? '',
                'data-plandalf-apply-promo' => $props['promo'] ?? '',
            ];
        }
        $html = '<' . $tag;
        foreach ($attributes as $name => $value) {
            if (is_string($value) && trim($value) !== '') {
                $html .= ' ' . $name . '="' . self::escape($value) . '"';
            }
        }
        return $html . '>' . $text . '</' . $tag . '>';
    }

    public static function inject($html, $host, $sitewide)
    {
        $host = strtolower(trim($host));
        $markup = preg_replace('~<!--.*?-->|<(script|style|textarea)\b([^>]*)>.*?</\1>~is', '<$1$2>', $html);
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.plandalf\.dev$/D', $host)
            || (!$sitewide && !preg_match('/<(?:div|button)\b[^>]*\sdata-plandalf-(?:present|mount|promo)=/i', $markup))
            || preg_match('~<script\b[^>]*\ssrc\s*=\s*["\x27]?https://[a-z0-9-]+\.plandalf\.dev/js/plandalf-sdk\.js\b~i', $markup)) {
            return $html;
        }
        $script = '<script async src="https://' . self::escape($host) . '/js/plandalf-sdk.js"></script>';
        $end = strripos($html, '</body>');
        return $end === false ? $html . $script : substr_replace($html, $script, $end, 0);
    }
}
