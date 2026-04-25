<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Settings {

	public static function defaults() {
		return array(
			'general' => array(
				'selected_contact_ids'  => array(),
				'show_offline_contacts' => 1,
				'show_button'           => 0,
				'header_title_singular' => __( 'Inicie uma conversa', 'whatschat' ),
				'header_text_singular'  => __( 'Olá! Clique no contato abaixo para conversar pelo WhatsApp.', 'whatschat' ),
				'header_note_singular'  => __( 'Este contato geralmente responde em poucos minutos.', 'whatschat' ),
				'header_title_plural'   => __( 'Inicie uma conversa', 'whatschat' ),
				'header_text_plural'    => __( 'Olá! Clique em um dos nossos membros abaixo para conversar pelo WhatsApp.', 'whatschat' ),
				'header_note_plural'    => __( 'A equipe geralmente responde em poucos minutos.', 'whatschat' ),
			),
			'box'     => array(
				'gdpr_enabled'    => 0,
				'privacy_mode'    => 'page',
				'privacy_page_id' => 0,
				'privacy_url'     => '',
				'send_icon'       => 'ri-whatsapp-line',
				'send_label'      => __( 'Enviar mensagem', 'whatschat' ),
			),
			'button'  => array(
				'style'              => 'rounded',
				'primary_color'      => '#25D366',
				'secondary_color'    => '#ffffff',
				'position_side'      => 'right',
				'offset_x'           => 20,
				'offset_y'           => 20,
				'button_icon'        => 'ri-whatsapp-line',
				'custom_button_icon' => '',
			),
			'visibility' => array(
				'device'         => 'all',
				'show_on'        => 'all',
				'selected_pages' => array(),
			),
			'regions' => array(
				'enabled'           => 0,
				'popup_title'       => __( 'Selecione sua região', 'whatschat' ),
				'popup_description' => __( 'Para um atendimento personalizado, escolha a cidade mais próxima de você:', 'whatschat' ),
				'region_list'       => array(),
                // INJEÇÃO: Novo padrão de expiração (Versão 2.4.9)
                'cookie_expiry'     => 30, 
			),
		);
	}
}