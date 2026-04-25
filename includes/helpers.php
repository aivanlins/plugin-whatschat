<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function whatschat_get_settings() {
	if ( class_exists( 'WhatsChat_DB' ) && method_exists( 'WhatsChat_DB', 'get_all_settings' ) ) {
		return WhatsChat_DB::get_all_settings();
	}

	return array(
		'general'    => array(),
		'box'        => array(),
		'button'     => array(),
		'visibility' => array(),
	);
}

function whatschat_recursive_parse_args( $args, $defaults ) {
	$result = $defaults;

	foreach ( $args as $key => $value ) {
		if ( is_array( $value ) && isset( $result[ $key ] ) && is_array( $result[ $key ] ) ) {
			$result[ $key ] = whatschat_recursive_parse_args( $value, $result[ $key ] );
		} else {
			$result[ $key ] = $value;
		}
	}

	return $result;
}

function whatschat_sanitize_phone( $phone ) {
	$phone = preg_replace( '/[^0-9]/', '', (string) $phone );

	// Valida tamanho mínimo/máximo esperado (10 a 15 dígitos).
	if ( strlen( $phone ) < 10 || strlen( $phone ) > 15 ) {
		return '';
	}

	return $phone;
}

function whatschat_get_current_url() {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	return home_url( $request_uri );
}

function whatschat_get_user_ip() {
	$keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );

	foreach ( $keys as $key ) {
		if ( ! empty( $_SERVER[ $key ] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
		}
	}

	return '';
}

function whatschat_get_wp_timezone_string() {
	$timezone = get_option( 'timezone_string' );
	if ( ! empty( $timezone ) ) {
		return $timezone;
	}

	$offset  = (float) get_option( 'gmt_offset' );
	$hours   = (int) $offset;
	$minutes = ( $offset - $hours );

	$sign        = ( $offset < 0 ) ? '-' : '+';
	$abs_hours   = abs( $hours );
	$abs_minutes = abs( $minutes * 60 );

	return sprintf( 'UTC%s%02d:%02d', $sign, $abs_hours, $abs_minutes );
}

function whatschat_get_contact_status( $contact_id ) {
	$enabled = get_post_meta( $contact_id, '_whatschat_contact_availability_enabled', true );

	if ( '1' !== $enabled ) {
		return 'online';
	}

    // INJEÇÃO: Correção para chaves de data (Versão 2.4.8)
    // gmdate('D') com current_time garante o fuso local mas mantém as chaves em inglês (mon, tue...)
    $current_day  = strtolower( gmdate( 'D', current_time( 'timestamp' ) ) ); 
    $current_time = wp_date( 'H:i' ); 

    $schedule = get_post_meta( $contact_id, '_whatschat_contact_schedule', true );

    if ( is_array($schedule) && !empty($schedule) ) {
        if ( isset($schedule[$current_day]) ) {
            $day_data = $schedule[$current_day];
            
            if ( empty($day_data['enabled']) ) {
                return 'offline';
            }

            if ( $current_time < $day_data['start'] || $current_time > $day_data['end'] ) {
                return 'offline';
            }

            return 'online';
        } else {
            return 'offline'; 
        }
    }

    // Fallback de Retrocompatibilidade
	$old_days  = get_post_meta( $contact_id, '_whatschat_contact_availability_days', true );
	$old_start = get_post_meta( $contact_id, '_whatschat_contact_start_time', true );
	$old_end   = get_post_meta( $contact_id, '_whatschat_contact_end_time', true );

	if ( is_array( $old_days ) && !empty($old_days) ) {
        if ( ! in_array( $current_day, $old_days, true ) ) {
            return 'offline';
        }
        if ( $old_start && $old_end ) {
            if ( $current_time < $old_start || $current_time > $old_end ) {
                return 'offline';
            }
        }
	}

	return 'online';
}

/**
 * Retorna a instância do sistema de licença.
 */
function whatschat_license() {
	global $whatschat_license;

	if ( isset( $whatschat_license ) && $whatschat_license instanceof WhatsChat_License ) {
		return $whatschat_license;
	}

	return null;
}

/**
 * Verifica se a licença PRO está ativa.
 */
function whatschat_is_pro_active() {
	$license = whatschat_license();

	if ( ! $license ) {
		return false;
	}

	return $license->is_pro_active();
}

/**
 * Verifica se uma feature está liberada.
 */
function whatschat_has_feature( $feature ) {
	$license = whatschat_license();

	if ( ! $license ) {
		return false;
	}

	return $license->has_feature( $feature );
}

/**
 * Realiza a limpeza completa de cache e dados temporários do plugin.
 */
function whatschat_clear_all_cache() {
	wp_cache_delete( 'whatschat_license_status_cached', 'transient' );

	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_whatschat_%' OR option_name LIKE '_transient_timeout_whatschat_%'" );

	if ( function_exists( 'opcache_reset' ) ) {
		@opcache_reset();
	}
}

/**
 * Mapa central de features do plugin.
 */
function whatschat_get_feature_map() {
	$features = array(
		'free_core' => array(
			'label'       => __( 'Recursos essenciais', 'whatschat' ),
			'description' => __( 'Base principal do plugin: botão flutuante e caixa de chat básica.', 'whatschat' ),
			'type'        => 'free',
		),
		'leads_capture' => array(
			'label'       => __( 'Captura de Leads', 'whatschat' ),
			'description' => __( 'Salva automaticamente os dados dos formulários no painel do WordPress.', 'whatschat' ),
			'type'        => 'free',
		),
		'multiple_contacts' => array(
			'label'       => __( 'Múltiplos contatos', 'whatschat' ),
			'description' => __( 'Permite cadastrar e exibir ilimitados contatos de atendimento.', 'whatschat' ),
			'type'        => 'pro',
		),
		'multiple_forms' => array(
			'label'       => __( 'Múltiplos formulários', 'whatschat' ),
			'description' => __( 'Permite criar diferentes estruturas de campos para cada vendedor.', 'whatschat' ),
			'type'        => 'pro',
		),
		'standalone_form' => array(
			'label'       => __( 'Formulários de Página (Shortcode)', 'whatschat' ),
			'description' => __( 'Exibe o formulário de contato fixo em qualquer página via shortcode.', 'whatschat' ),
			'type'        => 'pro',
		),
		'region_selection' => array(
			'label'       => __( 'Seleção de Região / Cidades', 'whatschat' ),
			'description' => __( 'Popup obrigatório para selecionar cidade e filtrar vendedores por região.', 'whatschat' ),
			'type'        => 'pro',
		),
		'availability' => array(
			'label'       => __( 'Disponibilidade por contato', 'whatschat' ),
			'description' => __( 'Controle inteligente de dias e horários de atendimento por membro.', 'whatschat' ),
			'type'        => 'pro',
		),
		'hide_offline' => array(
			'label'       => __( 'Ocultar contatos offline', 'whatschat' ),
			'description' => __( 'Remove da lista automaticamente contatos fora do horário comercial.', 'whatschat' ),
			'type'        => 'pro',
		),
		'csv_export' => array(
			'label'       => __( 'Exportação CSV', 'whatschat' ),
			'description' => __( 'Exporta todos os leads capturados para Excel/Planilhas.', 'whatschat' ),
			'type'        => 'pro',
		),
		'visibility_rules' => array(
			'label'       => __( 'Regras de visibilidade', 'whatschat' ),
			'description' => __( 'Controle onde o botão aparece (Desktop/Mobile ou Páginas específicas).', 'whatschat' ),
			'type'        => 'pro',
		),
		'form_fields_pro' => array(
			'label'       => __( 'Campos avançados', 'whatschat' ),
			'description' => __( 'Libera campos de Textarea, WhatsApp e validações extras.', 'whatschat' ),
			'type'        => 'pro',
		),
		'custom_icon_class' => array(
			'label'       => __( 'Ícones Personalizados', 'whatschat' ),
			'description' => __( 'Uso de qualquer classe da biblioteca Remix Icon no botão flutuante.', 'whatschat' ),
			'type'        => 'pro',
		),
	);

	return apply_filters( 'whatschat_feature_map', $features );
}

function whatschat_is_pro_feature( $feature ) {
	$map = whatschat_get_feature_map();
	if ( empty( $map[ $feature ] ) ) {
		return false;
	}
	return isset( $map[ $feature ]['type'] ) && 'pro' === $map[ $feature ]['type'];
}

function whatschat_get_feature_label( $feature ) {
	$map = whatschat_get_feature_map();
	if ( ! empty( $map[ $feature ]['label'] ) ) {
		return $map[ $feature ]['label'];
	}
	return sanitize_text_field( $feature );
}

function whatschat_get_feature_description( $feature ) {
	$map = whatschat_get_feature_map();
	if ( ! empty( $map[ $feature ]['description'] ) ) {
		return $map[ $feature ]['description'];
	}
	return '';
}

function whatschat_get_locked_pro_features() {
	$features = whatschat_get_feature_map();
	$locked   = array();
	foreach ( $features as $feature_key => $feature_data ) {
		if ( whatschat_is_pro_feature( $feature_key ) && ! whatschat_has_feature( $feature_key ) ) {
			$locked[ $feature_key ] = $feature_data;
		}
	}
	return $locked;
}

function whatschat_get_license_api_base() {
	$license = whatschat_license();
	if ( ! $license || ! method_exists( $license, 'get_api_base' ) ) {
		if ( defined( 'WHATSCHAT_LICENSE_API_BASE' ) && WHATSCHAT_LICENSE_API_BASE ) {
			return trailingslashit( esc_url_raw( WHATSCHAT_LICENSE_API_BASE ) );
		}
		return '';
	}
	return $license->get_api_base();
}

function whatschat_log( $message, $context = array() ) {
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) return;
	if ( ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG ) return;
	$prefix = '[WhatsChat] ';
	if ( ! empty( $context ) ) {
		error_log( $prefix . $message . ' | ' . wp_json_encode( $context ) );
		return;
	}
	error_log( $prefix . $message );
}