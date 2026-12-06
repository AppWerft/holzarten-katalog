<?php
if (!defined('ABSPATH')) {
    exit;
}

$video_id = $product->get_meta('_hk_making_of_id');

if (!$video_id) {
    return;
}

$video = HOLZKATALOG_MakingOf::getVideoByID($video_id);

if (!$video || empty($video['url'])) {
    return;
}

$provider = $video['provider'] ?? 'self';

print($provider);