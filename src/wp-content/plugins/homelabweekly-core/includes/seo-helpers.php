<?php

if (!defined('ABSPATH') && !defined('HOMELABWEEKLY_SEO_HELPERS')) {
    exit;
}

/**
 * Pure helpers for Homelab Weekly SEO fallbacks. Safe to load without WordPress
 * (tests define HOMELABWEEKLY_SEO_HELPERS).
 */

/**
 * @param mixed $value
 * @return bool
 */
function homelabweekly_core_meta_value_empty($value)
{
    if ($value === null) {
        return true;
    }
    if (is_string($value)) {
        return trim($value) === '';
    }
    if (is_array($value)) {
        if ($value === array()) {
            return true;
        }
        if (isset($value['url'])) {
            return trim((string) $value['url']) === '';
        }
        if (isset($value['content'])) {
            return trim((string) $value['content']) === '';
        }
    }
    return false;
}

/**
 * Auto-generated Hostinger/Spectra starter copy still present on Features, Pricing, and Contact.
 *
 * @param string $text
 * @return bool
 */
function homelabweekly_core_looks_like_placeholder_text($text)
{
    $haystack = strtolower(wp_strip_all_tags_compat($text));
    if ($haystack === '') {
        return false;
    }

    $needles = array(
        'lorem ipsum',
        'consectetur adipiscing',
        'ut et massa mi',
        'pellentesque sit amet sapien',
        'aliquam in hendrerit urna',
    );

    foreach ($needles as $needle) {
        if (strpos($haystack, $needle) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * Attachment titles that are filenames, starter-kit labels, or otherwise unusable as alt text.
 *
 * @param string $title
 * @return bool
 */
function homelabweekly_core_title_is_usable_alt($title)
{
    $title = trim(wp_strip_all_tags_compat($title));
    if ($title === '' || strlen($title) < 3) {
        return false;
    }

    if (preg_match('/\.(png|jpe?g|gif|webp|svg|ico)$/i', $title)) {
        return false;
    }

    $lower = strtolower($title);
    $blocked = array(
        'untitled',
        'default',
        'placeholder',
        'image',
        'img',
        'photo',
        'screenshot',
        'demo-screenshot',
        'demo screenshot',
        'video',
        'testimonial',
        'osas',
        'osas-long',
    );
    if (in_array($lower, $blocked, true)) {
        return false;
    }

    if (preg_match('/^(group|mask|member|layer)\s*[\d._-]*$/i', $title)) {
        return false;
    }

    return true;
}

/**
 * @param string $title
 * @return string
 */
function homelabweekly_core_humanize_attachment_title($title)
{
    $title = trim(wp_strip_all_tags_compat($title));
    $title = preg_replace('/\.(png|jpe?g|gif|webp|svg|ico)$/i', '', $title);
    if ($title === null) {
        return '';
    }

    if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)+$/', $title)) {
        $title = str_replace('-', ' ', $title);
    }

    $title = preg_replace('/\s+/', ' ', $title);
    if (!is_string($title)) {
        return '';
    }

    $title = trim($title);
    if ($title === '') {
        return '';
    }

    if (function_exists('mb_convert_case')) {
        return mb_convert_case($title, MB_CASE_TITLE, 'UTF-8');
    }

    return ucwords($title);
}

/**
 * Pick alt text: existing alt, then media-library alt, then a usable title, then a context fallback.
 *
 * @param string $existing_alt
 * @param string $media_alt
 * @param string $attachment_title
 * @param string $context_fallback Post title, site name, etc.
 * @return string
 */
function homelabweekly_core_resolve_alt($existing_alt, $media_alt, $attachment_title, $context_fallback = '')
{
    $existing_alt = trim(wp_strip_all_tags_compat($existing_alt));
    if ($existing_alt !== '') {
        return $existing_alt;
    }

    $media_alt = trim(wp_strip_all_tags_compat($media_alt));
    if ($media_alt !== '') {
        return $media_alt;
    }

    if (homelabweekly_core_title_is_usable_alt($attachment_title)) {
        return homelabweekly_core_humanize_attachment_title($attachment_title);
    }

    $context_fallback = trim(wp_strip_all_tags_compat($context_fallback));
    if ($context_fallback !== '') {
        return $context_fallback;
    }

    return '';
}

/**
 * @param string $text
 * @param int    $max
 * @return string
 */
function homelabweekly_core_trim_meta_description($text, $max = 160)
{
    $text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags_compat($text)));
    if ($text === '' || $max < 1) {
        return '';
    }

    if (homelabweekly_core_string_length($text) <= $max) {
        return $text;
    }

    $cut = homelabweekly_core_string_slice($text, 0, $max);
    $space = homelabweekly_core_string_rpos($cut, ' ');
    if ($space !== false && $space > (int) ($max * 0.6)) {
        $cut = homelabweekly_core_string_slice($cut, 0, $space);
    }

    return rtrim($cut, " \t.,;:-") . '…';
}

/**
 * @param string $text
 * @return int
 */
function homelabweekly_core_string_length($text)
{
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($text, 'UTF-8');
    }
    return strlen($text);
}

/**
 * @param string $text
 * @param int    $start
 * @param int    $length
 * @return string
 */
function homelabweekly_core_string_slice($text, $start, $length)
{
    if (function_exists('mb_substr')) {
        $slice = mb_substr($text, $start, $length, 'UTF-8');
        return is_string($slice) ? $slice : '';
    }
    $slice = substr($text, $start, $length);
    return is_string($slice) ? $slice : '';
}

/**
 * @param string $haystack
 * @param string $needle
 * @return int|false
 */
function homelabweekly_core_string_rpos($haystack, $needle)
{
    if (function_exists('mb_strrpos')) {
        return mb_strrpos($haystack, $needle, 0, 'UTF-8');
    }
    return strrpos($haystack, $needle);
}

/**
 * Fallback description for category/tag archives that have no term description.
 *
 * @param string $term_name
 * @param string $taxonomy category|post_tag
 * @param string $site_name
 * @param string $tagline
 * @return string
 */
function homelabweekly_core_archive_description($term_name, $taxonomy, $site_name, $tagline)
{
    $term_name = trim(wp_strip_all_tags_compat($term_name));
    $site_name = trim(wp_strip_all_tags_compat($site_name));
    $tagline = trim(wp_strip_all_tags_compat($tagline));

    if ($term_name === '') {
        return homelabweekly_core_trim_meta_description($tagline !== '' ? $tagline : $site_name);
    }

    $kind = $taxonomy === 'post_tag' ? 'tagged' : 'in';
    $lead = sprintf('Articles %s %s from %s.', $kind, $term_name, $site_name !== '' ? $site_name : 'Homelab Weekly');
    if ($tagline !== '') {
        $lead .= ' ' . $tagline;
    }

    return homelabweekly_core_trim_meta_description($lead);
}

/**
 * @param array<string, mixed> $tags
 * @param string               $url
 * @param int                  $width
 * @param int                  $height
 * @return array<string, mixed>
 */
function homelabweekly_core_facebook_tags_ensure_image($tags, $url, $width = 0, $height = 0)
{
    if (!is_array($tags)) {
        $tags = array();
    }

    $url = trim($url);
    if ($url === '') {
        return $tags;
    }

    if (!homelabweekly_core_meta_value_empty(isset($tags['og:image']) ? $tags['og:image'] : null)) {
        return $tags;
    }

    $tags['og:image'] = $url;
    if (strpos($url, 'https://') === 0) {
        $tags['og:image:secure_url'] = $url;
    }
    if ($width > 0) {
        $tags['og:image:width'] = (string) (int) $width;
    }
    if ($height > 0) {
        $tags['og:image:height'] = (string) (int) $height;
    }

    return $tags;
}

/**
 * @param array<string, mixed> $tags
 * @param string               $url
 * @param string               $alt
 * @return array<string, mixed>
 */
function homelabweekly_core_twitter_tags_ensure_image($tags, $url, $alt = '')
{
    if (!is_array($tags)) {
        $tags = array();
    }

    $url = trim($url);
    if ($url === '') {
        return $tags;
    }

    if (homelabweekly_core_meta_value_empty(isset($tags['twitter:image']) ? $tags['twitter:image'] : null)) {
        $tags['twitter:image'] = $url;
    }
    if ($alt !== '' && homelabweekly_core_meta_value_empty(isset($tags['twitter:image:alt']) ? $tags['twitter:image:alt'] : null)) {
        $tags['twitter:image:alt'] = $alt;
    }
    if (homelabweekly_core_meta_value_empty(isset($tags['twitter:card']) ? $tags['twitter:card'] : null)) {
        $tags['twitter:card'] = 'summary_large_image';
    }

    return $tags;
}

/**
 * Add Organization.logo when AIOSEO emitted Organization without one.
 * Walks a @graph list, a keyed graph map, or a wrapped JSON-LD document.
 *
 * @param mixed                $graphs
 * @param array<string, mixed> $logo ImageObject-shaped logo.
 * @return mixed
 */
function homelabweekly_core_schema_add_organization_logo($graphs, $logo)
{
    if (!is_array($graphs) || !is_array($logo) || empty($logo['url'])) {
        return $graphs;
    }

    homelabweekly_core_schema_walk_add_logo($graphs, $logo);
    return $graphs;
}

/**
 * @param mixed                $node
 * @param array<string, mixed> $logo
 * @return void
 */
function homelabweekly_core_schema_walk_add_logo(&$node, $logo)
{
    if (!is_array($node)) {
        return;
    }

    $type = isset($node['@type']) ? $node['@type'] : null;
    $is_org = $type === 'Organization' || (is_array($type) && in_array('Organization', $type, true));
    if ($is_org && homelabweekly_core_meta_value_empty(isset($node['logo']) ? $node['logo'] : null)) {
        $node['logo'] = $logo;
    }

    foreach ($node as $key => &$child) {
        if ($key === '@context' || $key === '@type' || $key === '@id') {
            continue;
        }
        if (is_array($child)) {
            homelabweekly_core_schema_walk_add_logo($child, $logo);
        }
    }
    unset($child);
}

/**
 * Replace empty or placeholder descriptions; leave editor-authored copy alone.
 *
 * @param string $current
 * @param string $fallback
 * @return string
 */
function homelabweekly_core_coalesce_description($current, $fallback)
{
    $current = trim((string) $current);
    $fallback = trim((string) $fallback);

    if ($current !== '' && !homelabweekly_core_looks_like_placeholder_text($current)) {
        return $current;
    }

    if ($fallback === '' || homelabweekly_core_looks_like_placeholder_text($fallback)) {
        return $current;
    }

    return homelabweekly_core_trim_meta_description($fallback);
}

/**
 * wp_strip_all_tags when WordPress is loaded; a conservative fallback for tests.
 *
 * @param string $text
 * @return string
 */
/**
 * Set or replace the alt attribute on a single opening <img> tag.
 *
 * @param string $img_tag
 * @param string $alt
 * @return string
 */
function homelabweekly_core_set_img_alt_attribute($img_tag, $alt)
{
    if (!is_string($img_tag) || $img_tag === '' || $alt === '') {
        return $img_tag;
    }

    $escaped = $alt;
    if (function_exists('esc_attr')) {
        $escaped = esc_attr($alt);
    } else {
        $escaped = htmlspecialchars($alt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    if (preg_match('/\balt=(["\'])[^"\']*\1/i', $img_tag)) {
        $updated = preg_replace('/\balt=(["\'])[^"\']*\1/i', 'alt="' . $escaped . '"', $img_tag, 1);
        return is_string($updated) ? $updated : $img_tag;
    }

    $updated = preg_replace('/<img\b/i', '<img alt="' . $escaped . '"', $img_tag, 1);
    return is_string($updated) ? $updated : $img_tag;
}

/**
 * @param string $text
 * @return string
 */
function wp_strip_all_tags_compat($text)
{
    $text = (string) $text;
    if (function_exists('wp_strip_all_tags')) {
        return wp_strip_all_tags($text);
    }

    $text = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $text);
    $text = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $text);
    $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return is_string($text) ? $text : '';
}
