<?php
global $post;

$prefix = '_dci_evento_';
$img = dci_get_meta('immagine', $prefix, $post->ID);
$descrizione = dci_get_meta('descrizione_breve', $prefix, $post->ID);
$timestamp = dci_get_meta('data_orario_inizio', $prefix, $post->ID);
$arrdata = explode('-', date_i18n("j-F-Y", $timestamp));
$tipi_evento = get_the_terms($post->ID, 'tipi_evento');
// events without a type must not break the card
$tipo_evento = (is_array($tipi_evento) && !empty($tipi_evento)) ? $tipi_evento[0] : null;
?>

<div class="col-lg-6 col-xl-4">
    <div class="card-wrapper shadow-sm rounded border border-light">
        <div class="card no-after rounded">
            <div class="img-responsive-wrapper">
                <div class="img-responsive img-responsive-panoramic">
                    <figure class="img-wrapper">
                        <?php dci_get_img($img, 'rounded-top img-fluid'); ?>
                    </figure>
                    <div class="card-calendar d-flex flex-column justify-content-center">
                        <span class="card-date"><?php echo $arrdata[0]; ?></span>
                        <span class="card-day"><?php echo $arrdata[1]; ?></span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="category-top">
                    <?php if ($tipo_evento) { ?>
                    <a class="category text-decoration-none"
                        href="<?php echo esc_url(get_term_link($tipo_evento)); ?>">
                        <?php echo esc_html($tipo_evento->name); ?>
                    </a>
                    <?php } ?>
                </div>
                <h3 class="card-title">
                    <a class="text-decoration-none"
                        href="<?php echo get_permalink($post->ID); ?>"
                        data-element="live-category-link">
                        <?php echo esc_html(get_the_title($post)); ?>
                    </a>
                </h3>
                <p class="card-text text-secondary pb-3">
                    <?php echo $descrizione; ?>
                </p>
                <a class="read-more t-primary text-uppercase"
                    href="<?php echo get_permalink($post->ID); ?>"
                    aria-label="Leggi di più sulla pagina di <?php echo esc_attr(wp_strip_all_tags(get_the_title($post))); ?>">
                    <span class="text">Leggi di più</span>
                    <span class="visually-hidden"></span>
                    <svg class="icon icon-primary icon-xs ml-10">
                        <use href="#it-arrow-right"></use>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>