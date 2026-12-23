<?php

/**
 * Estendo Wordpress Rest Api
 */
function dci_register_sedi_route()
{
    register_rest_route('wp/v2', '/sedi/ufficio/', array(
        'methods' => 'GET',
        'callback' => 'dci_get_sedi_ufficio',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'dci_register_sedi_route');

/**
 * restituisce i luoghi che sono referenziati come sedi dell'Unità Organizzativa passata come parametro (id o title)
 * @param WP_REST_Request $request
 * @return array[]
 */
function dci_get_sedi_ufficio(WP_REST_Request $request)
{

    $params = $request->get_params();
    if (array_key_exists('title', $params)) {
        $title = sanitize_text_field($params['title']);
        if ($title === '') {
            // WP_Query ignores an empty 'title' and would return the first UO
            return array();
        }
        // get_page_by_title() è deprecata da WP 6.2: sostituita con WP_Query
        $q = new WP_Query(array(
            'post_type'      => 'unita_organizzativa',
            'post_status'    => 'publish',
            'title'          => $title,
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ));
        if (empty($q->posts)) {
            return array();
        }
        $id = absint($q->posts[0]);
    } elseif (array_key_exists('id', $params)) {
        $id = absint($params['id']);
    }

    $sedi_ids = array();
    $sede_principale = dci_get_meta('sede_principale', '_dci_unita_organizzativa_', $id);

    if ($sede_principale != '') {
        $sedi_ids[] = $sede_principale;
    }

    $altre_sedi[] = dci_get_meta('altre_sedi', '_dci_unita_organizzativa_', $id);

    if (!empty($altre_sedi[0])) {
        foreach ($altre_sedi[0] as $sede) {
            if ($sede != $sede_principale) {
                $sedi_ids[] = $sede;
            }
        }
    }

    if (!isset($id)) {
        return array(
            "error" => array(
                "code" =>  400,
                "message" => "Oops, qualcosa è andato storto!"
            )
        );
    }

    $sedi = array();

    $sedi = get_posts([
        'post_type' => 'luogo',
        'post_status' => 'publish',
        'numberposts' => -1,
        'post__in' => $sedi_ids,
        'order_by' => 'post__in',
        'meta_query' => array(
            'relation' => 'OR',
            array('key' => '_dci_luogo_appuntamenti_attivi', 'value' => 1, 'compare' => '=', 'type' => 'NUMERIC'),
            array('key' => '_dci_luogo_appuntamenti_attivi', 'compare' => 'NOT EXISTS')
        )
    ]);

    foreach ($sedi as $sede) {
        $sede->indirizzo = dci_get_meta('indirizzo', '_dci_luogo_', $sede->ID);
        $sede->apertura = dci_get_wysiwyg_field('orario_pubblico', '_dci_luogo_', $sede->ID);
        $sede->identificativo = dci_get_meta('id', '_dci_luogo_', $sede->ID);
    }

    return $sedi;
}


/**
 * Estendo Wordpress Rest Api
 */
function dci_register_servizi_ufficio_route()
{
    register_rest_route('wp/v2', '/servizi/ufficio/', array(
        'methods' => 'GET',
        'callback' => 'dci_get_servizi_ufficio',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'dci_register_servizi_ufficio_route');

/**
 * restituisce i servizi che sono disponibili presso l'Unità Organizzativa passata come parametro (id o title)
 * @param WP_REST_Request $request
 * @return array[]
 */
function dci_get_servizi_ufficio(WP_REST_Request $request)
{

    $params = $request->get_params();
    if (array_key_exists('title', $params)) {
        $title = sanitize_text_field($params['title']);
        if ($title === '') {
            // WP_Query ignores an empty 'title' and would return the first UO
            return array();
        }
        // get_page_by_title() è deprecata da WP 6.2: sostituita con WP_Query
        $q = new WP_Query(array(
            'post_type'      => 'unita_organizzativa',
            'post_status'    => 'publish',
            'title'          => $title,
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ));
        if (empty($q->posts)) {
            return array();
        }
        $id = absint($q->posts[0]);
    } elseif (array_key_exists('id', $params)) {
        $id = absint($params['id']);
    }

    if (!isset($id)) {
        return array(
            "error" => array(
                "code" =>  400,
                "message" => "Oops, qualcosa è andato storto!"
            )
        );
    }

    $servizi_ids = array();
    $servizi_ids = dci_get_meta('elenco_servizi_offerti', '_dci_unita_organizzativa_', $id);

    $servizi = array();

    if (!empty($servizi_ids)) {
        $servizi = get_posts([
            'post_type' => 'servizio',
            'post_status' => 'publish',
            'numberposts' => -1,
            'post__in' => $servizi_ids,
            'order_by' => 'post__in'
        ]);
    }

    return $servizi;
}
function dci_register_servizi_featured_route()
{
    register_rest_route('wp/v2', '/servizi/featured/', array(
        'methods' => 'GET',
        'callback' => 'dci_get_servizi_featured',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'dci_register_servizi_featured_route');

/**
 * @param WP_REST_Request $request
 * @return array[]
 */
function dci_get_servizi_featured()
{

    $servizi_ids = array();
    $servizi_ids = dci_get_option('servizi_evidenziati', 'servizi');
    $servizi = array();
    if (!empty($servizi_ids)) {
        $servizi = get_posts([
            'post_type' => 'servizio',
            'post_status' => 'publish',
            'numberposts' => -1,
            'post__in' => $servizi_ids,
            'order_by' => 'post__in'
        ]);
    }
    return $servizi;
}

function dci_register_prenotazioni_date_route()
{
    register_rest_route('wp/v2', '/prenotazioni/date/', array(
        'methods' => 'GET',
        'callback' => 'dci_get_prenotazioni_date',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'dci_register_prenotazioni_date_route');

/**
 * restituisce i servizi che sono disponibili presso l'Unità Organizzativa passata come parametro (id o title)
 * @param WP_REST_Request $request
 * @return array[]
 */
function dci_get_prenotazioni_date(WP_REST_Request $request)
{
    $params = $request->get_params();
    if (array_key_exists('month', $params) && preg_match('/^\d{1,2}$/', (string) $params['month']) && (int) $params['month'] >= 1 && (int) $params['month'] <= 12) {
        $month = sprintf('%02d', (int) $params['month']);
    }
    if (array_key_exists('office', $params)) {
        $office_id = absint($params['office']);
    }
    if (!isset($month) || $month == '' || !isset($office_id) || !$office_id) {
        return array(
            "error" => array(
                "code" =>  400,
                "message" => "Oops, qualcosa è andato storto!"
            )
        );
    }
    $fasce_orarie = dci_get_meta("fasce_orarie", '_dci_unita_organizzativa_', $office_id);
    $giorni_apertura = is_array($fasce_orarie) ? array_reduce($fasce_orarie, function ($p, $v) {
        return array_merge($p, $v['_dci_unita_organizzativa_giorni_apertura']);
    }, array()) : [];
    $giorni_chiusura = dci_get_meta("giorni_chiusura", '_dci_unita_organizzativa_', $office_id);
    $giorni_minimo_anticipo = dci_get_meta("giorni_minimo_anticipo", '_dci_unita_organizzativa_', $office_id);
    $giorni_minimo_anticipo = is_numeric($giorni_minimo_anticipo) ? absint($giorni_minimo_anticipo) : 1;
    $giorni_chiusura = is_array($giorni_chiusura) ? array_map(function ($a) {
        return $a['giorno_chiusura'];
    }, $giorni_chiusura) : [];

    // The booking form offers the current month and the next 11 (see template-parts/prenotazione/content.php),
    // so a month earlier than today's belongs to next year. The year comes from today, not from the first
    // bookable day: a minimum notice that crosses into another month must not shift the year.
    $timezone = wp_timezone();
    $today = new DateTimeImmutable('today', $timezone);
    $year = (int) $today->format('Y') + ((int) $month < (int) $today->format('n') ? 1 : 0);
    $first_bookable = $today->modify('+' . $giorni_minimo_anticipo . ' days');
    $month_start = new DateTimeImmutable($year . '-' . $month . '-01', $timezone);
    $month_end = $month_start->modify('last day of this month');
    $start = $first_bookable > $month_start ? $first_bookable : $month_start;

    $res = array();
    if ($start > $month_end) {
        return $res;
    }
    // the end of a DatePeriod is exclusive: stop the day after the last day of the month
    $dates = new DatePeriod($start, new DateInterval('P1D'), $month_end->modify('+1 day'));
    foreach ($dates as $date) {
        if (!in_array($date->format('N'), $giorni_apertura)) continue;
        if (in_array($date->format('d-m-Y'), $giorni_chiusura)) continue;
        $res[] = $date->format('Y-m-d');
    }

    return $res;
}
function dci_register_prenotazioni_orari_route()
{
    register_rest_route('wp/v2', '/prenotazioni/orari/', array(
        'methods' => 'GET',
        'callback' => 'dci_get_prenotazioni_orari',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'dci_register_prenotazioni_orari_route');

/**
 * restituisce i servizi che sono disponibili presso l'Unità Organizzativa passata come parametro (id o title)
 * @param WP_REST_Request $request
 * @return array[]
 */
function dci_get_prenotazioni_orari(WP_REST_Request $request)
{

    $params = $request->get_params();
    if (array_key_exists('date', $params) && is_scalar($params['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $params['date'])) {
        $date  = (string) $params['date'];
    }
    if (array_key_exists('office', $params)) {
        $office_id = absint($params['office']);
    }

    if (!isset($date) || $date == '' || !isset($office_id) || !$office_id) {
        return array(
            "error" => array(
                "code" =>  400,
                "message" => "Oops, qualcosa è andato storto!"
            )
        );
    }
    $week_day = new DateTime($date);
    $week_day = $week_day->format('N');
    $fasce_orarie = dci_get_meta("fasce_orarie", '_dci_unita_organizzativa_', $office_id);
    $fasce_orarie = array_filter($fasce_orarie, function ($item) use ($week_day) {
        return in_array($week_day, $item['_dci_unita_organizzativa_giorni_apertura']);
    });
    $fasce_orarie = count($fasce_orarie) !== 0 ? array_values($fasce_orarie)[0] : [];
    $has_mattina = is_array($fasce_orarie['_dci_unita_organizzativa_periodo_apertura']) && in_array('1', $fasce_orarie['_dci_unita_organizzativa_periodo_apertura']) || $fasce_orarie['_dci_unita_organizzativa_periodo_apertura'] == '1';
    $has_pomeriggio = is_array($fasce_orarie['_dci_unita_organizzativa_periodo_apertura']) && in_array('2', $fasce_orarie['_dci_unita_organizzativa_periodo_apertura']) || $fasce_orarie['_dci_unita_organizzativa_periodo_apertura'] == '2';
    $orari_apertura_mattina = $has_mattina &&  $fasce_orarie['_dci_unita_organizzativa_orari_apertura_mattina'] ? $fasce_orarie['_dci_unita_organizzativa_orari_apertura_mattina'] : null;
    $orari_chiusura_mattina = $has_mattina && $fasce_orarie['_dci_unita_organizzativa_orari_chiusura_mattina'] ? $fasce_orarie['_dci_unita_organizzativa_orari_chiusura_mattina'] : null;
    $orari_apertura_pomeriggio = $has_pomeriggio && $fasce_orarie['_dci_unita_organizzativa_orari_apertura_pomeriggio'] ? $fasce_orarie['_dci_unita_organizzativa_orari_apertura_pomeriggio']  : null;
    $orari_chiusura_pomeriggio = $has_pomeriggio && $fasce_orarie['_dci_unita_organizzativa_orari_chiusura_pomeriggio']  ? $fasce_orarie['_dci_unita_organizzativa_orari_chiusura_pomeriggio']  : null;
    $durata_appuntamento = dci_get_meta("durata_appuntamento", '_dci_unita_organizzativa_', $office_id) ? dci_get_meta("durata_appuntamento", '_dci_unita_organizzativa_', $office_id) : 30;
    $max_per_appuntamento = dci_get_meta("max_per_appuntamento", '_dci_unita_organizzativa_', $office_id) ? intval(dci_get_meta("max_per_appuntamento", '_dci_unita_organizzativa_', $office_id)) : 1;
    $args = array('numberposts' => -1, 'post_status' => 'any', 'post_type' => 'appuntamento', 'meta_query' => array(
        array('key' => '_dci_appuntamento_unita_organizzativa_id', 'value' => $office_id),
        array('key' => '_dci_appuntamento_data_ora_inizio_appuntamento', 'value' =>  $date, 'compare' => 'LIKE')
    ));
    $prenotazioni = get_posts($args);
    $prenotazioni_selected = [];
    foreach ($prenotazioni as &$prenotazione) {
        $prenotazione = dci_get_meta("data_ora_inizio_appuntamento", '_dci_appuntamento_', $prenotazione->ID);
        $prenotazioni_selected[$prenotazione] = isset($prenotazioni_selected[$prenotazione]) ? $prenotazioni_selected[$prenotazione] + 1 : 1;
    }

    if ($orari_apertura_mattina && $orari_chiusura_mattina) {
        $dates =
            new DatePeriod(
                new DateTime($date . 'T' . $orari_apertura_mattina . ':00'),
                new DateInterval('PT' . $durata_appuntamento . 'M'),
                new DateTime($date . 'T' . $orari_chiusura_mattina . ':01')
            );
        $dates = iterator_to_array($dates);
    } else {
        $dates = [];
    }
    if ($orari_apertura_pomeriggio && $orari_chiusura_pomeriggio) {
        $datesP =  new DatePeriod(
            new DateTime($date . 'T' . $orari_apertura_pomeriggio . ':00'),
            new DateInterval('PT' . $durata_appuntamento . 'M'),
            new DateTime($date . 'T' . $orari_chiusura_pomeriggio . ':01')
        );
        $datesP = iterator_to_array($datesP);
    } else {
        $datesP = [];
    }
    $res = array();
    $count = count($dates);
    $countP = count($datesP);
    foreach ($dates as $i => $date) {
        $d = $date->format('Y-m-d\TH:i');
        if (isset($res[$i - 1]) && $i !== 0) {
            $res[$i - 1]['end_time'] = $d;
        }
        if (isset($prenotazioni_selected[$d]) && $prenotazioni_selected[$d] >= $max_per_appuntamento) continue;
        if ($count - 2 >= $i) {
            $res[$i] = array('start_time' => $d);
        }
    }
    foreach ($datesP as $i => $date) {
        $d = $date->format('Y-m-d\TH:i');
        $offset = $count === 0 ? 0 : $count - 1;
        if (isset($res[$offset + $i - 1]) && $i !== 0) {
            $res[$offset + $i - 1]['end_time'] = $d;
        }
        if (isset($prenotazioni_selected[$d]) && $prenotazioni_selected[$d] >= $max_per_appuntamento) continue;
        if ($countP - 2 >= $i) {
            $res[$offset + $i] = array('start_time' => $d);
        }
    }
    return array_slice($res, 0);
}


/**
 * enqueue script dci-rating
 */
function dci_enqueue_dci_rating_script()
{
    wp_enqueue_script('dci-rating', get_template_directory_uri() . '/assets/js/rating.js', array('jquery'), null, true);
    $variables = array(
        'ajaxurl' => admin_url('admin-ajax.php')
    );
    wp_localize_script('dci-rating', "data", $variables);
}
add_action('wp_enqueue_scripts', 'dci_enqueue_dci_rating_script');

/**
 * sanitizza i parametri (già "unslashed") di una valutazione
 */
function dci_sanitize_rating_params($raw)
{
    $params = array();
    foreach (array('title', 'star', 'radioResponse') as $key) {
        if (isset($raw[$key]) && is_scalar($raw[$key])) {
            $params[$key] = sanitize_text_field((string) $raw[$key]);
        }
    }
    if (isset($params['star']) && $params['star'] !== 'null') {
        $params['star'] = (string) min(5, absint($params['star']));
    }
    if (isset($raw['freeText']) && is_scalar($raw['freeText'])) {
        $params['freeText'] = sanitize_textarea_field((string) $raw['freeText']);
    }
    if (isset($raw['page']) && is_scalar($raw['page'])) {
        $params['page'] = $raw['page'] === 'null' ? 'null' : esc_url_raw((string) $raw['page']);
    }
    return $params;
}

/**
 * crea contenuto di tipo Rating
 */
function dci_save_rating()
{

    $params = dci_sanitize_rating_params(wp_unslash($_POST));
    $postId = 0;

    if ((array_key_exists("title", $params)) && ($params['title'] != null)) {
        $postId = wp_insert_post(array(
            'post_type' => 'rating',
            'post_title' =>  wp_slash($params['title'])
        ));
    }

    if (!$postId || is_wp_error($postId)) {
        echo json_encode(array(
            "success" => false,
            "error" => array(
                "code" =>  400,
                "message" => "Oops, qualcosa è andato storto!"
            )
        ));
        wp_die();
    }

    if (array_key_exists("star", $params) && $params['star'] != "null") {
        wp_set_object_terms($postId, $params['star'], "stars");
        update_post_meta($postId, '_dci_rating_stelle',  $params['star']);
    }

    if (array_key_exists("radioResponse", $params) && $params['radioResponse'] != "null") {
        update_post_meta($postId, '_dci_rating_risposta_chiusa',  wp_slash($params['radioResponse']));
    }

    if (array_key_exists("freeText", $params) && $params['freeText'] != "null") {
        update_post_meta($postId, '_dci_rating_risposta_aperta',  wp_slash($params['freeText']));
    }

    if (array_key_exists("page", $params) && $params['page'] != "null") {
        update_post_meta($postId, '_dci_rating_url',  wp_slash($params['page']));
        wp_set_object_terms($postId, $params['page'], "page_urls");
    }

    echo json_encode(array(
        "success" => true,
        "rating" => array(
            "id" => $postId
        )
    ));
    wp_die();
}
function dci_save_rating_rest(WP_REST_Request $request)
{

    $params = json_decode($request->get_body(), true);
    $params = dci_sanitize_rating_params(is_array($params) ? $params : array());
    $postId = 0;

    if ((array_key_exists("title", $params)) && ($params['title'] != null)) {
        $postId = wp_insert_post(array(
            'post_type' => 'rating',
            'post_title' =>  wp_slash($params['title'])
        ));
    }

    if (!$postId || is_wp_error($postId)) {
        return new WP_Error('client_error', "Oops, qualcosa è andato storto!", array('status' => 400));
    }

    if (array_key_exists("star", $params) && $params['star'] != "null") {
        wp_set_object_terms($postId, $params['star'], "stars");
        update_post_meta($postId, '_dci_rating_stelle',  $params['star']);
    }

    if (array_key_exists("radioResponse", $params) && $params['radioResponse'] != "null") {
        update_post_meta($postId, '_dci_rating_risposta_chiusa',  wp_slash($params['radioResponse']));
    }

    if (array_key_exists("freeText", $params) && $params['freeText'] != "null") {
        update_post_meta($postId, '_dci_rating_risposta_aperta',  wp_slash($params['freeText']));
    }

    if (array_key_exists("page", $params) && $params['page'] != "null") {
        update_post_meta($postId, '_dci_rating_url',  wp_slash($params['page']));
        wp_set_object_terms($postId, $params['page'], "page_urls");
    }

    return array(
        "success" => true,
        "rating" => array(
            "id" => $postId
        )
    );
}
add_action("wp_ajax_save_rating", "dci_save_rating");
add_action("wp_ajax_nopriv_save_rating", "dci_save_rating");
function dci_register_rating_route()
{
    register_rest_route('wp/v2', '/rating/', array(
        'methods' => 'POST',
        'callback' => 'dci_save_rating_rest',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'dci_register_rating_route');


/**
 * crea contenuto di tipo Richiesta Assistenza
 */
function dci_save_richiesta_assistenza()
{

    $raw = wp_unslash($_POST);
    $params = array();
    foreach (array('nome', 'cognome', 'servizio', 'categoria_servizio') as $key) {
        if (isset($raw[$key]) && is_scalar($raw[$key])) {
            $params[$key] = sanitize_text_field((string) $raw[$key]);
        }
    }
    if (isset($raw['email']) && is_scalar($raw['email'])) {
        $params['email'] = sanitize_email((string) $raw['email']);
    }
    if (isset($raw['dettagli']) && is_scalar($raw['dettagli'])) {
        $params['dettagli'] = sanitize_textarea_field((string) $raw['dettagli']);
    }
    if (isset($raw['title']) && is_scalar($raw['title'])) {
        $params['title'] = sanitize_text_field((string) $raw['title']);
    }
    if (isset($params['categoria_servizio']) && $params['categoria_servizio'] !== 'null') {
        $params['categoria_servizio'] = (string) absint($params['categoria_servizio']);
    }

    date_default_timezone_set('Europe/Rome');
    $start = date('Y-m-d H:i:s');
    $timestamp = date_create($start, new DateTimeZone('Z'))->format('Y-m-d\TH:i:s.ve');

    $postId = 0;
    $ticket_title = '';
    if (array_key_exists("nome", $params) && array_key_exists("cognome", $params) && array_key_exists("email", $params) && is_email($params['email']) && array_key_exists("servizio", $params)) {
        $ticket_title = 'ticket_' . $timestamp;
        $postId = wp_insert_post(array(
            'post_type' => 'richiesta_assistenza',
            'post_title' =>  $ticket_title
        ));
    }

    if (!$postId || is_wp_error($postId)) {
        echo json_encode(array(
            "success" => false,
            "error" => array(
                "code" =>  400,
                "message" => "Oops, qualcosa è andato storto!"
            )
        ));
        wp_die();
    }

    if (array_key_exists("nome", $params) && $params['nome'] != "null") {
        update_post_meta($postId, '_dci_richiesta_assistenza_nome',  wp_slash($params['nome']));
    }

    if (array_key_exists("cognome", $params) && $params['cognome'] != "null") {
        update_post_meta($postId, '_dci_richiesta_assistenza_cognome',  wp_slash($params['cognome']));
    }

    if (array_key_exists("email", $params) && $params['email'] != "null") {
        update_post_meta($postId, '_dci_richiesta_assistenza_email',  wp_slash($params['email']));
    }

    if (array_key_exists("categoria_servizio", $params) && $params['categoria_servizio'] != "null") {
        $categoria = get_term_by('term_id', absint($params['categoria_servizio']), 'categorie_servizio');
        if ($categoria) {
            update_post_meta($postId, '_dci_richiesta_assistenza_categoria_servizio', wp_slash($categoria->name));
        }
    }

    if (array_key_exists("servizio", $params) && $params['servizio'] != "null") {
        update_post_meta($postId, '_dci_richiesta_assistenza_servizio',  wp_slash($params['servizio']));
    }

    if (array_key_exists("dettagli", $params) && $params['dettagli'] != "null") {
        update_post_meta($postId, '_dci_richiesta_assistenza_dettagli',  wp_slash($params['dettagli']));
    }

    $email_assistenza = dci_get_option('email_assistenza', 'assistenza');
    $body_user = "Gentile " . esc_html($params['cognome']) . " " . esc_html($params['nome']) . " la sua richiesta d'assistenza è stata correttamente inviata.";
    $body_admin = "Gentile gestore, è stata inoltrata una nuova richiesta di assistenza, di seguente i dati: <br>";
    $body_admin .= "<ul>";
    $labels = array(
        'title' => 'Titolo',
        'nome' => 'Nome',
        'cognome' => 'Cognome',
        'email' => 'Email',
        'categoria_servizio' => 'Categoria servizio',
        'servizio' => 'Servizio',
        'dettagli' => 'Dettagli'
    );
    foreach ($params as $key => $value) {
        switch ($key) {
            case 'action':
            case 'privacyChecked':
                break;
            case 'categoria_servizio':
                $category_term = get_term(absint($value), 'categorie_servizio');
                $category_name = ($category_term && !is_wp_error($category_term)) ? $category_term->name : '';
                $body_admin .= "<li><strong>{$labels[$key]}:</strong> " . esc_html($category_name) . "</li>";
                break;
            default:
                if (!isset($labels[$key])) break;
                $body_admin .= "<li><strong>{$labels[$key]}:</strong> " . esc_html($value) . "</li>";
                break;
        }
    }
    $body_admin .= "</ul>";
    $headers = array('Content-Type: text/html; charset=UTF-8');

    wp_mail($params['email'], 'Ricevuta richiesta assistenza n.' . $ticket_title, $body_user, $headers);
    wp_mail($email_assistenza, 'Nuova richiesta assistenza n.' . $ticket_title, $body_admin, $headers);

    echo json_encode(array(
        "success" => true,
        "richiesta_assistenza" => array(
            "id" => $postId
        ),
        "title" => $ticket_title
    ));
    wp_die();
}
add_action("wp_ajax_save_richiesta_assistenza", "dci_save_richiesta_assistenza");
add_action("wp_ajax_nopriv_save_richiesta_assistenza", "dci_save_richiesta_assistenza");

/**
 * crea contenuto di tipo Appuntamento
 */
function dci_save_appuntamento()
{

    $raw = wp_unslash($_POST);
    $params = array();
    foreach (array('name', 'surname', 'telefono') as $key) {
        if (isset($raw[$key]) && is_scalar($raw[$key])) {
            $params[$key] = sanitize_text_field((string) $raw[$key]);
        }
    }
    if (isset($raw['email']) && is_scalar($raw['email'])) {
        $params['email'] = sanitize_email((string) $raw['email']);
    }
    if (isset($raw['moreDetails']) && is_scalar($raw['moreDetails'])) {
        $params['moreDetails'] = sanitize_textarea_field((string) $raw['moreDetails']);
    }
    if (isset($raw['privacy']) && is_scalar($raw['privacy'])) {
        $params['privacy'] = sanitize_text_field((string) $raw['privacy']);
    }
    // oggetti JSON: office {id,name}, appointment {startDate,endDate}, service {name}
    $office_obj = $appointment_obj = $service_obj = array();
    if (isset($raw['office']) && is_string($raw['office']) && $raw['office'] != "null") {
        $o = json_decode($raw['office'], true);
        if (is_array($o)) {
            $office_obj = array(
                'id' => isset($o['id']) && is_scalar($o['id']) ? absint($o['id']) : 0,
                'name' => isset($o['name']) && is_scalar($o['name']) ? sanitize_text_field((string) $o['name']) : '',
            );
            $params['office'] = 'ok';
        }
    }
    if (isset($raw['appointment']) && is_string($raw['appointment']) && $raw['appointment'] != "null") {
        $a = json_decode($raw['appointment'], true);
        if (is_array($a)) {
            $appointment_obj = array(
                'startDate' => isset($a['startDate']) && is_scalar($a['startDate']) ? sanitize_text_field((string) $a['startDate']) : '',
                'endDate' => isset($a['endDate']) && is_scalar($a['endDate']) ? sanitize_text_field((string) $a['endDate']) : '',
            );
            $params['appointment'] = 'ok';
        }
    }
    if (isset($raw['service']) && is_string($raw['service']) && $raw['service'] != "null") {
        $sv = json_decode($raw['service'], true);
        if (is_array($sv)) {
            $service_obj = array(
                'name' => isset($sv['name']) && is_scalar($sv['name']) ? sanitize_text_field((string) $sv['name']) : '',
            );
            $params['service'] = 'ok';
        }
    }

    date_default_timezone_set('Europe/Rome');
    $data = date('Y-m-d\TH:i:s');
    $postId = 0;
    $startDateF = $endDateF = '';
    $ufficio_email = $testo_email = null;

    if (array_key_exists("name", $params) && array_key_exists("privacy", $params) && array_key_exists("email", $params) &&  array_key_exists("surname", $params) && array_key_exists("moreDetails", $params) && array_key_exists("service", $params)  && array_key_exists("office", $params) && $params['office'] != "null" && array_key_exists("appointment", $params)) {
        $office_id = $office_obj['id'];
        $startDate = $appointment_obj['startDate'];
        $endDate = $appointment_obj['endDate'];
        if (!$office_id || !is_email($params['email']) || !DateTime::createFromFormat('Y-m-d\\TH:i', $startDate) || !DateTime::createFromFormat('Y-m-d\\TH:i', $endDate)) {
            wp_send_json_error(array(
                "success" => false,
                "error" => array(
                    "message" => "Oops, qualcosa è andato storto!",
                ),
            ), 400);
            wp_die();
        }

        $max_per_appuntamento = dci_get_meta("max_per_appuntamento", '_dci_unita_organizzativa_', $office_id) || 1;

        $args = array('numberposts' => -1, 'post_status' => 'any', 'post_type' => 'appuntamento', 'meta_query' => array(
            array('key' => '_dci_appuntamento_unita_organizzativa_id', 'value' => $office_id),
            array('key' => '_dci_appuntamento_data_ora_inizio_appuntamento', 'value' =>  $startDate, 'compare' => 'LIKE')
        ));
        $prenotazioni = get_posts($args);
        $current = 0;
        foreach ($prenotazioni as $prenotazione) {
            $current += 1;
        }
        if ($current >= $max_per_appuntamento) {
            wp_send_json_error(array(
                "message" => "L'orario che hai selezionato è stato già prenotato da qualcun'altro, si prega di scegliere un altro orario",
                "code" => 1
            ), 400);
            wp_die();
            return;
        }

        $appuntamento_title = $params['surname'] . ' ' . $params['name'] . '';

        $postId = wp_insert_post(array(
            'post_type' => 'appuntamento',
            'post_title' =>  wp_slash($appuntamento_title)
        ));
    }

    if (!$postId || is_wp_error($postId)) {
        wp_send_json_error(array(
            "success" => false,
            "error" => array(
                "message" => "Oops, qualcosa è andato storto!",
            ),

        ), 400);
        wp_die();
    }

    update_post_meta($postId, '_dci_appuntamento_data_ora_prenotazione',  $data);

    if (array_key_exists("telefono", $params) && $params['telefono'] != "null") {
        update_post_meta($postId, '_dci_appuntamento_telefono_richiedente',  wp_slash($params['telefono']));
    }

    if (array_key_exists("email", $params) && $params['email'] != "null") {
        update_post_meta($postId, '_dci_appuntamento_email_richiedente',  wp_slash($params['email']));
    }

    if (array_key_exists("moreDetails", $params) && $params['moreDetails'] != "null") {
        update_post_meta($postId, '_dci_appuntamento_dettaglio_richiesta',  wp_slash($params['moreDetails']));
    }

    if (array_key_exists("service", $params) && $params['service'] != "null") {
        update_post_meta($postId, '_dci_appuntamento_servizio', wp_slash($service_obj['name']));
    }

    if (array_key_exists("office", $params) && $params['office'] != "null") {
        $office_id = $office_obj['id'];
        $ufficio_email = dci_get_meta("email_prenotazione", "_dci_unita_organizzativa_", $office_id);
        $testo_email = dci_get_meta("testo_email_prenotazione", "_dci_unita_organizzativa_", $office_id);
        update_post_meta($postId, '_dci_appuntamento_unita_organizzativa', wp_slash($office_obj['name']));
        update_post_meta($postId, '_dci_appuntamento_unita_organizzativa_id', $office_id);
    }

    if (array_key_exists("appointment", $params) && $params['appointment'] != "null") {

        $startDateObj = DateTime::createFromFormat('Y-m-d\\TH:i', $startDate);
        $endDateObj = DateTime::createFromFormat('Y-m-d\\TH:i', $endDate);
        $startDateF = $startDateObj->format('d/m/Y H:i');
        $endDateF = $endDateObj->format('d/m/Y H:i');
        update_post_meta($postId, '_dci_appuntamento_data_ora_inizio_appuntamento',  $startDate);
        update_post_meta($postId, '_dci_appuntamento_data_ora_fine_appuntamento',  $endDate);
    }

    $email_assistenza = dci_get_option('email_assistenza', 'assistenza');
    $body_user = "Gentile " . esc_html($params['surname']) . " " . esc_html($params['name']) . " il suo appuntamento è confermato per {$startDateF}.";
    if ($testo_email) {
        $body_user .= "<br>";
        $body_user .= $testo_email;
    }
    $body_admin = "Gentile gestore, è stata inoltrata una nuova richiesta di appuntamento, di seguente i dati: <br>";
    $body_admin .= "<ul>";
    $labels = array(
        'name' => 'Nome',
        'surname' => 'Cognome',
        'email' => 'Email',
        'telefono' => 'Telefono',
        'service' => 'Servizio',
        'office' => 'Ufficio',
        'appointment' => 'Appuntamento',
        'moreDetails' => 'Dettagli'
    );
    foreach ($params as $key => $value) {
        switch ($key) {
            case 'action':
            case 'privacy':
            case 'place':
                break;
            case 'service':
                $body_admin .= "<li><strong>{$labels[$key]}:</strong> " . esc_html($service_obj['name']) . "</li>";
                break;
            case 'office':
                $body_admin .= "<li><strong>{$labels[$key]}:</strong> " . esc_html($office_obj['name']) . "</li>";
                break;
            case 'appointment':
                $body_admin .= "<li>Appuntamento:</li><ul><li><strong>Inizio:</strong>{$startDateF}</li><li><strong>Fine:</strong>{$endDateF}</li></ul>";
                break;
            default:
                if (!isset($labels[$key])) break;
                $body_admin .= "<li><strong>{$labels[$key]}:</strong> " . esc_html($value) . "</li>";
                break;
        }
    }
    $body_admin .= "</ul>";
    $headers = array('Content-Type: text/html; charset=UTF-8');

    wp_mail($params['email'], "Ricevuta richiesta appuntamento per {$service_obj['name']} il {$startDateF}", $body_user, $headers);
    wp_mail($ufficio_email ? $ufficio_email : $email_assistenza, "Nuova richiesta appuntamento per {$service_obj['name']} il {$startDateF}", $body_admin, $headers);

    echo json_encode(array(
        "success" => true,
        "message" => 'Contenuto creato con successo: ' . $postId,
        "appuntamento" => array(
            "id" => $postId
        ),
        "title" => $appuntamento_title
    ));
    wp_die();
}
add_action("wp_ajax_save_appuntamento", "dci_save_appuntamento");
add_action("wp_ajax_nopriv_save_appuntamento", "dci_save_appuntamento");


function dci_rating_list_add_export_button($which)
{
    global $typenow;
    if ('rating' === $typenow && 'bottom' === $which) {
?>
        <input type="submit" name="export-rating-csv" class="button button-primary" value="<?php _e('Esporta CSV'); ?>"></input>
<?php
    }
}
add_action('manage_posts_extra_tablenav', 'dci_rating_list_add_export_button', 20, 1);
function dci_export_ratings()
{
    $prefix = '_dci_rating_';
    if (isset($_GET['export-rating-csv'])) {
        if (!current_user_can('edit_posts')) {
            wp_die(esc_html__('Non hai i permessi per eseguire questa operazione.'), '', array('response' => 403));
        }
        $args = array(
            'post_type' => 'rating',
            'post_status' => array('publish', 'pending', 'draft', 'auto-draft', 'future', 'private', 'inherit', 'trash')
        );

        if (isset($_GET['post'])) {
            $args['post__in'] = array_map('absint', (array) $_GET['post']);
        } else {
            $args['posts_per_page'] = -1;
        }
        global $post;
        $arr_post = get_posts($args);
        if ($arr_post) {
            header('Content-type: text/csv');
            header('Content-Disposition: attachment; filename="valutazioni-' . time() . '.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $file = fopen('php://output', 'w');

            fputcsv($file, array('ID', 'Titolo', 'Url Pagina', 'Stelle', 'Risposta (scelta multipla)', 'Risposta (Domanda aperta)', 'Data'), ';');
            $count = 0;
            $totale_stelle = 0;
            foreach ($arr_post as $post) {
                setup_postdata($post);
                $url = dci_get_meta('url', $prefix, $post->ID);
                $stelle = dci_get_meta('stelle', $prefix, $post->ID);
                $risposta_chiusa = dci_get_meta('risposta_chiusa', $prefix, $post->ID);
                $risposta_aperta = dci_get_meta('risposta_aperta', $prefix, $post->ID);
                fputcsv($file, array(get_the_ID(), get_the_title(), $url, $stelle, $risposta_chiusa, $risposta_aperta, get_the_date('d/m/Y')), ';');
                $count++;
                $totale_stelle += $stelle;
            }
            fputcsv($file, array(), ';');
            fputcsv($file, array('Media stelle', $count ? $totale_stelle / $count : 0), ';');
            exit();
        }
    }
}

add_action('admin_init', 'dci_export_ratings');
