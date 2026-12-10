<?php $information = karpovka_get_legal_information( get_the_ID() ); ?>
<section class="legal-information" id="legal-information" aria-label="Основная информация">
    <div class="container">
        <div class="legal-content">
            <?php if ( $information['title'] ) : ?><h2><?php echo esc_html( $information['title'] ); ?></h2><?php endif; ?>
            <?php echo apply_filters( 'the_content', $information['text'] ); ?>
            <?php if ( $information['document_url'] ) : ?><p class="legal-document"><a class="btn btn--gold" href="<?php echo esc_url( $information['document_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $information['document_label'] ?: 'Открыть документ' ); ?> <span class="screen-reader-text">(откроется в новой вкладке)</span></a></p><?php endif; ?>
        </div>
    </div>
</section>
