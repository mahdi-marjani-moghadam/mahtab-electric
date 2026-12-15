<?php

namespace App\Support;

class ElementorTextExtractor
{
    /**
     * Pull only readable text/HTML out of an Elementor `_elementor_data` JSON tree.
     */
    public static function extract(?string $json): string
    {
        if (blank($json)) {
            return '';
        }

        $data = json_decode($json, true);

        if (! is_array($data)) {
            return '';
        }

        $html = static::walk($data);

        $html = preg_replace("/\n{3,}/", "\n\n", $html) ?? $html;

        return trim($html);
    }

    /**
     * @param  array<int, mixed>  $nodes
     */
    protected static function walk(array $nodes): string
    {
        $out = '';

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            if (($node['elType'] ?? null) === 'widget') {
                $out .= static::widget($node);
            }

            if (! empty($node['elements']) && is_array($node['elements'])) {
                $out .= static::walk($node['elements']);
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    protected static function widget(array $node): string
    {
        $type = (string) ($node['widgetType'] ?? '');
        $settings = is_array($node['settings'] ?? null) ? $node['settings'] : [];

        return match ($type) {
            'heading' => static::heading($settings),
            'text-editor' => static::cleanHtml($settings['editor'] ?? ''),
            'icon-box', 'image-box', 'counter', 'testimonial' => static::box($settings),
            'image' => static::image($settings),
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected static function heading(array $settings): string
    {
        $title = trim(strip_tags((string) ($settings['title'] ?? '')));

        if ($title === '') {
            return '';
        }

        $size = (string) ($settings['header_size'] ?? 'h2');
        $tag = in_array($size, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true) ? $size : 'h2';

        return "<{$tag}>{$title}</{$tag}>\n";
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected static function box(array $settings): string
    {
        $html = '';

        if (! empty($settings['title_text'])) {
            $html .= '<h3>'.trim(strip_tags((string) $settings['title_text']))."</h3>\n";
        }

        if (! empty($settings['description_text'])) {
            $html .= static::paragraph($settings['description_text'] ?? '');
        }

        return $html;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected static function image(array $settings): string
    {
        $url = $settings['image']['url'] ?? null;

        if (! is_string($url) || $url === '') {
            return '';
        }

        return '<p><img src="'.e(static::relativeUrl($url)).'" alt=""></p>'."\n";
    }

    protected static function paragraph(mixed $text): string
    {
        $text = trim(strip_tags((string) $text));

        return $text === '' ? '' : '<p>'.e($text)."</p>\n";
    }

    protected static function cleanHtml(mixed $html): string
    {
        if (! is_string($html) || trim($html) === '') {
            return '';
        }

        $html = static::rewriteUrls($html);

        return trim($html)."\n";
    }

    protected static function rewriteUrls(string $html): string
    {
        return str_replace(
            ['https://mahtab-electric.com', 'http://mahtab-electric.com', 'https://www.mahtab-electric.com'],
            ['', '', ''],
            $html,
        );
    }

    protected static function relativeUrl(string $url): string
    {
        return str_replace(
            ['https://mahtab-electric.com', 'http://mahtab-electric.com', 'https://www.mahtab-electric.com'],
            ['', '', ''],
            $url,
        );
    }
}
