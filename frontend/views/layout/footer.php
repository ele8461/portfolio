<?php
    $menu = get_menu_by_slug(slug: 'legals');
    $socials = get_globals_socials();
?>

<footer data-layout="footer">
    <!-- Placed in the same column as the project grid -->
    <div class="footer-inner">
        <div class="footer-row">
            <p class="copyright">© elena fankhauser 2026</p>
            <div class="socials">
                <?php foreach ($socials as $item) : ?>
                    <a target="_blank" href="<?= esc_url($item['link']) ?>" aria-label="Link zu <?= esc_attr($item['title']) ?>">
                        <?= esc_html($item['title']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <nav class="nav-container">
            <ul class="nav">
                <?php foreach ($menu as $item) : ?>
                    <li class="nav-item">
                        <a target="<?= esc_attr($item['target']) ?>" href="<?= esc_url($item['url']) ?>">
                            <?= esc_html($item['title']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</footer>