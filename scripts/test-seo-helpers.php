#!/usr/bin/env php
<?php
/**
 * CLI tests for homelabweekly-core SEO helpers. No WordPress bootstrap.
 *
 *   php scripts/test-seo-helpers.php
 */

define('HOMELABWEEKLY_SEO_HELPERS', true);

require_once dirname(__DIR__) . '/src/wp-content/plugins/homelabweekly-core/includes/seo-helpers.php';

$failures = 0;

function hlw_assert($label, $ok)
{
    global $failures;
    if ($ok) {
        echo "ok  {$label}\n";
        return;
    }
    $failures++;
    echo "FAIL {$label}\n";
}

hlw_assert('empty string is empty', homelabweekly_core_meta_value_empty(''));
hlw_assert('null is empty', homelabweekly_core_meta_value_empty(null));
hlw_assert('array url empty is empty', homelabweekly_core_meta_value_empty(array('url' => '')));
hlw_assert('populated url is not empty', !homelabweekly_core_meta_value_empty(array('url' => 'https://example.com/x.png')));

hlw_assert(
    'lorem ipsum is placeholder',
    homelabweekly_core_looks_like_placeholder_text('Lorem ipsum dolor sit amet consectetur adipiscing elit')
);
hlw_assert(
    'real tagline is not placeholder',
    !homelabweekly_core_looks_like_placeholder_text('A weekly newsletter of high-impact homelab projects')
);

hlw_assert('untitled is not usable alt', !homelabweekly_core_title_is_usable_alt('Untitled'));
hlw_assert('filename is not usable alt', !homelabweekly_core_title_is_usable_alt('default.png'));
hlw_assert('group 4 is not usable alt', !homelabweekly_core_title_is_usable_alt('Group 4'));
hlw_assert('human title is usable alt', homelabweekly_core_title_is_usable_alt('Homelab Weekly mark (2U + status LED)'));
hlw_assert('slug title is usable alt', homelabweekly_core_title_is_usable_alt('software-developer-homelab'));

hlw_assert(
    'humanize slug',
    homelabweekly_core_humanize_attachment_title('software-developer-homelab') === 'Software Developer Homelab'
);

hlw_assert(
    'resolve prefers existing alt',
    homelabweekly_core_resolve_alt('Logo', 'Media', 'Title', 'Site') === 'Logo'
);
hlw_assert(
    'resolve uses media library alt',
    homelabweekly_core_resolve_alt('', 'Homelab Weekly', 'htw_logo', 'Site') === 'Homelab Weekly'
);
hlw_assert(
    'resolve humanizes usable title',
    homelabweekly_core_resolve_alt('', '', 'kubernetes-nas-persistent-volumes', 'Post') === 'Kubernetes Nas Persistent Volumes'
);
hlw_assert(
    'resolve skips junk title and uses context',
    homelabweekly_core_resolve_alt('', '', 'Group 4', 'Features') === 'Features'
);
hlw_assert(
    'resolve leaves decorative empty when nothing usable',
    homelabweekly_core_resolve_alt('', '', 'Group 4', '') === ''
);

$trimmed = homelabweekly_core_trim_meta_description(str_repeat('word ', 80), 160);
hlw_assert('trim stays at or under max+ellipsis', homelabweekly_core_string_length($trimmed) <= 161);
hlw_assert('trim does not end mid-word with a space', substr($trimmed, -2, 1) !== ' ');

$archive = homelabweekly_core_archive_description(
    'NAS Integration for Homelab Storage',
    'post_tag',
    'Homelab Weekly',
    'A weekly newsletter of high-impact homelab projects'
);
hlw_assert('archive description mentions the tag', strpos($archive, 'NAS Integration for Homelab Storage') !== false);
hlw_assert('archive description mentions the site', strpos($archive, 'Homelab Weekly') !== false);
hlw_assert('archive description is not placeholder', !homelabweekly_core_looks_like_placeholder_text($archive));

$fb = homelabweekly_core_facebook_tags_ensure_image(array('og:title' => 'Home'), 'https://example.com/mark.png', 300, 300);
hlw_assert('facebook tags gain og:image', $fb['og:image'] === 'https://example.com/mark.png');
hlw_assert('facebook tags keep existing title', $fb['og:title'] === 'Home');
$fb2 = homelabweekly_core_facebook_tags_ensure_image($fb, 'https://example.com/other.png', 1, 1);
hlw_assert('facebook tags do not overwrite existing image', $fb2['og:image'] === 'https://example.com/mark.png');

$tw = homelabweekly_core_twitter_tags_ensure_image(array(), 'https://example.com/mark.png', 'Homelab Weekly');
hlw_assert('twitter tags gain image', $tw['twitter:image'] === 'https://example.com/mark.png');
hlw_assert('twitter tags gain card', $tw['twitter:card'] === 'summary_large_image');

$graph = array(
    '@context' => 'https://schema.org',
    '@graph' => array(
        array('@type' => 'WebSite', 'name' => 'Homelab Weekly'),
        array('@type' => 'Organization', 'name' => 'Homelab Weekly', 'url' => 'https://homelabweekly.com/'),
    ),
);
$logo = array('@type' => 'ImageObject', 'url' => 'https://homelabweekly.com/mark.png', 'width' => 300, 'height' => 300);
$with_logo = homelabweekly_core_schema_add_organization_logo($graph, $logo);
hlw_assert('organization logo added', $with_logo['@graph'][1]['logo']['url'] === 'https://homelabweekly.com/mark.png');
hlw_assert('website graph left intact', empty($with_logo['@graph'][0]['logo']));

$already = $graph;
$already['@graph'][1]['logo'] = array('url' => 'https://homelabweekly.com/existing.png');
$skipped = homelabweekly_core_schema_add_organization_logo($already, $logo);
hlw_assert(
    'existing organization logo not overwritten',
    $skipped['@graph'][1]['logo']['url'] === 'https://homelabweekly.com/existing.png'
);

hlw_assert(
    'coalesce keeps authored description',
    homelabweekly_core_coalesce_description(
        'Migrate your homelab services to a NAS.',
        'A weekly newsletter of high-impact homelab projects'
    ) === 'Migrate your homelab services to a NAS.'
);
hlw_assert(
    'coalesce replaces lorem',
    homelabweekly_core_coalesce_description(
        'Lorem ipsum dolor sit amet consectetur adipiscing elit',
        'A weekly newsletter of high-impact homelab projects'
    ) === 'A weekly newsletter of high-impact homelab projects'
);
hlw_assert(
    'coalesce fills empty',
    homelabweekly_core_coalesce_description('', 'A weekly newsletter of high-impact homelab projects')
        === 'A weekly newsletter of high-impact homelab projects'
);

$filled = homelabweekly_core_set_img_alt_attribute(
    '<img src="/mark.png" alt="" class="wp-image-3047" width="150" height="150" />',
    'Homelab Weekly'
);
hlw_assert(
    'img empty alt is filled',
    strpos($filled, 'alt="Homelab Weekly"') !== false && strpos($filled, 'alt=""') === false
);
$missing = homelabweekly_core_set_img_alt_attribute('<img src="/mark.png" class="wp-image-3047">', 'Homelab Weekly');
hlw_assert('img missing alt attr is added', strpos($missing, 'alt="Homelab Weekly"') !== false);
$kept = homelabweekly_core_set_img_alt_attribute('<img alt="Existing" src="/x.png">', 'Other');
hlw_assert('img existing alt is replaced only when asked', strpos($kept, 'alt="Other"') !== false);

if ($failures > 0) {
    echo "\n{$failures} failure(s)\n";
    exit(1);
}

echo "\nAll helper tests passed.\n";
exit(0);
