<?php
/**
 * Template for Admin Errors
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Message. @var string $message */
?>
<div class="notice notice-error">
    <p><?php echo esc_html( $message ); ?></p>
</div>
