<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once HOMELABWEEKLY_CORE_DIR . 'includes/seo-helpers.php';

add_filter('wp_get_attachment_image_attributes', 'homelabweekly_core_attachment_image_alt', 20, 3);
add_filter('render_block', 'homelabweekly_core_render_block_image_alt', 20, 2);
add_action('wp_head', 'homelabweekly_core_wp_head_fallbacks', 30);

add_filter('aioseo_facebook_tags', 'homelabweekly_core_filter_aioseo_facebook_tags');
add_filter('aioseo_twitter_tags', 'homelabweekly_core_filter_aioseo_twitter_tags');
add_filter('aioseo_description', 'homelabweekly_core_filter_aioseo_description');
add_filter('aioseo_schema_output', 'homelabweekly_core_filter_aioseo_schema_output');
add_filter('aioseo_llms_post_description', 'homelabweekly_core_filter_aioseo_llms_post_description', 10, 2);
add_filter('aioseo_llms_term_description', 'homelabweekly_core_filter_aioseo_llms_term_description', 10, 2);

/**
 * Fill empty alt on images that go through wp_get_attachment_image().
 *
 * @param array<string, string> $attr
 * @param WP_Post               $attachment
 * @param string|int[]          $size
 * @return array<string, string>
 */
function homelabweekly_core_attachment_image_alt($attr, $attachment, $size = '')
{
    unset($size);

    if (!is_array($attr)) {
        $attr = array();
    }
    if (!$attachment instanceof WP_Post) {
        return $attr;
    }

    $existing = isset($attr['alt']) ? (string) $attr['alt'] : '';
    $media_alt = (string) get_post_meta($attachment->ID, '_wp_attachment_image_alt', true);
    $title = get_the_title($attachment);
    $fallback = homelabweekly_core_image_context_fallback($attachment->ID);

    $resolved = homelabweekly_core_resolve_alt($existing, $media_alt, is_string($title) ? $title : '', $fallback);
    if ($resolved !== '') {
        $attr['alt'] = $resolved;
    }

    return $attr;
}

/**
 * Gutenberg core/image (header/footer mark, in-content images) often stores alt="".
 *
 * @param string               $block_content
 * @param array<string, mixed> $block
 * @return string
 */
function homelabweekly_core_render_block_image_alt($block_content, $block)
{
    if (!is_string($block_content) || $block_content === '' || !is_array($block)) {
        return $block_content;
    }

    $name = isset($block['blockName']) ? (string) $block['blockName'] : '';
    if ($name !== 'core/image' && $name !== 'core/site-logo') {
        return $block_content;
    }

    if (!preg_match('/<img\b[^>]*>/i', $block_content, $match)) {
        return $block_content;
    }

    $img = $match[0];
    if (preg_match('/\balt=(["\'])([^"\']*)\1/i', $img, $alt_match) && trim($alt_match[2]) !== '') {
        return $block_content;
    }

    $id = 0;
    if (!empty($block['attrs']['id'])) {
        $id = (int) $block['attrs']['id'];
    } elseif ($name === 'core/site-logo' && function_exists('get_theme_mod')) {
        $id = (int) get_theme_mod('custom_logo');
    }

    $media_alt = $id ? (string) get_post_meta($id, '_wp_attachment_image_alt', true) : '';
    $title = $id ? get_the_title($id) : '';
    $fallback = '';
    if ($id) {
        $fallback = homelabweekly_core_image_context_fallback($id);
    } elseif ($name === 'core/site-logo') {
        $fallback = homelabweekly_core_site_name();
    }
    $resolved = homelabweekly_core_resolve_alt('', $media_alt, is_string($title) ? $title : '', $fallback);
    if ($resolved === '') {
        return $block_content;
    }

    $new_img = homelabweekly_core_set_img_alt_attribute($img, $resolved);
    if ($new_img === $img) {
        return $block_content;
    }

    return str_replace($img, $new_img, $block_content);
}

/**
 * @param array<string, mixed> $tags
 * @return array<string, mixed>
 */
function homelabweekly_core_filter_aioseo_facebook_tags($tags)
{
    if (!is_array($tags)) {
        $tags = array();
    }

    $image = homelabweekly_core_social_image();
    if ($image) {
        $tags = homelabweekly_core_facebook_tags_ensure_image(
            $tags,
            $image['url'],
            $image['width'],
            $image['height']
        );
    }

    if (homelabweekly_core_is_website_og_context()) {
        $current_type = isset($tags['og:type']) ? (string) $tags['og:type'] : '';
        if ($current_type === '' || $current_type === 'article') {
            $tags['og:type'] = 'website';
        }
    }

    if (homelabweekly_core_meta_value_empty(isset($tags['og:description']) ? $tags['og:description'] : null)) {
        $description = homelabweekly_core_current_description();
        if ($description !== '') {
            $tags['og:description'] = $description;
        }
    }

    if (!empty($tags['og:title']) || !empty($tags['og:image'])) {
        $GLOBALS['homelabweekly_core_og_from_aioseo'] = true;
    }

    return $tags;
}

/**
 * @param array<string, mixed> $tags
 * @return array<string, mixed>
 */
function homelabweekly_core_filter_aioseo_twitter_tags($tags)
{
    if (!is_array($tags)) {
        $tags = array();
    }

    $image = homelabweekly_core_social_image();
    if ($image) {
        $tags = homelabweekly_core_twitter_tags_ensure_image(
            $tags,
            $image['url'],
            isset($image['alt']) ? $image['alt'] : homelabweekly_core_site_name()
        );
    }

    if (homelabweekly_core_meta_value_empty(isset($tags['twitter:description']) ? $tags['twitter:description'] : null)) {
        $description = homelabweekly_core_current_description();
        if ($description !== '') {
            $tags['twitter:description'] = $description;
        }
    }

    return $tags;
}

/**
 * @param string $description
 * @return string
 */
function homelabweekly_core_filter_aioseo_description($description)
{
    return homelabweekly_core_coalesce_description(
        is_string($description) ? $description : '',
        homelabweekly_core_current_description()
    );
}

/**
 * @param mixed $graphs
 * @return mixed
 */
function homelabweekly_core_filter_aioseo_schema_output($graphs)
{
    $image = homelabweekly_core_organization_logo();
    if (!$image) {
        return $graphs;
    }

    $logo = array(
        '@type' => 'ImageObject',
        'url' => $image['url'],
        'contentUrl' => $image['url'],
        'width' => $image['width'],
        'height' => $image['height'],
        'caption' => homelabweekly_core_site_name(),
    );

    return homelabweekly_core_schema_add_organization_logo($graphs, $logo);
}

/**
 * @param string       $description
 * @param WP_Post|null $post
 * @return string
 */
function homelabweekly_core_filter_aioseo_llms_post_description($description, $post = null)
{
    $description = is_string($description) ? $description : '';
    if ($description !== '' && !homelabweekly_core_looks_like_placeholder_text($description)) {
        return $description;
    }

    $fallback = '';
    if ($post instanceof WP_Post) {
        $excerpt = has_excerpt($post) ? get_the_excerpt($post) : '';
        if (is_string($excerpt) && $excerpt !== '' && !homelabweekly_core_looks_like_placeholder_text($excerpt)) {
            $fallback = $excerpt;
        }
    }
    if ($fallback === '') {
        $fallback = homelabweekly_core_site_tagline();
    }

    return homelabweekly_core_coalesce_description($description, $fallback);
}

/**
 * @param string       $description
 * @param WP_Term|null $term
 * @return string
 */
function homelabweekly_core_filter_aioseo_llms_term_description($description, $term = null)
{
    $description = is_string($description) ? $description : '';
    if ($term instanceof WP_Term) {
        $generated = homelabweekly_core_archive_description(
            $term->name,
            $term->taxonomy,
            homelabweekly_core_site_name(),
            homelabweekly_core_site_tagline()
        );
        return homelabweekly_core_coalesce_description($description, $generated);
    }

    return $description;
}

/**
 * When AIOSEO is absent (Playground) or skipped taxonomy OG, emit conservative head tags.
 * Does not print a second JSON-LD graph if AIOSEO already owns schema.
 *
 * @return void
 */
function homelabweekly_core_wp_head_fallbacks()
{
    if (is_admin() || is_feed() || (function_exists('is_robots') && is_robots())) {
        return;
    }

    $aioseo = defined('AIOSEO_VERSION');
    $og_from_aioseo = !empty($GLOBALS['homelabweekly_core_og_from_aioseo']);

    if (!$aioseo) {
        $description = homelabweekly_core_current_description();
        if ($description !== '') {
            echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
        }
    }

    if (!$aioseo || !$og_from_aioseo) {
        homelabweekly_core_print_social_tags();
    }

    if (!$aioseo) {
        homelabweekly_core_print_jsonld_fallback();
    }
}

/**
 * @return void
 */
function homelabweekly_core_print_social_tags()
{
    $title = homelabweekly_core_current_title();
    $description = homelabweekly_core_current_description();
    $url = homelabweekly_core_current_url();
    $image = homelabweekly_core_social_image();
    $type = homelabweekly_core_is_website_og_context() ? 'website' : 'article';

    if ($title !== '') {
        echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . "\n";
    }
    if ($description !== '') {
        echo '<meta property="og:description" content="' . esc_attr($description) . '" />' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr($description) . '" />' . "\n";
    }
    if ($url !== '') {
        echo '<meta property="og:url" content="' . esc_url($url) . '" />' . "\n";
    }
    echo '<meta property="og:type" content="' . esc_attr($type) . '" />' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(homelabweekly_core_site_name()) . '" />' . "\n";
    echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";

    if ($image) {
        echo '<meta property="og:image" content="' . esc_url($image['url']) . '" />' . "\n";
        if ($image['width'] > 0) {
            echo '<meta property="og:image:width" content="' . (int) $image['width'] . '" />' . "\n";
        }
        if ($image['height'] > 0) {
            echo '<meta property="og:image:height" content="' . (int) $image['height'] . '" />' . "\n";
        }
        echo '<meta name="twitter:image" content="' . esc_url($image['url']) . '" />' . "\n";
        $alt = isset($image['alt']) && $image['alt'] !== '' ? $image['alt'] : homelabweekly_core_site_name();
        echo '<meta name="twitter:image:alt" content="' . esc_attr($alt) . '" />' . "\n";
    }
}

/**
 * Minimal Organization / WebSite / BlogPosting graph for environments without AIOSEO.
 *
 * @return void
 */
function homelabweekly_core_print_jsonld_fallback()
{
    $home = home_url('/');
    $name = homelabweekly_core_site_name();
    $tagline = homelabweekly_core_site_tagline();
    $logo = homelabweekly_core_organization_logo();

    $organization = array(
        '@type' => 'Organization',
        '@id' => $home . '#organization',
        'name' => $name,
        'url' => $home,
    );
    if ($tagline !== '') {
        $organization['description'] = $tagline;
    }
    if ($logo) {
        $organization['logo'] = array(
            '@type' => 'ImageObject',
            'url' => $logo['url'],
            'contentUrl' => $logo['url'],
            'width' => $logo['width'],
            'height' => $logo['height'],
            'caption' => $name,
        );
    }

    $website = array(
        '@type' => 'WebSite',
        '@id' => $home . '#website',
        'url' => $home,
        'name' => $name,
        'inLanguage' => 'en-US',
        'publisher' => array('@id' => $home . '#organization'),
    );
    if ($tagline !== '') {
        $website['description'] = $tagline;
    }

    $graph = array($organization, $website);

    if (is_singular('post')) {
        $post_id = get_queried_object_id();
        $permalink = get_permalink($post_id);
        $headline = get_the_title($post_id);
        $entry = array(
            '@type' => 'BlogPosting',
            '@id' => (is_string($permalink) ? $permalink : $home) . '#blogposting',
            'headline' => is_string($headline) ? $headline : '',
            'url' => is_string($permalink) ? $permalink : $home,
            'mainEntityOfPage' => is_string($permalink) ? $permalink : $home,
            'isPartOf' => array('@id' => $home . '#website'),
            'publisher' => array('@id' => $home . '#organization'),
        );
        $published = get_the_date('c', $post_id);
        $modified = get_the_modified_date('c', $post_id);
        if (is_string($published) && $published !== '') {
            $entry['datePublished'] = $published;
        }
        if (is_string($modified) && $modified !== '') {
            $entry['dateModified'] = $modified;
        }
        $image = homelabweekly_core_social_image();
        if ($image) {
            $entry['image'] = array(
                '@type' => 'ImageObject',
                'url' => $image['url'],
                'width' => $image['width'],
                'height' => $image['height'],
            );
        }
        $graph[] = $entry;
    }

    $payload = array(
        '@context' => 'https://schema.org',
        '@graph' => $graph,
    );

    $json = wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($json) || $json === '') {
        return;
    }

    echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
}

/**
 * @param int $attachment_id
 * @return string
 */
function homelabweekly_core_image_context_fallback($attachment_id)
{
    $attachment_id = (int) $attachment_id;
    if ($attachment_id && function_exists('get_post_thumbnail_id')) {
        $post_id = get_the_ID();
        if ($post_id && (int) get_post_thumbnail_id($post_id) === $attachment_id) {
            $title = get_the_title($post_id);
            if (is_string($title) && $title !== '') {
                return $title;
            }
        }
    }

    $logo_id = function_exists('get_theme_mod') ? (int) get_theme_mod('custom_logo') : 0;
    $icon_id = (int) get_option('site_icon');
    if ($attachment_id && ($attachment_id === $logo_id || $attachment_id === $icon_id)) {
        return homelabweekly_core_site_name();
    }

    return '';
}

/**
 * @return array{url:string,width:int,height:int,alt:string}|null
 */
function homelabweekly_core_social_image()
{
    if (is_singular() && function_exists('has_post_thumbnail') && has_post_thumbnail()) {
        $id = (int) get_post_thumbnail_id();
        $image = homelabweekly_core_attachment_image_data($id);
        if ($image) {
            return $image;
        }
    }

    return homelabweekly_core_organization_logo();
}

/**
 * @return array{url:string,width:int,height:int,alt:string}|null
 */
function homelabweekly_core_organization_logo()
{
    $logo_id = function_exists('get_theme_mod') ? (int) get_theme_mod('custom_logo') : 0;
    if ($logo_id) {
        $image = homelabweekly_core_attachment_image_data($logo_id);
        if ($image) {
            return $image;
        }
    }

    $icon_id = (int) get_option('site_icon');
    if ($icon_id) {
        $image = homelabweekly_core_attachment_image_data($icon_id);
        if ($image) {
            return $image;
        }
    }

    if (function_exists('get_site_icon_url')) {
        $icon_url = get_site_icon_url(512);
        if (is_string($icon_url) && $icon_url !== '') {
            return array(
                'url' => $icon_url,
                'width' => 512,
                'height' => 512,
                'alt' => homelabweekly_core_site_name(),
            );
        }
    }

    return null;
}

/**
 * @param int $attachment_id
 * @return array{url:string,width:int,height:int,alt:string}|null
 */
function homelabweekly_core_attachment_image_data($attachment_id)
{
    $attachment_id = (int) $attachment_id;
    if ($attachment_id < 1) {
        return null;
    }

    $url = wp_get_attachment_image_url($attachment_id, 'full');
    if (!is_string($url) || $url === '') {
        return null;
    }

    $meta = wp_get_attachment_metadata($attachment_id);
    $width = is_array($meta) && !empty($meta['width']) ? (int) $meta['width'] : 0;
    $height = is_array($meta) && !empty($meta['height']) ? (int) $meta['height'] : 0;
    $alt = (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
    if ($alt === '') {
        $alt = homelabweekly_core_site_name();
    }

    return array(
        'url' => $url,
        'width' => $width,
        'height' => $height,
        'alt' => $alt,
    );
}

/**
 * @return string
 */
function homelabweekly_core_current_description()
{
    if (is_category() || is_tag()) {
        $term = get_queried_object();
        if ($term instanceof WP_Term) {
            $from_term = is_string($term->description) ? $term->description : '';
            if ($from_term !== '' && !homelabweekly_core_looks_like_placeholder_text($from_term)) {
                return homelabweekly_core_trim_meta_description($from_term);
            }
            return homelabweekly_core_archive_description(
                $term->name,
                $term->taxonomy,
                homelabweekly_core_site_name(),
                homelabweekly_core_site_tagline()
            );
        }
    }

    if (is_singular()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post) {
            if (has_excerpt($post)) {
                $excerpt = get_the_excerpt($post);
                if (is_string($excerpt) && $excerpt !== '' && !homelabweekly_core_looks_like_placeholder_text($excerpt)) {
                    return homelabweekly_core_trim_meta_description($excerpt);
                }
            }
        }
    }

    return homelabweekly_core_trim_meta_description(homelabweekly_core_site_tagline());
}

/**
 * @return string
 */
function homelabweekly_core_current_title()
{
    if (function_exists('wp_get_document_title')) {
        $title = wp_get_document_title();
        if (is_string($title) && $title !== '') {
            return $title;
        }
    }

    return homelabweekly_core_site_name();
}

/**
 * @return string
 */
function homelabweekly_core_current_url()
{
    if (is_front_page()) {
        return home_url('/');
    }

    if (is_home()) {
        $posts_page = (int) get_option('page_for_posts');
        if ($posts_page) {
            $link = get_permalink($posts_page);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }
        return home_url('/');
    }

    if (is_singular()) {
        if (function_exists('wp_get_canonical_url')) {
            $canonical = wp_get_canonical_url(get_queried_object_id());
            if (is_string($canonical) && $canonical !== '') {
                return $canonical;
            }
        }
        $permalink = get_permalink(get_queried_object_id());
        if (is_string($permalink) && $permalink !== '') {
            return $permalink;
        }
    }

    if (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        if ($term instanceof WP_Term) {
            $link = get_term_link($term);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }
    }

    global $wp;
    if (isset($wp->request) && is_string($wp->request) && $wp->request !== '') {
        return home_url(user_trailingslashit($wp->request));
    }

    return home_url('/');
}

/**
 * @return bool
 */
function homelabweekly_core_is_website_og_context()
{
    return is_front_page() || is_home() || is_archive() || is_search();
}

/**
 * @return string
 */
function homelabweekly_core_site_name()
{
    $name = get_bloginfo('name');
    return is_string($name) && $name !== '' ? $name : 'Homelab Weekly';
}

/**
 * @return string
 */
function homelabweekly_core_site_tagline()
{
    $tagline = get_bloginfo('description');
    return is_string($tagline) ? $tagline : '';
}
