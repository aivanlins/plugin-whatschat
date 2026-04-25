<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CLASSE: WhatsChat_Elements
 * FUNÇÃO: Gerencimaneto Enterprise de Botões e Links Rápidos via Shortcode.
 * VERSÃO: 1.0.1 (Core v2.8.0)
 * AJUSTE: Nomes de variáveis PHP higienizados (Remoção de hifens impeditivos).
 */
class WhatsChat_Elements {

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_whatschat_element', array( $this, 'save_meta' ) );
		
		// Rastreio de cliques e Redirect Log (Independe de JavaScript)
		add_action( 'template_redirect', array( $this, 'handle_tracking_redirect' ) );
		
		add_shortcode( 'whatschat_element', array( $this, 'render_shortcode' ) );

		add_filter( 'manage_whatschat_element_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_whatschat_element_posts_custom_column', array( $this, 'column_content' ), 10, 2 );

		// Estética Administrativa Corporativa (Wrappers WhatsChat)
		add_action( 'all_admin_notices', array( $this, 'render_admin_header' ) );
		add_action( 'admin_footer', array( $this, 'close_admin_wrapper' ) );
	}

	public function register_post_type() {
		register_post_type( 'whatschat_element', array(
			'labels' => array(
				'name'               => __( 'Botões e Links Rap.', 'whatschat' ),
				'singular_name'      => __( 'Elemento WhatsApp', 'whatschat' ),
				'menu_name'          => __( 'Botões/Links Curtos', 'whatschat' ),
				'add_new'            => __( 'Criar Novo Link/Botão', 'whatschat' ),
                'add_new_item'       => __( 'Configurar novo elemento WhatsApp', 'whatschat' ),
                'edit_item'          => __( 'Editar Elemento de WhatsApp', 'whatschat' ),
                'not_found'          => __( 'Nenhum atalho criado.', 'whatschat' ),
			),
			'public'    => false,
			'show_ui'   => true,
			'show_in_menu' => 'whatschat',
			'supports'  => array( 'title' ),
			'menu_icon' => 'dashicons-admin-links',
		));
	}

	protected function is_element_screen() {
		$screen = get_current_screen();
		return ($screen && 'whatschat_element' === $screen->post_type);
	}

	public function render_admin_header() {
		if ( ! $this->is_element_screen() ) return;
		echo '<div class="whatschat-admin"><div class="whatschat-header"><h1>WhatsChat</h1><p>' . __('Gerencie elementos visuais individuais para conversas diretas.', 'whatschat') . ' <span class="wc-pro-badge">Atalhos</span></p></div></div>';
		echo '<div class="whatschat-admin">';
	}

	public function close_admin_wrapper() {
		if ( ! $this->is_element_screen() ) return;
		echo '</div>'; // Fecha whatschat-admin
	}

	public function register_meta_boxes() {
		add_meta_box( 
            'wc_element_config', 
            __('Personalização de Visual e Mensagem', 'whatschat'), 
            array($this, 'render_meta_box'), 
            'whatschat_element', 
            'normal', 
            'high' 
        );
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( 'wc_element_save_nonce', 'wc_el_nonce' );
		
		$settings = get_post_meta( $post->ID, '_wc_el_settings', true ) ?: array();
		$contacts = get_posts( array('post_type' => 'whatschat_contact', 'post_status' => 'publish', 'posts_per_page' => -1) );
		
		// Defaults (v2.8.1 Fix Variables)
		$el_type          = $settings['type'] ?? 'link';
        $contact_id       = $settings['contact_id'] ?? '';
        $custom_message    = $settings['custom_message'] ?? '';
		$font_size         = $settings['font_size'] ?? '16';
		$style_bold        = isset($settings['bold']) ? $settings['bold'] : 0;
		$style_italic      = isset($settings['italic']) ? $settings['italic'] : 0;
        $style_underline   = isset($settings['underline']) ? $settings['underline'] : 0;
        $color             = $settings['color'] ?? ($el_type === 'button' ? '#ffffff' : '#2d3748');
        $color_hover       = $settings['color_hover'] ?? '#25D366';
        $bg_color          = $settings['bg_color'] ?? '#25D366';
        $bg_color_hover    = $settings['bg_color_hover'] ?? '#1bbf5c';
        $border_radius     = $settings['border_radius'] ?? '8';
        $border_size       = $settings['border_size'] ?? '0';
        $border_color      = $settings['border_color'] ?? '#000000';
        $custom_css        = $settings['custom_css'] ?? '';
        $label_btn         = $settings['label_btn'] ?? 'Falar no WhatsApp';

		?>
		<div class="whatschat-admin-post-ui">
			<div class="whatschat-card">
                <div class="whatschat-card-header">
				    <h2>1. Regras de Disparo</h2>
                </div>
                <div class="whatschat-field-row">
                    <label>Tipo do Item</label>
                    <div>
                        <select name="el_settings[type]" id="wc-el-type" class="whatschat-input">
                            <option value="link" <?php selected($el_type, 'link'); ?>>Hiperlink de Texto Escrito</option>
                            <option value="button" <?php selected($el_type, 'button'); ?>>Botão com Estilização Individual</option>
                        </select>
                    </div>
                </div>

                <div class="whatschat-field-row">
                     <label>Texto Visível</label>
                     <div>
                        <input type="text" name="el_settings[label_btn]" value="<?php echo esc_attr($label_btn); ?>" placeholder="Clique aqui para falar conosco" class="whatschat-input">
                     </div>
                </div>

                <div class="whatschat-field-row">
					<label>Destino de Recebimento</label>
					<div>
						<select name="el_settings[contact_id]" class="whatschat-input" required>
							<option value=""><?php _e('-- Selecionar integrante da equipe --', 'whatschat'); ?></option>
							<?php foreach($contacts as $c): ?>
                                <option value="<?php echo $c->ID; ?>" <?php selected($contact_id, $c->ID); ?>>
                                    <?php echo esc_html($c->post_title); ?> (<?php echo esc_html(get_post_meta($c->ID, '_whatschat_contact_number', true)); ?>)
                                </option>
                            <?php endforeach; ?>
						</select>
					</div>
				</div>

                <div class="whatschat-field-row">
                    <label>Script de Mensagem</label>
                    <div>
                        <textarea name="el_settings[custom_message]" class="whatschat-textarea" style="min-height:80px;" placeholder="Ex: Olá {siteTitle}, estou vindo através do texto central e gostaria de..."><?php echo esc_textarea($custom_message); ?></textarea>
                        <p class="description">Suporta tags como {currentTitle}, {siteTitle}, etc.</p>
                    </div>
                </div>
            </div>

            <div class="whatschat-card" style="margin-top:24px;">
                <div class="whatschat-card-header">
                    <h2>2. Manual de Estilo Individual</h2>
                </div>
                <div class="whatschat-field-row">
                    <label>Ajuste de Tipografia</label>
                     <div style="display:flex; align-items:center; gap:20px; flex-wrap:wrap;">
                        <span style="font-size:12px;">TAM. FONTE:<br>
                            <input type="number" name="el_settings[font_size]" value="<?php echo esc_attr($font_size); ?>" style="width:70px;"> px
                        </span>
                        <span><input type="checkbox" name="el_settings[bold]" value="1" <?php checked($style_bold, 1); ?>> Negrito</span>
                        <span><input type="checkbox" name="el_settings[italic]" value="1" <?php checked($style_italic, 1); ?>> Itálico</span>
                        <span><input type="checkbox" name="el_settings[underline]" value="1" <?php checked($style_underline, 1); ?>> Sublinhado</span>
                     </div>
                </div>

                <div class="whatschat-field-row">
                    <label>Grid de Cores</label>
                    <div class="wc-st-color-grid">
                        <div class="wc-st-color-item"><label>Padr./Fonte</label><input type="color" name="el_settings[color]" value="<?php echo $color; ?>"></div>
                        <div class="wc-st-color-item"><label>Pointer (T)</label><input type="color" name="el_settings[color_hover]" value="<?php echo $color_hover; ?>"></div>
                        
                        <div class="wc-el-only-button"><div class="wc-st-color-item"><label>Fundo BTN</label><input type="color" name="el_settings[bg_color]" value="<?php echo $bg_color; ?>"></div></div>
                        <div class="wc-el-only-button"><div class="wc-st-color-item"><label>Hover BTN</label><input type="color" name="el_settings[bg_color_hover]" value="<?php echo $bg_color_hover; ?>"></div></div>
                    </div>
                </div>

                <div class="wc-el-only-button">
                    <div class="whatschat-field-row">
                        <label>Formas do Botão</label>
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:30px;">
                            <div><label style="font-size:11px;">Arredondament (px)</label><input type="number" name="el_settings[border_radius]" value="<?php echo $border_radius; ?>" class="whatschat-input"></div>
                            <div><label style="font-size:11px;">Linha de Borda (px)</label><input type="number" name="el_settings[border_size]" value="<?php echo $border_size; ?>" class="whatschat-input"></div>
                        </div>
                    </div>
                </div>

                <div class="whatschat-field-row">
				    <label>Injeção Segura de Style</label>
                    <div><textarea name="el_settings[custom_css]" class="whatschat-textarea" style="font-family:monospace; min-height:80px;"><?php echo esc_html($custom_css); ?></textarea></div>
                </div>
            </div>

            <?php if($post->post_status === 'publish'): ?>
                <div style="background: #f1fdf9; border: 1px solid #10b981; color:#064e3b; padding: 18px; border-radius: 12px; margin-top: 30px; text-align: center;">
					<p style="margin:0 0 10px; font-weight:700;">Identificador de Shortcode:</p>
					<code style="display:block; background:#fff; padding:15px; border:1px solid #d1fae5; font-size:18px; color:#10b981; font-weight:800; cursor:pointer;" onclick="this.textContent = 'COPIADO!'; setTimeout(() => { window.location.reload(); }, 1000); alert('Elemento copiado.');">
                        [whatschat_element id="<?php echo $post->ID; ?>"]
                    </code>
				</div>
            <?php endif; ?>

            <script>
            jQuery(document).ready(function($){
                function toggleInputsBy(){
                    var val = $('#wc-el-type').val();
                    if(val === 'button') $('.wc-el-only-button').slideDown(300);
                    else $('.wc-el-only-button').hide(200);
                }
                $(document).on('change', '#wc-el-type', toggleInputsBy);
                toggleInputsBy();
            });
            </script>
		</div>
		<?php
	}

	public function save_meta( $post_id ) {
		if ( !isset($_POST['wc_el_nonce']) || !wp_verify_nonce($_POST['wc_el_nonce'], 'wc_element_save_nonce') ) return;
		if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
		
		$settings = array_map( 'sanitize_text_field', (array)$_POST['el_settings'] );
        if(isset($_POST['el_settings']['custom_css'])) {
            $settings['custom_css'] = wp_unslash($_POST['el_settings']['custom_css']);
        }
        
        // Garante que booleanos passem como int p/ sanificação
        $style_keys = array('bold', 'italic', 'underline');
        foreach($style_keys as $k) { 
            if(isset($_POST['el_settings'][$k])) $settings[$k] = 1; else $settings[$k] = 0;
        }

		update_post_meta($post_id, '_wc_el_settings', $settings);
	}

	public function columns( $c ) {
        $n = array();
        $n['cb'] = $c['cb'];
        $n['title'] = __('Contexto/Nome', 'whatschat');
        $n['type_el'] = __('Estilo', 'whatschat');
        $n['clicks_val'] = __('Sucesso na Ação', 'whatschat');
        $n['short_render'] = __('Snippet p/ Utilizar', 'whatschat');
        return $n;
    }

    public function column_content( $col, $id ) {
        $meta = get_post_meta($id, '_wc_el_settings', true);
        if('type_el' === $col) {
            $mode = esc_html($meta['type'] ?? 'link');
            echo ($mode === 'button' ? '🔘 Botão Design' : '🔗 Texto Link');
        }
        if('short_render' === $col) {
            echo '<input type="text" readonly value=\'[whatschat_element id="'.$id.'"]\' style="width:100%; height:28px; font-weight:700; background:#f0f7f7; color:#0d7b7e; cursor:pointer;" onclick="this.select();">';
        }
        if('clicks_val' === $col) {
            $tot = (int)get_post_meta($id, '_wc_el_clicks_total', true);
            echo '<strong>'.$tot.' Cliques Analiticos</strong>';
        }
    }

	public function render_shortcode( $atts ) {
		$a = shortcode_atts( array('id' => 0), $atts );
		$id_elem = absint($a['id']);
		if ( ! $id_elem || get_post_type($id_elem) !== 'whatschat_element' ) return '';

		$st = get_post_meta( $id_elem, '_wc_el_settings', true );
		if(!$st) return '';

		$mode_type = $st['type'] ?? 'link';
		$label_render = $st['label_btn'] ?: 'Entre em contato';
		$target_css_id = 'ws-inline-el-' . $id_elem . '-' . wp_rand(10,999);
		$actual_location = get_the_ID() ? get_the_ID() : '0';

		// Fluxo de Log Corporativo (v2.8.0)
		$track_url = add_query_arg( array(
			'wc_track_click' => $id_elem,
			'wcontext'       => $actual_location
		), home_url('/') );

		ob_start();
        ?>
        <style>
/* CLáusula 6: Modificação Isolada - Element Inline Element ID #<?php echo $id_elem; ?> */
.<?php echo $target_css_id; ?> {
    font-size: <?php echo absint($st['font_size']); ?>px;
    color: <?php echo esc_attr($st['color']); ?>;
    font-weight: <?php echo (!empty($st['bold'])) ? '800' : 'normal'; ?>;
    text-decoration: <?php echo (!empty($st['underline'])) ? 'underline' : 'none'; ?>;
    font-style: <?php echo (!empty($st['italic'])) ? 'italic' : 'normal'; ?>;
    display: inline-flex; vertical-align:middle; transition: all 0.25s linear; letter-spacing:0; word-break:keep-all;
}
.<?php echo $target_css_id; ?>:hover { 
    color: <?php echo esc_attr($st['color_hover']); ?> !important; 
    text-decoration: none !important; opacity:0.9;
}
<?php if($mode_type === 'button'): ?>
.<?php echo $target_css_id; ?> {
     background-color: <?php echo esc_attr($st['bg_color']); ?>;
     padding: 10px 24px;
     border-radius: <?php echo absint($st['border_radius']); ?>px;
     border: <?php echo absint($st['border_size']); ?>px solid <?php echo esc_attr($st['border_color']); ?>;
     box-sizing:border-box; cursor: pointer; text-decoration: none; align-items:center; line-height: 1.25;
}
.<?php echo $target_css_id; ?>:hover {
     background-color: <?php echo esc_attr($st['bg_color_hover']); ?> !important;
     transform: scale(1.03); 
     box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}
<?php endif; ?>
<?php echo esc_html($st['custom_css']); ?>
        </style>
        <a href="<?php echo esc_url($track_url); ?>" class="<?php echo $target_css_id; ?>" target="_blank" rel="noopener noreferrer">
             <?php echo esc_html($label_render); ?>
        </a>
        <?php
		return ob_get_clean();
	}

	public function handle_tracking_redirect() {
		if ( !isset($_GET['wc_track_click']) ) return;
		
		$elem_id    = absint($_GET['wc_track_click']);
		$cntxt_post = absint($_GET['wcontext'] ?? 0);
		
		if (!$elem_id) return;

		$settings = get_post_meta($elem_id, '_wc_el_settings', true);
		if (!$settings || empty($settings['contact_id'])) return;

		// Persistência na camada de Inteligência de Leads (Clique Direto Auditável)
		$contact = get_post((int)$settings['contact_id']);
        if(!$contact || 'publish' !== $contact->post_status) return;

		$phone        = whatschat_sanitize_phone(get_post_meta($contact->ID, '_whatschat_contact_number', true));
		$message      = WhatsChat_Message_Builder::build_message($settings['custom_message'] ?? '', array(), array(), array());
		$source_post  = get_post($cntxt_post);
		
		// Auditor Geral Mensurável
		$cur_score = (int)get_post_meta($elem_id, '_wc_el_clicks_total', true);
		update_post_meta($elem_id, '_wc_el_clicks_total', $cur_score + 1);

		WhatsChat_Leads::create_lead( 
			array('Fonte' => 'Clique Master Cortesia', 'Ident.' => get_the_title($elem_id)), 
			$message, 
			array(
				'current_url'   => $cntxt_post ? get_permalink($cntxt_post) : home_url('/'),
				'current_title' => $source_post ? $source_post->post_title : 'Nid Desconhecida / Link Externo',
				'ip'            => whatschat_get_user_ip(),
				'form_id'       => 0
			)
		);

		// Ejeceta p/ App de Chat Enterprise Transitivizado
		$enc_msg = 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
		wp_redirect($enc_msg);
		exit;
	}
}