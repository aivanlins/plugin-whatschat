<?php
/**
 * ARQUIVO: class-whatschat-forms.php
 * FUNÇÃO: Gestão de Estrutura de Campos (Leads) com Designer FIEL ao Print 4
 * VERSÃO: 3.50 (Legacy Master Restoration)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Forms {

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ), 5 );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_whatschat_form', array( $this, 'save_meta' ) );
		add_filter( 'manage_whatschat_form_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_whatschat_form_posts_custom_column', array( $this, 'column_content' ), 10, 2 );

		// Hook para corrigir título redundante "Editar Post"
		add_filter( 'enter_title_here', array( $this, 'change_title_placeholder' ) );

		// UI header + wrapper
		add_action( 'all_admin_notices', array( $this, 'render_admin_header' ) );
        
        // CSS In-page para garantir a limpeza do UI quebrando o "Editar post"
        add_action('admin_head', array($this, 'lead_forms_custom_css'));
	}

    public function lead_forms_custom_css() {
        $screen = get_current_screen();
        if (!$screen || 'whatschat_form' !== $screen->post_type) return;
        ?>
        <style>
            /* Esconde o título H1 nativo (Editar post) e o botão adicionar ao lado para não confundir */
            .post-type-whatschat_form .wp-heading-inline,
            .post-type-whatschat_form .page-title-action { display: none !important; }
            /* Ajuste de espaçamento para metabox nativa sumir a estrutura e brilhar o WhatsChat-Card */
            #whatschat_form_details .postbox-header, #whatschat_form_lower_details .postbox-header { display: none !important; }
            #whatschat_form_details, #whatschat_form_lower_details { background: transparent !important; border: 0 !important; box-shadow: none !important; margin-top: -20px !important;}
            #whatschat_form_details .inside, #whatschat_form_lower_details .inside { padding: 0 !important; }
        </style>
        <?php
    }

	public function register_post_type() {
		register_post_type('whatschat_form', array(
				'labels' => array( 'name' => 'Estrutura de Campos', 'singular_name' => 'Estrutura', 'edit_item' => 'Editar Estrutura de Lead', 'add_new' =>'Adicionar nova' ),
				'public' => false, 'show_ui' => true, 'show_in_menu' =>'whatschat', 'supports' =>array('title'), 'menu_icon' => 'dashicons-feedback',
		));
	}

    public function change_title_placeholder( $title ) {
        $screen = get_current_screen();
        if ( 'whatschat_form' === $screen->post_type ) $title = 'De um nome para esta estrutura (Ex: Formulário de Contato)';
        return $title;
    }

	protected function is_forms_screen() { $screen = get_current_screen(); return ($screen && 'whatschat_form' === $screen->post_type && in_array($screen->base, array('edit','post'))); }

	public function render_admin_header() {
		if ( ! $this->is_forms_screen() ) return;
		echo '<div class="whatschat-admin"><div class="whatschat-header"><h1>WhatsChat</h1><p>Crie ou edite uma estrutura de campos do WhatsChat.</p></div></div>';
	}

	public function add_meta_boxes() {
		add_meta_box('whatschat_form_details', 'Top Card', array($this, 'render_top_meta_box'), 'whatschat_form', 'normal', 'high');
        add_meta_box('whatschat_form_lower_details', 'Bottom Card', array($this, 'render_lower_meta_box'), 'whatschat_form', 'normal', 'high');
	}

	public function render_top_meta_box( $post ) {
		wp_nonce_field( 'whatschat_form_save', 'whatschat_form_nonce' );
		$fields = get_post_meta( $post->ID, '_whatschat_form_fields', true ) ?: array();
		$is_pro_fields = whatschat_has_feature( 'form_fields_pro' );
		?>
		<div class="whatschat-card">
            <div class="whatschat-card-header"><h2>Campos da Estrutura</h2></div>
            <div class="whatschat-field-row">
                <label>Gerenciar Campos</label>
                <div>
                    <div id="whatschat-form-fields-repeater" class="whatschat-accordion-list">
                        <?php foreach ( (array)$fields as $idx => $f ) : ?>
                            <div class="whatschat-accordion-item <?php echo 0 === $idx ? 'active' : ''; ?>">
                                <button type="button" class="whatschat-accordion-trigger">
                                    <span><?php echo ($idx+1).'. '.(esc_html($f['label'])?:'Nome'); ?></span>
                                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                                </button>
                                <div class="whatschat-accordion-content">
                                    <div class="whatschat-field-grid">
                                        <div><label>ID*</label><input type="text" name="whatschat_form_fields[<?php echo $idx;?>][id]" value="<?php echo esc_attr($f['id']); ?>"><br><small>Identificador único (ex: text_1)</small></div>
                                        <div><label>Tipo de campo</label>
                                            <select name="whatschat_form_fields[<?php echo $idx;?>][type]" class="whatschat-field-type">
                                                <option value="text" <?php selected($f['type'],'text');?>>Texto</option>
                                                <option value="email" <?php selected($f['type'],'email');?>>E-mail</option>
                                                <option value="textarea" <?php selected($f['type'],'textarea');?>>Textarea</option>
                                                <option value="whatsapp" <?php selected($f['type'],'whatsapp');?>>WhatsApp (PRO)</option>
                                                <option value="select" <?php selected($f['type'],'select');?>>Seleção (PRO)</option>
                                                <option value="radio" <?php selected($f['type'],'radio');?>>Estilo Rádio (PRO)</option>
                                                <option value="checkbox" <?php selected($f['type'],'checkbox');?>>Estilo Checkbox (PRO)</option>
                                            </select>
                                        </div>
                                        <div><label>Label *</label><input type="text" name="whatschat_form_fields[<?php echo $idx;?>][label]" value="<?php echo esc_attr($f['label']); ?>"></div>
                                        <div><label>Placeholder</label><input type="text" name="whatschat_form_fields[<?php echo $idx;?>][placeholder]" value="<?php echo esc_attr($f['placeholder']); ?>"></div>
                                        
                                        <div class="whatschat-field-options-row" style="grid-column: span 2; <?php echo in_array($f['type'] ?? '', array('select','radio','checkbox')) ? '' : 'display:none;'; ?>">
                                            <label>Opções (vírgula)</label>
                                            <input type="text" name="whatschat_form_fields[<?php echo $idx; ?>][options]" value="<?php echo esc_attr($f['options'] ?? ''); ?>">
                                        </div>

                                        <div><label>Validação</label><input type="text" name="whatschat_form_fields[<?php echo $idx; ?>][validation_message]" value="<?php echo esc_attr($f['validation_message']);?>"></div>
                                        <div style="padding-top:1.5rem;">
                                            <input type="checkbox" name="whatschat_form_fields[<?php echo $idx;?>][required]" <?php checked(!empty($f['required'])); ?>> Obrigátoria
                                            <input type="checkbox" name="whatschat_form_fields[<?php echo $idx;?>][show_label]" <?php checked(!empty($f['show_label'])); ?>> Exibir Label
                                        </div>
                                    </div>
                                    <p style="margin-top:20px;"><button type="button" class="button whatschat-remove-form-field">Remover campo</button></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" id="whatschat-add-form-field" class="button" style="margin-top:15px;" <?php disabled(!$is_pro_fields);?>>Adicionar novo</button>
                </div>
            </div>
		</div>
		<?php
	}

    public function render_lower_meta_box($post) {
        $template = get_post_meta($post->ID, '_whatschat_form_template', true);
        $save_leads = get_post_meta($post->ID, '_whatschat_form_save_leads', true);
        $off_msg = get_post_meta($post->ID, '_whatschat_form_offline_message', true);
        ?>
        <div class="whatschat-card">
            <div class="whatschat-card-header">
					<h2><?php esc_html_e( 'Modelo de mensagem', 'whatschat' ); ?></h2>
				</div>

				<div class="whatschat-field-row">
					<label><?php esc_html_e( 'Modelo de mensagem do formulário', 'whatschat' ); ?></label>
					<div>
						<textarea name="whatschat_form_template" rows="10" class="whatschat-textarea"><?php
							echo esc_textarea(
								$template ? $template : __( "Olá!\n{form_fields}\n\nPágina atual: {currentURL}\nData: {date}", 'whatschat' )
							);
						?></textarea>
						
						<div class="whatschat-tags-legend">
							<h4><?php _e('Tags disponíveis para o modelo:','whatschat'); ?></h4>
							<div class="whatschat-tags-grid">
								<span class="whatschat-tag-item">{form_fields}</span>
								<span class="whatschat-tag-item">{siteTitle}</span>
								<span class="whatschat-tag-item">{currentURL}</span>
								<span class="whatschat-tag-item">{currentTitle}</span>
								<span class="whatschat-tag-item">{date}</span>
								<span class="whatschat-tag-item">{ip}</span>
								<span class="whatschat-tag-item">{productName}</span>
								<span class="whatschat-tag-item">{productPrice}</span>
								<span class="whatschat-tag-item">{PRODUCT_START}...{PRODUCT_END}</span>
							</div>
							<p class="description" style="margin-top:10px;">
								<?php _e('Você também pode usar o ID do campo como tag: {text_1}, {email_2}, etc.','whatschat'); ?>
							</p>
						</div>
					</div>
				</div>
            
            <div class="whatschat-field-row">
               <label>Escritura de Leads</label>
               <div>
                  <input type="checkbox" name="whatschat_form_save_leads" value="1" <?php checked($save_leads, '1'); ?>> <span style="font-weight:700;">Ativar</span>
               </div>
            </div>

            <div class="whatschat-field-row">
                <label>Expediente Offline</label>
                <div>
                   <input type="text" name="whatschat_form_offline_message" class="whatschat-input" value="<?php echo esc_attr($off_msg); ?>">
                </div>
            </div>
        </div>
        <?php
    }

	public function save_meta( $post_id ) {
		if ( ! isset( $_POST['whatschat_form_nonce'] ) || ! wp_verify_nonce( $_POST['whatschat_form_nonce'] , 'whatschat_form_save' ) ) return;
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;

		$fields = array();
		if ( isset( $_POST['whatschat_form_fields'] ) && is_array( $_POST['whatschat_form_fields'] ) ) {
			foreach ( $_POST['whatschat_form_fields'] as $f ) {
				if ( empty( $f['id'] ) || empty( $f['label'] ) ) continue;
				$fields[] = array(
					'id'    => sanitize_text_field( $f['id'] ),
					'type'  => sanitize_text_field( $f['type'] ),
					'label' => sanitize_text_field( $f['label'] ),
					'placeholder'        => sanitize_text_field( $f['placeholder'] ),
					'required'           => isset( $f['required'] ) ? 1 : 0,
					'show_label'         => isset( $f['show_label'] ) ? 1 : 0,
					'validation_message' => sanitize_text_field( $f['validation_message'] ),
                    'options'            => sanitize_text_field( $f['options'] ?? '' ),
				);
			}
		}
		update_post_meta( $post_id, '_whatschat_form_fields', $fields );
		update_post_meta( $post_id, '_whatschat_form_template', wp_unslash( $_POST['whatschat_form_template'] ) );
		update_post_meta( $post_id, '_whatschat_form_save_leads', isset( $_POST['whatschat_form_save_leads'] ) ? '1' : '0' );
		update_post_meta( $post_id, '_whatschat_form_offline_message', sanitize_text_field( $_POST['whatschat_form_offline_message'] ) );
	}

    // LIST VIEW Columns:
	public function columns( $columns ) { return array( 'cb' =>$columns['cb'],'title' =>'Estrutura','count'=>'Itens','leads'=>'AutoSave','date'=>$columns['date']); }
	public function column_content( $column, $post_id ) {
		if('count'===$column) echo count((array)get_post_meta($post_id,'_whatschat_form_fields',true));
		if('leads'===$column) echo '1'===get_post_meta($post_id,'_whatschat_form_save_leads',true)?'On':'Off';
	}
}