<?php
    $menu = get_menu_by_slug(slug: 'main');
    $socials = get_globals_socials();
?>

<header data-layout="header">
    <a class="brand" href="<?= esc_url(home_url('/')) ?>"><?= esc_html(get_bloginfo('name')) ?></a>

    <!-- Desktop navigation -->
    <nav class="nav-container" aria-label="Hauptnavigation">
        <ul class="nav">
            <?php foreach ($menu as $item) : ?>
                <li class="nav-item">
                    <a target="<?= esc_attr($item['target']) ?>" href="<?= esc_url($item['url']) ?>"><?= esc_html($item['title']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <!-- Hamburger button, only visible on mobile -->
    <button type="button" class="menu-toggle" data-menu-toggle
            aria-controls="mobile-menu" aria-expanded="false" aria-label="Menü öffnen">
        <span class="menu-toggle-bars" aria-hidden="true"></span>
    </button>
</header>

<!-- Mobile menu overlay (outside the header, so the header stays on top of it) -->
<div class="mobile-menu" id="mobile-menu" data-layout="mobile-menu">
    <nav aria-label="Hauptnavigation mobil">
        <ul class="mobile-nav">
            <?php foreach ($menu as $item) : ?>
                <li>
                    <a target="<?= esc_attr($item['target']) ?>" href="<?= esc_url($item['url']) ?>"><?= esc_html($item['title']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <p class="mobile-menu-footer">
        <span>© elena fankhauser 2026</span>
        <?php foreach ($socials as $item) : ?>
            <a target="_blank" href="<?= esc_url($item['link']) ?>"><?= esc_html($item['title']) ?></a>
        <?php endforeach; ?>
    </p>
</div>