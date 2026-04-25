<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Availability {

	public static function is_contact_available( $contact_id ) {
		return 'online' === whatschat_get_contact_status( $contact_id );
	}
}