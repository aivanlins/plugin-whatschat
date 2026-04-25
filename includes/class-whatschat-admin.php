<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'save_settings' ) );
		add_action( 'admin_init', array( $this, 'handle_clear_cache' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_whatschat_save_license', array( $this, 'handle_license_form' ) );
        // ANALYTICS DASHBOARD INJECTED VIA class-whatschat-leads.php EXCLUSIVELY PER AUDIT LOG
	}

	public function menu() {
		add_menu_page(
			'WhatsChat',
			'WhatsChat',
			'manage_options',
			'whatschat',
			array( $this, 'render_page' ),
			'dashicons-whatsapp',
			56
		);

		add_submenu_page(
			'whatschat',
			__( 'Contatos', 'whatschat' ),
			__( 'Contatos', 'whatschat' ),
			'manage_options',
			'edit.php?post_type=whatschat_contact'
		);

		// Adicionado Submenu de Regiões
		add_submenu_page(
			'whatschat',
			__( 'Regiões', 'whatschat' ),
			__( 'Regiões', 'whatschat' ),
			'manage_options',
			'edit.php?post_type=whatschat_region'
		);

		add_submenu_page(
			'whatschat',
			__( 'Formulários de Leads', 'whatschat' ),
			__( 'Formulários de Leads', 'whatschat' ),
			'manage_options',
			'edit.php?post_type=whatschat_form'
		);

        // INJEÇÃO: Menu de Standalone Forms (Versão 2.6.1)
		add_submenu_page(
			'whatschat',
			__( 'Formulários de Página', 'whatschat' ),
			__( 'Formulários de Página', 'whatschat' ),
			'manage_options',
			'edit.php?post_type=whatschat_st_form'
		);

        /* 
         * INJEÇÃO SÊNIOR: Sistema de Elementos Curtos (Links/Botões) (v2.8.0 | Data: Out 2023)
         * FINALIDADE: Implementa o acesso ao novo CPT whatschat_element possibilitando clics rápidos e shorts personalizados.
         */
		add_submenu_page(
			'whatschat',
			__( 'Botões e Links Rap.', 'whatschat' ),
			__( 'Links / Botões Curtos', 'whatschat' ),
			'manage_options',
			'edit.php?post_type=whatschat_element'
		);

		add_submenu_page(
			'whatschat',
			__( 'Leads', 'whatschat' ),
			__( 'Leads', 'whatschat' ),
			'manage_options',
			'edit.php?post_type=whatschat_lead'
		);

		add_submenu_page(
			'whatschat',
			__( 'Configurações', 'whatschat' ),
			__( 'Configurações', 'whatschat' ),
			'manage_options',
			'whatschat-settings',
			array( $this, 'render_page' )
		);

		add_submenu_page(
			'whatschat',
			__( 'Licença', 'whatschat' ),
			__( 'Licença', 'whatschat' ),
			'manage_options',
			'whatschat-license',
			array( $this, 'render_license_page' )
		);

		remove_submenu_page( 'whatschat', 'whatschat' );
	}

	public function enqueue( $hook ) {
		wp_enqueue_media();
		wp_enqueue_script( 'jquery-ui-sortable' );

		wp_enqueue_style(
			'remixicon',
			'https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css',
			array(),
			WHATSCHAT_VERSION
		);

		wp_enqueue_style(
			'whatschat-admin',
			WHATSCHAT_URL . 'assets/css/admin.css',
			array(),
			WHATSCHAT_VERSION
		);

		wp_enqueue_script(
			'whatschat-admin',
			WHATSCHAT_URL . 'assets/js/admin.js',
			array( 'jquery', 'jquery-ui-sortable' ),
			WHATSCHAT_VERSION,
			true
		);
	}

	public function handle_clear_cache() {
		if ( isset( $_POST['whatschat_clear_cache_btn'] ) ) {
			check_admin_referer( 'whatschat_cache_action', 'whatschat_cache_nonce' );
			if ( current_user_can( 'manage_options' ) ) {
				whatschat_clear_all_cache();
                // INJEÇÃO: Versão de cache (Versão 2.4.9)
                update_option('whatschat_cache_version', time());
				wp_safe_redirect( add_query_arg( array( 'page' => 'whatschat', 'tab' => 'general', 'cache_cleared' => 1 ), admin_url( 'admin.php' ) ) );
				exit;
			}
		}

        // INJEÇÃO: Lógica para Zerar Analytics (Versão 3.1.0)
        if ( isset( $_POST['whatschat_reset_analytics_btn'] ) ) {
            check_admin_referer( 'whatschat_cache_action', 'whatschat_cache_nonce' );
            if ( current_user_can( 'manage_options' ) ) {
                update_option('whatschat_total_widget_views', 0);
                $st_forms = get_posts(array('post_type' => 'whatschat_st_form', 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any'));
                foreach($st_forms as $id) { update_post_meta($id, '_wc_st_views', 0); }
                
                // EXTENSÃO v2.8.0: Redefine cliques de Elementos na manutenção
                $elementals = get_posts(array('post_type' => 'whatschat_element', 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any'));
                foreach($elementals as $ed) { update_post_meta($ed, '_wc_el_clicks_total', 0); }

                wp_safe_redirect( add_query_arg( array( 'page' => 'whatschat', 'analytics_reset' => 1 ), admin_url( 'admin.php' ) ) );
                exit;
            }
        }
	}

	public function save_settings() {
		if ( ! isset( $_POST['whatschat_save_settings'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		check_admin_referer( 'whatschat_save_settings_action', 'whatschat_nonce' );

		$tab                  = isset( $_POST['whatschat_current_tab'] ) ? sanitize_text_field( wp_unslash( $_POST['whatschat_current_tab'] ) ) : 'general';
		$defaults             = WhatsChat_Settings::defaults();
		$blocked_pro_features = array();

		if ( 'general' === $tab ) {
			$current = WhatsChat_DB::get_section( 'general' );
			$data    = whatschat_recursive_parse_args( $current, $defaults['general'] );

			$data['show_button'] = isset( $_POST['general']['show_button'] ) ? 1 : 0;

			// Lógica de Regiões PRO
			if ( whatschat_has_feature( 'region_selection' ) ) {
				$data['enable_regions']      = isset( $_POST['general']['enable_regions'] ) ? 1 : 0;
				$data['region_popup_title']  = isset( $_POST['general']['region_popup_title'] ) ? sanitize_text_field( wp_unslash( $_POST['general']['region_popup_title'] ) ) : '';
				$data['region_popup_desc']   = isset( $_POST['general']['region_popup_desc'] ) ? sanitize_text_field( wp_unslash( $_POST['general']['region_popup_desc'] ) ) : '';
                // INJEÇÃO: Persistência de expiração do cookie (Versão 2.4.9)
                $data['region_cookie_expiry'] = isset( $_POST['general']['region_cookie_expiry'] ) ? absint($_POST['general']['region_cookie_expiry']) : 30;
			} else {
				$data['enable_regions'] = 0;
				if ( isset( $_POST['general']['enable_regions'] ) ) {
					$blocked_pro_features[] = 'region_selection';
				}
			}

			$selected_contact_ids = isset( $_POST['general']['selected_contact_ids'] ) ? wp_unslash( $_POST['general']['selected_contact_ids'] ) : array();
			$ordered_contact_ids  = array();

			if ( is_array( $selected_contact_ids ) ) {
				foreach ( $selected_contact_ids as $contact_id ) {
					$ordered_contact_ids[] = absint( $contact_id );
				}
			}

			if ( count( array_filter( $ordered_contact_ids ) ) > 1 && ! whatschat_has_feature( 'multiple_contacts' ) ) {
				$first_contact                = ! empty( $ordered_contact_ids ) ? array( absint( $ordered_contact_ids[0] ) ) : array();
				$data['selected_contact_ids'] = $first_contact;
				$blocked_pro_features[]       = 'multiple_contacts';
			} else {
				$data['selected_contact_ids'] = array_values( array_filter( $ordered_contact_ids ) );
			}

			$hide_offline_requested = isset( $_POST['general']['hide_offline_contacts'] ) ? 1 : 0;

			if ( whatschat_has_feature( 'hide_offline' ) ) {
				$data['show_offline_contacts'] = $hide_offline_requested ? 0 : 1;
			} else {
				$data['show_offline_contacts'] = 1;
				if ( $hide_offline_requested ) {
					$blocked_pro_features[] = 'hide_offline';
				}
			}

			$data['header_title_singular'] = isset( $_POST['general']['header_title_singular'] ) ? sanitize_text_field( wp_unslash( $_POST['general']['header_title_singular'] ) ) : '';
			$data['header_text_singular']  = isset( $_POST['general']['header_text_singular'] ) ? sanitize_text_field( wp_unslash( $_POST['general']['header_text_singular'] ) ) : '';
			$data['header_note_singular']  = isset( $_POST['general']['header_note_singular'] ) ? sanitize_text_field( wp_unslash( $_POST['general']['header_note_singular'] ) ) : '';
			$data['header_title_plural']   = isset( $_POST['general']['header_title_plural'] ) ? sanitize_text_field( wp_unslash( $_POST['general']['header_title_plural'] ) ) : '';
			$data['header_text_plural']    = isset( $_POST['general']['header_text_plural'] ) ? sanitize_text_field( wp_unslash( $_POST['general']['header_text_plural'] ) ) : '';
			$data['header_note_plural']    = isset( $_POST['general']['header_note_plural'] ) ? sanitize_text_field( wp_unslash( $_POST['general']['header_note_plural'] ) ) : '';

			WhatsChat_DB::save_section( 'general', $data );
			whatschat_clear_all_cache();
		}

		if ( 'box' === $tab ) {
			$current = WhatsChat_DB::get_section( 'box' );
			$data    = whatschat_recursive_parse_args( $current, $defaults['box'] );

			$data['gdpr_enabled']    = isset( $_POST['box']['gdpr_enabled'] ) ? 1 : 0;
			$data['privacy_mode']    = isset( $_POST['box']['privacy_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['box']['privacy_mode'] ) ) : 'page';
			$data['privacy_page_id'] = isset( $_POST['box']['privacy_page_id'] ) ? absint( $_POST['box']['privacy_page_id'] ) : 0;
			$data['privacy_url']     = isset( $_POST['box']['privacy_url'] ) ? esc_url_raw( wp_unslash( $_POST['box']['privacy_url'] ) ) : '';
			$data['send_icon']       = isset( $_POST['box']['send_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['box']['send_icon'] ) ) : 'ri-whatsapp-line';
			$data['send_label']      = isset( $_POST['box']['send_label'] ) ? sanitize_text_field( wp_unslash( $_POST['box']['send_label'] ) ) : __( 'Enviar mensagem', 'whatschat' );

			WhatsChat_DB::save_section( 'box', $data );
		}

		if ( 'button' === $tab ) {
			$current = WhatsChat_DB::get_section( 'button' );
			$data    = whatschat_recursive_parse_args( $current, $defaults['button'] );

			$data['style']           = isset( $_POST['button']['style'] ) ? sanitize_text_field( wp_unslash( $_POST['button']['style'] ) ) : 'rounded';
			$data['primary_color']   = isset( $_POST['button']['primary_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['button']['primary_color'] ) ) : '#25D366';
			$data['secondary_color'] = isset( $_POST['button']['secondary_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['button']['secondary_color'] ) ) : '#ffffff';
			$data['position_side']   = isset( $_POST['button']['position_side'] ) ? sanitize_text_field( wp_unslash( $_POST['button']['position_side'] ) ) : 'right';
			$data['offset_x']        = isset( $_POST['button']['offset_x'] ) ? absint( $_POST['button']['offset_x'] ) : 20;
			$data['offset_y']        = isset( $_POST['button']['offset_y'] ) ? absint( $_POST['button']['offset_y'] ) : 20;
			$data['button_icon']     = isset( $_POST['button']['button_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['button']['button_icon'] ) ) : 'ri-whatsapp-line';

			$submitted_custom_icon = isset( $_POST['button']['custom_button_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['button']['custom_button_icon'] ) ) : '';

			if ( whatschat_has_feature( 'custom_icon_class' ) ) {
				$data['custom_button_icon'] = $submitted_custom_icon;
			} else {
				$data['custom_button_icon'] = '';
			}

			WhatsChat_DB::save_section( 'button', $data );
		}

		if ( 'visibility' === $tab ) {
			$current = WhatsChat_DB::get_section( 'visibility' );
			$data    = whatschat_recursive_parse_args( $current, $defaults['visibility'] );

			$selected_pages = isset( $_POST['visibility']['selected_pages'] ) ? wp_unslash( $_POST['visibility']['selected_pages'] ) : array();

			$requested_device  = isset( $_POST['visibility']['device'] ) ? sanitize_text_field( wp_unslash( $_POST['visibility']['device'] ) ) : 'all';
			$requested_show_on = isset( $_POST['visibility']['show_on'] ) ? sanitize_text_field( wp_unslash( $_POST['visibility']['show_on'] ) ) : 'all';
			$requested_pages   = array_map( 'absint', is_array( $selected_pages ) ? $selected_pages : array() );

			if ( whatschat_has_feature( 'visibility_rules' ) ) {
				$data['device']         = $requested_device;
				$data['show_on']        = $requested_show_on;
				$data['selected_pages'] = $requested_pages;
			} else {
				if ( 'all' !== $requested_device || 'all' !== $requested_show_on || ! empty( $requested_pages ) ) {
					$blocked_pro_features[] = 'visibility_rules';
				}

				$data['device']         = 'all';
				$data['show_on']        = 'all';
				$data['selected_pages'] = array();
			}

			WhatsChat_DB::save_section( 'visibility', $data );
		}

		$blocked_pro_features = array_values( array_unique( array_filter( $blocked_pro_features ) ) );

		$redirect_args = array(
			'page'    => 'whatschat',
			'tab'     => $tab,
			'updated' => 1,
		);

		if ( ! empty( $blocked_pro_features ) ) {
			$redirect_args['pro_notice']   = '1';
			$redirect_args['pro_features'] = rawurlencode( implode( ',', $blocked_pro_features ) );
		}

		wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_license_form() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Você não tem permissão para acessar esta página.', 'whatschat' ) );
		}

		check_admin_referer( 'whatschat_save_license_action', 'whatschat_license_nonce' );

		$action_type = isset( $_POST['whatschat_license_action_type'] ) ? sanitize_key( wp_unslash( $_POST['whatschat_license_action_type'] ) ) : '';
		$license_key = isset( $_POST['whatschat_license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['whatschat_license_key'] ) ) : '';
		$buyer_email = isset( $_POST['whatschat_customer_email'] ) ? sanitize_email( wp_unslash( $_POST['whatschat_customer_email'] ) ) : '';
		$license     = whatschat_license();

		if ( ! $license ) {
			$this->redirect_license_page(
				array(
					'wc_notice'  => 'error',
					'wc_message' => rawurlencode( __( 'Sistema de licença não inicializado.', 'whatschat' ) ),
				)
			);
		}

		switch ( $action_type ) {
			case 'activate':
				$result = $license->activate_license( $license_key, $buyer_email );

				if ( empty( $result['success'] ) ) {
					$default_hint = __( 'Não foi possível ativar sua licença. Verifique se a chave da licença e o e-mail do comprador estão corretos e tente novamente.', 'whatschat' );
					$msg          = ! empty( $result['message'] ) ? $result['message'] : $default_hint;

					if ( mb_strlen( trim( (string) $msg ) ) < 8 ) {
						$msg = $default_hint;
					}

					$this->redirect_license_page(
						array(
							'wc_notice'  => 'error',
							'wc_message' => rawurlencode( $msg ),
						)
					);
				}

				$this->redirect_license_page(
					array(
						'wc_notice'  => 'success',
						'wc_message' => rawurlencode( $result['message'] ?? __( 'Licença ativada com sucesso.', 'whatschat' ) ),
					)
				);
				break;

			case 'validate':
				$result = $license->validate_license( true );
				$this->redirect_license_page(
					array(
						'wc_notice'  => $result['success'] ? 'success' : 'warning',
						'wc_message' => rawurlencode( $result['message'] ),
					)
				);
				break;

			case 'deactivate':
				$result = $license->deactivate_license();
				$this->redirect_license_page(
					array(
						'wc_notice'  => $result['success'] ? 'success' : 'error',
						'wc_message' => rawurlencode( $result['message'] ),
					)
				);
				break;

			default:
				$this->redirect_license_page(
					array(
						'wc_notice'  => 'error',
						'wc_message' => rawurlencode( __( 'Ação inválida.', 'whatschat' ) ),
					)
				);
				break;
		}
	}

	protected function redirect_license_page( $args = array() ) {
		$url = add_query_arg(
			$args,
			admin_url( 'admin.php?page=whatschat-license' )
		);

		wp_safe_redirect( $url );
		exit;
	}

	protected function render_pro_notice() {
		$pro_notice   = isset( $_GET['pro_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['pro_notice'] ) ) : '';
		$pro_features = isset( $_GET['pro_features'] ) ? sanitize_text_field( wp_unslash( $_GET['pro_features'] ) ) : '';

		if ( empty( $pro_notice ) || empty( $pro_features ) ) {
			return;
		}

		$features = array_filter( array_map( 'sanitize_key', explode( ',', rawurldecode( $pro_features ) ) ) );

		if ( empty( $features ) ) {
			return;
		}

		$labels = array();

		foreach ( $features as $feature ) {
			$labels[] = whatschat_get_feature_label( $feature );
		}
		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Alguns recursos são exclusivos da versão PRO.', 'whatschat' ); ?></strong>
				<?php echo esc_html( implode( ', ', $labels ) ); ?>.
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=whatschat-license' ) ); ?>">
					<?php esc_html_e( 'Ative sua licença para liberar os recursos da versão PRO.', 'whatschat' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	protected function render_pro_badge( $feature ) {
		if ( whatschat_has_feature( $feature ) ) {
			return;
		}
		?>
		<span class="wc-pro-badge">
			PRO
		</span>
		<?php
	}

	protected function render_free_quote() {
		if ( whatschat_is_pro_active() ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p>
				<strong><?php esc_html_e( 'Você está usando o WhatsChat no modo FREE.', 'whatschat' ); ?></strong>
				<?php esc_html_e( 'Para liberar os recursos PRO, adquira uma licença e ative agora.', 'whatschat' ); ?>
				<a href="<?php echo esc_url( 'https://www.designervip.com.br' ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Comprar WhatsChat PRO', 'whatschat' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	public function render_page() {
		$settings = whatschat_get_settings();
		$tab      = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';

		$pages = get_pages(
			array(
				'sort_column' => 'post_title',
				'sort_order'  => 'ASC',
			)
		);

		$contacts = get_posts(
			array(
				'post_type'   => 'whatschat_contact',
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'order'       => 'ASC',
			)
		);

		$general    = isset( $settings['general'] ) ? $settings['general'] : array();
		$box        = isset( $settings['box'] ) ? $settings['box'] : array();
		$button     = isset( $settings['button'] ) ? $settings['button'] : array();
		$visibility = isset( $settings['visibility'] ) ? $settings['visibility'] : array();

		$selected_contact_ids = array_map( 'absint', isset( $general['selected_contact_ids'] ) ? $general['selected_contact_ids'] : array() );

		$hide_offline_ui = ( isset( $general['show_offline_contacts'] ) && 0 === absint( $general['show_offline_contacts'] ) ) ? 1 : 0;

		$show_button_ui = ! empty( $general['show_button'] ) ? 1 : 0;
		?>
		<div class="wrap whatschat-admin">
			<div class="whatschat-header">
				<div>
					<h1>WhatsChat Pagina Principal</h1>
					<p><?php esc_html_e( 'Configure os contatos, formulários, botão e visibilidade do plugin.', 'whatschat' ); ?> <span class="wc-pro-badge v-label">Versão <?php echo WHATSCHAT_VERSION; ?> Absolute</span></p>
				</div>
			</div>

			<?php if ( isset( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Configurações salvas com sucesso e cache atualizado.', 'whatschat' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['cache_cleared'] ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'O cache global do plugin foi limpo e reconstruido.', 'whatschat' ); ?></p>
				</div>
			<?php endif; ?>

            <!-- INJEÇÃO: Alerta de Reset de Analytics (Versão 3.1.0) -->
			<?php if ( isset( $_GET['analytics_reset'] ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Estatísticas de Analytics consumidas com os cliques de elementos foram zeradas.', 'whatschat' ); ?></p>
				</div>
			<?php endif; ?>

			<?php $this->render_pro_notice(); ?>

			<div class="whatschat-admin-layout">
				<aside class="whatschat-admin-sidebar">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=whatschat&tab=general' ) ); ?>"
						class="whatschat-menu-item <?php echo ( 'general' === $tab ) ? 'active' : ''; ?>">
						<?php esc_html_e( 'Geral Widget', 'whatschat' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=whatschat&tab=box' ) ); ?>"
						class="whatschat-menu-item <?php echo ( 'box' === $tab ) ? 'active' : ''; ?>">
						<?php esc_html_e( 'Chat e Conversa', 'whatschat' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=whatschat&tab=button' ) ); ?>"
						class="whatschat-menu-item <?php echo ( 'button' === $tab ) ? 'active' : ''; ?>">
						<?php esc_html_e( 'Botão Flutuante', 'whatschat' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=whatschat&tab=visibility' ) ); ?>"
						class="whatschat-menu-item <?php echo ( 'visibility' === $tab ) ? 'active' : ''; ?>">
						<?php esc_html_e( 'Exibição Condicional', 'whatschat' ); ?>
					</a>
				</aside>

				<main class="whatschat-admin-content">
					<form method="post">
						<?php wp_nonce_field( 'whatschat_save_settings_action', 'whatschat_nonce' ); ?>
						<input type="hidden" name="whatschat_save_settings" value="1">
						<input type="hidden" name="whatschat_current_tab" value="<?php echo esc_attr( $tab ); ?>">

						<?php if ( 'general' === $tab ) : ?>
							<div class="whatschat-card">
								<div class="whatschat-card-header">
									<h2><?php esc_html_e( 'Consiguração Global Display', 'whatschat' ); ?></h2>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Habilitar Widget Principal (Frontend)', 'whatschat' ); ?></label>
									<div>
										<label class="whatschat-switch">
											<input type="checkbox" name="general[show_button]" value="1" <?php checked( $show_button_ui, 1 ); ?>>
											<span><?php esc_html_e( 'Visível', 'whatschat' ); ?></span>
										</label>
										<p class="description"><?php esc_html_e( 'Ativa ou desativa a exibição do botão e lista de contatos do widget principal.', 'whatschat' ); ?></p>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Ativa Regions / Locais', 'whatschat' ); ?> <?php $this->render_pro_badge('region_selection'); ?></label>
									<div>
										<label class="whatschat-switch">
											<input type="checkbox" name="general[enable_regions]" value="1" <?php checked( $general['enable_regions'] ?? 0, 1 ); ?> <?php disabled(!whatschat_has_feature('region_selection')); ?>>
											<span>Confirmar Região?</span>
										</label>
										<p class="description"><?php esc_html_e( 'Ativa o pop-up obrigatório que filtra vendedores por cidade.', 'whatschat' ); ?></p>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Vencimento do Cookies (Dias)', 'whatschat' ); ?></label>
									<div>
                                        <input type="number" class="whatschat-input" name="general[region_cookie_expiry]" value="<?php echo esc_attr($general['region_cookie_expiry'] ?? 30); ?>" min="1" max="365" <?php disabled(!whatschat_has_feature('region_selection')); ?>>
                                        <p class="description"><?php esc_html_e( 'Intervalo de tempo antes de solicitar ao usuário sua cidade novamente.', 'whatschat' ); ?></p>
                                    </div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Título do Filtro Cidade', 'whatschat' ); ?></label>
									<div><input type="text" class="whatschat-input" name="general[region_popup_title]" value="<?php echo esc_attr($general['region_popup_title'] ?? ''); ?>" <?php disabled(!whatschat_has_feature('region_selection')); ?>></div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Descrição Texto popup', 'whatschat' ); ?></label>
									<div><input type="text" class="whatschat-input" name="general[region_popup_desc]" value="<?php echo esc_attr($general['region_popup_desc'] ?? ''); ?>" <?php disabled(!whatschat_has_feature('region_selection')); ?>></div>
								</div>

								<div class="whatschat-field-row">
									<label>
										<span style="display:inline-flex; align-items:center; gap:8px;">
											<span><?php esc_html_e( 'Canais no Widget Master', 'whatschat' ); ?></span>
											<?php $this->render_pro_badge( 'multiple_contacts' ); ?>
										</span>
									</label>
									<div>
										<div id="whatschat-sortable-contacts" class="whatschat-sortable-contacts">
											<?php if ( ! empty( $contacts ) ) : ?>
												<?php
												$ordered_contacts = array();

												if ( ! empty( $selected_contact_ids ) ) {
													foreach ( $selected_contact_ids as $selected_id ) {
														foreach ( $contacts as $contact ) {
															if ( (int) $contact->ID === (int) $selected_id ) {
																$ordered_contacts[] = $contact;
															}
														}
													}

													foreach ( $contacts as $contact ) {
														if ( ! in_array( $contact->ID, $selected_contact_ids, true ) ) {
															$ordered_contacts[] = $contact;
														}
													}
												} else {
													$ordered_contacts = $contacts;
												}
												?>

												<?php foreach ( $ordered_contacts as $contact ) : ?>
													<?php
													$is_checked = in_array( $contact->ID, $selected_contact_ids, true );
													$status     = whatschat_get_contact_status( $contact->ID );
													?>
													<div class="whatschat-sortable-contact-item">
														<span class="whatschat-drag-handle"><i class="ri-draggable"></i></span>
														<label class="whatschat-sortable-contact-label">
															<input type="checkbox" name="general[selected_contact_ids][]"
																value="<?php echo esc_attr( $contact->ID ); ?>"
																<?php checked( $is_checked ); ?>>
															<span><?php echo esc_html( $contact->post_title ); ?></span>
														</label>
														<span class="whatschat-admin-status whatschat-admin-status-<?php echo esc_attr( $status ); ?>">
															<?php echo 'online' === $status ? esc_html__( 'Online', 'whatschat' ) : esc_html__( 'Offline', 'whatschat' ); ?>
														</span>
													</div>
												<?php endforeach; ?>
											<?php else : ?>
												<div class="whatschat-page-item">
													<span><?php esc_html_e( 'Nenhum contato detectado no sistema.', 'whatschat' ); ?></span>
												</div>
											<?php endif; ?>
										</div>
										<p class="description"><?php esc_html_e( 'Arraste para organizar e defina quem fica online no Flutuante (v2.8).', 'whatschat' ); ?></p>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label>
										<?php esc_html_e( 'Auto-Esconder Canais Offline', 'whatschat' ); ?>
										<?php $this->render_pro_badge( 'hide_offline' ); ?>
									</label>
									<div>
										<label class="whatschat-switch">
											<input type="checkbox" name="general[hide_offline_contacts]" value="1" <?php checked( $hide_offline_ui, 1 ); ?> <?php disabled(!whatschat_has_feature('hide_offline')); ?>>
											<span>Habilitivo?</span>
										</label>
										<p class="description"><?php esc_html_e( 'Oculta automaticamente vendedores fora da agenda estabelecida no contato.', 'whatschat' ); ?></p>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Título Unitar.', 'whatschat' ); ?></label>
									<div>
										<input type="text" class="whatschat-input" name="general[header_title_singular]"
											value="<?php echo esc_attr( $general['header_title_singular'] ?? '' ); ?>">
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Header Subtext (UM)', 'whatschat' ); ?></label>
									<div>
										<input type="text" class="whatschat-input" name="general[header_text_singular]"
											value="<?php echo esc_attr( $general['header_text_singular'] ?? '' ); ?>">
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Rodapé Note (UM)', 'whatschat' ); ?></label>
									<div>
										<input type="text" class="whatschat-input" name="general[header_note_singular]"
											value="<?php echo esc_attr( $general['header_note_singular'] ?? '' ); ?>">
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Título Times', 'whatschat' ); ?></label>
									<div>
										<input type="text" class="whatschat-input" name="general[header_title_plural]"
											value="<?php echo esc_attr( $general['header_title_plural'] ?? '' ); ?>">
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Header Subtext (+)', 'whatschat' ); ?></label>
									<div>
										<input type="text" class="whatschat-input" name="general[header_text_plural]"
											value="<?php echo esc_attr( $general['header_text_plural'] ?? '' ); ?>">
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Rodapé Note (+)', 'whatschat' ); ?></label>
									<div>
										<input type="text" class="whatschat-input" name="general[header_note_plural]"
											value="<?php echo esc_attr( $general['header_note_plural'] ?? '' ); ?>">
									</div>
								</div>

								<div class="whatschat-card" style="margin-top:20px; border-left:4px solid #f59e0b;">
									<div class="whatschat-card-header">Dash Purge e Flush Administrativo</div>
									<div class="whatschat-field-row">
										<label>Manutenção Database</label>
										<div>
											<p class="description">Limpa transients, metadados de visualização expobivelizados e libera o motor do popup pro-fundo.</p>
											<button type="submit" form="whatschat-cache-form" name="whatschat_clear_cache_btn" class="button button-accentue">Purge Plugin Master Cache</button>
                                            <button type="submit" form="whatschat-cache-form" name="whatschat_reset_analytics_btn" class="button" onclick="return confirm('Deseja realmente zerar todos os Cliques e Visualizações mensuráveis?')">Reset das Métricas (Analytics)</button>
										</div>
									</div>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( 'box' === $tab ) : ?>
							<div class="whatschat-card">
								<div class="whatschat-card-header">
									<h2><?php esc_html_e( 'Segurança e Dados (Box)', 'whatschat' ); ?></h2>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Interface de Consentivo (LGPD)', 'whatschat' ); ?></label>
									<div>
										<label class="whatschat-switch">
											<input type="checkbox" name="box[gdpr_enabled]" id="whatschat-gdpr-enabled"
												<?php checked( $box['gdpr_enabled'] ?? 0, 1 ); ?>>
											<span>Bloqueio</span>
										</label>
                                        <p class="description">Adiciona checkbox obrigação de política de uso de privacidade antes do trigger whats.</p>
									</div>
								</div>

								<div class="whatschat-gdpr-area">
									<div class="whatschat-field-row">
										<label><?php esc_html_e( 'Modo do Links', 'whatschat' ); ?></label>
										<div>
											<select class="whatschat-input" name="box[privacy_mode]" id="whatschat-privacy-mode">
												<option value="page" <?php selected( $box['privacy_mode'] ?? 'page', 'page' ); ?>><?php esc_html_e( 'Post Página Nativo', 'whatschat' ); ?></option>
												<option value="url" <?php selected( $box['privacy_mode'] ?? 'page', 'url' ); ?>><?php esc_html_e( 'Manual Entry URL', 'whatschat' ); ?></option>
											</select>
										</div>
									</div>

									<div class="whatschat-field-row whatschat-privacy-page-row">
										<label><?php esc_html_e( 'Selecionar Página Polit.', 'whatschat' ); ?></label>
										<div>
											<select class="whatschat-input" name="box[privacy_page_id]">
												<option value="0"><?php esc_html_e( '--- Listagem do Site ---', 'whatschat' ); ?></option>
												<?php foreach ( $pages as $page ) : ?>
													<option value="<?php echo esc_attr( $page->ID ); ?>"
														<?php selected( $box['privacy_page_id'] ?? 0, $page->ID ); ?>>
														<?php echo esc_html( $page->post_title ); ?>
													</option>
												<?php endforeach; ?>
											</select>
										</div>
									</div>

									<div class="whatschat-field-row whatschat-privacy-url-row">
										<label><?php esc_html_e( 'Endereço Externo Absolute', 'whatschat' ); ?></label>
										<div>
											<input type="url" class="whatschat-input" name="box[privacy_url]"
												value="<?php echo esc_attr( $box['privacy_url'] ?? '' ); ?>">
										</div>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'RemixIcon (Chamada Box)', 'whatschat' ); ?></label>
									<div>
										<div class="whatschat-icon-selector">
											<label class="whatschat-icon-option">
												<input type="radio" name="box[send_icon]" value="ri-whatsapp-line"
													<?php checked( $box['send_icon'] ?? 'ri-whatsapp-line', 'ri-whatsapp-line' ); ?>>
												<span class="whatschat-icon-box" title="WhatsApp Clássico"><i class="ri-whatsapp-line"></i></span>
											</label>
											<label class="whatschat-icon-option">
												<input type="radio" name="box[send_icon]" value="ri-customer-service-2-line"
													<?php checked( $box['send_icon'] ?? '', 'ri-customer-service-2-line' ); ?>>
												<span class="whatschat-icon-box" title="SAC Premium"><i class="ri-customer-service-2-line"></i></span>
											</label>
											<label class="whatschat-icon-option">
												<input type="radio" name="box[send_icon]" value="ri-chat-3-line"
													<?php checked( $box['send_icon'] ?? '', 'ri-chat-3-line' ); ?>>
												<span class="whatschat-icon-box" title="Prompt Icon"><i class="ri-chat-3-line"></i></span>
											</label>
										</div>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Rótulo do "Submit Box"', 'whatschat' ); ?></label>
									<div>
										<input type="text" class="whatschat-input" name="box[send_label]"
											value="<?php echo esc_attr( $box['send_label'] ?? '' ); ?>">
									</div>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( 'button' === $tab ) : ?>
							<div class="whatschat-card">
								<div class="whatschat-card-header">
									<h2><?php esc_html_e( 'Frontend Aesthetics (Fixed Button)', 'whatschat' ); ?></h2>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Formativ. Presenca', 'whatschat' ); ?></label>
									<div>
										<select class="whatschat-input" name="button[style]">
											<option value="rounded" <?php selected( $button['style'] ?? 'rounded', 'rounded' ); ?>><?php esc_html_e( 'Círculo (Standard)', 'whatschat' ); ?></option>
											<option value="square" <?php selected( $button['style'] ?? 'rounded', 'square' ); ?>><?php esc_html_e( 'Curvas (Apple Like)', 'whatschat' ); ?></option>
										</select>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Remix-I Set Fixed', 'whatschat' ); ?></label>
									<div>
										<div class="whatschat-icon-selector">
											<label class="whatschat-icon-option">
												<input type="radio" name="button[button_icon]" value="ri-whatsapp-line"
													<?php checked( $button['button_icon'] ?? 'ri-whatsapp-line', 'ri-whatsapp-line' ); ?>>
												<span class="whatschat-icon-box"><i class="ri-whatsapp-line"></i></span>
											</label>
											<label class="whatschat-icon-option">
												<input type="radio" name="button[button_icon]" value="ri-customer-service-2-line"
													<?php checked( $button['button_icon'] ?? '', 'ri-customer-service-2-line' ); ?>>
												<span class="whatschat-icon-box"><i class="ri-customer-service-2-line"></i></span>
											</label>
											<label class="whatschat-icon-option">
												<input type="radio" name="button[button_icon]" value="ri-chat-3-line"
													<?php checked( $button['button_icon'] ?? '', 'ri-chat-3-line' ); ?>>
												<span class="whatschat-icon-box"><i class="ri-chat-3-line"></i></span>
											</label>
										</div>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label>
										<span><?php esc_html_e( 'Inject Manual Icon Class', 'whatschat' ); ?></span>
										<?php $this->render_pro_badge( 'custom_icon_class' ); ?>
									</label>
									<div>
										<input class="whatschat-input" type="text" name="button[custom_button_icon]"
											value="<?php echo esc_attr( $button['custom_button_icon'] ?? '' ); ?>"
											placeholder="<?php esc_attr_e( 'ri-....-line/fill', 'whatschat' ); ?>" <?php disabled(!whatschat_has_feature('custom_icon_class')); ?>>
										<p class="description">Válido apenas na assinatura PRO Absolute via Biblioteca Remix da CDN Lib Master.</p>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Accent CSS Var Pro (Primary)', 'whatschat' ); ?></label>
									<div>
										<input type="color" name="button[primary_color]"
											value="<?php echo esc_attr( $button['primary_color'] ?? '#25D366' ); ?>">
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Bg / Internal Line (Secondary)', 'whatschat' ); ?></label>
									<div>
										<input type="color" name="button[secondary_color]"
											value="<?php echo esc_attr( $button['secondary_color'] ?? '#ffffff' ); ?>">
									</div>
								</div>

								<div class="whatschat-field-row">
									<label><?php esc_html_e( 'Magnet Position', 'whatschat' ); ?></label>
									<div>
										<select class="whatschat-input" name="button[position_side]">
											<option value="right" <?php selected( $button['position_side'] ?? 'right', 'right' ); ?>><?php esc_html_e( 'Margem Diretra', 'whatschat' ); ?></option>
											<option value="left" <?php selected( $button['position_side'] ?? 'right', 'left' ); ?>><?php esc_html_e( 'Margem Esquerdat', 'whatschat' ); ?></option>
										</select>
									</div>
								</div>

								<div class="whatschat-field-row" style="grid-template-columns: 280px repeat(2, 1fr) !important;">
									<label><?php esc_html_e( 'Offset X & Y (Distanciamento)', 'whatschat' ); ?></label>
									<div>PX Late: <input type="number" step="1" name="button[offset_x]" value="<?php echo absint( $button['offset_x'] ?? 20 ); ?>"></div>
									<div>PX Base: <input type="number" step="1" name="button[offset_y]" value="<?php echo absint( $button['offset_y'] ?? 20 ); ?>"></div>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( 'visibility' === $tab ) : ?>
							<div class="whatschat-card">
								<div class="whatschat-card-header">
									<h2><?php esc_html_e( 'Visibility and Filters Logic', 'whatschat' ); ?></h2>
								</div>

								<div class="whatschat-field-row">
									<label>
										<?php esc_html_e( 'Hardware Specific', 'whatschat' ); ?>
										<?php $this->render_pro_badge( 'visibility_rules' ); ?>
									</label>
									<div>
										<select class="whatschat-input" name="visibility[device]" <?php disabled(!whatschat_has_feature('visibility_rules')); ?>>
											<option value="all" <?php selected( $visibility['device'] ?? 'all', 'all' ); ?>><?php esc_html_e( 'Omnichannel devices', 'whatschat' ); ?></option>
											<option value="desktop" <?php selected( $visibility['device'] ?? 'all', 'desktop' ); ?>><?php esc_html_e( 'Workstation Only', 'whatschat' ); ?></option>
										</select>
									</div>
								</div>

								<div class="whatschat-field-row">
									<label>
										<?php esc_html_e( 'Exhibiting por Contexto', 'whatschat' ); ?>
										<?php $this->render_pro_badge( 'visibility_rules' ); ?>
									</label>
									<div>
										<select class="whatschat-input" name="visibility[show_on]" id="whatschat-show-on" <?php disabled(!whatschat_has_feature('visibility_rules')); ?>>
											<option value="all" <?php selected( $visibility['show_on'] ?? 'all', 'all' ); ?>><?php esc_html_e( 'Todo o Website', 'whatschat' ); ?></option>
											<option value="woocommerce" <?php selected( $visibility['show_on'] ?? 'all', 'woocommerce' ); ?>><?php esc_html_e( 'Loja Woo Only', 'whatschat' ); ?></option>
											<option value="category" <?php selected( $visibility['show_on'] ?? 'all', 'category' ); ?>><?php esc_html_e( 'Canais Categorativvos', 'whatschat' ); ?></option>
											<option value="selected_pages" <?php selected( $visibility['show_on'] ?? 'all', 'selected_pages' ); ?>><?php esc_html_e( 'Whitebox List', 'whatschat' ); ?></option>
                                            <option value="exclude_pages" <?php selected( $visibility['show_on'] ?? 'all', 'exclude_pages' ); ?>><?php esc_html_e( 'Blacklist List (Exclusit)', 'whatschat' ); ?></option>
										</select>
									</div>
								</div>

								<div class="whatschat-field-row whatschat-selected-pages-row">
									<label><?php esc_html_e( 'Target System Registry (Posts)', 'whatschat' ); ?></label>
                                    <div class="whatschat-pages-mask" style="padding:15px; background:#fff; border:1px solid #ccc; border-radius:12px; height: 180px; overflow-y: scroll;">
                                        <div class="what_bt_ctrol" style="margin-bottom:12px;">
                                            <button type="button" class="button button-small whatschat-select-all"><?php _e('Set Todo','whatschat');?></button>
                                            <button type="button" class="button button-small whatschat-deselect-all"><?php _e('Set Empty','whatschat');?></button>
                                        </div>
                                        <div class="whatschat-pages-checklist">
                                            <?php foreach ( $pages as $page ) : $ivld = (is_array($visibility['selected_pages'] ?? []) && in_array($page->ID,$visibility['selected_pages'] )); ?>
                                                <div style="font-size:11px; margin-bottom:4px;">
                                                    <input type="checkbox" name="visibility[selected_pages][]" value="<?php echo $page->ID; ?>" <?php checked($ivld); ?> <?php disabled(!whatschat_has_feature('visibility_rules')); ?>>
                                                    <span>(ID:<?php echo $page->ID; ?>) <?php echo get_the_title($page->ID); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
								</div>
							</div>
						<?php endif; ?>

						<div class="whatschat-cta-footer">
							<button type="submit" class="button button-primary button-ultra-hero">PERPETUAR AS CONFIGURAÇÕES ATUAIS</button>
						</div>
					</form>
					<form id="whatschat-cache-form" method="post" style="display-none !mportat;">
						<?php wp_nonce_field( 'whatschat_cache_action', 'whatschat_cache_nonce' ); ?>
					</form>
				</main>
			</div>
		</div>
	<?php
	}

		public function render_license_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$license      = whatschat_license();
		$data         = $license ? $license->get_data() : array();
		$feature_map  = whatschat_get_feature_map();
		$notice_type  = isset( $_GET['wc_notice'] ) ? sanitize_key( wp_unslash( $_GET['wc_notice'] ) ) : '';
		$message      = isset( $_GET['wc_message'] ) ? sanitize_text_field( wp_unslash( $_GET['wc_message'] ) ) : '';
		$status_label = __( 'Aguradando Insumos/ID', 'whatschat' );

		if ( ! empty( $data['status'] ) ) {
			if ( 'active' === $data['status'] ) {
				$status_label = __( 'Autenticativo Sinc. Ok', 'whatschat' );
			} elseif ( 'grace' === $data['status'] ) {
				$status_label = __( 'Prorrogatativo (Grace Period)', 'whatschat' );
			} else {
                 $status_label = __( 'Pendete Ativiv. Enterprise', 'whatschat' );
            }
		}

		$is_active_now = whatschat_is_pro_active();
		?>
		<div class="wrap whatschat-admin">
			<div class="whatschat-header">
				<div>
					<h1>Autenticação Master Access</h1>
					<p><?php esc_html_e( 'Fluxos de chave de API e ativação premium absolute.', 'whatschat' ); ?></p>
				</div>
			</div>

			<?php $this->render_free_quote(); ?>

			<?php if ( ! empty( $message ) ) : ?>
				<div class="notice-<?php echo esc_attr($notice_type);?> v-toast">
					<div><strong>Central do Assinado:</strong> <?php echo nl2br(esc_html( rawurldecode( $message ) )); ?></div>
				</div>
			<?php endif; ?>

			<main class="whatschat-admin-content">
				<div class="whatschat-card">
					<div class="whatschat-card-header">Setup ID Chave Pro Premium</div>
					<div style="padding:22px; background:linear-gradient(to right, #ffffff, #fafafa);">
						<?php if ( $is_active_now ) : ?>
							<div class="ws-brand-card status-succ-green">
								<h3 style="margin-top:0;">🛡️ WhatsChat Pro Absolute Ativo</h3>
								<p>Config. contratual plenamente desbloqueada no domínio local.</p>
							</div>
						<?php endif; ?>

						<form method="post" action="<?php echo esc_url( admin_post_url( 'whatschat_save_license' ) ); ?>">
							<?php wp_nonce_field( 'whatschat_save_license_action', 'whatschat_license_nonce' ); ?>

								<div class="whatschat-field-row">
									<label><?php _e('Gatilho de Identidade Pro','whatschat');?></label>
									<div>
										<input type="text" class="whatschat-input italic-monospx"
											name="whatschat_license_key"
											value="<?php echo esc_attr( $data['license_key'] ?? '' ); ?>" required placeholder="WS-XXXXX-XXXXX">
                                        <p class="description">Validador remoto SQS em realtimme.</p>
									</div>
								</div>

								<div class="whatschat-field-row">
                                    <label><?php _e('E-mail do Proprietativo','whatschat');?></label>
									<div><input type="email" class="whatschat_input" name="whatschat_customer_email" required value="<?php echo esc_attr($data['customer_email'] ?? '');?>"></div>
								</div>

							<div class="whatshat-lc-actions" style="margin-top:20px; text-align:center;">
								<?php if ( ! $is_active_now ) : ?>
									<button type="submit" name="whatschat_license_action_type" value="activate" class="button-premium-large">AUTHENTICATE SYSTEM ENTERPRISE NOW</button>
								<?php else : ?>
									<button type="submit" name="whatschat_license_action_type" value="deactivate" class="secondary-neutral-flush">RELEASE SYSTEM KEY FROM DOMAIN</button>
								<?php endif; ?>
							</div>
						</form>
					</div>
				</div>

				<div class="whatschat-card">
					<div class="whatschat-card-header">Snapshot Atuative</div>
					<div class="wide-padded">
                        <div class="kv-grid"><strong>State:</strong> <span style="font-weight:700; color:#16a34a;"><?php echo $status_label;?></span></div>
                        <div class="kv-grid"><strong>Tier Nivel:</strong> <?php echo esc_html(strtoupper($data['plan'] ?? 'STANDARD'));?></div>
                        <div class="kv-grid"><strong>Expires:</strong> <?php echo esc_html($data['expires_at'] ?: 'Perpeutal License Alpha');?></div>
                    </div>
				</div>

				<div class="whatschat-footer-feats">
						 <div class="whatschat-card-header">Catalogo de Soluções v<?php echo WHAT_HAT_V_RION;?></div>
						 <?php foreach($feature_map as $fid => $fdat): $is_own = whatschat_hash_feature($fid); $clr = $is_own ? '#059669' : '#64748b'; ?>
						 <div class="it-f-list">
                               <strong><?php echo $fdat['label'];?>:</strong> 
                               <span style="color: <?php echo $clr;?>"><?php echo $is_own ? '✓ Disponibiliviz.' : '◦ Assinado Absolute Necessarit';?></span>
                         </div>
						 <?php endforeach;?>
				</div>
			</main>
		</div>
		<style>
            .kv-grid { display: flex; justify-content: space-between; border-bottom: 1px dotted #ccc; padding: 12px 0; font-size: 13px; }
            .italic-monospx{ font-family: monospace; letter-spacing: 2px !important; text-align: center !important; font-weight:800; font-style:italic;}
            .button-ultra-hero { background: #0d7b7e !important; color: #ffffff !important; border:0; padding:15px 44px; font-weight: 800; border-radius: 14px; cursor: pointer; }
        </style>
		<?php
	}
} // Final arquitute-adm-Enterprise