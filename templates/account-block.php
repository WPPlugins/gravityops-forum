<?php
/**
 * Template for Login/Registration Account Block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$addon      = Gravity_Ops_Forum_Addon::get_instance();
$forum_id   = isset( $forum_id ) ? (int) $forum_id : 0;
$login_asgn = $addon->get_assigned_form( 'login', $forum_id );
$reg_asgn   = $addon->get_assigned_form( 'register', $forum_id );

if ( ! $login_asgn && ! $reg_asgn ) {
	echo '<p>Login and registration are currently unavailable.</p>';
	return;
}

$request_uri       = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
$fallback_redirect = home_url( $request_uri );
$raw_redirect      = sanitize_text_field( wp_unslash( $_GET['gofrm_redirect'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$redirect_to       = wp_validate_redirect( $raw_redirect, $fallback_redirect );
$redirect_to       = wp_sanitize_redirect( $redirect_to );

$active_panel = sanitize_key( wp_unslash( $_GET['gofrm_auth'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! in_array( $active_panel, [ 'login', 'register' ], true ) ) {
	$submitted_form_id = absint( rgpost( 'gform_submit' ) );
	if ( $reg_asgn && $submitted_form_id === (int) $reg_asgn['form_id'] ) {
		$active_panel = 'register';
	} elseif ( $login_asgn && $submitted_form_id === (int) $login_asgn['form_id'] ) {
		$active_panel = 'login';
	}
}

if ( ! in_array( $active_panel, [ 'login', 'register' ], true ) ) {
	$active_panel = $login_asgn ? 'login' : 'register';
}

$login_style    = 'register' === $active_panel ? 'display:none;' : '';
$register_style = 'register' === $active_panel ? '' : 'display:none;';

$field_values = [
	'gofrm_redirect' => $redirect_to,
	'gofrm_auth'     => $active_panel,
];
?>

<div class="gofrm-account-block">
    <div id="gofrm-login-container" class="gofrm-account-container" style="<?php echo esc_attr( $login_style ); ?>">
        <?php if ( $login_asgn ) : ?>
            <h3>Login</h3>
            <?php gravity_form( $login_asgn['form_id'], false, false, false, $field_values ); ?>
            <?php if ( $reg_asgn ) : ?>
                <p>Don't have an account? <a href="#" class="gofrm-toggle-account" data-target="register">Register here</a>.</p>
            <?php endif; ?>
        <?php else : ?>
            <p>Please <a href="#" class="gofrm-toggle-account" data-target="register">Register</a> to continue.</p>
        <?php endif; ?>
        <p><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Forgot your password?</a></p>
    </div>

    <div id="gofrm-register-container" class="gofrm-account-container" style="<?php echo esc_attr( $register_style ); ?>">
        <?php if ( $reg_asgn ) : ?>
            <h3>Create an Account</h3>
            <?php gravity_form( $reg_asgn['form_id'], false, false, false, $field_values ); ?>
            <p>Already have an account? <a href="#" class="gofrm-toggle-account" data-target="login">Log in here</a>.</p>
        <?php else : ?>
            <p>Please <a href="#" class="gofrm-toggle-account" data-target="login">Log in</a> to continue.</p>
        <?php endif; ?>
    </div>
</div>
