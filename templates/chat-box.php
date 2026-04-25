<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings = whatschat_get_settings();
$general  = $settings['general'] ?? array();
$box      = $settings['box'] ?? array();
$button   = $settings['button'] ?? array();
$regions_config = $settings['regions'] ?? array();

$selected_contact_ids  = array_map( 'absint', $general['selected_contact_ids'] ?? array() );
$show_offline_contacts = ! empty( $general['show_offline_contacts'] );

$user_region = isset($_COOKIE['whatschat_selected_region']) ? sanitize_key($_COOKIE['whatschat_selected_region']) : '';

$args = array(
	'post_type'   => 'whatschat_contact',
	'post_status' => 'publish',
	'numberposts' => -1,
    'no_found_rows' => true,
	'orderby'     => array(
		'menu_order' => 'ASC',
		'title'      => 'ASC',
	),
	'order'       => 'ASC',
);

if ( ! empty( $selected_contact_ids ) ) {
	$args['post__in'] = $selected_contact_ids;
}

$raw_contacts = get_posts( $args );
$contacts     = array();

if ( ! empty( $selected_contact_ids ) ) {
	foreach ( $selected_contact_ids as $selected_id ) {
		foreach ( $raw_contacts as $contact ) {
			if ( (int) $contact->ID === (int) $selected_id ) {
				if ( whatschat_has_feature('region_selection') && !empty($regions_config['enabled']) && !empty($user_region) ) {
					$contact_regions = (array) get_post_meta($contact->ID, '_whatschat_contact_regions', true);
					if ( !empty($contact_regions) && !in_array($user_region, $contact_regions) ) {
						continue;
					}
				}
				$status = whatschat_get_contact_status( $contact->ID );
				if ( ! $show_offline_contacts && 'offline' === $status ) continue;
				$form_id = absint( get_post_meta( $contact->ID, '_whatschat_contact_form_id', true ) );
				if ( ! $form_id ) continue;
				$contacts[] = $contact;
			}
		}
	}
} else {
	foreach ( $raw_contacts as $contact ) {
		if ( whatschat_has_feature('region_selection') && !empty($regions_config['enabled']) && !empty($user_region) ) {
			$contact_regions = (array) get_post_meta($contact->ID, '_whatschat_contact_regions', true);
			if ( !empty($contact_regions) && !in_array($user_region, $contact_regions) ) {
				continue;
			}
		}
		$status = whatschat_get_contact_status( $contact->ID );
		if ( ! $show_offline_contacts && 'offline' === $status ) continue;
		$form_id = absint( get_post_meta( $contact->ID, '_whatschat_contact_form_id', true ) );
		if ( ! $form_id ) continue;
		$contacts[] = $contact;
	}
}

$contacts_count     = count( $contacts );
$is_plural          = $contacts_count > 1;
$header_title = $is_plural ? ($general['header_title_plural'] ?? 'Inicie uma conversa') : ($general['header_title_singular'] ?? 'Inicie uma conversa');
$header_text  = $is_plural ? ($general['header_text_plural'] ?? 'Olá! Clique em um contato') : ($general['header_text_singular'] ?? 'Olá! Clique no contato');
$header_note  = $is_plural ? ($general['header_note_plural'] ?? '') : ($general['header_note_singular'] ?? '');

$privacy_link = '';
if ( ( $box['privacy_mode'] ?? 'page' ) === 'page' && ! empty( $box['privacy_page_id'] ) ) {
	$privacy_link = get_permalink( $box['privacy_page_id'] );
} elseif ( ( $box['privacy_mode'] ?? 'page' ) === 'url' && ! empty( $box['privacy_url'] ) ) {
	$privacy_link = $box['privacy_url'];
}

$side       = ( ( $button['position_side'] ?? 'right' ) === 'left' ) ? 'left' : 'right';
$box_style  = $side . ':' . absint( $button['offset_x'] ?? 20 ) . 'px;';
$box_style .= 'bottom:' . ( absint( $button['offset_y'] ?? 20 ) + 75 ) . 'px;';
$box_style .= '--whatschat-primary:' . esc_attr( $button['primary_color'] ?? '#25D366' ) . ';';
$box_style .= '--whatschat-secondary:' . esc_attr( $button['secondary_color'] ?? '#ffffff' ) . ';';
?>
<div id="whatschat-box" class="whatschat-box" style="display:none;<?php echo esc_attr( $box_style ); ?>">
	<div class="whatschat-box-header whatschat-box-header-main">
		<div class="whatschat-header-main-icon"><i class="ri-whatsapp-line"></i></div>
		<div class="whatschat-header-main-text">
			<strong><?php echo esc_html( $header_title ); ?></strong>
			<span id="whatschat-header-subtext"><?php echo esc_html( $header_text ); ?></span>
		</div>
	</div>

	<div class="whatschat-box-content">
		<div class="whatschat-contacts-list" id="whatschat-contacts-list">
			<p class="whatschat-contacts-note"><?php echo esc_html( $header_note ); ?></p>

			<?php if ( ! empty( $contacts ) ) : foreach ( $contacts as $contact ) : ?>
				<?php
				$contact_id   = $contact->ID;
				$legend       = get_post_meta( $contact_id, '_whatschat_contact_legend', true );
				$display_type = get_post_meta( $contact_id, '_whatschat_contact_display_type', true );
				$photo        = get_post_meta( $contact_id, '_whatschat_contact_photo', true );
				$form_id      = absint( get_post_meta( $contact_id, '_whatschat_contact_form_id', true ) );
				$status       = whatschat_get_contact_status( $contact_id );
				$fields       = get_post_meta( $form_id, '_whatschat_form_fields', true ) ?: array();
				?>
				<div class="whatschat-contact-card" data-contact-id="<?php echo esc_attr( $contact_id ); ?>">
					<div class="whatschat-contact-avatar">
						<?php if ( 'custom' === $display_type && ! empty( $photo ) ) : ?>
							<img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $contact->post_title ); ?>">
						<?php else : ?>
							<div class="whatschat-contact-avatar-default"><i class="ri-whatsapp-line"></i></div>
						<?php endif; ?>
					</div>
					<div class="whatschat-contact-info">
						<strong><?php echo esc_html( $contact->post_title ); ?></strong>
						<span><?php echo esc_html( $legend ); ?></span>
					</div>
					<div class="whatschat-contact-status">
						<span class="whatschat-status-dot <?php echo esc_attr( $status ); ?>"></span>
						<small class="whatschat-status-text"><?php echo 'online' === $status ? 'Online' : 'Offline'; ?></small>
					</div>
					<div class="whatschat-contact-form-data" style="display:none;">
						<input type="hidden" class="whatschat-contact-form-id" value="<?php echo esc_attr( $form_id ); ?>">
						<?php foreach ( $fields as $field ) : ?>
                            <!-- INJEÇÃO: Adicionado data-options para suportar novos campos (Versão 2.6.1) -->
							<div class="whatschat-field-config" 
                                data-id="<?php echo esc_attr($field['id']); ?>" 
                                data-type="<?php echo esc_attr($field['type']); ?>" 
                                data-label="<?php echo esc_attr($field['label']); ?>" 
                                data-placeholder="<?php echo esc_attr($field['placeholder']); ?>" 
                                data-required="<?php echo esc_attr($field['required']); ?>" 
                                data-show-label="<?php echo esc_attr($field['show_label']); ?>"
                                data-options="<?php echo esc_attr(isset($field['options']) ? $field['options'] : ''); ?>"></div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; else : ?>
				<p class="whatschat-empty-message"><?php _e('Nenhum contato disponível para sua região.','whatschat'); ?></p>
			<?php endif; ?>
		</div>

		<div class="whatschat-dynamic-form-area" id="whatschat-dynamic-form-area" style="display:none;">
			<div class="whatschat-dynamic-form-header">
				<button type="button" id="whatschat-back-to-contacts" class="whatschat-back-button"><i class="ri-arrow-left-line"></i></button>
				<div class="whatschat-dynamic-contact-title"></div>
			</div>
			<form id="whatschat-form" class="whatschat-form">
				<input type="hidden" name="contact_id" id="whatschat-selected-contact-id" value="">
				<input type="text" name="whatschat_hp" value="" style="display:none !important; position:absolute; left:-9999px;" tabindex="-1" autocomplete="off" aria-hidden="true">
				<div class="whatschat-form-scroll" id="whatschat-dynamic-fields"></div>
				<?php if ( ! empty( $box['gdpr_enabled'] ) ) : ?>
					<div class="whatschat-form-group">
						<label class="whatschat-policy-label">
							<input type="checkbox" name="gdpr_accept" value="1"> <?php _e('Li e concordo com a','whatschat'); ?> <a href="<?php echo esc_url( $privacy_link ); ?>" target="_blank">Política de Privacidade</a>.
						</label>
					</div>
				<?php endif; ?>
				<input type="hidden" name="current_url" value="<?php echo esc_url( whatschat_get_current_url() ); ?>">
				<input type="hidden" name="current_title" value="<?php echo esc_attr( wp_get_document_title() ); ?>">
				<button type="submit" class="whatschat-submit"><i class="ri-whatsapp-line"></i> <span><?php echo esc_html( $box['send_label'] ); ?></span></button>
				<div id="whatschat-response" class="whatschat-response"></div>
			</form>
		</div>
	</div>
</div>