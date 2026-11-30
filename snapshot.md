## ./backend/carbonfields/_globals.php
```
<?php
use Carbon_Fields\Container;
use Carbon_Fields\Field;

// -> Inhaltsfeld-Konfiguration der globalen Einstellungen des Themes
Container::make('theme_options', 'Globales')
    ->add_fields([
        Field:: make('complex', 'socials', 'Socials')
            ->add_fields([
                Field:: make('text', 'title', 'Titel'),
                Field:: make('text', 'link', 'Link')
            ])
    ]);
```

## ./backend/carbonfields/_modules.php
```
<?php
use Carbon_Fields\Container;
use Carbon_Fields\Field;

// -> Konfiguration der verschiedenen Module
Container::make('post_meta', 'Module')
    ->where('post_type', '=', 'page')
    ->add_fields([
        Field::make('complex', 'modules', 'Module')
            ->set_layout('tabbed-vertical')
            // -> Selected Work (1-4 manuell gewählte Projekte)
            ->add_fields('selected_projects', 'Selected Work', [
                Field::make('text', 'title', 'Titel')->set_required(),
                Field::make('association', 'selection', 'Auswahl Projekte')
                    ->set_types([
                        [
                            'type'      => 'post',
                            'post_type' => 'project',
                        ],
                    ])
                    ->set_min(1)
                    ->set_max(4)
                    ->set_required(),
            ])
            // -> Work (alle Projekte, automatisch)
            ->add_fields('all_projects', 'Work', [
                Field::make('text', 'title', 'Titel')->set_required(),
            ])
            // -> About
            ->add_fields('about', 'About', [
                Field::make('text', 'title', 'Titel')->set_required(),
                Field::make('image', 'image1', 'Bild 1')->set_required(),
                Field::make('date', 'date1', 'Datum Bild 1')->set_required(),
                Field::make('image', 'image2', 'Bild 2')->set_required(),
                Field::make('date', 'date2', 'Datum Bild 2')->set_required(),
                Field::make('rich_text', 'bio', 'Beschreibung')->set_required(),
                Field::make('rich_text', 'contact', 'Kontakt'),
            ])
    ]);

// -> Funktion, um die Module und die entsprechenden Templates auf der Seite zu laden
function render_modules (): void {
    $modules = carbon_get_the_post_meta('modules');
    if (empty($modules)) {
        return;
    }
    foreach ($modules as $module) {
        // -> Modifiziere die Daten des Moduls, falls nötig, basierend auf dem Modultyp
        switch ($module['_type']) {
            case 'selected_projects':
                $ids = wp_list_pluck($module['selection'] ?? [], 'id');
                $module['projects'] = get_projects($ids);
                break;
            case 'all_projects':
                $module['projects'] = get_projects();
                $module['filters'] = get_main_categories();
                break;
            case 'about':
                $module['image1'] = get_media_by_id($module['image1'], 'full');
                $module['image2'] = get_media_by_id($module['image2'], 'full');
                break;
        }
        // -> Laden des Templates basierend auf dem Modultyp und weitergeben der Daten
        get_template_part(
            'frontend/views/modules/' . $module['_type'],
            null,
            [
                'data' => $module
            ]
        );
    }
}```

## ./backend/carbonfields/_project.php
```
<?php
use Carbon_Fields\Container;
use Carbon_Fields\Field;

Container::make('post_meta', 'Projekt')
    ->where('post_type', '=', 'project')
    ->add_fields([
        Field::make('text', 'subtitle', 'Untertitel'),
        //Media
        Field::make('select', 'media_type', 'Media-Art')
            ->add_options([
                'none'  => 'Kein Media',
                'link'  => 'Link (YouTube, Vimeo, ...)',
                'video' => 'Video hochladen',
                'audio' => 'Audio hochladen',
                'image' => 'Bild hochladen',
            ]),
        Field::make('oembed', 'media_link', 'Media-Link')
            ->set_conditional_logic([['field' => 'media_type', 'value' => 'link']]),
        Field::make('file', 'media_video', 'Video')
            ->set_type(['video'])
            ->set_value_type('id')
            ->set_conditional_logic([['field' => 'media_type', 'value' => 'video']]),
        Field::make('file', 'media_audio', 'Audio')
            ->set_type(['audio'])
            ->set_value_type('id')
            ->set_conditional_logic([['field' => 'media_type', 'value' => 'audio']]),
        Field::make('image', 'media_image', 'Bild')
            ->set_conditional_logic([['field' => 'media_type', 'value' => 'image']]),
        //End Media

        Field::make('image', 'thumbnail', 'Thumbnail')
            ->set_required(true),
        Field::make('text', 'duration', 'Länge'),
        Field::make('date', 'date', 'Datum')
            ->set_required(true),
        Field::make('rich_text', 'lead', 'Beschreibung')
             ->set_required(true),
        Field::make('rich_text', 'credits', 'Credits'),
        Field::make('media_gallery', 'images', 'Bilder')
            ->set_type(['image']),
    ]);```

## ./backend/carbonfields/index.php
```
<?php
/**
 * Alles, was mit Carbon Fields zu tun hat, ist in diesem Ordner verwaltet.
 * Wenn ein neuer Post Type oder eine Taxonomie spezifische Carbon Fields
 * benötigen, kann eine neue Konfigurationsdatei in diesem Ordner erstellt
 * und in diese Datei importiert werden.
 *
 * Dokumentation: https://docs.carbonfields.net/
 */

add_action('carbon_fields_register_fields', function () {
    require_once __DIR__ . '/_globals.php';
    require_once __DIR__ . '/_modules.php';
    require_once __DIR__ . '/_project.php';
});
```

## ./backend/cpt/_project.php
```
<?php
register_post_type('project', [
    'label' => 'Projekt',
    'labels' => [
        'name' => 'Projekte',
        'singular_name' => 'Projekt',
        'menu_name' => 'Projekte',
        'name_admin_bar' => 'Projekt',
        'all_items' => 'Alle Projekte',
        'add_new_item' => 'Neues Projekt hinzufügen',
        'add_new' => 'Neues Projekt',
        'new_item' => 'Neues Projekt',
        'edit_item' => 'Projekt bearbeiten',
        'update_item' => 'Projekt updaten',
        'view_item' => 'Projekt ansehen',
        'view_items' => 'Projekte ansehen',
        'search_items' => 'Projekt suchen',
        'not_found' => 'Kein Projekt gefunden',
        'not_found_in_trash' => 'Kein Projekt im Papierkorb gefunden',
    ],
    'supports' => ['title'],
    'hierarchical' => false,
    'public' => true,
    'show_ui' => true,
    'show_in_menu' => true,
    'menu_position' => 20,
    'menu_icon' => 'dashicons-video-alt3',
    'show_in_admin_bar' => false,
    'show_in_nav_menus' => false,
    'has_archive' => false,
    'exclude_from_search' => true,
    'publicly_queryable' => true,
    'capability_type' => 'post',
    'show_in_rest' => false,
    'rewrite' => [
        'slug' => 'project',
        'with_front' => false,
        'pages' => true,
        'feeds' => true,
    ],
]);```

## ./backend/cpt/index.php
```
<?php
/**
 * In diesem Ordner werden Custom Post Types verwaltet.
 * Für jeden Custom Post Type muss eine neue Datei erstellt werden
 * und in dieser Datei hinzugefügt werden. Der Dateiname sollte
 * dem Slug des Post Typs entsprechen.
 *
 * Dokumentation: https://developer.wordpress.org/reference/functions/register_post_type/
 */

add_action('init', function () {
    require_once __DIR__ . '/_project.php';
}, 0);
```

## ./backend/getter/_globals.php
```
<?php

// -> Socials (Titel + Link) aus den globalen Einstellungen
function get_globals_socials (): array {
    $socials = carbon_get_theme_option('socials');
    return is_array($socials) ? $socials : [];
}```

## ./backend/getter/_project.php
```
<?php
// -> Namen aller Terms einer Taxonomie
function get_term_names (int $id, string $taxonomy): array {
    $names = wp_get_post_terms($id, $taxonomy, ['fields' => 'names']);
    return is_wp_error($names) ? [] : $names;
}

// -> Media-Element der Projektseite (je nach gewählter Media-Art)
function get_project_media (int $id): ?array {
    $type = carbon_get_post_meta($id, 'media_type');
    $thumbnail_id = (int) carbon_get_post_meta($id, 'thumbnail');
    $poster = $thumbnail_id ? (string) wp_get_attachment_image_url($thumbnail_id, 'l') : '';

    switch ($type) {
        case 'link':
            $url = carbon_get_post_meta($id, 'media_link');
            $html = $url ? wp_oembed_get($url) : false;
            return $html ? ['type' => 'link', 'html' => $html] : null;

        case 'video':
            $file = (int) carbon_get_post_meta($id, 'media_video');
            $src = $file ? wp_get_attachment_url($file) : '';
            return $src ? ['type' => 'video', 'src' => $src, 'poster' => $poster] : null;

        case 'audio':
            $file = (int) carbon_get_post_meta($id, 'media_audio');
            $src = $file ? wp_get_attachment_url($file) : '';
            return $src ? ['type' => 'audio', 'src' => $src, 'poster' => $poster] : null;

        case 'image':
            $file = (int) carbon_get_post_meta($id, 'media_image');
            return $file ? ['type' => 'image', 'image' => get_media_by_id($file, 'l')] : null;
    }
    return null;
}

function get_project_by_id (int $id): array {
    $date = (string) carbon_get_post_meta($id, 'date');
    $gallery = carbon_get_post_meta($id, 'images');

    return [
        'title' => get_the_title($id),
        'subtitle' => carbon_get_post_meta($id, 'subtitle'),
        'media' => get_project_media($id),
        'project_categories' => get_term_names($id, 'project_category'),
        'genre_categories' => get_term_names($id, 'genre_category'),
        'duration' => carbon_get_post_meta($id, 'duration'),
        'year' => $date !== '' ? substr($date, 0, 4) : '',
        'lead' => carbon_get_post_meta($id, 'lead'),
        'credits' => carbon_get_post_meta($id, 'credits'),
        'images' => array_map(
            fn ($image_id) => get_media_by_id($image_id, 'm'),
            is_array($gallery) ? $gallery : []
        ),
    ];
}

// -> Leichte Variante fürs Thumbnail-Raster
function get_project_teaser (int $id, int $number = 0): array {
    $thumbnail_id = carbon_get_post_meta($id, 'thumbnail');
    $date = (string) carbon_get_post_meta($id, 'date');
    $types = wp_get_post_terms($id, 'project_category', ['fields' => 'names']);
    $categories = wp_get_post_terms($id, 'main_category', ['fields' => 'slugs']);
    $statuses = wp_get_post_terms($id, 'status_category', ['fields' => 'names']); // NEU

    return [
        'url' => get_permalink($id),
        'title' => get_the_title($id),
        'number' => str_pad((string) $number, 2, '0', STR_PAD_LEFT),
        'date' => str_replace('-', '/', $date),
        'type' => !is_wp_error($types) && !empty($types) ? $types[0] : '',
        'status' => !is_wp_error($statuses) && !empty($statuses) ? $statuses[0] : '', // NEU
        'main_categories' => is_wp_error($categories) ? [] : $categories,
        'thumbnail' => $thumbnail_id ? get_media_by_id($thumbnail_id, 'large') : null,
    ];
}

// -> All published project IDs, newest first (by project date).
//    This order is the single source of truth for the project numbers.
function get_project_ids_ordered (): array {
    static $ids = null; // cache per request (Work + Selected Work on the same page)
    if ($ids !== null) {
        return $ids;
    }

    $query = new WP_Query([
        'post_type' => 'project',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'no_found_rows' => true,
        'meta_key' => '_date', // Carbon Fields stores Y-m-d, so string sorting works
        'orderby' => [
            'meta_value' => 'DESC',
            'date' => 'DESC', // tie-breaker: same project date -> newer post first
        ],
    ]);

    $ids = array_map('intval', $query->posts);
    return $ids;
}

// -> Projects for the teaser grids, numbered by their position in the Work list.
//    Optional: only certain IDs, in the order chosen in the backend (Selected Work).
function get_projects (array $ids = []): array {
    $ordered = get_project_ids_ordered();
    $positions = array_flip($ordered); // id => index (0 = newest)

    if (!empty($ids)) {
        // -> Keep backend order, drop unpublished/deleted projects
        $ids = array_values(array_filter(
            array_map('intval', $ids),
            fn ($id) => isset($positions[$id])
        ));
    } else {
        $ids = $ordered;
    }

    return array_map(
        fn ($id) => get_project_teaser($id, $positions[$id] + 1),
        $ids
    );
}

// -> Filter-Buttons (Taxonomie main_category)
function get_main_categories (): array {
    $terms = get_terms([
        'taxonomy' => 'main_category',
        'hide_empty' => true,
    ]);
    if (is_wp_error($terms)) {
        return [];
    }
    return array_map(fn ($term) => [
        'slug' => $term->slug,
        'name' => $term->name,
    ], $terms);
}```

## ./backend/getter/index.php
```
<?php
require_once __DIR__ . '/_globals.php';
require_once __DIR__ . '/_project.php';
```

## ./backend/helpers/index.php
```
<?php
/**
 * Funktionen in dieser Datei können überall im Projekt verwendet werden.
 * Wenn eine neue globale Funktion benötigt wird, bitte hier ergänzen.
 *
 * Diese globalen Funktionen sind nicht Wordpress-spezifisch.
 */


// -> Details einer Mediendatei anhand der ID laden
function get_media_by_id(int|string $id, string $size = 'm'): false|array
{
    $id = (int) $id;
    $data = [
        'title' => get_the_title($id),
        'alt' => get_post_meta($id, '_wp_attachment_image_alt', true) ?: get_the_title($id),
    ];
    $image = wp_get_attachment_image_src($id, $size);
    if ($image) {
        $data['src'] = $image[0];
        $data['type'] = 'image';
    } else {
        $data['src'] = wp_get_attachment_url($id);
        $data['type'] = get_post_mime_type($id);
    }
    return $data;
}

// -> Ein Menu anhand des Keys laden
function get_menu_by_slug(string $slug): array
{
    $theme_locations = get_nav_menu_locations();
    if (!array_key_exists($slug, $theme_locations)) {
        return [];
    }
    $menu_obj = get_term($theme_locations[$slug], 'nav_menu');
    $menu = wp_get_nav_menu_items($menu_obj->name) ?: [];
    $items = [];
    foreach ($menu as $item) {
        $items[] = [
            'ID' => (int) $item->ID,
            'title' => $item->title,
            'url' => $item->url,
            'target' => $item->target,
        ];
    }
    return $items;
}
```

## ./backend/init/index.php
```
<?php
/**
 * In dieser Datei sind Funktionen drin, welche das Backend aufräumen
 * und optimieren. Diese Datei muss in der Regel nicht bearbeitet werden.
 */

// -> add image sizes
add_image_size('preload', 20, 20);
add_image_size('xxs', 100, 100);
add_image_size('xs', 300, 300);
add_image_size('s', 600, 600);
add_image_size('m', 1200, 1200);
add_image_size('l', 1800, 1800);
add_image_size('xl', 2800, 2800);

// -> enable block editor and clean up
add_filter('use_block_editor_for_post_type', function () {
    return false;
});
add_filter('init', function () {
    remove_post_type_support('page', 'editor');
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
});
add_action(
    'wp_enqueue_scripts',
    function () {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('wc-blocks-style');
        wp_dequeue_style('global-styles');
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
    },
    100,
);

// -> allow uploading svg images
function wp_init_extend_upload_mimes ($mimes) {
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
}

add_filter('upload_mimes', 'wp_init_extend_upload_mimes');

// -> remove posts from admin
function remove_posts_from_admin ($args, $post_type) {
    if ($post_type === 'post') {
        $args['public'] = false;
        $args['show_ui'] = false;
        $args['show_in_menu'] = false;
        $args['show_in_admin_bar'] = false;
        $args['show_in_nav_menus'] = false;
        $args['can_export'] = false;
        $args['has_archive'] = false;
        $args['exclude_from_search'] = true;
        $args['publicly_queryable'] = false;
        $args['show_in_rest'] = false;
    }
    return $args;
}

add_filter('register_post_type_args', 'remove_posts_from_admin', 10, 2);

// -> remove categories and tags from admin
function remove_categories_and_tags_from_admin ($args, $taxonomy) {
    if (in_array($taxonomy, ['category', 'post_tag'], true)) {
        $args['public'] = false;
        $args['show_ui'] = false;
        $args['show_in_menu'] = false;
        $args['show_in_nav_menus'] = false;
        $args['show_admin_column'] = false;
        $args['show_in_rest'] = false;
        $args['meta_box_cb'] = false;
    }
    return $args;
}

add_filter('register_taxonomy_args', 'remove_categories_and_tags_from_admin', 10, 2);

// -> remove wp comment functionality
function remove_comments_admin_menu (): void {
    remove_menu_page('edit-comments.php'); // remove comments
}

add_action('admin_menu', 'remove_comments_admin_menu');
function remove_comment_support (): void {
    remove_post_type_support('post', 'comments');
    remove_post_type_support('page', 'comments');
}

add_action('init', 'remove_comment_support', 100);
function remove_comments_in_admin_bar (): void {
    global $wp_admin_bar;
    $wp_admin_bar->remove_menu('comments');
}

add_action('wp_before_admin_bar_render', 'remove_comments_in_admin_bar');

// -> remove unused backend items
function remove_backend_items (): void {
    global $submenu;
    if (isset($submenu['themes.php'])) {
        foreach ($submenu['themes.php'] as $key => $item) {
            $slug = $item[2];
            if (
                str_contains($slug, 'customize.php') ||
                str_contains($slug, 'theme-editor.php') ||
                str_contains($slug, 'site-editor.php') ||
                str_contains($slug, 'font-library.php') ||
                str_contains($slug, 'post_type=wp_template') ||
                str_contains($slug, 'post_type=wp_font')
            ) {
                unset($submenu['themes.php'][$key]);
            }
        }
    }
}

add_action('admin_menu', 'remove_backend_items', 999);

// -> block direct access to disabled pages
function block_disabled_design_pages (): void {
    global $pagenow;
    $blocked_pages = [
        'theme-editor.php',
        'customize.php',
        'site-editor.php',
        'font-library.php'
    ];
    if (in_array($pagenow, $blocked_pages, true)) {
        wp_safe_redirect(admin_url('themes.php'));
        exit;
    }
}

add_action('admin_init', 'block_disabled_design_pages');

// -> Styles und Scripts aus frontend/ einbinden
add_action('wp_enqueue_scripts', function (): void {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();

    // filemtime als Version: Browser lädt automatisch neu, wenn die Datei geändert wurde
    wp_enqueue_style(
        'main',
        $uri . '/frontend/styles/main.css',
        [],
        filemtime($dir . '/frontend/styles/main.css'),
    );
    wp_enqueue_script(
        'main',
        $uri . '/frontend/scripts/main.js',
        [],
        filemtime($dir . '/frontend/scripts/main.js'),
        ['in_footer' => true, 'strategy' => 'defer'],
    );
});
```

## ./backend/nav/index.php
```
<?php
/**
 * In dieser Datei werden Navigationen / Menus registriert.
 * Um eine Navigation im Backend erstellen zu können, muss diese
 * hier registriert werden.
 *
 * Dokumentaion: https://developer.wordpress.org/reference/functions/register_nav_menus/
 */

add_filter('init', function () {
    register_nav_menus([
        'main' => 'Hauptnavigation',
        'legals' => 'Rechtliches'
    ]);
});
```

## ./backend/tax/_genre_category.php
```
   <?php
   register_taxonomy(
     'genre_category',
     ['project'],
     [
       'label' => 'Genre',
       'labels' => [
         'name' => 'Genre',
         'singular_name' => 'Genre',
         'menu_name' => 'Genre-Kategorien',
         'all_items' => 'Alle Genres',
         'edit_item' => 'Genre bearbeiten',
         'view_item' => 'Genre ansehen',
         'update_item' => 'Genre updaten',
         'add_new_item' => 'Neues Genre hinzufügen',
       ],
       'public' => true,
       'show_in_rest' => true,
       'show_in_nav_menus' => true,
       'show_admin_column' => true,
       'query_var' => true,
       'hierarchical' => true,
       'rewrite' => ['slug' => 'genre'],
     ],
   );```

## ./backend/tax/_main_category.php
```
   <?php
   register_taxonomy(
     'main_category',
     ['project'],
     [
       'label' => 'Hauptkategorie',
       'labels' => [
         'name' => 'Hauptkategorien',
         'singular_name' => 'Hauptkategorie',
         'menu_name' => 'Hauptkategorien',
         'all_items' => 'Alle Haupttkategorien',
         'edit_item' => 'Hauptkategorie bearbeiten',
         'view_item' => 'Hauptkategorie ansehen',
         'update_item' => 'Hauptkategorie updaten',
         'add_new_item' => 'Neue Hauptkategorie hinzufügen',
       ],
       'public' => true,
       'show_in_rest' => true,
       'show_in_nav_menus' => true,
       'show_admin_column' => true,
       'query_var' => true,
       'hierarchical' => true,
       'rewrite' => ['slug' => 'hauptkategorie'],
     ],
   );```

## ./backend/tax/_project_category.php
```
   <?php
   register_taxonomy(
     'project_category',
     ['project'],
     [
       'label' => 'Projektart',
       'labels' => [
         'name' => 'Projektart',
         'singular_name' => 'Projektart',
         'menu_name' => 'Projektarten',
         'all_items' => 'Alle Projektarten',
         'edit_item' => 'Projektart bearbeiten',
         'view_item' => 'Projektart ansehen',
         'update_item' => 'Projektart updaten',
         'add_new_item' => 'Neue Projektart hinzufügen',
       ],
       'public' => true,
       'show_in_rest' => true,
       'show_in_nav_menus' => true,
       'show_admin_column' => true,
       'query_var' => true,
       'hierarchical' => true,
       'rewrite' => ['slug' => 'projektart'],
     ],
   );```

## ./backend/tax/_status_category.php
```
   <?php
   register_taxonomy(
     'status_category',
     ['project'],
     [
       'label' => 'Status',
       'labels' => [
         'name' => 'Status',
         'singular_name' => 'Status',
         'menu_name' => 'Status-Kategorien',
         'all_items' => 'Alle Status-Kategorien',
         'edit_item' => 'Status bearbeiten',
         'view_item' => 'Status ansehen',
         'update_item' => 'Status updaten',
         'add_new_item' => 'Neue Status-Kategorie hinzufügen',
       ],
       'public' => true,
       'show_in_rest' => true,
       'show_in_nav_menus' => true,
       'show_admin_column' => true,
       'query_var' => true,
       'hierarchical' => true,
       'rewrite' => ['slug' => 'status'],
     ],
   );```

## ./backend/tax/index.php
```
<?php
/**
* Taxonomien werden in diesem Ordner verwaltet. Für jede Taxonomie muss eine
* neue Datei erstellt werden und in dieser Datei importiert werden. Der Dateiname
* sollte dem Slug der Taxonomie entsprechen.
*
* Dokumentation: https://developer.wordpress.org/reference/functions/register_taxonomy/
*/

add_action('init', function () {
    require_once __DIR__ . '/_main_category.php';
    require_once __DIR__ . '/_project_category.php';
    require_once __DIR__ . '/_genre_category.php';
    require_once __DIR__ . '/_status_category.php';
}, 0);
```

## ./footer.php
```
<?php wp_footer(); ?>
</body>
</html>
```

## ./frontend/scripts/main.js
```
// -> Work filter (main_category) without page reload; active filter is stored in the URL (?filter=audio)
document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('[data-filter]');
    // Only filter teasers inside the Work module, not Selected Work
    const teasers = document.querySelectorAll('[data-module="all_projects"] [data-teaser="project"]');
    if (!buttons.length) return;

    const applyFilter = (filter) => {
        buttons.forEach((b) => {
            const active = b.dataset.filter === filter;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-pressed', String(active));
        });
        teasers.forEach((teaser) => {
            const categories = (teaser.dataset.categories || '').split(' ').filter(Boolean);
            teaser.hidden = !(filter === 'all' || categories.includes(filter));
        });
    };

    // Restore filter from URL on page load
    const initial = new URLSearchParams(location.search).get('filter');
    if (initial && [...buttons].some((b) => b.dataset.filter === initial)) {
        applyFilter(initial);
    }

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const filter = button.dataset.filter;
            applyFilter(filter);

            // Write filter into URL without reload, so "back" and the stored origin keep it
            const url = new URL(location.href);
            if (filter === 'all') url.searchParams.delete('filter');
            else url.searchParams.set('filter', filter);
            history.replaceState(history.state, '', url);
        });
    });
});

// -> Merken, von welchem Modul aus ein Projekt geöffnet wurde (Work / Selected Work)
document.addEventListener('click', (event) => {
    const teaser = event.target.closest('[data-teaser="project"]');
    const module = teaser?.closest('[data-module]');
    if (!module?.id) return;
    try {
        sessionStorage.setItem('project-origin', location.pathname + location.search + '#' + module.id);
    } catch (e) {}
});

// -> Back arrow on the project page: go back to exactly where the user came from
document.addEventListener('DOMContentLoaded', () => {
    const back = document.querySelector('[data-back]');
    if (!back) return;

    // Fallback target (e.g. project opened directly via shared link)
    try {
        const origin = sessionStorage.getItem('project-origin');
        if (origin) back.href = origin;
    } catch (e) {}

    back.addEventListener('click', (event) => {
        let sameSite = false;
        try {
            sameSite = !!document.referrer && new URL(document.referrer).origin === location.origin;
        } catch (e) {}

        // Came from this site: use browser history (keeps filter and scroll position)
        if (sameSite && history.length > 1) {
            event.preventDefault();
            history.back();
        }
    });
});

// -> Mobile menu (hamburger): open/close overlay, lock page scroll
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = document.getElementById('mobile-menu');
    if (!toggle || !menu) return;

    const root = document.documentElement;

    const setOpen = (open) => {
        root.classList.toggle('menu-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Menü schliessen' : 'Menü öffnen');
    };

    toggle.addEventListener('click', () => {
        setOpen(!root.classList.contains('menu-open'));
    });

    // Close after clicking a link (anchor links like /#work stay on the same page)
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) setOpen(false);
    });

    // Close with Escape and return focus to the button
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && root.classList.contains('menu-open')) {
            setOpen(false);
            toggle.focus();
        }
    });

    // Close automatically when resizing to desktop (must match the md breakpoint)
    window.matchMedia('(min-width: 769px)').addEventListener('change', (event) => {
        if (event.matches) setOpen(false);
    });
});```

## ./frontend/styles/_about.css
```
[data-module="about"] {
    --font-about-bio: normal clamp(17px, 13.9px + 0.4vw, 20px)/1.35 var(--font-main);
    --font-about-small: normal clamp(15px, 12.9px + 0.27vw, 17px)/1.3 var(--font-main);
    display: grid;
    grid-template-columns: var(--layout-cols);
    gap: var(--gap-around);
    padding: var(--gap-around);
    min-height: calc(100svh - 100px); /* one desktop screen minus sticky header */
    align-items: center;

    & > .intro {
        align-self: start;
        position: sticky;
        top: 40vh;
        .title {
            font: var(--font-h1);
        }
    }

    & > .content {
        display: flex;
        flex-direction: column;
        gap: 32px;
    }

     /* Two overlapping photos */
    .images {
        display: grid;
        width: min(100%, 95vh);
        margin-inline: auto; /* center the image block within the content column */
    }

    .image-item {
        grid-area: 1 / 1;
        align-self: start; /* prevent stretching to the row height, keeps the offset visible */
        position: relative;
        width: 52%;
        border: 1px solid var(--color-white);
        padding: 22px 10px;
        background: transparent;

        &:first-child {
            justify-self: start;
            margin-top: 6.5%; /* image 1 sits lower */
            z-index: 1;
        }
        &:last-child {
            justify-self: end;
        }

        img {
            display: block;
            width: 100%;
            height: auto;
            aspect-ratio: 16 / 9;
            object-fit: cover;
        }
        .date {
            position: absolute;
            right: 8px;
            bottom: 5px;
            font: var(--font-small);
        }
    }

    .bio {
        font: var(--font-about-bio);
    }

    .contact {
        font: var(--font-about-small);
        display: flex;
        flex-direction: column;
        gap: 20px;
        .socials {
            display: flex;
            flex-direction: column;
            a {
                text-decoration: none;
            }
        }
    }
}

@media (max-width: 768px) {
    [data-module="about"] {
        grid-template-columns: 1fr;
        min-height: 0;
        & > .intro { position: static; }

        /* Images side by side, small, no overlap */
        .images {
            grid-template-columns: 1fr 1fr;
            gap: var(--gap-teaser);
            width: 100%;
            max-width: 420px;
            margin-inline: auto;
        }

        .image-item {
            grid-area: auto;
            width: 100%;
            justify-self: stretch;
            padding: 18px 6px;

            &:first-child { margin-top: 0; }
            &:last-child  { justify-self: stretch; }

            .date {
                right: 6px;
                bottom: 3px;
            }
        }
    }
}```

## ./frontend/styles/_project.css
```
[data-page="project"] {
    --font-project-title: bold clamp(28px, 19.8px + 1.07vw, 36px)/1.1 var(--font-main);
    --font-project-meta: bold clamp(18px, 13.9px + 0.54vw, 22px)/1.3 var(--font-main);
    --font-project-lead: bold 14px/1.35 var(--font-main);
    --font-project-credits: bold 11px/1.4 var(--font-main);

    position: relative;
    padding: var(--header-fade) var(--gap-around) 80px;

    /* Zurück-Pfeil in der linken Spalte */
    .back {
        position: absolute;
        top: var(--header-fade);
        left: var(--gap-around);
        display: block;
        color: var(--color-white);
        line-height: 0;
        padding: 10px 0;
    }

    .project {
        width: 77%;
        max-width: 1100px;
        margin-left: 11.2%;
        display: flex;
        flex-direction: column;
        gap: 28px;
    }

    /* Media: Rahmen mit Innenabstand wie im Design */
    .media {
        border: 1px solid var(--color-white);
        padding: 4% 3.5%;
        margin-bottom: 8px;

        video, img, iframe {
            display: block;
            width: 100%;
            aspect-ratio: 16 / 9;
            border: 0;
        }
        video, img { object-fit: cover; background: var(--color-black); }
        img { height: auto; }
        audio { display: block; width: 100%; margin-top: 16px; }
        /* Bild ohne festes 16:9 */
        &.media-image img { aspect-ratio: auto; }
        &.media-audio img { margin-bottom: 0; }
    }

    .title { font: var(--font-project-title); }

    .subtitle {
        font: var(--font-project-meta);
        font-weight: normal;
        margin-top: -16px;
    }

    /* project_category | genre_category | Länge | Jahr */
    .meta {
        list-style: none;
        display: flex;
        flex-wrap: wrap;
        font: var(--font-project-meta);
        li + li::before {
            content: "|";
            margin: 0 .5em;
        }
    }

    .lead { font: var(--font-project-lead); }
    .credits { font: var(--font-project-credits); }
    .lead p + p,
    .credits p + p { margin-top: 1em; }

    .gallery {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        margin-top: 24px;
    }
    .gallery-item {
        border: 1px solid var(--color-white);
        padding: 3px;
        img {
            display: block;
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: cover;
        }
    }
}

@media (max-width: 768px) {
    [data-page="project"] {
        .back { position: static; display: inline-block; margin-bottom: 8px; }
        .project { width: 100%; margin-left: 0; }
        .gallery { grid-template-columns: repeat(2, 1fr); }
    }
}```

## ./frontend/styles/_resets.css
```
* {
    margin: 0 0;
    padding: 0 0;
    box-sizing: border-box;
}
html {
    scroll-behavior: smooth;
}
body {
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}
img {
    vertical-align: bottom;
}
```

## ./frontend/styles/main.css
```
@import "_resets.css";
@import "_about.css";
@import "_project.css";

/* Definition of base styles. */
:root {
    /* colors */
    --color-white: #F5F5F5;
    --color-black: #000000;
    /* gaps & sizes */
    --gap-around: clamp(24px, 7.5px + 2.14vw, 40px);
    --gap-teaser: 14px;
    --header-pad-top: 32px;
    --header-pad-bottom: 28px;
    --header-fade: 40px;
    --layout-cols: 1fr 2fr;
    /* fonts */    
    --font-main: Georgia, serif;
    --font-h1: normal clamp(40px, 15.3px + 3.22vw, 64px)/1.15 var(--font-main);
    --font-small: normal 12px/1.2 var(--font-main);
    --font-filter: normal clamp(15px, 11.9px + 0.4vw, 18px)/1 var(--font-main);
    body {
        background-color: var(--color-black);
        color: var(--color-white);
        font-family: var(--font-main);
    }
    a { color: inherit; }
    body {
        background-color: var(--color-black);
        color: var(--color-white);
        font-family: var(--font-main);
        /* sticky footer: page is at least one screen high */
        display: flex;
        flex-direction: column;
        min-height: calc(100svh - var(--wp-admin--admin-bar--height, 0px));
    }
}

/* Styling of Header */
[data-layout="header"] {
    padding: var(--header-pad-top) var(--gap-around) var(--header-pad-bottom);
    background-color: var(--color-black);
    position: sticky;
    /* stays below the WP admin bar when logged in */
    top: var(--wp-admin--admin-bar--height, 0px);
    z-index: 100;
    display: flex;
    flex-direction: row;
    justify-content: space-between;
    align-items: center;

    /* soft gradient below the header, so content fades out instead of being cut */
    &::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        top: 100%;
        height: var(--header-fade);
        background: linear-gradient(to bottom, var(--color-black), transparent);
        pointer-events: none;
    }

    /* site title */
    .brand,
    .brand a {
        text-decoration: none;
        color: var(--color-white);
    }

    .nav-container {
        .nav {
            list-style: none;
            display: flex;
            flex-direction: row;
            justify-content: flex-end;
            align-self: center;
            gap: 20px;
            a {
                text-decoration: none;
                color: var(--color-white);
                white-space: nowrap; /* NEW: "selected work" never breaks into two lines */
            }
        }
    }
}

/* Hamburger button (hidden on desktop, shown in md breakpoint) */
.menu-toggle {
    display: none;
    position: relative;
    width: 24px;
    height: 18px;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--color-white);
    cursor: pointer;

    /* middle bar + ::before (top) + ::after (bottom) */
    .menu-toggle-bars,
    .menu-toggle-bars::before,
    .menu-toggle-bars::after {
        position: absolute;
        left: 0;
        display: block;
        width: 100%;
        height: 2px;
        background: currentColor;
        transition: transform .25s ease, background-color .25s ease;
    }
    .menu-toggle-bars { top: 50%; margin-top: -1px; }
    .menu-toggle-bars::before { content: ""; top: -7px; }
    .menu-toggle-bars::after  { content: ""; top: 7px; }
}

/* Open state: hamburger turns into an X */
.menu-open .menu-toggle {
    .menu-toggle-bars { background-color: transparent; }
    .menu-toggle-bars::before { transform: translateY(7px) rotate(45deg); }
    .menu-toggle-bars::after  { transform: translateY(-7px) rotate(-45deg); }
}

/* Styling of Mobile Menu (overlay) */
[data-layout="mobile-menu"] {
    --font-mobile-nav: bold 26px/1.2 var(--font-main);
    --font-mobile-footer: bold 13px/1.3 var(--font-main);

    display: none; /* only rendered in md breakpoint */
    position: fixed;
    inset: 0;
    z-index: 99; /* below the sticky header (100), so brand + X stay visible */
    background-color: var(--color-black);
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 120px var(--gap-around) 80px;

    /* closed: invisible and not focusable */
    opacity: 0;
    visibility: hidden;
    transition: opacity .25s ease, visibility .25s ease;

    a {
        color: var(--color-white);
        text-decoration: none;
    }

    .mobile-nav {
        list-style: none;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 24px;
        font: var(--font-mobile-nav);
        text-align: center;
    }

    .mobile-menu-footer {
        position: absolute;
        left: var(--gap-around);
        right: var(--gap-around);
        bottom: 32px;
        font: var(--font-mobile-footer);
        text-align: center;

        /* separator " | " between copyright and each social link */
        & > * + *::before {
            content: "|";
            margin: 0 .4em;
        }
    }
}

.menu-open [data-layout="mobile-menu"] {
    opacity: 1;
    visibility: visible;
}

/* prevent page scrolling behind the open menu */
html.menu-open { overflow: hidden; }


/* Styling of Footer*/
[data-layout="footer"] {
    display: grid;
    margin-top: auto; 
    grid-template-columns: var(--layout-cols);
    gap: var(--gap-around);
    padding: 0 var(--gap-around) 20px;
    background-color: var(--color-black);
    font: normal 14px/1.3 var(--font-main);

    a {
        text-decoration: none;
        color: var(--color-white);
    }

    .footer-inner {
        grid-column: 2;
        display: flex;
        flex-direction: row;
        justify-content: space-between;
        align-items: baseline;
        flex-wrap: wrap;
        gap: 6px 20px;
    }

    .footer-row,
    .socials,
    .nav {
        display: flex;
        gap: 12px;
    }

    .footer-row { gap: 20px; }

    .nav {
        list-style: none;
        font-size: 11px;
    }
}

/* Styling of all available page components. */
[data-page] {
    width: 100%;
    height: 100%;
}

/* Styling of all available module components. */
[data-module] {
    overflow: clip;
    position: relative;
    width: 100%;
    scroll-margin-top: 130px;
}

[data-module="all_projects"],
[data-module="selected_projects"] {
    display: grid;
    grid-template-columns: var(--layout-cols);
    gap: var(--gap-around);
    padding: var(--gap-around);
    & > .intro {
        align-self: start;
        position: sticky;
        top: 40vh;
        .title {
            font: var(--font-h1);
            margin-bottom: 24px;
        }
        .filters {
            list-style: none;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .filter {
            font: var(--font-filter);
            color: var(--color-white);
            background: transparent;
            border: 1px solid var(--color-white);
            border-radius: 999px;
            padding: .45em .9em; /* scales with the filter font size */
            cursor: pointer;
            &.is-active {
                background: var(--color-white);
                color: var(--color-black);
            }
        }
    }
    & > .grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: var(--gap-teaser);
        align-items: start;
    }
}

/* Styling of teaser projects */
[data-teaser="project"] {
    display: block;
    position: relative;
    border: 1px solid var(--color-white);
    padding: 22px 10px; /* fixed frame: image position never depends on title length */
    text-decoration: none;
    color: var(--color-white);
    font: var(--font-small);
    &[hidden] { display: none; }

    .image {
        display: block;
        width: 100%;
        height: auto;
    }

    .teaser-head {
        position: absolute;
        top: 5px;
        left: 8px;
        right: 8px;
        z-index: 1;
        display: flex;
        flex-direction: column;
        gap: 5px;
        pointer-events: none;
    }

    .head-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }
    .label-title {
        display: flex;
        min-width: 0;
        .number {
            flex-shrink: 0;
            margin-right: 10px;
        }
        .name {
            overflow-wrap: break-word;
            hyphens: auto;
        }
    }
    .label-type {
        flex-shrink: 0;
        white-space: nowrap;
    }

    .label-status {
        align-self: flex-end;
        border: 1px solid var(--color-white);
        border-radius: 999px;
        padding: 3px 10px;
        background: var(--color-black);
        white-space: nowrap;
    }

    .label-date {
        position: absolute;
        bottom: 5px;
        right: 8px;
    }
}

/* Styling of utility classes, can be added anywhere in the project. */

/* BREAKPOINT: 3xl */
@media (max-width: 1514px) {}

/* BREAKPOINT: xl */
@media (max-width: 1280px) {
    :root {
        /* narrower intro column */
        --layout-cols: 1fr 2.5fr;
    }
}

/* BREAKPOINT: lg */
@media (max-width: 1024px) {
    :root {
        --layout-cols: 1fr 3fr;
    }

    /* Work + Selected Work: title and filters on top, grid below */
    [data-module="all_projects"],
    [data-module="selected_projects"] {
        grid-template-columns: 1fr;
        & > .intro { position: static; }
    }

    [data-module="all_projects"] > .intro .filters {
        gap: 8px;
    }

    [data-layout="footer"] {
        grid-template-columns: 1fr;
        .footer-inner { grid-column: 1; }
    }
}

/* BREAKPOINT: md */
@media (max-width: 768px) {
    :root {
        --header-pad-top: 20px;
        --header-pad-bottom: 16px;
        --header-fade: 24px;
        --gap-around: 20px;
    }

    /* Desktop nav off, hamburger + overlay on */
    [data-layout="header"] .nav-container { display: none; }
    .menu-toggle { display: block; }
    [data-layout="mobile-menu"] { display: flex; }

    [data-layout="footer"] {
        .footer-inner {
            flex-direction: column;
            align-items: center;
        }
        .footer-row,
        .socials,
        .nav {
            flex-wrap: wrap;
            justify-content: center;
        }
        .footer-row { text-align: center; }
    }
}

/* BREAKPOINT: sm */
@media (max-width: 640px) {
    /* One teaser per row on phones */
    [data-module="all_projects"] > .grid,
    [data-module="selected_projects"] > .grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    [data-layout="header"] { top: 0; }
}

/* BREAKPOINT: xs */
@media (max-width: 425px) {}

/* BREAKPOINT: xxs */
@media (max-width: 400px) {}```

## ./frontend/views/layout/footer.php
```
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
</footer>```

## ./frontend/views/layout/header.php
```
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
</div>```

## ./frontend/views/modules/about.php
```
<?php
$data = $args['data'];

$images = [
    ['image' => $data['image1'] ?? null, 'date' => $data['date1'] ?? ''],
    ['image' => $data['image2'] ?? null, 'date' => $data['date2'] ?? ''],
];
$socials = get_globals_socials();
?>

<section data-module="about" id="about">
    <div class="intro">
        <h1 class="title"><?= esc_html($data['title'] ?? 'about.') ?></h1>
    </div>

    <div class="content">
        <div class="images">
            <?php foreach ($images as $item) : ?>
                <?php if (!empty($item['image']['src'])) : ?>
                    <figure class="image-item">
                        <img src="<?= esc_url($item['image']['src']) ?>"
                             alt="<?= esc_attr($item['image']['alt']) ?>"
                             loading="lazy">
                        <figcaption class="date">
                            <?= esc_html(str_replace('-', '/', (string) $item['date'])) ?>
                        </figcaption>
                    </figure>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <div class="bio">
            <?= apply_filters('the_content', $data['bio'] ?? '') ?>
        </div>

        <div class="contact">
            <?= apply_filters('the_content', $data['contact'] ?? '') ?>
            <?php if (!empty($socials)) : ?>
                <div class="socials">
                    <?php foreach ($socials as $item) : ?>
                        <a target="_blank" href="<?= esc_url($item['link']) ?>"><?= esc_html($item['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>```

## ./frontend/views/modules/all_projects.php
```
<?php
$data = $args['data'];
?>

<section data-module="all_projects" id="work">
    <div class="intro">
        <h1 class="title"><?= esc_html($data['title']) ?></h1>
        <ul class="filters">
            <li><button type="button" class="filter is-active" data-filter="all" aria-pressed="true">all</button></li>
            <?php foreach ($data['filters'] as $filter) : ?>
                <li>
                    <button type="button" class="filter" data-filter="<?= esc_attr($filter['slug']) ?>" aria-pressed="false">
                        <?= esc_html($filter['name']) ?>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="grid">
        <?php foreach ($data['projects'] as $project) : ?>
            <?php get_template_part('frontend/views/teaser/project', null, ['data' => $project]); ?>
        <?php endforeach; ?>
    </div>
</section>```

## ./frontend/views/modules/selected_projects.php
```
<?php
$data = $args['data'];
?>

<section data-module="selected_projects">
    <div class="intro">
        <h1 class="title"><?= esc_html($data['title']) ?></h1>
    </div>

    <div class="grid">
        <?php foreach ($data['projects'] as $project) : ?>
            <?php get_template_part('frontend/views/teaser/project', null, ['data' => $project]); ?>
        <?php endforeach; ?>
    </div>
</section>```

## ./frontend/views/pages/page.php
```
<main data-page="page">
    <?php render_modules(); ?>
</main>
```

## ./frontend/views/pages/project.php
```
<?php
$project = get_project_by_id(get_the_ID());
$media = $project['media'];

// -> Meta-Zeile: leere Einträge fallen automatisch weg
$meta = array_filter([
    implode(', ', $project['project_categories']),
    implode(', ', $project['genre_categories']),
    $project['duration'],
    $project['year'],
]);
?>

<main data-page="project">
    <!-- Standard: Work. Falls von Selected Work gekommen, setzt main.js den Link um -->
    <a class="back" data-back href="<?= esc_url(home_url('/#work')) ?>" aria-label="Zurück">
        <svg viewBox="0 0 40 12" width="40" height="12" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
            <path d="M40 6H1M6 1L1 6l5 5"/>
        </svg>
    </a>

    <article class="project">
        <?php if ($media) : ?>
            <div class="media media-<?= esc_attr($media['type']) ?>">
                <?php if ($media['type'] === 'link') : ?>
                    <?= $media['html'] ?>
                <?php elseif ($media['type'] === 'video') : ?>
                    <video controls preload="metadata" playsinline
                           src="<?= esc_url($media['src']) ?>"
                           <?php if ($media['poster']) : ?>poster="<?= esc_url($media['poster']) ?>"<?php endif; ?>></video>
                <?php elseif ($media['type'] === 'audio') : ?>
                    <?php if ($media['poster']) : ?>
                        <img src="<?= esc_url($media['poster']) ?>" alt="">
                    <?php endif; ?>
                    <audio controls preload="metadata" src="<?= esc_url($media['src']) ?>"></audio>
                <?php elseif ($media['type'] === 'image') : ?>
                    <img src="<?= esc_url($media['image']['src']) ?>" alt="<?= esc_attr($media['image']['alt']) ?>">
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h1 class="title"><?= esc_html($project['title']) ?></h1>

        <?php if (!empty($project['subtitle'])) : ?>
            <p class="subtitle"><?= esc_html($project['subtitle']) ?></p>
        <?php endif; ?>

        <?php if ($meta) : ?>
            <ul class="meta">
                <?php foreach ($meta as $item) : ?>
                    <li><?= esc_html($item) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="lead"><?= apply_filters('the_content', $project['lead']) ?></div>

        <?php if (!empty($project['credits'])) : ?>
            <div class="credits"><?= apply_filters('the_content', $project['credits']) ?></div>
        <?php endif; ?>

        <?php if (!empty($project['images'])) : ?>
            <div class="gallery">
                <?php foreach ($project['images'] as $image) : ?>
                    <figure class="gallery-item">
                        <img src="<?= esc_url($image['src']) ?>" alt="<?= esc_attr($image['alt']) ?>" loading="lazy">
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</main>```

## ./frontend/views/teaser/project.php
```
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
</a>```

## ./functions.php
```
<?php
require_once __DIR__ . '/backend/init/index.php';
require_once __DIR__ . '/backend/helpers/index.php';
require_once __DIR__ . '/backend/nav/index.php';
require_once __DIR__ . '/backend/cpt/index.php';
require_once __DIR__ . '/backend/tax/index.php';
require_once __DIR__ . '/backend/carbonfields/index.php';
require_once __DIR__ . '/backend/getter/index.php';```

## ./header.php
```
<!DOCTYPE html>
<html lang="<?php bloginfo('language') ?>">
<head>
    <meta charset="<?php bloginfo('charset') ?>">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover" />
    <title><?php bloginfo('name') ?></title>
    <?php wp_head(); ?>
</head>
<body>
```

## ./index.php
```
<?php get_header() ?>
<?php get_template_part('frontend/views/layout/header') ?>
<?php get_template_part('frontend/views/layout/footer') ?>
<?php get_footer() ?>
```

## ./page.php
```
<?php get_header() ?>
<?php get_template_part('frontend/views/layout/header') ?>
<?php get_template_part('frontend/views/pages/page') ?>
<?php get_template_part('frontend/views/layout/footer') ?>
<?php get_footer() ?>
```

## ./single-project.php
```
<?php get_header() ?>
<?php get_template_part('frontend/views/layout/header') ?>
<?php get_template_part('frontend/views/pages/project') ?>
<?php get_template_part('frontend/views/layout/footer') ?>
<?php get_footer() ?>```

