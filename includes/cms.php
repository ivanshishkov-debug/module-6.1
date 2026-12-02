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
        'start_titel'   => 'Ontmoet de Oudegracht',
        'start_uitleg'  => 'Bekijk oude filmbeelden van de Oudegracht. De film stopt bij elke plek: lees de tekst, bekijk de foto\'s en druk op Verder. Met de pijlen of de kaart ga je direct naar een plek.',
        'colofon_titel' => 'Over dit verhaal',
        'colofon_tekst' => 'Deze applicatie is gemaakt voor de tentoonstelling Ontmoet de Oudegracht van Het Utrechts Archief, ter ere van het 900-jarig bestaan van de Oudegracht. Gemaakt door studenten web development.',
        'auto_verder'   => 25,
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
    return array_values(array_filter(array_map('absint', explode(',', $raw))));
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
});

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
        <svg viewBox="0 0 300 172" preserveAspectRatio="none" aria-hidden="true">
            <path d="M-12 153C54 122 67 102 118 89s94-16 198-84" fill="none" stroke="#b9ad93" stroke-width="3"/>
            <path d="M-12 143C54 112 70 96 121 81s91-18 195-88" fill="none" stroke="#6c9db3" stroke-width="7"/>
        </svg>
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
    $ids = array_filter(array_map('absint', explode(',', (string) wp_unslash($_POST['og_beelden'] ?? ''))));
    update_post_meta($post_id, 'og_beelden', implode(',', $ids));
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
    foreach (array('video_url', 'logo_url') as $k) {
        $uit[$k] = esc_url_raw($in[$k] ?? '');
    }
    foreach (array('start_titel', 'colofon_titel') as $k) {
        $uit[$k] = sanitize_text_field($in[$k] ?? '');
    }
    foreach (array('start_uitleg', 'colofon_tekst') as $k) {
        $uit[$k] = sanitize_textarea_field($in[$k] ?? '');
    }
    $uit['auto_verder'] = max(0, (int) ($in['auto_verder'] ?? 25));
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
    wp_enqueue_script('og-admin', get_theme_file_uri('assets/js/admin.js'), array('jquery', 'jquery-ui-sortable'), og_versie('assets/js/admin.js'), true);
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
                <tr><th scope="row"><label for="og_st">Titel startscherm</label></th>
                    <td><input type="text" id="og_st" class="regular-text" name="og_instellingen[start_titel]" value="<?php echo esc_attr($o['start_titel']); ?>"></td></tr>
                <tr><th scope="row"><label for="og_su">Uitleg startscherm</label></th>
                    <td><textarea id="og_su" class="large-text" rows="4" name="og_instellingen[start_uitleg]"><?php echo esc_textarea($o['start_uitleg']); ?></textarea></td></tr>
                <tr><th scope="row"><label for="og_ct">Titel colofon</label></th>
                    <td><input type="text" id="og_ct" class="regular-text" name="og_instellingen[colofon_titel]" value="<?php echo esc_attr($o['colofon_titel']); ?>"></td></tr>
                <tr><th scope="row"><label for="og_cx">Tekst colofon</label></th>
                    <td><textarea id="og_cx" class="large-text" rows="4" name="og_instellingen[colofon_tekst]"><?php echo esc_textarea($o['colofon_tekst']); ?></textarea></td></tr>
                <tr><th scope="row"><label for="og_av">Automatisch verder na (seconden)</label></th>
                    <td><input type="number" id="og_av" min="0" name="og_instellingen[auto_verder]" value="<?php echo esc_attr($o['auto_verder']); ?>" style="width:6rem">
                        <p class="description">Als niemand het scherm aanraakt, gaat de film na deze tijd vanzelf verder. Vul 0 in om altijd op "Verder" te wachten.</p></td></tr>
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
    </div>
    <?php
}

function og_voorbeeldplekken() {
    return array(
        array('1', 'De Gaardbrug', 'De Gaardbrug is een van de bruggen over de Utrechtse Oudegracht en ontleent haar naam aan de vroegere bisschoppelijke tuin, die ook wel de ‘gaard’ werd genoemd. Vanaf de brug is er zicht op de Oudegracht en de Domtoren, dit maakt het een populaire plek om foto’s te maken.', 10, 10, 70),
        array('1a', 'De middeleeuwse werven en werfkelders', 'Langs de gracht zie je de bijzondere combinatie van een hoger gelegen straat en een lager gelegen werf aan het water. Handelaren gebruikten de werfkelders om goederen op te slaan en rechtstreeks vanaf schepen aan te voeren. Zo groeide de Oudegracht uit tot een belangrijke handelsroute door de stad.', 25, 21, 61),
        array('1b', 'Cafe De Postillon / Gaardbrug OG 148', '', 40, 32, 52),
        array('1c', 'Lijnmarkt / Lichte Gaard', '', 55, 43, 44),
        array('2', 'Maartensbrug', 'De Maartensbrug is de oudste brug over de Utrechtse Oudegracht. De brug werd oorspronkelijk de Borchbrug genoemd, omdat hij toegang gaf tot de bisschoppelijke burcht op de plek van het huidige Domplein. De eerste stenen brug werd in 1404 gebouwd en in 1906 verbreed om ruimte te maken voor het toenemende verkeer en de paardentram. De huidige naam verwijst naar Sint-Maarten, de beschermheilige van Utrecht.', 70, 55, 37),
        array('2a', 'Vismarkt', 'De Vismarkt is de oudste markt van Utrecht. Al eeuwenlang wordt op het gedeelte van de Oudegracht tussen de Stadhuisbrug en de Maartensbrug vis verhandeld. Dit deel van de gracht ontleent zijn naam dan ook aan de markt.', 85, 66, 31),
        array('3', 'Kalisbrug', 'De Kalisbrug, ook wel Visbrug genoemd, vormde een belangrijk onderdeel van de Vismarkt en diende als visafslag. Wanneer er voldoende vis was aangevoerd, kondigde de stadsomroeper de verkoop aan. De vis werd vers gehouden in viskaren die in de gracht hingen en verkocht vanaf visbanken op de brug. De traditionele vismarkt verdween aan het begin van de 20e eeuw, maar in de winkels aan de Vismarkt bleven nog lange tijd visverkopers actief. De laatste traditionele viswinkel sloot in 1970.', 100, 77, 24),
        array('5', 'De Stadhuisbrug en het stadhuis', 'De Stadhuisbrug dankt haar naam aan het Utrechtse stadhuis dat direct aan de brug ligt. Op deze plek zetelde het stadsbestuur al vanaf de 14e eeuw. De brug ontstond in de 16e eeuw, toen twee bestaande bruggen, de Broodbrug en de Huidenbrug, met elkaar werden verbonden en overkluisd. Het plein dat hierdoor ontstond, werd gebruikt voor openbare afkondigingen van besluiten van het stadsbestuur en kreeg later de naam Stadhuisbrug.', 115, 88, 18),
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
