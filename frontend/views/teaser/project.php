<?php
$project = $args['data'];
?>

<a class="teaser" data-teaser="project"
   href="<?= esc_url($project['url']) ?>"
   data-categories="<?= esc_attr(implode(' ', $project['main_categories'])) ?>">
    <?php if ($project['thumbnail']) : ?>
        <img class="image" src="<?= esc_url($project['thumbnail']['src']) ?>" alt="<?= esc_attr($project['thumbnail']['alt']) ?>" loading="lazy">
    <?php endif; ?>

    <!-- Overlay on top of the image -->
    <span class="teaser-head">
        <!-- Row 1: title left, type right -->
        <span class="head-row">
            <span class="label-title">
                <span class="number"><?= esc_html($project['number']) ?></span>
                <span class="name"><?= esc_html($project['title']) ?></span>
            </span>
            <span class="label-type"><?= esc_html($project['type']) ?></span>
        </span>
        <!-- Row 2: status pill, pushed down by a multi-line title -->
        <?php if (!empty($project['status'])) : ?>
            <span class="label-status"><?= esc_html($project['status']) ?></span>
        <?php endif; ?>
    </span>

    <span class="label-date"><?= esc_html($project['date']) ?></span>
</a>