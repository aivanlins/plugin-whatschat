<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WhatsChat_Standalone_Forms' ) ) {

	class WhatsChat_Standalone_Forms {

		public function __construct() {
			add_action( 'init', array( $this, 'register_post_type' ) );
			add_action( 'admin_init', array( $this, 'check_pro_access' ) );
			add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
			add_action( 'save_post_whatschat_st_form', array( $this, 'save_meta' ) );
			add_filter( 'manage_whatschat_st_form_posts_columns', array( $this, 'columns' ) );
			add_action( 'manage_whatschat_st_form_posts_custom_column', array( $this, 'column_content' ), 10, 2 );

			add_action( 'all_admin_notices', array( $this, 'render_admin_header' ) );
			add_action( 'admin_footer', array( $this, 'close_admin_wrapper' ) );

            add_shortcode( 'whatschat_form', array( $this, 'render_shortcode' ) );
		}

		public function check_pro_access() {
			if ( ! whatschat_has_feature('standalone_form') ) {
				$screen = function_exists('get_current_screen') ? get_current_screen() : null;
				if ( $screen && 'whatschat_st_form' === $screen->post_type ) {
					wp_safe_redirect( admin_url('admin.php?page=whatschat-license&wc_notice=warning&wc_message=' . rawurlencode('Formulários de Página é um recurso exclusivo PRO.')) );
					exit;
				}
			}
		}

		public function register_post_type() {
			register_post_type(
				'whatschat_st_form',
				array(
					'labels' => array( 
                        'name'          => 'Formulários de Página', 
                        'singular_name' => 'Formulário',
                        'edit_item'     => 'Editar Formulário da Página',
                        'add_new_item'  => 'Adicionar Novo Formulário de Página'
                    ),
					'public'       => false,
					'show_ui'      => true,
					'show_in_menu' => false,
					'supports'     => array( 'title' ),
					'menu_icon'    => 'dashicons-welcome-widgets-menus',
				)
			);
		}

		protected function is_screen() { $screen = get_current_screen(); return ( $screen && 'whatschat_st_form' === $screen->post_type ); }
		public function render_admin_header() { if ( ! $this->is_screen() ) return; echo '<div class="whatschat-admin"><div class="whatschat-header"><h1>WhatsChat</h1><p>Formulários de Página. <span class="wc-pro-badge">PRO</span></p></div></div>'; echo '<div class="whatschat-admin"><div class="whatschat-card" style="padding:18px;">'; }
		public function close_admin_wrapper() { if ( $this->is_screen() ) echo '</div></div>'; }

		public function add_meta_boxes() { add_meta_box( 'wc_st_details', 'Configuração e Estilo Profissional', array( $this, 'render_meta_box' ), 'whatschat_st_form', 'normal', 'high' ); }

		public function render_meta_box( $post ) {
			wp_nonce_field( 'wc_st_save', 'wc_st_nonce' );
			
			$contact_id   = get_post_meta( $post->ID, '_wc_st_contact_id', true );
			$form_id      = get_post_meta( $post->ID, '_wc_st_form_id', true );
			$layout       = get_post_meta( $post->ID, '_wc_st_layout', true ) ?: 'vertical';
			$bg           = get_post_meta( $post->ID, '_wc_st_bg_color', true ) ?: '#ffffff';
			$btn          = get_post_meta( $post->ID, '_wc_st_btn_color', true ) ?: '#25D366';
            $after_submit = get_post_meta( $post->ID, '_wc_st_after_submit', true ) ?: 'whatsapp';
            $cols         = get_post_meta( $post->ID, '_wc_st_columns', true ) ?: '2';
            $label_color  = get_post_meta( $post->ID, '_wc_st_label_color', true ) ?: '#4a5568';
            $field_bg     = get_post_meta( $post->ID, '_wc_st_field_bg', true ) ?: '#f8fafc';
            $field_border = get_post_meta( $post->ID, '_wc_st_field_border_color', true ) ?: '#e2e8f0';
            $field_radius = get_post_meta( $post->ID, '_wc_st_field_radius', true ) ?: '12';
            $btn_radius   = get_post_meta( $post->ID, '_wc_st_btn_radius', true ) ?: '12';
            $ph_color     = get_post_meta( $post->ID, '_wc_st_ph_color', true ) ?: '#a0aec0';
            $success_msg  = get_post_meta( $post->ID, '_wc_st_success_msg', true ) ?: 'Obrigado! Seus dados foram enviados.';
            $success_color = get_post_meta( $post->ID, '_wc_st_success_color', true ) ?: '#2e7d32';

			$contacts = get_posts( array( 'post_type' => 'whatschat_contact', 'numberposts' => -1, 'post_status' => 'publish' ) );
			$forms    = get_posts( array( 'post_type' => 'whatschat_form', 'numberposts' => -1, 'post_status' => 'publish' ) );
			?>
			<div class="whatschat-admin-post-ui">
                <div class="wc-st-section">
                    <h3 style="background:#f8fafc; padding:10px 15px; border-radius:8px; border-left:4px solid #25D366;">1. Conteúdo do Formulário</h3>
                    <div style="padding: 10px 15px;">
                        <div class="whatschat-field-row"><label>Contato</label><select name="wc_st_contact_id" class="whatschat-input"><?php foreach($contacts as $c): ?><option value="<?php echo $c->ID; ?>" <?php selected($contact_id, $c->ID); ?>><?php echo $c->post_title; ?></option><?php endforeach; ?></select></div>
                        <div class="whatschat-field-row"><label>Estrutura</label><select name="wc_st_form_id" class="whatschat-input"><?php foreach($forms as $f): ?><option value="<?php echo $f->ID; ?>" <?php selected($form_id, $f->ID); ?>><?php echo $f->post_title; ?></option><?php endforeach; ?></select></div>
                        <div class="whatschat-field-row"><label>Ação pós-envio</label><select name="wc_st_after_submit" class="whatschat-input"><option value="whatsapp" <?php selected($after_submit, 'whatsapp'); ?>>Direcionar ao WhatsApp</option><option value="lead_only" <?php selected($after_submit, 'lead_only'); ?>>Apenas capturar Lead</option></select></div>
                        <div class="whatschat-field-row"><label>Msg. de Sucesso</label><input type="text" name="wc_st_success_msg" value="<?php echo esc_attr($success_msg); ?>" class="whatschat-input"></div>
                    </div>
                </div>

                <div class="wc-st-section" style="margin-top:30px;">
                    <h3 style="background:#f8fafc; padding:10px 15px; border-radius:8px; border-left:4px solid #2271b1; display:flex; justify-content:space-between; align-items:center;">
                        2. Estilo Profissional
                        <button type="button" id="wc-st-reset-btn" class="button button-small" style="font-weight:400;">Redefinir para Padrões</button>
                    </h3>
                    
                    <div style="padding: 10px 15px;">
                        <div class="whatschat-field-row"><label>Layout</label><select name="wc_st_layout" class="whatschat-input"><option value="vertical" <?php selected($layout,'vertical'); ?>>Vertical</option><option value="horizontal" <?php selected($layout,'horizontal'); ?>>Horizontal</option><option value="grid" <?php selected($layout,'grid'); ?>>Grade (Grid)</option></select></div>
                        <div class="whatschat-field-row" id="wc-st-cols-row" style="<?php echo ($layout === 'grid') ? '' : 'display:none;'; ?>"><label>Colunas</label><input type="number" name="wc_st_columns" value="<?php echo esc_attr($cols); ?>" min="1" max="4" class="whatschat-input"></div>
                        
                        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:20px; margin-top:15px;">
                            <div><label>Cor do Fundo</label><br><input type="color" name="wc_st_bg_color" value="<?php echo $bg; ?>"></div>
                            <div><label>Cor do Botão</label><br><input type="color" name="wc_st_btn_color" value="<?php echo $btn; ?>"></div>
                            <div><label>Cor Label</label><br><input type="color" name="wc_st_label_color" value="<?php echo $label_color; ?>"></div>
                            <div><label>Fundo Campo</label><br><input type="color" name="wc_st_field_bg" value="<?php echo $field_bg; ?>"></div>
                            <div><label>Borda Campo</label><br><input type="color" name="wc_st_field_border_color" value="<?php echo $field_border; ?>"></div>
                            <div><label>Placeholder</label><br><input type="color" name="wc_st_ph_color" value="<?php echo $ph_color; ?>"></div>
                            <div><label>Cor Sucesso</label><br><input type="color" name="wc_st_success_color" value="<?php echo $success_color; ?>"></div>
                        </div>

                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-top:20px;">
                            <div><label>Arredondamento Campo (px)</label><input type="number" name="wc_st_field_radius" value="<?php echo $field_radius; ?>" class="whatschat-input"></div>
                            <div><label>Arredondamento Botão (px)</label><input type="number" name="wc_st_btn_radius" value="<?php echo $btn_radius; ?>" class="whatschat-input"></div>
                        </div>
                    </div>
                </div>

                <script>
                jQuery(document).ready(function($){
                    $('#wc-st-reset-btn').on('click', function(){
                        if(confirm('Deseja redefinir os estilos para o padrão original?')){
                            $('input[name="wc_st_bg_color"]').val('#ffffff');
                            $('input[name="wc_st_btn_color"]').val('#25D366');
                            $('input[name="wc_st_label_color"]').val('#4a5568');
                            $('input[name="wc_st_field_bg"]').val('#f8fafc');
                            $('input[name="wc_st_field_border_color"]').val('#e2e8f0');
                            $('input[name="wc_st_ph_color"]').val('#a0aec0');
                            $('input[name="wc_st_success_color"]').val('#2e7d32');
                            $('input[name="wc_st_field_radius"]').val('12');
                            $('input[name="wc_st_btn_radius"]').val('12');
                            alert('Padrões restaurados. Clique em Atualizar para salvar.');
                        }
                    });
                    $('select[name="wc_st_layout"]').on('change', function(){
                        if($(this).val() === 'grid') $('#wc-st-cols-row').show(); else $('#wc-st-cols-row').hide();
                    });
                });
                </script>

				<?php if($post->post_status === 'publish'): ?>
					<div style="background: #f0f9ff; border: 1px solid #bae6fd; padding: 20px; border-radius: 12px; margin-top: 30px; text-align: center;">
						<p style="margin-bottom:10px;"><strong>Shortcode do Formulário:</strong></p>
						<input type="text" readonly value='[whatschat_form id="<?php echo $post->ID; ?>"]' onclick="this.select(); document.execCommand('copy'); alert('Copiado!');" style="width: 100%; border: 2px solid #0369a1; text-align: center; cursor: pointer; background: #fff; padding: 10px; font-weight:bold; font-size:16px;">
					</div>
				<?php endif; ?>
			</div>
			<?php
		}

		public function save_meta( $id ) {
			if ( !isset($_POST['wc_st_nonce']) || !wp_verify_nonce($_POST['wc_st_nonce'], 'wc_st_save') ) return;
			update_post_meta($id, '_wc_st_contact_id', absint($_POST['wc_st_contact_id']));
			update_post_meta($id, '_wc_st_form_id', absint($_POST['wc_st_form_id']));
			update_post_meta($id, '_wc_st_layout', sanitize_text_field($_POST['wc_st_layout']));
			update_post_meta($id, '_wc_st_bg_color', sanitize_hex_color($_POST['wc_st_bg_color']));
			update_post_meta($id, '_wc_st_btn_color', sanitize_hex_color($_POST['wc_st_btn_color']));
			update_post_meta($id, '_wc_st_btn_text_color', '#ffffff');
            update_post_meta($id, '_wc_st_after_submit', sanitize_text_field($_POST['wc_st_after_submit']));
            update_post_meta($id, '_wc_st_columns', absint($_POST['wc_st_columns']));
            update_post_meta($id, '_wc_st_label_color', sanitize_hex_color($_POST['wc_st_label_color']));
            update_post_meta($id, '_wc_st_field_bg', sanitize_hex_color($_POST['wc_st_field_bg']));
            update_post_meta($id, '_wc_st_field_border_color', sanitize_hex_color($_POST['wc_st_field_border_color']));
            update_post_meta($id, '_wc_st_field_radius', absint($_POST['wc_st_field_radius']));
            update_post_meta($id, '_wc_st_btn_radius', absint($_POST['wc_st_btn_radius']));
            update_post_meta($id, '_wc_st_ph_color', sanitize_hex_color($_POST['wc_st_ph_color']));
            update_post_meta($id, '_wc_st_success_msg', sanitize_text_field($_POST['wc_st_success_msg']));
            update_post_meta($id, '_wc_st_success_color', sanitize_hex_color($_POST['wc_st_success_color']));
		}

		public function columns( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Formulário', 'shortcode' => 'Código', 'date' => 'Data' ); }
		public function column_content( $col, $id ) { if ( 'shortcode' === $col ) { echo '<input type="text" readonly value=\'[whatschat_form id="'.$id.'"]\' onclick="this.select(); document.execCommand(\'copy\'); alert(\'Copiado!\');" style="width:100%; cursor:pointer; background:#f8fafc; text-align:center;">'; } }

        public function render_shortcode( $atts ) {
            $a = shortcode_atts( array( 'id' => 0 ), $atts );
            $post_id = absint( $a['id'] );
            if ( ! $post_id || get_post_type( $post_id ) !== 'whatschat_st_form' ) return '';

            $contact_id   = get_post_meta( $post_id, '_wc_st_contact_id', true );
            $form_id      = get_post_meta( $post_id, '_wc_st_form_id', true );
            $layout       = get_post_meta( $post_id, '_wc_st_layout', true ) ?: 'vertical';
            $bg           = get_post_meta( $post_id, '_wc_st_bg_color', true ) ?: '#ffffff';
            $btn          = get_post_meta( $post_id, '_wc_st_btn_color', true ) ?: '#25D366';
            $btn_txt      = '#ffffff';
            $cols         = get_post_meta( $post_id, '_wc_st_columns', true ) ?: '2';
            $label_c      = get_post_meta( $post_id, '_wc_st_label_color', true ) ?: '#4a5568';
            $field_bg     = get_post_meta( $post_id, '_wc_st_field_bg', true ) ?: '#f8fafc';
            $f_border     = get_post_meta( $post_id, '_wc_st_field_border_color', true ) ?: '#e2e8f0';
            $f_radius     = get_post_meta( $post_id, '_wc_st_field_radius', true ) ?: '12';
            $b_radius     = get_post_meta( $post_id, '_wc_st_btn_radius', true ) ?: '12';
            $ph_color     = get_post_meta( $post_id, '_wc_st_ph_color', true ) ?: '#a0aec0';
            $success_c    = get_post_meta( $post_id, '_wc_st_success_color', true ) ?: '#2e7d32';

            if ( ! $form_id || ! $contact_id ) return '';

            $fields = get_post_meta( $form_id, '_whatschat_form_fields', true ) ?: array();
            $form_settings = whatschat_get_settings();
            
            $privacy_link = '';
            if ( ( $form_settings['box']['privacy_mode'] ?? 'page' ) === 'page' && ! empty( $form_settings['box']['privacy_page_id'] ) ) {
                $privacy_link = get_permalink( $form_settings['box']['privacy_page_id'] );
            } elseif ( ( $form_settings['box']['privacy_mode'] ?? 'page' ) === 'url' && ! empty( $form_settings['box']['privacy_url'] ) ) {
                $privacy_link = $form_settings['box']['privacy_url'];
            }

            ob_start();
            ?>
            <div class="whatschat-standalone-form-wrapper whatschat-layout-<?php echo esc_attr($layout); ?>" 
                style="background: <?php echo esc_attr($bg); ?>; 
                       --wc-grid-cols: <?php echo esc_attr($cols); ?>;
                       --wc-st-label: <?php echo esc_attr($label_c); ?>;
                       --wc-st-f-bg: <?php echo esc_attr($field_bg); ?>;
                       --wc-st-f-border: <?php echo esc_attr($f_border); ?>;
                       --wc-st-f-radius: <?php echo esc_attr($f_radius); ?>px;
                       --wc-st-b-radius: <?php echo esc_attr($b_radius); ?>px;
                       --wc-st-ph: <?php echo esc_attr($ph_color); ?>;
                       --wc-st-success: <?php echo esc_attr($success_c); ?>;">
                
                <form id="whatschat-form" class="whatschat-form">
                    <input type="hidden" name="contact_id" value="<?php echo esc_attr($contact_id); ?>">
                    <input type="hidden" name="st_form_id" value="<?php echo esc_attr($post_id); ?>">
                    <input type="text" name="whatschat_hp" value="" style="display:none !important;" tabindex="-1" autocomplete="off">
                    
                    <div class="whatschat-form-fields-container">
                        <?php foreach ( $fields as $field ) : ?>
                            <div class="whatschat-form-group">
                                <?php if ( !empty($field['show_label']) ) : ?>
                                    <label><?php echo esc_html($field['label']); ?><?php echo !empty($field['required']) ? ' *' : ''; ?></label>
                                <?php endif; ?>

                                <?php 
                                $f_id = esc_attr($field['id']);
                                $req  = !empty($field['required']) ? 'required' : '';
                                $ph   = esc_attr($field['placeholder']);
                                $type = $field['type'];
                                $opts = isset($field['options']) ? explode(',', $field['options']) : array();

                                if ( $type === 'textarea' ) : ?>
                                    <textarea name="fields[<?php echo $f_id; ?>]" placeholder="<?php echo $ph; ?>" <?php echo $req; ?>></textarea>
                                <?php elseif ( $type === 'select' ) : ?>
                                    <select name="fields[<?php echo $f_id; ?>]" <?php echo $req; ?> class="whatschat-input">
                                        <option value=""><?php echo $ph; ?></option>
                                        <?php foreach($opts as $o) echo '<option value="'.trim($o).'">'.trim($o).'</option>'; ?>
                                    </select>
                                <?php elseif ( $type === 'radio' ) : ?>
                                    <div class="whatschat-radio-group">
                                        <?php foreach($opts as $o) echo '<label class="whatschat-radio-item"><input type="radio" name="fields['.$f_id.']" value="'.trim($o).'" '.$req.'> '.trim($o).'</label>'; ?>
                                    </div>
                                <?php elseif ( $type === 'checkbox' ) : ?>
                                    <div class="whatschat-checkbox-group">
                                        <?php foreach($opts as $o) echo '<label class="whatschat-checkbox-item"><input type="checkbox" name="fields['.$f_id.'][]" value="'.trim($o).'"> '.trim($o).'</label>'; ?>
                                    </div>
                                <?php else : ?>
                                    <input type="<?php echo ($type === 'whatsapp' ? 'tel' : $type); ?>" name="fields[<?php echo $f_id; ?>]" placeholder="<?php echo $ph; ?>" <?php echo $req; ?>>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <?php if ( ! empty( $form_settings['box']['gdpr_enabled'] ) ) : ?>
                            <div class="whatschat-form-group gdpr-field">
                                <label class="whatschat-policy-label">
                                    <input type="checkbox" name="gdpr_accept" value="1"> <?php _e('Li e concordo com a','whatschat'); ?> <a href="<?php echo esc_url( $privacy_link ); ?>" target="_blank">Política</a>.
                                </label>
                            </div>
                        <?php endif; ?>

                        <div class="whatschat-btn-group">
                            <input type="hidden" name="current_url" value="<?php echo esc_url( whatschat_get_current_url() ); ?>">
                            <input type="hidden" name="current_title" value="<?php echo esc_attr( wp_get_document_title() ); ?>">
                            <button type="submit" class="whatschat-submit" style="background: <?php echo esc_attr($btn); ?>; color: <?php echo esc_attr($btn_txt); ?>;">
                                <i class="ri-whatsapp-line"></i> <span><?php echo esc_html( $form_settings['box']['send_label'] ); ?></span>
                            </button>
                        </div>
                    </div>
                    <div id="whatschat-response" class="whatschat-response"></div>
                </form>
            </div>
            <?php
            return ob_get_clean();
        }
	}
}