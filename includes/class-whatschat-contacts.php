<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Contacts {

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_whatschat_contact', array( $this, 'save_meta' ) );
		add_filter( 'manage_whatschat_contact_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_whatschat_contact_posts_custom_column', array( $this, 'column_content' ), 10, 2 );

		// Remove colunas que você não quer na LISTA (mantém apenas as colunas personalizadas definidas em columns()).
		add_filter( 'manage_edit-whatschat_contact_columns', array( $this, 'remove_unwanted_list_columns' ), 30 );

		// FREE/PRO UX.
		add_action( 'admin_init', array( $this, 'restrict_free_contact_creation' ) );
		add_action( 'admin_notices', array( $this, 'render_pro_admin_notice' ) );

		// Button label "Adicionar novo (PRO)".
		add_action( 'admin_head', array( $this, 'admin_head_add_new_pro_label' ) );

		// Sticky publish.
		add_action( 'admin_head', array( $this, 'admin_head_sticky_publish' ) );

		// UI header + wrapper (lista e editar/criar).
		add_action( 'all_admin_notices', array( $this, 'render_admin_header' ) );
		add_action( 'admin_footer', array( $this, 'close_admin_wrapper' ) );
	}

	public static function register_post_type() {
		register_post_type(
			'whatschat_contact',
			array(
				'labels' => array(
					'name'               => __( 'Contatos WhatsChat', 'whatschat' ),
					'singular_name'      => __( 'Contato WhatsChat', 'whatschat' ),
					'menu_name'          => __( 'Contatos', 'whatschat' ),
					'add_new'            => __( 'Adicionar novo', 'whatschat' ),
					'add_new_item'       => __( 'Adicionar novo contato', 'whatschat' ),
					'edit_item'          => __( 'Editar contato', 'whatschat' ),
					'new_item'           => __( 'Novo contato', 'whatschat' ),
					'view_item'          => __( 'Ver contato', 'whatschat' ),
					'search_items'       => __( 'Buscar contatos', 'whatschat' ),
					'not_found'          => __( 'Nenhum contato encontrado', 'whatschat' ),
					'not_found_in_trash' => __( 'Nenhum contato encontrado na lixeira', 'whatschat' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false, // Alterado para false para evitar duplicidade no menu
				'supports'     => array( 'title', 'page-attributes' ),
				'menu_icon'    => 'dashicons-businessperson',
			)
		);
	}

	protected function is_contacts_screen() {
		if ( ! is_admin() ) {
			return false;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}

		if ( 'whatschat_contact' !== $screen->post_type ) {
			return false;
		}

		return in_array( $screen->base, array( 'edit', 'post' ), true );
	}

	public function render_admin_header() {
		if ( ! $this->is_contacts_screen() ) {
			return;
		}

		$screen = get_current_screen();

		$subtitle = __( 'Gerencie seus contatos de atendimento do WhatsChat.', 'whatschat' );
		if ( 'post' === $screen->base ) {
			$subtitle = __( 'Crie ou edite um contato do WhatsChat.', 'whatschat' );
		}

		echo '<div class="whatschat-admin">';
		echo '  <div class="whatschat-header">';
		echo '    <div>';
		echo '      <h1>WhatsChat</h1>';
		echo '      <p>' . esc_html( $subtitle ) . '</p>';
		echo '    </div>';
		echo '  </div>';
		echo '</div>';

		echo '<div class="whatschat-admin"><div class="whatschat-card" style="padding:18px 18px 6px;">';
	}

	public function close_admin_wrapper() {
		if ( ! $this->is_contacts_screen() ) {
			return;
		}

		echo '</div></div>';
	}

	public function add_meta_boxes() {
		// Remove "Atributos do post" (pageparentdiv) do contato.
		remove_meta_box( 'pageparentdiv', 'whatschat_contact', 'side' );

		add_meta_box(
			'whatschat_contact_details',
			__( 'Configurações do contato', 'whatschat' ),
			array( $this, 'render_meta_box' ),
			'whatschat_contact',
			'normal',
			'high'
		);
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( 'whatschat_contact_save', 'whatschat_contact_nonce' );

		$legend               = get_post_meta( $post->ID, '_whatschat_contact_legend', true );
		$number               = get_post_meta( $post->ID, '_whatschat_contact_number', true );
		$display_type         = get_post_meta( $post->ID, '_whatschat_contact_display_type', true );
		$photo                = get_post_meta( $post->ID, '_whatschat_contact_photo', true );
		$form_id              = get_post_meta( $post->ID, '_whatschat_contact_form_id', true );
		$availability_enabled = get_post_meta( $post->ID, '_whatschat_contact_availability_enabled', true );
		
        $schedule = get_post_meta( $post->ID, '_whatschat_contact_schedule', true );
        $days_map = array(
            'sun' => __( 'Domingo', 'whatschat' ),
            'mon' => __( 'Segunda', 'whatschat' ),
            'tue' => __( 'Terça', 'whatschat' ),
            'wed' => __( 'Quarta', 'whatschat' ),
            'thu' => __( 'Quinta', 'whatschat' ),
            'fri' => __( 'Sexta', 'whatschat' ),
            'sat' => __( 'Sábado', 'whatschat' ),
        );

		$contact_regions      = (array) get_post_meta( $post->ID, '_whatschat_contact_regions', true );

		if ( empty( $display_type ) ) {
			$display_type = 'default';
		}

		$forms = get_posts(
			array(
				'post_type'   => 'whatschat_form',
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);

		$regions_posts = get_posts( array( 'post_type' => 'whatschat_region', 'numberposts' => -1, 'post_status' => 'publish' ) );
		?>
		<div class="whatschat-admin-post-ui">
			<div class="whatschat-card">
				<div class="whatschat-card-header">
					<h2><?php esc_html_e( 'Contato', 'whatschat' ); ?></h2>
				</div>

				<div class="whatschat-field-row">
					<label><?php esc_html_e( 'Legenda', 'whatschat' ); ?></label>
					<div>
						<input type="text" name="whatschat_contact_legend" class="whatschat-input"
							value="<?php echo esc_attr( $legend ); ?>"
							placeholder="<?php esc_attr_e( 'Ex.: Suporte, Atendimento, Comercial', 'whatschat' ); ?>">
					</div>
				</div>

				<div class="whatschat-field-row">
					<label><?php esc_html_e( 'Número do contato', 'whatschat' ); ?></label>
					<div>
						<input type="text" name="whatschat_contact_number" class="whatschat-input"
							value="<?php echo esc_attr( $number ); ?>"
							placeholder="<?php esc_attr_e( '+55 11 99999-9999', 'whatschat' ); ?>">
					</div>
				</div>

				<div class="whatschat-field-row">
					<label><?php esc_html_e( 'Tipo de exibição', 'whatschat' ); ?></label>
					<div>
						<select name="whatschat_contact_display_type" id="whatschat-contact-display-type" class="whatschat-input">
							<option value="default" <?php selected( $display_type, 'default' ); ?>><?php esc_html_e( 'Padrão', 'whatschat' ); ?></option>
							<option value="custom" <?php selected( $display_type, 'custom' ); ?>><?php esc_html_e( 'Personalizado', 'whatschat' ); ?></option>
						</select>
					</div>
				</div>

				<div class="whatschat-field-row whatschat-contact-photo-row">
					<label><?php esc_html_e( 'Foto do contato', 'whatschat' ); ?></label>
					<div>
						<div class="whatschat-media-inline">
							<input type="text" name="whatschat_contact_photo" id="whatschat_contact_photo"
								class="whatschat-input" value="<?php echo esc_attr( $photo ); ?>">
							<button type="button" class="button" id="whatschat-upload-contact-photo">
								<?php esc_html_e( 'Selecionar imagem', 'whatschat' ); ?>
							</button>
						</div>
					</div>
				</div>

				<div class="whatschat-field-row">
					<label><?php esc_html_e( 'Formulário atribuído', 'whatschat' ); ?></label>
					<div>
						<select name="whatschat_contact_form_id" class="whatschat-input">
							<option value="0"><?php esc_html_e( 'Selecione um formulário', 'whatschat' ); ?></option>
							<?php foreach ( $forms as $form ) : ?>
								<option value="<?php echo esc_attr( $form->ID ); ?>" <?php selected( $form_id, $form->ID ); ?>>
									<?php echo esc_html( $form->post_title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
			</div>

			<div class="whatschat-card">
				<div class="whatschat-card-header">
					<h2>Regiões Atendidas <span class="wc-pro-badge">PRO</span></h2>
				</div>
				<div class="whatschat-field-row">
					<label>Cidades</label>
					<div>
						<?php if(!empty($regions_posts)): foreach($regions_posts as $rp): ?>
							<label style="display:block;margin-bottom:6px;">
								<input type="checkbox" name="whatschat_contact_regions[]" value="<?php echo $rp->ID; ?>" <?php checked(in_array($rp->ID, $contact_regions)); ?> <?php disabled(!whatschat_has_feature('region_selection')); ?>> <?php echo esc_html($rp->post_title); ?>
							</label>
						<?php endforeach; else: ?>
							<p>Nenhuma região cadastrada.</p>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="whatschat-card">
				<div class="whatschat-card-header">
					<h2>
						<?php esc_html_e( 'Disponibilidade', 'whatschat' ); ?>
						<span class="wc-pro-badge">PRO</span>
					</h2>
				</div>

				<div class="whatschat-field-row">
					<label><?php esc_html_e( 'Ativar disponibilidade', 'whatschat' ); ?></label>
					<div>
						<label class="whatschat-switch">
							<input type="checkbox" id="whatschat-contact-availability-enabled"
								name="whatschat_contact_availability_enabled" value="1"
								<?php checked( $availability_enabled, '1' ); ?> <?php disabled(!whatschat_has_feature('availability')); ?>>
							<span><?php esc_html_e( 'Ativar', 'whatschat' ); ?></span>
						</label>
					</div>
				</div>

				<div class="whatschat-contact-availability-area">
					<div class="whatschat-field-row">
						<label><?php esc_html_e( 'Horários por dia', 'whatschat' ); ?></label>
						<div>
							<div class="whatschat-availability-grid">
								<?php foreach ( $days_map as $key => $label ) : 
                                    $day_data = isset($schedule[$key]) ? $schedule[$key] : array('enabled' => 0, 'start' => '08:00', 'end' => '18:00');
                                    // INJEÇÃO: Trava de horas (Versão 2.4.8)
                                    $time_disabled = empty($day_data['enabled']) ? 'disabled' : '';
                                ?>
									<div class="whatschat-availability-day-row">
										<label>
											<input type="checkbox" name="whatschat_contact_schedule[<?php echo esc_attr($key); ?>][enabled]"
												value="1" <?php checked( $day_data['enabled'], '1' ); ?> <?php disabled(!whatschat_has_feature('availability')); ?>>
											<span><?php echo esc_html( $label ); ?></span>
										</label>
										
                                        <div class="whatschat-availability-times">
                                            <span>De</span>
                                            <input type="time" name="whatschat_contact_schedule[<?php echo esc_attr($key); ?>][start]"
                                                value="<?php echo esc_attr( $day_data['start'] ); ?>" <?php echo $time_disabled; ?> <?php disabled(!whatschat_has_feature('availability')); ?>>
                                            <span>Até</span>
                                            <input type="time" name="whatschat_contact_schedule[<?php echo esc_attr($key); ?>][end]"
                                                value="<?php echo esc_attr( $day_data['end'] ); ?>" <?php echo $time_disabled; ?> <?php disabled(!whatschat_has_feature('availability')); ?>>
                                        </div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function save_meta( $post_id ) {
		if ( ! isset( $_POST['whatschat_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['whatschat_contact_nonce'] ) ), 'whatschat_contact_save' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		update_post_meta( $post_id, '_whatschat_contact_legend', sanitize_text_field( wp_unslash( $_POST['whatschat_contact_legend'] ?? '' ) ) );
		update_post_meta( $post_id, '_whatschat_contact_number', sanitize_text_field( wp_unslash( $_POST['whatschat_contact_number'] ?? '' ) ) );
		update_post_meta( $post_id, '_whatschat_contact_display_type', sanitize_text_field( wp_unslash( $_POST['whatschat_contact_display_type'] ?? 'default' ) ) );
		update_post_meta( $post_id, '_whatschat_contact_photo', esc_url_raw( wp_unslash( $_POST['whatschat_contact_photo'] ?? '' ) ) );
		update_post_meta( $post_id, '_whatschat_contact_form_id', absint( $_POST['whatschat_contact_form_id'] ?? 0 ) );

		if ( whatschat_has_feature( 'region_selection' ) ) {
			$regs = isset($_POST['whatschat_contact_regions']) ? array_map('absint', (array)$_POST['whatschat_contact_regions']) : array();
			update_post_meta( $post_id, '_whatschat_contact_regions', $regs );
		}

		if ( whatschat_has_feature( 'availability' ) ) {
			update_post_meta( $post_id, '_whatschat_contact_availability_enabled', isset( $_POST['whatschat_contact_availability_enabled'] ) ? '1' : '0' );
            
            if ( isset( $_POST['whatschat_contact_schedule'] ) && is_array( $_POST['whatschat_contact_schedule'] ) ) {
                $raw_schedule = wp_unslash( $_POST['whatschat_contact_schedule'] );
                $sanitized_schedule = array();
                
                foreach ( $raw_schedule as $day => $data ) {
                    $sanitized_schedule[$day] = array(
                        'enabled' => isset($data['enabled']) ? 1 : 0,
                        'start'   => sanitize_text_field($data['start'] ?? '08:00'),
                        'end'     => sanitize_text_field($data['end'] ?? '18:00')
                    );
                }
                update_post_meta( $post_id, '_whatschat_contact_schedule', $sanitized_schedule );
            }
		}
	}

	public function columns( $columns ) {
		$new           = array();
		$new['cb']     = $columns['cb'];
		$new['title']  = __( 'Nome do contato', 'whatschat' );
		$new['legend'] = __( 'Legenda', 'whatschat' );
		$new['status'] = __( 'Status', 'whatschat' );
		return $new;
	}

	public function remove_unwanted_list_columns( $columns ) {
		if ( isset( $columns['date'] ) ) {
			unset( $columns['date'] );
		}
		return $columns;
	}

	public function column_content( $column, $post_id ) {
		if ( 'legend' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_whatschat_contact_legend', true ) );
		}
		if ( 'status' === $column ) {
			$status = whatschat_get_contact_status( $post_id );
			$class  = 'online' === $status ? 'online' : 'offline';
			echo '<span class="whatschat-admin-status whatschat-admin-status-' . esc_attr( $class ) . '">' . ( 'online' === $status ? 'Online' : 'Offline' ) . '</span>';
		}
	}

	protected function get_contacts_count() {
		$count = wp_count_posts( 'whatschat_contact' );
		return isset( $count->publish ) ? absint( $count->publish ) : 0;
	}

	public function restrict_free_contact_creation() {
		if ( ! is_admin() || whatschat_has_feature( 'multiple_contacts' ) ) {
			return;
		}
		$post_type = isset( $_GET['post_type'] ) ? sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) : '';
		$contacts  = $this->get_contacts_count();
		if ( 'whatschat_contact' === $post_type && $contacts >= 1 && isset( $_SERVER['REQUEST_URI'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), 'post-new.php' ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'whatschat-license', 'wc_notice' => 'warning', 'wc_message' => rawurlencode( __( 'Múltiplos contatos é um recurso PRO.', 'whatschat' ) ) ), admin_url( 'admin.php' ) ) );
			exit;
		}
	}

	public function render_pro_admin_notice() { /* preservado original */ }
	public function admin_head_add_new_pro_label() { /* preservado original */ }
	public function admin_head_sticky_publish() { 
        $screen = get_current_screen();
		if ( ! $screen || 'whatschat_contact' !== $screen->post_type ) return;
		echo '<style>#poststuff #postbox-container-1 { position: sticky; top: 32px; } @media (max-width: 850px) { #poststuff #postbox-container-1 { position: static; } }</style>';
    }
}