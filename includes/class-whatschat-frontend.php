<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Frontend {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_footer', array( $this, 'render' ) );
        add_action( 'wp_head', array( $this, 'add_resource_hints' ), 2 );
	}

    public function add_resource_hints() {
        echo '<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>';
        echo '<link rel="dns-prefetch" href="https://cdn.jsdelivr.net">';
    }

	public function enqueue() {
		$settings = whatschat_get_settings();

		// Se o botão estiver desativado, não carrega nada.
		if ( empty( $settings['general']['show_button'] ) ) {
			return;
		}

		if ( ! class_exists( 'WhatsChat_Visibility' ) || ! WhatsChat_Visibility::can_display( $settings ) ) {
			return;
		}

		wp_enqueue_style(
			'remixicon',
			'https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css',
			array(),
			WHATSCHAT_VERSION
		);

		wp_enqueue_style(
			'whatschat-frontend',
			WHATSCHAT_URL . 'assets/css/frontend.css',
			array(),
			WHATSCHAT_VERSION
		);

		wp_enqueue_script(
			'whatschat-frontend',
			WHATSCHAT_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			WHATSCHAT_VERSION,
			true
		);

		// Passa a configuração de regiões para o JS
		$regions_enabled = ( whatschat_has_feature( 'region_selection' ) && ! empty( $settings['general']['enable_regions'] ) ) ? 1 : 0;
        
        $cookie_expiry = isset($settings['general']['region_cookie_expiry']) ? absint($settings['general']['region_cookie_expiry']) : 30;
        $cache_version = get_option('whatschat_cache_version', '1.0');

		wp_localize_script(
			'whatschat-frontend',
			'WhatsChatData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'whatschat_front_nonce' ),
				'regions' => array(
					'enabled' => $regions_enabled,
                    'expiry'  => $cookie_expiry,
				),
                'cache_v' => $cache_version
			)
		);
	}

	public function render() {
		$settings = whatschat_get_settings();

		if ( empty( $settings['general']['show_button'] ) ) {
			return;
		}

		if ( ! class_exists( 'WhatsChat_Visibility' ) || ! WhatsChat_Visibility::can_display( $settings ) ) {
			return;
		}

		// Inclui o Popup de Região se estiver ativo
		if ( whatschat_has_feature( 'region_selection' ) && ! empty( $settings['general']['enable_regions'] ) ) {
			include WHATSCHAT_PATH . 'templates/region-popup.php';
		}

        // INJEÇÃO: Analytics - Registro de Visualização Global do Botão (Versão 3.0.0)
        // Incrementa um contador global de visualizações do widget para o cálculo da taxa de conversão.
        $total_views = (int) get_option( 'whatschat_total_widget_views', 0 );
        update_option( 'whatschat_total_widget_views', $total_views + 1 );

		include WHATSCHAT_PATH . 'templates/button.php';
		include WHATSCHAT_PATH . 'templates/chat-box.php';
	}
}