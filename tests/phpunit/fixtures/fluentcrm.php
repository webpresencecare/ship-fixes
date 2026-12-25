<?php
/**
 * Stand-in for FluentCRM's option helper (FluentCRM is not loaded in these tests): its options are WordPress options
 * named `ship_fixes_test_fc_<name>` here.
 *
 * @package Ship\Fixes
 */

if ( ! function_exists( 'fluentcrm_get_option' ) ) {
	/**
	 * A FluentCRM option.
	 *
	 * @param string $option_name Option.
	 * @param mixed  $fallback    Default.
	 * @return mixed
	 */
	function fluentcrm_get_option( $option_name, $fallback = '' ) {
		return get_option( 'ship_fixes_test_fc_' . $option_name, $fallback );
	}
}
