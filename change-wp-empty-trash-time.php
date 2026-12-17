<?php
/**
 * Plugin Name: Change Empty Trash Time
 * Plugin URI: https://carlosmr.com/plugin/ajustar-borrado-de-papelera/
 * Description: Choose a whole number of days. Zero disables the trash and makes subsequent deletions permanent.
 * Version: 1.0.5
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: change-wp-empty-trash-time
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'init', 'cmr_cwett_load_textdomain', 0 );
add_action( 'admin_init', 'cmr_cwett_init' );
add_action( 'plugins_loaded', 'cmr_cwett_execute', 10 );

function cmr_cwett_load_textdomain() {
    load_plugin_textdomain( 'change-wp-empty-trash-time', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

function cmr_cwett_init() {
    register_setting( 'general', 'cmr_cwett_settings', 'cmr_cwett_sanitize_validate_settings' );
    add_settings_field( 'cmr_cwett_field_one', esc_html__( 'Time to empty trash (in days)', 'change-wp-empty-trash-time' ), 'cmr_cwett_fields_callback', 'general', 'default', array( 'label_for' => 'cmr_cwett_one' ) );
}

function cmr_cwett_parse_integer( $value ) {
    if ( ! is_int( $value ) && ! is_string( $value ) ) {
        return false;
    }
    $digits = trim( (string) $value );
    if ( ! preg_match( '/^[0-9]+$/D', $digits ) ) {
        return false;
    }
    $digits = ltrim( $digits, '0' );
    $digits = '' === $digits ? '0' : $digits;
    $maximum = (string) PHP_INT_MAX;
    if ( strlen( $digits ) > strlen( $maximum ) || ( strlen( $digits ) === strlen( $maximum ) && strcmp( $digits, $maximum ) > 0 ) ) {
        return false;
    }
    $number = (int) $digits;
    return $number < 0 ? false : $number;
}

function cmr_cwett_get_settings() {
    $settings = get_option( 'cmr_cwett_settings', array() );
    $settings = is_array( $settings ) ? $settings : array();
    $value = isset( $settings['one'] ) ? cmr_cwett_parse_integer( $settings['one'] ) : false;
    $settings['one'] = false === $value ? 30 : $value;
    return $settings;
}

function cmr_cwett_sanitize_validate_settings( $input ) {
    $settings = cmr_cwett_get_settings();
    if ( ! empty( $GLOBALS['cmr_cwett_locked'] ) ) {
        return $settings;
    }

    $value = is_array( $input ) && isset( $input['one'] ) ? cmr_cwett_parse_integer( $input['one'] ) : false;
    if ( false === $value ) {
        add_settings_error( 'cmr_cwett_settings', 'cmr_cwett_invalid', __( 'Enter a valid whole number. The previous setting has been kept.', 'change-wp-empty-trash-time' ) );
        return $settings;
    }
    if ( 0 === $value && 0 !== $settings['one'] && ( ! isset( $input['confirm_zero'] ) || '1' !== $input['confirm_zero'] ) ) {
        add_settings_error( 'cmr_cwett_settings', 'cmr_cwett_confirm', __( 'Confirm permanent deletion before setting the trash period to zero. The previous setting has been kept.', 'change-wp-empty-trash-time' ) );
        return $settings;
    }
    // Keep consent through the Settings API first-save double sanitization.
    if ( 0 === $value ) {
        $settings['confirm_zero'] = '1';
    } else {
        unset( $settings['confirm_zero'] );
    }
    $settings['one'] = $value;
    return $settings;
}

function cmr_cwett_execute() {
    $GLOBALS['cmr_cwett_locked'] = defined( 'EMPTY_TRASH_DAYS' );
    if ( $GLOBALS['cmr_cwett_locked'] ) {
        return;
    }
    $stored = get_option( 'cmr_cwett_settings', array() );
    if ( ! is_array( $stored ) || ! isset( $stored['one'] ) ) {
        return;
    }
    $value = cmr_cwett_parse_integer( $stored['one'] );
    if ( false !== $value ) {
        define( 'EMPTY_TRASH_DAYS', $value );
    }
}

function cmr_cwett_fields_callback( $args ) {
    $settings = cmr_cwett_get_settings();
    $locked = ! empty( $GLOBALS['cmr_cwett_locked'] );
    echo '<input id="cmr_cwett_one" type="number" step="1" min="0" name="cmr_cwett_settings[one]" value="' . esc_attr( $settings['one'] ) . '" aria-describedby="cmr_cwett_help"' . disabled( $locked, true, false ) . ' />';
    echo '<p id="cmr_cwett_help" class="description">' . esc_html__( 'Choose a whole number of days. Zero disables the trash and makes subsequent deletions permanent.', 'change-wp-empty-trash-time' ) . '</p>';
    if ( $locked ) {
        /* translators: %s: Current effective trash retention period in days. */
        echo '<p class="description">' . esc_html( sprintf( __( 'This setting is controlled by wp-config.php or another plugin. Effective value: %s.', 'change-wp-empty-trash-time' ), (string) constant( 'EMPTY_TRASH_DAYS' ) ) ) . '</p>';
    }
    if ( ! $locked ) {
        echo '<p><label for="cmr_cwett_confirm"><input id="cmr_cwett_confirm" type="checkbox" name="cmr_cwett_settings[confirm_zero]" value="1"' . checked( 0 === $settings['one'], true, false ) . ' /> ' . esc_html__( 'I understand that zero disables the trash and makes subsequent deletions permanent.', 'change-wp-empty-trash-time' ) . '</label></p>';
    }
}
