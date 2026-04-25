<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Visibility {

	public static function can_display( $settings ) {
		$visibility = $settings['visibility'] ?? array();
		$show_on    = $visibility['show_on'] ?? 'all';

		if ( is_admin() ) {
			return false;
		}

		if ( 'all' === $show_on ) {
			return true;
		}

		if ( 'woocommerce' === $show_on ) {
			if ( ! class_exists( 'WooCommerce' ) ) {
				return false;
			}

			if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
				return true;
			}

			if ( function_exists( 'is_product' ) && is_product() ) {
				return true;
			}

			if ( function_exists( 'is_shop' ) && is_shop() ) {
				return true;
			}

			if ( function_exists( 'is_product_category' ) && is_product_category() ) {
				return true;
			}

			return false;
		}

		if ( 'category' === $show_on ) {
			if ( is_category() ) {
				return true;
			}

			if ( function_exists( 'is_product_category' ) && is_product_category() ) {
				return true;
			}

			return false;
		}

		if ( 'post' === $show_on ) {
			return is_singular( 'post' );
		}

		if ( 'selected_pages' === $show_on ) {
			if ( ! is_page() ) {
				return false;
			}

			$selected_pages = $visibility['selected_pages'] ?? array();

			if ( empty( $selected_pages ) ) {
				return false;
			}

			return in_array( get_queried_object_id(), array_map( 'intval', $selected_pages ), true );
		}

		// Injeção: Lógica de Exclusão (Blacklist) (Versão 2.4.5)
		if ( 'exclude_pages' === $show_on ) {
			if ( ! is_page() ) {
				return true;
			}

			$excluded_pages = $visibility['selected_pages'] ?? array();

			if ( empty( $excluded_pages ) ) {
				return true;
			}

			return ! in_array( get_queried_object_id(), array_map( 'intval', $excluded_pages ), true );
		}

		return true;
	}
}