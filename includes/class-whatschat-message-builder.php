<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Message_Builder {

	public static function build_message( $template, $form_data = array(), $labeled_fields = array(), $context = array() ) {
		$product_data = self::get_product_data();

        // INJEÇÃO: Sanitização do Template (Versão 2.7.7)
        // Se o template estiver vazio, usamos um padrão básico para não quebrar o envio.
        $message = !empty($template) ? $template : "{form_fields}";

		$message = self::process_conditionals( $message, ! empty( $product_data ), is_user_logged_in() );

        $url   = !empty($context['currentURL']) ? $context['currentURL'] : whatschat_get_current_url();
        $title = !empty($context['currentTitle']) ? $context['currentTitle'] : wp_get_document_title();

		$replacements = array(
			'{form_fields}'          => self::format_form_fields( $labeled_fields ),
			'{siteTitle}'            => get_bloginfo( 'name' ),
			'{siteEmail}'            => get_bloginfo( 'admin_email' ),
			'{currentURL}'           => $url,
			'{currentTitle}'         => $title,
			'{siteURL}'              => home_url( '/' ),
			'{ip}'                   => whatschat_get_user_ip(),
			'{date}'                 => current_time( 'd/m/Y H:i:s' ),
			'{productName}'          => $product_data['productName'] ?? '',
			'{productSlug}'          => $product_data['productSlug'] ?? '',
			'{productSku}'           => $product_data['productSku'] ?? '',
			'{productPrice}'         => $product_data['productPrice'] ?? '',
			'{productRegularPrice}'  => $product_data['productRegularPrice'] ?? '',
			'{productSalePrice}'     => $product_data['productSalePrice'] ?? '',
			'{productStockStatus}'   => $product_data['productStockStatus'] ?? '',
		);

        // Substituição das tags de sistema
		foreach ( $replacements as $tag => $value ) {
			$message = str_replace( $tag, (string)$value, $message );
		}

        // INJEÇÃO: Substituição estrita de IDs de campos (Ex: {text_1})
		foreach ( $form_data as $key => $value ) {
			$message = str_replace( '{' . $key . '}', (string)$value, $message );
		}

		return trim( $message );
	}

	public static function format_form_fields( $labeled_fields ) {
		$lines = array();
		foreach ( $labeled_fields as $label => $value ) {
			$lines[] = $label . ': ' . $value;
		}
		return implode( "\n", $lines );
	}

	public static function process_conditionals( $template, $has_product, $logged_in ) {
		if ( $has_product ) {
			$template = preg_replace( '/\{PRODUCT_START\}(.*?)\{PRODUCT_END\}/s', '$1', $template );
			$template = preg_replace( '/\{NOT_PRODUCT_START\}(.*?)\{NOT_PRODUCT_END\}/s', '', $template );
		} else {
			$template = preg_replace( '/\{PRODUCT_START\}(.*?)\{PRODUCT_END\}/s', '', $template );
			$template = preg_replace( '/\{NOT_PRODUCT_START\}(.*?)\{NOT_PRODUCT_END\}/s', '$1', $template );
		}

		if ( $logged_in ) {
			$template = preg_replace( '/\{LOGGEDIN_START\}(.*?)\{LOGGEDIN_END\}/s', '$1', $template );
			$template = preg_replace( '/\{NOT_LOGGEDIN_START\}(.*?)\{NOT_LOGGEDIN_END\}/s', '', $template );
		} else {
			$template = preg_replace( '/\{LOGGEDIN_START\}(.*?)\{LOGGEDIN_END\}/s', '', $template );
			$template = preg_replace( '/\{NOT_LOGGEDIN_START\}(.*?)\{NOT_LOGGEDIN_END\}/s', '$1', $template );
		}

		return $template;
	}

	public static function get_product_data() {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'is_product' ) || ! is_product() ) {
			return array();
		}
		global $product;
		if ( ! $product ) return array();
		return array(
			'productName'         => $product->get_name(),
			'productSlug'         => $product->get_slug(),
			'productSku'          => $product->get_sku(),
			'productPrice'        => wp_strip_all_tags( wc_price( $product->get_price() ) ),
			'productRegularPrice' => wp_strip_all_tags( wc_price( $product->get_regular_price() ) ),
			'productSalePrice'    => wp_strip_all_tags( wc_price( $product->get_sale_price() ) ),
			'productStockStatus'  => $product->get_stock_status(),
		);
	}
}