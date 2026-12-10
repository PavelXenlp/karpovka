<?php

/**
 * Template Name: Форма бронирования
 *
 * @package LOCAL THEME
 * @since 1.0.0
 */
get_header();
?>


<main class="legal-page">
    <h1 class="section-title legal-page-title">Бронирование</h1>
    <style>
        #tl-booking-form {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            z-index: 0;
        }
        .legal-page {
            margin-top: 100px;
        }
        .legal-page-title {
            text-align: center;
            margin-bottom: 100px !important;
            color: #c8a46c !important;
        }
    </style>
    <!-- start TL Booking form script -->
    <div id="tl-booking-form"></div>
    <!-- end TL Booking form script -->
</main>


<?php
get_footer();
wp_footer();
?>