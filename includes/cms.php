<?php
/**
 * Beheer (CMS) voor Ontmoet de Oudegracht: plekken, foto's en instellingen.
 */
if (!defined('ABSPATH')) {
    exit;
}

/* ---------- Instellingen en hulpfuncties ---------- */
function og_defaults() {
    return array(
        'video_url'     => '',
        'logo_url'      => '',
        'font_url'      => '',
        'start_titel'   => 'Ontmoet de Oudegracht',
        'start_uitleg'  => 'Bekijk oude filmbeelden van de Oudegracht. De film stopt bij elke plek en er verschijnt een venster met tekst en foto\'s. Na een paar seconden gaat de film vanzelf verder. Met Pauze heb je meer tijd, met Gelezen ga je direct door. Met de pijlen of de kaart ga je naar een plek.',
        'colofon_titel' => 'Over dit verhaal',
        'colofon_tekst' => 'Deze applicatie is gemaakt voor de tentoonstelling Ontmoet de Oudegracht van Het Utrechts Archief, ter ere van het 900-jarig bestaan van de Oudegracht. Gemaakt door studenten web development.',
        'melding_seconden' => 10,
        'terug_naar_film' => 90,
    );
}

function og_opties() {
    $opgeslagen = get_option('og_instellingen', array());
    if (!is_array($opgeslagen)) {
        $opgeslagen = array();
    }
    $opgeslagen = array_filter($opgeslagen, function ($v) {
        return $v !== '' && $v !== null;
    });
    return wp_parse_args($opgeslagen, og_defaults());
}

function og_video_url() {
    $o = og_opties();
    return $o['video_url'] ? $o['video_url'] : get_theme_file_uri('assets/video/oudegracht.mp4');
}

function og_logo_url() {
    $o = og_opties();
    return $o['logo_url'] ? $o['logo_url'] : get_theme_file_uri('assets/img/logo-hua.webp');
}

function og_versie($pad) {
    $bestand = get_theme_file_path($pad);
    return file_exists($bestand) ? (string) filemtime($bestand) : '1';
}

function og_beeld_ids($post_id) {
    $raw = (string) get_post_meta($post_id, 'og_beelden', true);
    if ($raw === '') {
        return array();
    }
    // Elke foto hoogstens één keer, ook als dezelfde id twee keer is opgeslagen
    return array_values(array_unique(array_filter(array_map('absint', explode(',', $raw)))));
}

function og_tijd_tekst($seconden) {
    $s = max(0, (float) $seconden);
    return sprintf('%d:%02d', floor($s / 60), floor(fmod($s, 60)));
}

/* ---------- Plekken (custom post type) ---------- */
function og_registreer_plek() {
    register_post_type('og_plek', array(
        'labels' => array(
            'name'               => 'Plekken',
            'singular_name'      => 'Plek',
            'menu_name'          => 'Oudegracht',
            'add_new'            => 'Nieuwe plek',
            'add_new_item'       => 'Nieuwe plek toevoegen',
            'edit_item'          => 'Plek bewerken',
            'new_item'           => 'Nieuwe plek',
            'search_items'       => 'Plekken zoeken',
            'not_found'          => 'Nog geen plekken gevonden',
            'all_items'          => 'Alle plekken',
        ),
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_icon'     => 'dashicons-location-alt',
        'menu_position' => 20,
        'supports'      => array('title'),
        'show_in_rest'  => false,
    ));
}
add_action('init', 'og_registreer_plek');

add_filter('enter_title_here', function ($titel, $post) {
    return ($post && $post->post_type === 'og_plek') ? 'Naam van de plek (bijvoorbeeld: De Gaardbrug)' : $titel;
}, 10, 2);

add_action('add_meta_boxes', function () {
    add_meta_box('og_gegevens', 'Tekst en moment in de film', 'og_box_gegevens', 'og_plek', 'normal', 'high');
    add_meta_box('og_fotos', 'Foto\'s bij deze plek', 'og_box_fotos', 'og_plek', 'normal', 'default');
    add_meta_box('og_kaart', 'Plek op de kaart', 'og_box_kaart', 'og_plek', 'normal', 'default');
    add_meta_box('og_quiz', 'Quizfoto (Herken de plek)', 'og_box_quiz', 'og_plek', 'normal', 'default');
});

// Eén foto voor de quiz: bij voorkeur een modern kader van dezelfde plek
function og_quiz_foto($post_id) {
    $id = absint(get_post_meta($post_id, 'og_quizfoto', true));
    if (!$id) {
        return og_quiz_foto_thema($post_id);
    }
    $url = wp_get_attachment_image_url($id, 'large');
    if (!$url) {
        return null;
    }
    return array(
        'url'        => $url,
        'alt'        => (string) get_post_meta($id, '_wp_attachment_image_alt', true),
        'bijschrift' => (string) wp_get_attachment_caption($id),
    );
}

function og_box_quiz($post) {
    $id = absint(get_post_meta($post->ID, 'og_quizfoto', true));
    $thumb = $id ? wp_get_attachment_image_url($id, 'medium') : '';
    ?>
    <p class="description">Een foto van deze plek zoals die er nu uitziet. In de quiz is de foto eerst zwart-wit; bij het goede antwoord krijgt hij kleur.
        Zonder quizfoto gebruikt de quiz de eerste archieffoto van deze plek. Vul bij de foto in de mediabibliotheek een alternatieve tekst in die de naam van de plek <em>niet</em> verklapt.</p>
    <input type="hidden" id="og_quizfoto" name="og_quizfoto" value="<?php echo esc_attr($id ? $id : ''); ?>">
    <p><img id="og-quiz-preview" src="<?php echo esc_url($thumb); ?>" alt="" style="max-width:16rem;height:auto;<?php echo $thumb ? '' : 'display:none;'; ?>"></p>
    <p>
        <button type="button" class="button" id="og-quiz-kies">Quizfoto kiezen</button>
        <button type="button" class="button-link" id="og-quiz-weg" <?php echo $id ? '' : 'style="display:none"'; ?>>Quizfoto verwijderen</button>
    </p>
    <?php
}

function og_box_gegevens($post) {
    wp_nonce_field('og_opslaan', 'og_nonce');
    $label = get_post_meta($post->ID, 'og_label', true);
    $tekst = get_post_meta($post->ID, 'og_tekst', true);
    $tijd  = get_post_meta($post->ID, 'og_tijd', true);
    $pauze = get_post_meta($post->ID, 'og_pauze', true);
    if ($pauze === '') {
        $pauze = '1';
    }
    if ($tijd === '') {
        $tijd = 0;
    }
    ?>
    <p>
        <label for="og_label"><strong>Nummer op de kaart</strong></label><br>
        <input type="text" id="og_label" name="og_label" value="<?php echo esc_attr($label); ?>" size="6" maxlength="5" placeholder="1a">
        <span class="description">Bijvoorbeeld 1, 1a of 2.</span>
    </p>
    <p>
        <label for="og_tekst"><strong>Tekst bij deze plek</strong></label><br>
        <textarea id="og_tekst" name="og_tekst" rows="7" style="width:100%;max-width:46rem"><?php echo esc_textarea($tekst); ?></textarea>
    </p>
    <p><strong>Moment in de film</strong><br>
        <span class="description">Speel de film hieronder af, pauzeer op het juiste moment en klik op de knop. De film stopt later precies hier.</span></p>
    <video id="og-voorbeeld" controls preload="metadata" src="<?php echo esc_url(og_video_url()); ?>"></video>
    <p>
        <button type="button" class="button button-primary" id="og-neem-tijd">Gebruik de huidige tijd van de film</button>
        <button type="button" class="button" id="og-ga-naar-tijd">Ga naar de ingevulde tijd</button>
    </p>
    <p>
        <label for="og_tijd">Tijd in seconden</label>
        <input type="number" id="og_tijd" name="og_tijd" step="0.1" min="0" value="<?php echo esc_attr($tijd); ?>" style="width:7rem">
        <strong id="og-tijd-tekst"></strong>
    </p>
    <p>
        <label><input type="checkbox" name="og_pauze" value="1" <?php checked($pauze, '1'); ?>>
        De film stopt bij deze plek en toont de tekst en foto's</label>
    </p>
    <?php
}

function og_box_kaart($post) {
    $x = get_post_meta($post->ID, 'og_x', true);
    $y = get_post_meta($post->ID, 'og_y', true);
    $x = ($x === '') ? 50 : (int) $x;
    $y = ($y === '') ? 50 : (int) $y;
    ?>
    <p class="description">Klik op de kaart om de plek neer te zetten.</p>
    <div class="og-kaart" id="og-kaart">
        <div class="og-kaart-tiles" id="og-kaart-tiles"></div>
        <span class="og-punt" id="og-punt"></span>
    </div>
    <p>
        <label for="og_x">Horizontaal (0 tot 100)</label>
        <input type="number" id="og_x" name="og_x" min="0" max="100" value="<?php echo esc_attr($x); ?>" style="width:5rem">
        <label for="og_y">Verticaal (0 tot 100)</label>
        <input type="number" id="og_y" name="og_y" min="0" max="100" value="<?php echo esc_attr($y); ?>" style="width:5rem">
    </p>
    <?php
}

function og_box_fotos($post) {
    $ids = og_beeld_ids($post->ID);
    ?>
    <p class="description">Kies foto's uit de mediabibliotheek of upload nieuwe. Sleep om de volgorde te wijzigen.
        Vul bij elke foto in de mediabibliotheek de <em>alternatieve tekst</em> (korte beschrijving van wat er te zien is, voor slechtzienden)
        en het <em>bijschrift</em> (bijvoorbeeld de bron of de link naar het archief) in. Klik hiervoor op "Foto aanpassen".</p>
    <input type="hidden" id="og_beelden" name="og_beelden" value="<?php echo esc_attr(implode(',', $ids)); ?>">
    <ul class="og-fotos" id="og-fotos-lijst">
        <?php foreach ($ids as $id) : $thumb = wp_get_attachment_image_url($id, 'thumbnail'); if (!$thumb) { continue; } ?>
            <li data-id="<?php echo esc_attr($id); ?>">
                <img src="<?php echo esc_url($thumb); ?>" alt="">
                <a href="<?php echo esc_url(get_edit_post_link($id)); ?>" target="_blank" rel="noopener">Foto aanpassen</a>
                <button type="button" class="button-link og-weg">Verwijderen</button>
            </li>
        <?php endforeach; ?>
    </ul>
    <button type="button" class="button" id="og-kies-fotos">Foto's kiezen of toevoegen</button>
    <?php
}

add_action('save_post_og_plek', function ($post_id) {
    if (!isset($_POST['og_nonce']) || !wp_verify_nonce($_POST['og_nonce'], 'og_opslaan')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    update_post_meta($post_id, 'og_label', sanitize_text_field(wp_unslash($_POST['og_label'] ?? '')));
    update_post_meta($post_id, 'og_tekst', sanitize_textarea_field(wp_unslash($_POST['og_tekst'] ?? '')));
    update_post_meta($post_id, 'og_tijd', max(0, (float) ($_POST['og_tijd'] ?? 0)));
    update_post_meta($post_id, 'og_pauze', empty($_POST['og_pauze']) ? '0' : '1');
    update_post_meta($post_id, 'og_x', min(100, max(0, (int) ($_POST['og_x'] ?? 50))));
    update_post_meta($post_id, 'og_y', min(100, max(0, (int) ($_POST['og_y'] ?? 50))));
    $ids = array_unique(array_filter(array_map('absint', explode(',', (string) wp_unslash($_POST['og_beelden'] ?? '')))));
    update_post_meta($post_id, 'og_beelden', implode(',', $ids));
    update_post_meta($post_id, 'og_quizfoto', absint($_POST['og_quizfoto'] ?? 0));
});

/* ---------- Overzicht van de plekken in de admin ---------- */
add_filter('manage_og_plek_posts_columns', function ($kolommen) {
    return array(
        'cb'       => isset($kolommen['cb']) ? $kolommen['cb'] : '',
        'title'    => 'Plek',
        'og_label' => 'Nummer',
        'og_tijd'  => 'Tijd in de film',
        'og_fotos' => 'Foto\'s',
    );
});

add_action('manage_og_plek_posts_custom_column', function ($kolom, $post_id) {
    if ($kolom === 'og_label') {
        echo esc_html(get_post_meta($post_id, 'og_label', true));
    } elseif ($kolom === 'og_tijd') {
        echo esc_html(og_tijd_tekst(get_post_meta($post_id, 'og_tijd', true)));
    } elseif ($kolom === 'og_fotos') {
        echo (int) count(og_beeld_ids($post_id));
    }
}, 10, 2);

add_action('pre_get_posts', function ($query) {
    if (is_admin() && $query->is_main_query() && $query->get('post_type') === 'og_plek' && !$query->get('orderby')) {
        $query->set('meta_key', 'og_tijd');
        $query->set('orderby', 'meta_value_num');
        $query->set('order', 'ASC');
    }
});

/* ---------- Instellingenpagina ---------- */
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=og_plek', 'Instellingen', 'Instellingen', 'manage_options', 'og-instellingen', 'og_pagina_instellingen');
});

add_action('admin_init', function () {
    register_setting('og_groep', 'og_instellingen', array('sanitize_callback' => 'og_schoon'));
});

function og_schoon($in) {
    $in = is_array($in) ? $in : array();
    $uit = array();
    foreach (array('video_url', 'logo_url', 'font_url') as $k) {
        $uit[$k] = esc_url_raw($in[$k] ?? '');
    }
    foreach (array('start_titel', 'colofon_titel') as $k) {
        $uit[$k] = sanitize_text_field($in[$k] ?? '');
    }
    foreach (array('start_uitleg', 'colofon_tekst') as $k) {
        $uit[$k] = sanitize_textarea_field($in[$k] ?? '');
    }
    $uit['terug_naar_film'] = min(600, max(0, (int) ($in['terug_naar_film'] ?? 90)));
    $uit['melding_seconden'] = min(120, max(3, (int) ($in['melding_seconden'] ?? 10)));
    return $uit;
}

add_action('admin_enqueue_scripts', function ($hook) {
    $scherm = function_exists('get_current_screen') ? get_current_screen() : null;
    $plek = $scherm && $scherm->post_type === 'og_plek' && in_array($hook, array('post.php', 'post-new.php'), true);
    $instellingen = (isset($_GET['page']) && $_GET['page'] === 'og-instellingen');
    if (!$plek && !$instellingen) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style('og-admin', get_theme_file_uri('assets/css/admin.css'), array(), og_versie('assets/css/admin.css'));
    wp_enqueue_script('og-kaart', get_theme_file_uri('assets/js/kaart.js'), array(), og_versie('assets/js/kaart.js'), true);
    wp_localize_script('og-kaart', 'ogKaartConfig', og_kaart_config());
    wp_enqueue_script('og-admin', get_theme_file_uri('assets/js/admin.js'), array('jquery', 'jquery-ui-sortable', 'og-kaart'), og_versie('assets/js/admin.js'), true);
});

function og_pagina_instellingen() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $o = og_opties();
    ?>
    <div class="wrap">
        <h1>Instellingen Ontmoet de Oudegracht</h1>
        <form method="post" action="options.php">
            <?php settings_fields('og_groep'); ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><label for="og_video">Film (mp4)</label></th>
                    <td><input type="url" id="og_video" class="regular-text" name="og_instellingen[video_url]" value="<?php echo esc_attr($o['video_url']); ?>">
                        <button type="button" class="button og-kies" data-doel="#og_video" data-type="video">Kies bestand</button>
                        <p class="description">Leeg laten gebruikt assets/video/oudegracht.mp4 uit het thema.</p></td></tr>
                <tr><th scope="row"><label for="og_logo">Logo Het Utrechts Archief</label></th>
                    <td><input type="url" id="og_logo" class="regular-text" name="og_instellingen[logo_url]" value="<?php echo esc_attr($o['logo_url']); ?>">
                        <button type="button" class="button og-kies" data-doel="#og_logo" data-type="image">Kies bestand</button></td></tr>
                <tr><th scope="row"><label for="og_font">Lettertype (Adobe Fonts-link)</label></th>
                    <td><input type="url" id="og_font" class="regular-text" name="og_instellingen[font_url]" value="<?php echo esc_attr($o['font_url']); ?>" placeholder="https://use.typekit.net/xxxxxxx.css">
                        <p class="description">Link naar het CSS-bestand van het Adobe Fonts-project van Het Utrechts Archief (Akzidenz-Grotesk Next). Leeg laten gebruikt Helvetica of Arial.</p></td></tr>
                <tr><th scope="row"><label for="og_st">Titel startscherm</label></th>
                    <td><input type="text" id="og_st" class="regular-text" name="og_instellingen[start_titel]" value="<?php echo esc_attr($o['start_titel']); ?>"></td></tr>
                <tr><th scope="row"><label for="og_su">Uitleg startscherm</label></th>
                    <td><textarea id="og_su" class="large-text" rows="4" name="og_instellingen[start_uitleg]"><?php echo esc_textarea($o['start_uitleg']); ?></textarea></td></tr>
                <tr><th scope="row"><label for="og_ct">Titel colofon</label></th>
                    <td><input type="text" id="og_ct" class="regular-text" name="og_instellingen[colofon_titel]" value="<?php echo esc_attr($o['colofon_titel']); ?>"></td></tr>
                <tr><th scope="row"><label for="og_cx">Tekst colofon</label></th>
                    <td><textarea id="og_cx" class="large-text" rows="4" name="og_instellingen[colofon_tekst]"><?php echo esc_textarea($o['colofon_tekst']); ?></textarea></td></tr>
                <tr><th scope="row"><label for="og_ms">Seconden dat de film stilstaat bij een plek</label></th>
                    <td><input type="number" id="og_ms" min="3" max="120" name="og_instellingen[melding_seconden]" value="<?php echo esc_attr($o['melding_seconden']); ?>" style="width:6rem">
                        <p class="description">Bij elke plek verschijnt een venster met tekst en foto's. Na dit aantal seconden gaat de film verder. De bezoeker kan met "Pauze" de teller stilzetten en met "Gelezen" direct verder gaan. Standaard: 10.</p></td></tr>
                <tr><th scope="row"><label for="og_tf">Terug naar de film na (seconden)</label></th>
                    <td><input type="number" id="og_tf" min="0" max="600" name="og_instellingen[terug_naar_film]" value="<?php echo esc_attr($o['terug_naar_film']); ?>" style="width:6rem">
                        <p class="description">Raakt niemand het scherm aan, dan sluit een open quiz of informatievenster zich, de zoom gaat terug en de film speelt verder. Zo blijft het scherm op een digibord of televisie levend. Vul 0 in om dit uit te zetten.</p></td></tr>
            </table>
            <?php submit_button('Opslaan'); ?>
        </form>

        <hr>
        <h2>Voorbeeldplekken</h2>
        <p>Maakt de 8 plekken uit het bronmateriaal aan (met tekst, voorlopige tijden en posities). Dit werkt alleen als er nog geen plekken zijn. Daarna pas je tijd, kaartpositie en foto's per plek aan.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="og_import">
            <?php wp_nonce_field('og_import'); ?>
            <?php submit_button('Voorbeeldplekken importeren', 'secondary', 'submit', false); ?>
        </form>

        <hr>
        <h2>Tijden uit het bronmateriaal</h2>
        <p>Zet de tijden van de plekken op de momenten in de film: 1 = 0:47, 1a = 0:59, 1b = 1:11, 1c = 1:24, 2 = 1:36, 2a = 1:44, 3 = 1:52, 5 = 2:22. Plekken met een ander nummer blijven ongewijzigd. Daarna kun je elke tijd per plek nog aanpassen.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="og_tijden">
            <?php wp_nonce_field('og_tijden'); ?>
            <?php submit_button('Tijden toepassen', 'secondary', 'submit', false); ?>
        </form>

        <hr>
        <h2>Foto's uit het thema importeren</h2>
        <p>Zet de foto's uit de map assets/img/plekken in de mediabibliotheek (met alternatieve tekst en bijschrift) en koppelt ze aan de juiste plekken op nummer. De bestandsnaam bepaalt de plek: 1-1.jpg is de eerste foto van plek 1, 1a-1.jpg de eerste foto van plek 1a. Je kunt dit veilig opnieuw uitvoeren: foto's die er al zijn worden niet dubbel toegevoegd.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="og_import_fotos">
            <?php wp_nonce_field('og_import_fotos'); ?>
            <?php submit_button("Foto's importeren", 'secondary', 'submit', false); ?>
        </form>
    </div>
    <?php
}

function og_foto_gegevens() {
    return array(
        '1-1.jpg' => array('Kleurenfoto vanaf de Gaardbrug over de Oudegracht, met fietsen tegen het hekwerk, bloembakken met rode bloemen en grachtenpanden aan het water.', 'E154E77CBAE1BBADE0538F04000A554F'),
        '1-2.jpg' => array('Kleurenfoto van de Oudegracht gezien door een gemetselde brugboog, met verlichte bruggen in de verte en panden die in het water weerspiegelen.', '0B35692A2EFE5C49924AB82E3B6FEA43'),
        '1a-1.jpg' => array('Zwart-witfoto van een werf met een stenen trap en werfkelders langs de Oudegracht, met huizen erboven.', '17304FEB14DD50B580B52031DBDAE08C'),
        '1b-1.jpg' => array('Kleurenfoto van het hoekpand van Café De Postillon, een bakstenen huis met drie verdiepingen en het café op de begane grond.', 'FF48325FF02695B5E0538F04000A4889'),
        '1c-2.jpg' => array('Oude ingekleurde ansichtkaart met de tekst Utrecht, Oudegracht met Maartensbrug: huizen langs de gracht en in de verte een brug.', '74208D558E535B50BA7C6690258D82BD'),
        '2-1.jpg' => array('Kleurenfoto van een stenen brug met twee bogen over de Oudegracht, die in het stille water weerspiegelt.', 'C744769E072555D49E2E03E92DBCB604'),
        '2-2.jpg' => array('Kleurenfoto van een stenen brug met twee bogen, gezien vanaf de waterkant, met fietsen op de brug.', '62665B8EA2525EC3A01EDA19075CF809'),
        '2-3.jpg' => array('Zwart-witfoto van een man in een met kisten beladen boot die onder een brugboog door vaart.', 'B2BD88E3DE5B2173E0534701000A486F'),
        '2a-1.jpg' => array('Zwart-witfoto van een werfmuur aan het water waarvoor steigers staan, waar aan het metselwerk wordt gewerkt.', '72DD2DCB9BAC546FBBBCF5C1111CC735'),
        '3-1.jpg' => array('Ingekleurde prent van de Kalisbrug met een klein markthuisje op de brug, veel mensen en huizen langs de gracht.', '452C4EF2E0F15EDA9ACADF86F8E57F51'),
        '3-2.jpg' => array('Kleurenfoto van een terras met mensen aan tafels en stoelen op een plein bij de gracht, met grachtenpanden op de achtergrond.', 'B92F162A1FAB12C0E0534701000A2676'),
        '3-3.jpg' => array('Kleurenfoto van de gracht met een brug in de verte, een rondvaartboot en een terras aan de waterkant.', 'B92C390A7BF7CB12E0534701000AB712'),
        '5-1.jpg' => array('Zwart-witfoto van een brugboog en werfkelders bij de Stadhuisbrug, met een houten paal in het water.', 'AA8056D41AB75229B8D85A70192C714D'),
        '5-2.jpg' => array('Kleurenfoto van de Oudegracht in de herfst, met een boom aan de waterkant en op de achtergrond een brug.', 'E368FFAC3A8A51798AB601A94CEAB7AE'),
        '5-3.jpg' => array('Kleurenfoto van de Oudegracht met een wit pand met de tekst Vlaer & Kol, boten op het water en terrassen langs de werf.', 'DB73D181F47BBAE0E0538F04000AC07C'),
    );
}

add_action('admin_post_og_import_fotos', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Geen toegang.');
    }
    check_admin_referer('og_import_fotos');
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $gegevens = og_foto_gegevens();
    $bestanden = glob(get_theme_file_path('assets/img/plekken') . '/*.*');
    if (!is_array($bestanden)) {
        $bestanden = array();
    }
    sort($bestanden, SORT_NATURAL);
    $nieuw = 0;
    $gekoppeld = 0;
    $zonder = 0;

    foreach ($bestanden as $pad) {
        $naam = basename($pad);
        if (!preg_match('/^([0-9]+[a-z]?)-([0-9]+)\.(jpe?g|png|webp)$/i', $naam, $m)) {
            continue;
        }
        $plekken = get_posts(array(
            'post_type' => 'og_plek', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
            'meta_key' => 'og_label', 'meta_value' => strtolower($m[1]),
        ));
        if (empty($plekken)) {
            $zonder++;
            continue;
        }
        $plek_id = (int) $plekken[0];

        $bestaand = get_posts(array(
            'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids',
            'meta_key' => '_og_bronbestand', 'meta_value' => $naam,
        ));
        if (!empty($bestaand)) {
            $attachment_id = (int) $bestaand[0];
        } else {
            $tmp = wp_tempnam($naam);
            if (!$tmp || !copy($pad, $tmp)) {
                continue;
            }
            $attachment_id = media_handle_sideload(array('name' => $naam, 'tmp_name' => $tmp), $plek_id);
            if (is_wp_error($attachment_id)) {
                @unlink($tmp);
                continue;
            }
            update_post_meta($attachment_id, '_og_bronbestand', $naam);
            if (isset($gegevens[$naam])) {
                update_post_meta($attachment_id, '_wp_attachment_image_alt', $gegevens[$naam][0]);
                wp_update_post(array(
                    'ID'           => $attachment_id,
                    'post_excerpt' => 'Collectie Het Utrechts Archief',
                    'post_content' => 'https://hetutrechtsarchief.nl/beeld/' . $gegevens[$naam][1],
                ));
            }
            $nieuw++;
        }

        $ids = og_beeld_ids($plek_id);
        if (!in_array($attachment_id, $ids, true)) {
            $ids[] = $attachment_id;
            update_post_meta($plek_id, 'og_beelden', implode(',', $ids));
            $gekoppeld++;
        }
    }

    wp_safe_redirect(add_query_arg(
        array('og_fotos' => 1, 'og_nieuw' => $nieuw, 'og_gekoppeld' => $gekoppeld, 'og_zonder' => $zonder),
        admin_url('edit.php?post_type=og_plek')
    ));
    exit;
});

add_action('admin_notices', function () {
    if (!isset($_GET['og_fotos'])) {
        return;
    }
    $tekst = sprintf(
        "%d foto's toegevoegd aan de mediabibliotheek, %d gekoppeld aan een plek.",
        (int) ($_GET['og_nieuw'] ?? 0),
        (int) ($_GET['og_gekoppeld'] ?? 0)
    );
    $zonder = (int) ($_GET['og_zonder'] ?? 0);
    if ($zonder > 0) {
        $tekst .= sprintf(" %d foto's zijn overgeslagen omdat er nog geen plek met dat nummer is (importeer eerst de voorbeeldplekken).", $zonder);
    }
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($tekst) . '</p></div>';
});

function og_standaard_tijden() {
    return array('1' => 47, '1a' => 59, '1b' => 71, '1c' => 84, '2' => 96, '2a' => 104, '3' => 112, '5' => 142);
}

add_action('admin_post_og_tijden', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Geen toegang.');
    }
    check_admin_referer('og_tijden');
    $aantal = 0;
    foreach (og_standaard_tijden() as $label => $seconden) {
        $ids = get_posts(array(
            'post_type' => 'og_plek', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
            'meta_key' => 'og_label', 'meta_value' => (string) $label,
        ));
        foreach ($ids as $id) {
            update_post_meta($id, 'og_tijd', $seconden);
            $aantal++;
        }
    }
    wp_safe_redirect(add_query_arg(array('og_tijden' => $aantal), admin_url('edit.php?post_type=og_plek')));
    exit;
});

add_action('admin_notices', function () {
    if (!isset($_GET['og_tijden'])) {
        return;
    }
    $tekst = sprintf('De tijd van %d plekken is aangepast.', (int) $_GET['og_tijden']);
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($tekst) . '</p></div>';
});

function og_voorbeeldplekken() {
    return array(
        array('1', 'De Gaardbrug', 'De Gaardbrug is een van de bruggen over de Utrechtse Oudegracht en ontleent haar naam aan de vroegere bisschoppelijke tuin, die ook wel de ‘gaard’ werd genoemd. Vanaf de brug is er zicht op de Oudegracht en de Domtoren, dit maakt het een populaire plek om foto’s te maken.', 47, 71, 89),
        array('1a', 'De middeleeuwse werven en werfkelders', 'Langs de gracht zie je de bijzondere combinatie van een hoger gelegen straat en een lager gelegen werf aan het water. Handelaren gebruikten de werfkelders om goederen op te slaan en rechtstreeks vanaf schepen aan te voeren. Zo groeide de Oudegracht uit tot een belangrijke handelsroute door de stad.', 59, 67, 78),
        array('1b', 'Cafe De Postillon / Gaardbrug OG 148', '', 71, 61, 69),
        array('1c', 'Lijnmarkt / Lichte Gaard', '', 84, 55, 59),
        array('2', 'Maartensbrug', 'De Maartensbrug is de oudste brug over de Utrechtse Oudegracht. De brug werd oorspronkelijk de Borchbrug genoemd, omdat hij toegang gaf tot de bisschoppelijke burcht op de plek van het huidige Domplein. De eerste stenen brug werd in 1404 gebouwd en in 1906 verbreed om ruimte te maken voor het toenemende verkeer en de paardentram. De huidige naam verwijst naar Sint-Maarten, de beschermheilige van Utrecht.', 96, 50, 49),
        array('2a', 'Vismarkt', 'De Vismarkt is de oudste markt van Utrecht. Al eeuwenlang wordt op het gedeelte van de Oudegracht tussen de Stadhuisbrug en de Maartensbrug vis verhandeld. Dit deel van de gracht ontleent zijn naam dan ook aan de markt.', 104, 46, 35),
        array('3', 'Kalisbrug', 'De Kalisbrug, ook wel Visbrug genoemd, vormde een belangrijk onderdeel van de Vismarkt en diende als visafslag. Wanneer er voldoende vis was aangevoerd, kondigde de stadsomroeper de verkoop aan. De vis werd vers gehouden in viskaren die in de gracht hingen en verkocht vanaf visbanken op de brug. De traditionele vismarkt verdween aan het begin van de 20e eeuw, maar in de winkels aan de Vismarkt bleven nog lange tijd visverkopers actief. De laatste traditionele viswinkel sloot in 1970.', 112, 41, 21),
        array('5', 'De Stadhuisbrug en het stadhuis', 'De Stadhuisbrug dankt haar naam aan het Utrechtse stadhuis dat direct aan de brug ligt. Op deze plek zetelde het stadsbestuur al vanaf de 14e eeuw. De brug ontstond in de 16e eeuw, toen twee bestaande bruggen, de Broodbrug en de Huidenbrug, met elkaar werden verbonden en overkluisd. Het plein dat hierdoor ontstond, werd gebruikt voor openbare afkondigingen van besluiten van het stadsbestuur en kreeg later de naam Stadhuisbrug.', 142, 28, 10),
    );
}

add_action('admin_post_og_import', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Geen toegang.');
    }
    check_admin_referer('og_import');
    $bestaand = get_posts(array('post_type' => 'og_plek', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids'));
    if (empty($bestaand)) {
        foreach (og_voorbeeldplekken() as $v) {
            $id = wp_insert_post(array('post_type' => 'og_plek', 'post_status' => 'publish', 'post_title' => $v[1]));
            if ($id && !is_wp_error($id)) {
                update_post_meta($id, 'og_label', $v[0]);
                update_post_meta($id, 'og_tekst', $v[2]);
                update_post_meta($id, 'og_tijd', $v[3]);
                update_post_meta($id, 'og_x', $v[4]);
                update_post_meta($id, 'og_y', $v[5]);
                update_post_meta($id, 'og_pauze', '1');
            }
        }
    }
    wp_safe_redirect(admin_url('edit.php?post_type=og_plek'));
    exit;
});

/* ---------- Kaart: echte kaart van de Oudegracht ---------- */
// De weergave (zoom en grenzen) staat vast; plekken zijn percentages van deze weergave.
function og_kaart_config() {
    return array(
        'zoom'  => 18,
        'north' => 52.091879,
        'south' => 52.088861,
        'west'  => 5.118538,
        'east'  => 5.122222,
        'url'   => og_kaart_tegel_url(),
    );
}

// Lokale kaarttegels (tools/download-kaart.ps1) gaan voor; anders de tegelserver van OpenStreetMap
function og_kaart_tegel_url() {
    if (is_dir(get_theme_file_path('assets/img/kaart/18'))) {
        return get_theme_file_uri('assets/img/kaart/{z}/{x}/{y}.png');
    }
    return 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
}

// Eenmalig: zet de bestaande plekken precies op het kanaal van de kaart (de punten liggen op de lijn van de Oudegracht).
function og_kaart_posities() {
    return array(
        '1'  => array(71, 89), '1a' => array(67, 78), '1b' => array(61, 69), '1c' => array(55, 59),
        '2'  => array(50, 49), '2a' => array(46, 35), '3'  => array(41, 21), '5'  => array(28, 10),
    );
}

add_action('init', function () {
    if (get_option('og_kaart_versie') === '3') {
        return;
    }
    foreach (og_kaart_posities() as $label => $p) {
        $ids = get_posts(array(
            'post_type' => 'og_plek', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
            'meta_key' => 'og_label', 'meta_value' => (string) $label,
        ));
        foreach ($ids as $id) {
            update_post_meta($id, 'og_x', $p[0]);
            update_post_meta($id, 'og_y', $p[1]);
        }
    }
    update_option('og_kaart_versie', '3');
}, 20);

/* ---------- Quizfoto's uit het thema (kaders uit de moderne vaart "Nieuwe era") ---------- */
// assets/img/quiz/<nummer>.jpg; gebruikt als er in het beheer geen quizfoto gekozen is
function og_quiz_foto_thema($post_id) {
    $label = strtolower((string) get_post_meta($post_id, 'og_label', true));
    if ($label === '' || !preg_match('/^[0-9]+[a-z]?$/', $label)) {
        return null;
    }
    $pad = 'assets/img/quiz/' . $label . '.jpg';
    if (!file_exists(get_theme_file_path($pad))) {
        return null;
    }
    $alt = array(
        '5'  => 'Het gewelf onder de brug, met licht aan het einde van de doorgang.',
        '2a' => 'De gracht met huizen aan beide kanten en een brug met twee bogen in de verte.',
        '3'  => 'Een lichte stenen brug met een grote boog, vlak voor de boot.',
        '2'  => 'Een stenen brug met twee bogen over de gracht, met huizen en lantaarns.',
        '1c' => 'Een recht stuk gracht met werven en huizen langs het water.',
        '1a' => 'Een werf aan het water met een trap, bomen en huizen erboven.',
        '1'  => 'Een stenen brug met bogen en planten, gezien vanaf het water.',
    );
    return array(
        'url'        => get_theme_file_uri($pad) . '?v=' . filemtime(get_theme_file_path($pad)),
        'alt'        => isset($alt[$label]) ? $alt[$label] : 'Foto van een plek langs de Oudegracht vanaf het water.',
        'bijschrift' => 'Vanaf het water, december 2026',
    );
}

/* ---------- Quizvraag "1929 of 2026?": zwart-witbeelden uit beide films ---------- */
// assets/img/quiz/jaar/1929-<n>.jpg en 2026-<nummer>.jpg, met een versie "-kleur" die na het antwoord verschijnt
function og_jaar_fotos() {
    $map = get_theme_file_path('assets/img/quiz/jaar');
    $bestanden = glob($map . '/*.jpg');
    if (!is_array($bestanden)) {
        return array();
    }
    $uit = array();
    foreach ($bestanden as $pad) {
        $naam = basename($pad);
        if (!preg_match('/^(1929|2026)-([0-9a-z]+)\.jpg$/', $naam, $m)) {
            continue;   // de "-kleur"-bestanden horen bij een ander beeld
        }
        $kleur = $map . '/' . $m[1] . '-' . $m[2] . '-kleur.jpg';
        $url = function ($bestand) {
            return get_theme_file_uri('assets/img/quiz/jaar/' . basename($bestand)) . '?v=' . filemtime($bestand);
        };
        $oud = $m[1] === '1929';
        $uit[] = array(
            'jaar'       => $m[1],
            'url'        => $url($pad),
            'kleur'      => file_exists($kleur) ? $url($kleur) : '',
            'alt'        => $oud ? 'Beeld uit de film over de Oudegracht van 1929, in de oorspronkelijke bruine tint.' : 'Kleurenbeeld van de Oudegracht vanaf het water in 2026.',
            'bijschrift' => $oud ? 'Polygoon-film, 1929. Collectie Het Utrechts Archief' : 'Vanaf het water, 2026',
            'uitleg'     => $oud ? 'Dit beeld komt uit de film van 1929: de korrel en de bruine tint verraden de oude film.' : 'Dit beeld is in 2026 gefilmd, vanaf een boot op dezelfde route: scherp en in kleur.',
        );
    }
    return $uit;
}
