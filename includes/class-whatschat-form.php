<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Form {

	public function __construct() {
		add_action( 'wp_ajax_whatschat_submit_form', array( $this, 'submit' ) );
		add_action( 'wp_ajax_nopriv_whatschat_submit_form', array( $this, 'submit' ) );
        // INJEÇÃO: Registro do tempo de carga da página para Anti-Spam (Versão 3.1.0)
        add_action( 'wp_footer', array( $this, 'inject_spam_timer' ) );
	}

    public function inject_spam_timer() {
        echo '<script>document.addEventListener("DOMContentLoaded", function(){ window.ws_load_time = Date.now(); });</script>';
    }

	public function submit() {
		check_ajax_referer( 'whatschat_front_nonce', 'nonce' );

		$honeypot = isset( $_POST['whatschat_hp'] ) ? sanitize_text_field( wp_unslash( $_POST['whatschat_hp'] ) ) : '';
		if ( '' !== $honeypot ) {
			wp_send_json_error( array( 'message' => __( 'Erro na validação.', 'whatschat' ) ) );
		}

        // INJEÇÃO: Hardening Anti-Spam (Versão 3.1.0)
        // Se o formulário for enviado em menos de 2 segundos após o carregamento, é considerado bot.
        $submission_time = isset($_POST['form_timer']) ? (int)$_POST['form_timer'] : 0;
        if ( $submission_time > 0 && $submission_time < 2000 ) {
             wp_send_json_error( array( 'message' => __( 'Envio muito rápido. Você é um robô?', 'whatschat' ) ) );
        }

		$ip = whatschat_get_user_ip();
		$cache_key = 'whatschat_rate_' . md5( $ip );
		$attempts  = (int) get_transient( $cache_key );
		if ( $attempts >= 5 ) {
			wp_send_json_error( array( 'message' => __( 'Muitas tentativas.', 'whatschat' ) ) );
		}
		set_transient( $cache_key, $attempts + 1, 5 * MINUTE_IN_SECONDS );

		$contact_id = absint( $_POST['contact_id'] ?? 0 );
		if ( ! $contact_id ) wp_send_json_error( array( 'message' => __( 'Contato inválido.', 'whatschat' ) ) );

		$contact = get_post( $contact_id );
		if ( ! $contact || 'publish' !== $contact->post_status ) wp_send_json_error( array( 'message' => __( 'Contato não encontrado.', 'whatschat' ) ) );

        $st_form_id = isset($_POST['st_form_id']) ? absint($_POST['st_form_id']) : 0;
        if ( $st_form_id ) $form_id = absint( get_post_meta( $st_form_id, '_wc_st_form_id', true ) );
        else $form_id = absint( get_post_meta( $contact_id, '_whatschat_contact_form_id', true ) );

		if ( ! $form_id ) wp_send_json_error( array( 'message' => __( 'Nenhuma estrutura vinculada.', 'whatschat' ) ) );

		$fields_config   = get_post_meta( $form_id, '_whatschat_form_fields', true ) ?: array();
		$template        = get_post_meta( $form_id, '_whatschat_form_template', true );
		$save_leads      = get_post_meta( $form_id, '_whatschat_form_save_leads', true );
		$offline_message = get_post_meta( $form_id, '_whatschat_form_offline_message', true );
		$posted_fields   = isset( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array();

		$sanitized_fields = array();
		$labeled_fields   = array();

		foreach ( $fields_config as $field ) {
			$id = $field['id'];
			if ( ! isset($posted_fields[$id]) ) continue;
			$type = $field['type'];
			$raw_value = $posted_fields[$id];
			if ( 'email' === $type ) $value = sanitize_email($raw_value);
			elseif ( 'textarea' === $type ) $value = sanitize_textarea_field($raw_value);
			elseif ( 'checkbox' === $type ) $value = is_array($raw_value) ? implode(', ', array_map('sanitize_text_field', $raw_value)) : sanitize_text_field($raw_value);
			else $value = sanitize_text_field($raw_value);
			$sanitized_fields[$id] = $value;
			$labeled_fields[$field['label']] = $value;
		}

        $real_current_url = isset($_POST['current_url']) ? esc_url_raw(wp_unslash($_POST['current_url'])) : home_url('/');
        $real_current_title = isset($_POST['current_title']) ? sanitize_text_field(wp_unslash($_POST['current_title'])) : wp_get_document_title();

		$message = WhatsChat_Message_Builder::build_message( $template, $sanitized_fields, $labeled_fields, array(
            'currentURL' => $real_current_url, 'currentTitle' => $real_current_title
        ));

		if ( '1' === $save_leads ) {
			WhatsChat_Leads::create_lead( $sanitized_fields, $message, array(
				'current_url' => $real_current_url, 'current_title' => $real_current_title, 'ip' => $ip, 'form_id' => $form_id 
			));
		}

        if ( $st_form_id ) {
            $after_submit = get_post_meta( $st_form_id, '_wc_st_after_submit', true );
            $custom_success = get_post_meta( $st_form_id, '_wc_st_success_msg', true ) ?: __('Obrigado! Seus dados foram salvos.', 'whatschat');
            if ( 'lead_only' === $after_submit ) wp_send_json_success( array( 'message' => $custom_success, 'redirect' => false ) );
        }

		$phone = whatschat_sanitize_phone( get_post_meta( $contact_id, '_whatschat_contact_number', true ) );
		if ( ! WhatsChat_Availability::is_contact_available( $contact_id ) ) {
			wp_send_json_success( array( 'message' => !empty($offline_message) ? $offline_message : __('Offline', 'whatschat'), 'redirect' => false ) );
		}

		wp_send_json_success( array(
			'message' => __('Redirecionando...', 'whatschat'),
			'redirect' => 'https://wa.me/' . $phone . '?text=' . rawurlencode( $message )
		) );
	}
}