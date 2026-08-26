<?php
/**
 * Pigeon SEO - Utility Functions
 */
if (!defined('ABSPATH')) exit;

function seopigeon_normalize_url($url) {
    $url = trim($url);
    if (strlen($url) > 1 && substr($url, -1) === '/') {
        $url = rtrim($url, '/');
    }
    return $url;
}

/**
 * The allowlist for the small inline icons the meta box prints.
 *
 * wp_kses_post() drops <svg> outright, which is how the sparkle vanished from
 * every Generate with AI button: the markup was correct, the escaper removed it,
 * and the button rendered as text with a gap where the icon had been.
 *
 * @return array Tags and attributes wp_kses() should keep.
 */
function seopigeon_kses_icon_tags() {
    $shape = [
        'fill'             => true,
        'stroke'           => true,
        'stroke-width'     => true,
        'stroke-linecap'   => true,
        'stroke-linejoin'  => true,
    ];

    return [
        'svg'  => array_merge($shape, [
            'class'       => true,
            'width'       => true,
            'height'      => true,
            'viewbox'     => true,
            'xmlns'       => true,
            'aria-hidden' => true,
            'focusable'   => true,
            'role'        => true,
        ]),
        'path'    => array_merge($shape, ['d' => true]),
        'rect'    => array_merge($shape, ['x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true]),
        'circle'  => array_merge($shape, ['cx' => true, 'cy' => true, 'r' => true]),
        'line'    => array_merge($shape, ['x1' => true, 'y1' => true, 'x2' => true, 'y2' => true]),
        'polyline'=> array_merge($shape, ['points' => true]),
    ];
}
