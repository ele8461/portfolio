<?php
    $menu = get_menu_by_slug(slug: 'main');
?>

<header data-layout="header">
    <a class="brand" href="<?= esc_url(home_url('/')) ?>"><?= esc_html(get_bloginfo('name')) ?></a>
    <nav class="nav-container">
        <ul class="nav">
            <?php foreach ($menu as $item) : ?>
                <li class="nav-item">
                    <a target="<?= $item['target'] ?>" href="<?= $item['url'] ?>"><?= $item['title'] ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</header>