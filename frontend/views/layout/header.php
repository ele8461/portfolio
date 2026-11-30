<?php
    $menu = get_menu_by_slug(slug: 'main');
?>

<header data-layout="header">
    <p class="brand"><?= esc_html(get_bloginfo('name')) ?></p>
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