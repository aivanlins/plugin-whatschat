<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_License {

	const OPTION_KEY           = 'whatschat_license_data';
	const TRANSIENT_STATUS_KEY = 'whatschat_license_status_cached';
	const CRON_HOOK            = 'whatschat_license_daily_validation';

	/**
	 * Endpoint base padrão da API de licenças.
	 *
	 * Pode ser sobrescrito via:
	 * - define('WHATSCHAT_LICENSE_API_BASE', '...');
	 * - filtro: whatschat_license_api_base
	 *
	 * @var string
	 */
	protected $api_base = 'https://designervip.com.br/wp-json/whatschat-license/v1/';

	/**
	 * Features sempre disponíveis na base free.
	 *
	 * @var array
	 */
	protected $free_features = array(
		'free_core',
	);

	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_schedule_validation' ) );
		add_action( self::CRON_HOOK, array( $this, 'validate_license_silently' ) );
	}

	public function maybe_schedule_validation() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	public static function clear_schedule() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
	}

	/**
	 * Retorna base da API (com override por constante/filtro).
	 *
	 * @return string
	 */
	public function get_api_base() {
		$api_base = $this->api_base;

		if ( defined( 'WHATSCHAT_LICENSE_API_BASE' ) && WHATSCHAT_LICENSE_API_BASE ) {
			$api_base = WHATSCHAT_LICENSE_API_BASE;
		}

		$api_base = apply_filters( 'whatschat_license_api_base', $api_base );

		return trailingslashit( esc_url_raw( $api_base ) );
	}

	public function get_data() {
		$defaults = array(
			'license_key'       => '',
			'customer_email'    => '',
			'status'            => 'inactive',
			'plan'              => 'free',
			'expires_at'        => '',
			'grace_until'       => '',
			'last_check'        => '',
			'last_error'        => '',
			'domain'            => $this->get_site_domain(),
			'installation_hash' => $this->get_installation_hash(),
			'instance_id'       => $this->get_instance_id(),
			'features'          => array(),
			'activation_limit'  => 0,
			'activations_used'  => 0,
			'message'           => '',
			'api_base'          => $this->get_api_base(),
		);

		$data = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $data ) ) {
			$data = array();
		}

		$data = wp_parse_args( $data, $defaults );

		if ( ! isset( $data['features'] ) || ! is_array( $data['features'] ) ) {
			$data['features'] = array();
		}

		$data['api_base'] = $this->get_api_base();

		return $data;
	}

	public function save_data( $data ) {
		$current = $this->get_data();
		$data    = wp_parse_args( $data, $current );

		$data['license_key']       = isset( $data['license_key'] ) ? sanitize_text_field( $data['license_key'] ) : '';
		$data['customer_email']    = isset( $data['customer_email'] ) ? sanitize_email( $data['customer_email'] ) : '';
		$data['status']            = isset( $data['status'] ) ? sanitize_key( $data['status'] ) : 'inactive';
		$data['plan']              = isset( $data['plan'] ) ? sanitize_key( $data['plan'] ) : 'free';
		$data['expires_at']        = isset( $data['expires_at'] ) ? sanitize_text_field( $data['expires_at'] ) : '';
		$data['grace_until']       = isset( $data['grace_until'] ) ? sanitize_text_field( $data['grace_until'] ) : '';
		$data['last_check']        = isset( $data['last_check'] ) ? sanitize_text_field( $data['last_check'] ) : '';
		$data['last_error']        = isset( $data['last_error'] ) ? sanitize_text_field( $data['last_error'] ) : '';
		$data['domain']            = $this->get_site_domain();
		$data['installation_hash'] = $this->get_installation_hash();
		$data['instance_id']       = $this->get_instance_id();
		$data['activation_limit']  = isset( $data['activation_limit'] ) ? absint( $data['activation_limit'] ) : 0;
		$data['activations_used']  = isset( $data['activations_used'] ) ? absint( $data['activations_used'] ) : 0;
		$data['message']           = isset( $data['message'] ) ? sanitize_text_field( $data['message'] ) : '';
		$data['api_base']          = $this->get_api_base();

		if ( isset( $data['features'] ) && is_array( $data['features'] ) ) {
			$data['features'] = array_values(
				array_filter(
					array_map( 'sanitize_key', $data['features'] )
				)
			);
		} else {
			$data['features'] = array();
		}

		delete_transient( self::TRANSIENT_STATUS_KEY );

		return update_option( self::OPTION_KEY, $data );
	}

	public function activate_license( $license_key, $customer_email = '' ) {
		$license_key    = sanitize_text_field( $license_key );
		$customer_email = sanitize_email( $customer_email );

		if ( empty( $license_key ) ) {
			return array(
				'success' => false,
				'message' => __( 'Informe a chave da licença.', 'whatschat' ),
			);
		}

		$response = $this->remote_request(
			'activate',
			array(
				'license_key'    => $license_key,
				'customer_email' => $customer_email,
			)
		);

		if ( ! $response['success'] ) {
			$this->save_data(
				array(
					'license_key'    => $license_key,
					'customer_email' => $customer_email,
					'status'         => 'inactive',
					'plan'           => 'free',
					'last_check'     => current_time( 'mysql' ),
					'last_error'     => $response['message'],
					'message'        => $response['message'],
					'features'       => array(),
				)
			);

			return $response;
		}

		$this->persist_remote_data( $response['data'], $license_key, $customer_email );

		return array(
			'success' => true,
			'message' => ! empty( $response['data']['message'] ) ? sanitize_text_field( $response['data']['message'] ) : __( 'Licença ativada com sucesso.', 'whatschat' ),
			'data'    => $this->get_data(),
		);
	}

	public function deactivate_license() {
		$data = $this->get_data();

		if ( empty( $data['license_key'] ) ) {
			$this->save_data(
				array(
					'license_key'      => '',
					'customer_email'   => '',
					'status'           => 'inactive',
					'plan'             => 'free',
					'expires_at'       => '',
					'grace_until'      => '',
					'last_check'       => current_time( 'mysql' ),
					'last_error'       => '',
					'features'         => array(),
					'activation_limit' => 0,
					'activations_used' => 0,
					'message'          => __( 'Licença removida localmente.', 'whatschat' ),
				)
			);

			return array(
				'success' => true,
				'message' => __( 'Licença removida localmente.', 'whatschat' ),
			);
		}

		// Injeção: Garantir que a requisição de desativação seja enviada ANTES de limpar os dados.
		$response = $this->remote_request(
			'deactivate',
			array(
				'license_key'    => $data['license_key'],
				'customer_email' => $data['customer_email'],
			)
		);

		// $this->save_data( ... ) // LINHA ORIGINAL PRESERVADA
		// Injeção: Reset total dos dados locais após tentativa de desativação remota.
		update_option( self::OPTION_KEY, array(
			'license_key'      => '',
			'customer_email'   => '',
			'status'           => 'inactive',
			'plan'             => 'free',
			'last_check'       => current_time( 'mysql' ),
			'last_error'       => $response['success'] ? '' : $response['message'],
			'features'         => array(),
			'activation_limit' => 0,
			'activations_used' => 0,
			'message'          => $response['success']
					? __( 'Licença desativada com sucesso.', 'whatschat' )
					: __( 'Licença removida localmente, mas não foi possível confirmar no servidor.', 'whatschat' ),
		));

		delete_transient( self::TRANSIENT_STATUS_KEY );

		return array(
			'success' => true,
			'message' => $response['success']
				? __( 'Licença desativada com sucesso.', 'whatschat' )
				: __( 'Licença removida localmente, mas não foi possível confirmar no servidor.', 'whatschat' ),
		);
	}

	public function validate_license( $force = false ) {
		$data = $this->get_data();

		if ( empty( $data['license_key'] ) ) {
			return array(
				'success' => false,
				'message' => __( 'Nenhuma licença cadastrada.', 'whatschat' ),
			);
		}

		if ( ! $force ) {
			$cached = get_transient( self::TRANSIENT_STATUS_KEY );

			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}

		$response = $this->remote_request(
			'validate',
			array(
				'license_key'    => $data['license_key'],
				'customer_email' => $data['customer_email'],
			)
		);

		if ( $response['success'] ) {
			$this->persist_remote_data( $response['data'], $data['license_key'], $data['customer_email'] );

			$result = array(
				'success' => true,
				'message' => ! empty( $response['data']['message'] ) ? sanitize_text_field( $response['data']['message'] ) : __( 'Licença válida.', 'whatschat' ),
				'data'    => $this->get_data(),
			);

			set_transient( self::TRANSIENT_STATUS_KEY, $result, 12 * HOUR_IN_SECONDS );

			return $result;
		}

		$now         = time();
		$grace_until = ! empty( $data['grace_until'] ) ? strtotime( $data['grace_until'] ) : false;
		$in_grace    = ( $grace_until && $grace_until >= $now );

		$this->save_data(
			array(
				'last_check' => current_time( 'mysql' ),
				'last_error' => $response['message'],
				'status'     => $in_grace ? 'grace' : 'inactive',
				'message'    => $response['message'],
			)
		);

		$result = array(
			'success' => $in_grace,
			'message' => $in_grace
				? __( 'Falha temporária na validação remota. A licença permanece em período de tolerância.', 'whatschat' )
				: $response['message'],
			'data'    => $this->get_data(),
		);

		set_transient( self::TRANSIENT_STATUS_KEY, $result, 6 * HOUR_IN_SECONDS );

		return $result;
	}

	public function validate_license_silently() {
		$data = $this->get_data();

		if ( empty( $data['license_key'] ) ) {
			return;
		}

		$this->validate_license( true );
	}

	protected function persist_remote_data( $remote_data, $license_key, $customer_email ) {
		$remote_data = is_array( $remote_data ) ? $remote_data : array();

		$this->save_data(
			array(
				'license_key'      => $license_key,
				'customer_email'   => $customer_email,
				'status'           => ! empty( $remote_data['status'] ) ? sanitize_key( $remote_data['status'] ) : 'active',
				'plan'             => ! empty( $remote_data['plan'] ) ? sanitize_key( $remote_data['plan'] ) : 'pro',
				'expires_at'       => ! empty( $remote_data['expires_at'] ) ? sanitize_text_field( $remote_data['expires_at'] ) : '',
				'grace_until'      => ! empty( $remote_data['grace_until'] ) ? sanitize_text_field( $remote_data['grace_until'] ) : '',
				'last_check'       => current_time( 'mysql' ),
				'last_error'       => '',
				'features'         => ! empty( $remote_data['features'] ) && is_array( $remote_data['features'] ) ? $remote_data['features'] : array( 'pro_core' ),
				'activation_limit' => ! empty( $remote_data['activation_limit'] ) ? absint( $remote_data['activation_limit'] ) : 0,
				'activations_used' => ! empty( $remote_data['activations_used'] ) ? absint( $remote_data['activations_used'] ) : 0,
				'message'          => ! empty( $remote_data['message'] ) ? sanitize_text_field( $remote_data['message'] ) : '',
			)
		);
	}

	protected function remote_request( $action, $payload = array() ) {
		$action = sanitize_key( $action );

		$body = array(
			'action'            => $action,
			'license_key'       => isset( $payload['license_key'] ) ? sanitize_text_field( $payload['license_key'] ) : '',
			'customer_email'    => isset( $payload['customer_email'] ) ? sanitize_email( $payload['customer_email'] ) : '',
			'site_url'          => home_url(),
			'home_url'          => home_url(),
			'admin_url'         => admin_url(),
			'domain'            => $this->get_site_domain(),
			'installation_hash' => $this->get_installation_hash(),
			'instance_id'       => $this->get_instance_id(),
			'plugin_version'    => defined( 'WHATSCHAT_VERSION' ) ? WHATSCHAT_VERSION : '0.0.0',
			'wp_version'        => get_bloginfo( 'version' ),
			'php_version'       => phpversion(),
		);

		$url = $this->get_api_base() . $action;

		$args = array(
			'timeout'   => 20,
			'sslverify' => true,
			'headers'   => array(
				'Accept'       => 'application/json',
				'Content-Type' => 'application/json',
			),
			'body'      => wp_json_encode( $body ),
		);

		$response = wp_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}

		$code          = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );
		$json          = json_decode( $response_body, true );

		if ( 200 !== (int) $code || ! is_array( $json ) ) {
			return array(
				'success' => false,
				'message' => __( 'Resposta inválida do servidor de licenças.', 'whatschat' ),
			);
		}

		return array(
			'success' => ! empty( $json['success'] ),
			'message' => ! empty( $json['message'] ) ? sanitize_text_field( $json['message'] ) : '',
			'data'    => $json,
		);
	}

	public function is_pro_active() {
		$data = $this->get_data();

		if ( empty( $data['license_key'] ) ) {
			return false;
		}

		if ( 'active' === $data['status'] ) {
			if ( empty( $data['expires_at'] ) ) {
				return true;
			}

			$expires = strtotime( $data['expires_at'] );

			if ( ! $expires ) {
				return true;
			}

			return $expires >= time();
		}

		if ( 'grace' === $data['status'] && ! empty( $data['grace_until'] ) ) {
			$grace_until = strtotime( $data['grace_until'] );
			return $grace_until && $grace_until >= time();
		}

		return false;
	}

	public function has_feature( $feature ) {
		$feature = sanitize_key( $feature );

		if ( empty( $feature ) ) {
			return false;
		}

		if ( in_array( $feature, $this->free_features, true ) ) {
			return true;
		}

		if ( ! $this->is_pro_active() ) {
			return false;
		}

		$data     = $this->get_data();
		$features = isset( $data['features'] ) && is_array( $data['features'] ) ? $data['features'] : array();

		if ( in_array( 'pro_core', $features, true ) ) {
			return true;
		}

		return in_array( $feature, $features, true );
	}

	public function get_site_domain() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return $host ? sanitize_text_field( $host ) : '';
	}

	public function get_installation_hash() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|' . home_url() . '|' . ABSPATH );
	}

	public function get_instance_id() {
		$instance_id = get_option( 'whatschat_instance_id', '' );

		if ( empty( $instance_id ) ) {
			$instance_id = wp_generate_uuid4();
			update_option( 'whatschat_instance_id', $instance_id );
		}

		return sanitize_text_field( $instance_id );
	}
}