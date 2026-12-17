<?php
/**
 * Kavi Kavi theme.
 *
 * Content types, fields and the booking system live in /inc.
 * Field definitions live in /acf-json and are edited with Secure Custom Fields.
 * English and Portuguese: /inc/i18n.php, with the Portuguese texts in /inc/lang/pt.php.
 */

defined( 'ABSPATH' ) || exit;

define( 'KAVI_VERSION', '1.0.0' );

require_once __DIR__ . '/inc/i18n.php';
require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/content-types.php';
require_once __DIR__ . '/inc/settings.php';
require_once __DIR__ . '/inc/template-tags.php';
require_once __DIR__ . '/inc/booking-engine.php';
require_once __DIR__ . '/inc/booking-mail.php';
require_once __DIR__ . '/inc/rest-api.php';
require_once __DIR__ . '/inc/admin.php';
require_once __DIR__ . '/inc/seo.php';
