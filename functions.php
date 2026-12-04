<?php

require_once get_theme_file_path('includes/cms.php');

function my_project_setup() {
    add_theme_support('title-tag');
}
add_action('after_setup_theme', 'my_project_setup');

// Duidelijke paginatitel (WCAG 2.4.2)
add_filter('pre_get_document_title', function ($title) {
    return is_front_page() ? 'Ontmoet de Oudegracht – Het Utrechts Archief' : $title;
});

function my_project_assets() {
    if (!is_front_page()) {
        return;
    }

    wp_enqueue_style(
        'my-project-fonts',
        'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Source+Sans+3:wght@400;500;600&display=swap',
        array(),
        null
    );

    // Huislettertype van Het Utrechts Archief (Adobe Fonts), als de link in de instellingen is ingevuld
    $opties = og_opties();
    if (!empty($opties['font_url'])) {
        wp_enqueue_style('my-project-font', $opties['font_url'], array(), null);
    }

    wp_enqueue_style(
        'my-project-style',
        get_theme_file_uri('assets/css/style.css'),
        array('my-project-fonts'),
        og_versie('assets/css/style.css')
    );

    wp_enqueue_script(
        'my-project-kaart',
        get_theme_file_uri('assets/js/kaart.js'),
        array(),
        og_versie('assets/js/kaart.js'),
        true
    );

    wp_enqueue_script(
        'my-project-quiz',
        get_theme_file_uri('assets/js/quiz.js'),
        array(),
        og_versie('assets/js/quiz.js'),
        true
    );

    wp_enqueue_script(
        'my-project-app',
        get_theme_file_uri('assets/js/app.js'),
        array('my-project-kaart', 'my-project-quiz'),
        og_versie('assets/js/app.js'),
        true
    );

    wp_localize_script('my-project-app', 'myProject', array(
        'apiUrl' => admin_url('admin-ajax.php?action=my_project_data'),
        'kaart'  => og_kaart_config(),
        'jaarfotos' => og_jaar_fotos(),
    ));
}
add_action('wp_enqueue_scripts', 'my_project_assets');

// Gegevens voor de frontend: komen uit het WordPress-beheer (plekken en instellingen).
function my_project_data_response() {
    $o = og_opties();

    $query = new WP_Query(array(
        'post_type'      => 'og_plek',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => 'og_tijd',
        'orderby'        => 'meta_value_num',
        'order'          => 'ASC',
        'no_found_rows'  => true,
    ));

    $plekken = array();
    foreach ($query->posts as $post) {
        $beelden = array();
        $gezien = array();
        foreach (og_beeld_ids($post->ID) as $attachment_id) {
            $url = wp_get_attachment_image_url($attachment_id, 'large');
            if (!$url) {
                continue;
            }
            // Dezelfde foto nooit twee keer: ook niet als hij meerdere keren in de mediabibliotheek staat
            $bron = (string) get_post_meta($attachment_id, '_og_bronbestand', true);
            $sleutel = $bron !== '' ? 'bron:' . $bron : 'url:' . $url;
            if (isset($gezien[$sleutel])) {
                continue;
            }
            $gezien[$sleutel] = true;
            $beelden[] = array(
                'url'        => $url,
                'alt'        => (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true),
                'bijschrift' => (string) wp_get_attachment_caption($attachment_id),
            );
        }
        $plekken[] = array(
            'id'      => $post->ID,
            'label'   => (string) get_post_meta($post->ID, 'og_label', true),
            'titel'   => $post->post_title,
            'tekst'   => (string) get_post_meta($post->ID, 'og_tekst', true),
            'tijd'    => (float) get_post_meta($post->ID, 'og_tijd', true),
            'x'       => (int) get_post_meta($post->ID, 'og_x', true),
            'y'       => (int) get_post_meta($post->ID, 'og_y', true),
            'pauze'   => get_post_meta($post->ID, 'og_pauze', true) !== '0',
            'beelden' => $beelden,
            'quizfoto' => og_quiz_foto($post->ID),
        );
    }

    wp_send_json(array(
        'plekken'      => $plekken,
        'instellingen' => array(
            'start_titel'   => $o['start_titel'],
            'start_uitleg'  => $o['start_uitleg'],
            'colofon_titel' => $o['colofon_titel'],
            'colofon_tekst' => $o['colofon_tekst'],
            'melding_seconden' => (int) $o['melding_seconden'],
            'terug_naar_film' => (int) $o['terug_naar_film'],
        ),
    ));
}
add_action('wp_ajax_my_project_data', 'my_project_data_response');
add_action('wp_ajax_nopriv_my_project_data', 'my_project_data_response');
