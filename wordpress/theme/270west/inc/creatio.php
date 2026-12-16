<?php
/**
 * Creatio webhook enrichment.
 *
 * The Gravity Forms Webhooks feeds send each form's fields under the keys the client's original feed
 * used (UsrSource, UsrMedium, UsrTerm, UsrCampaign, Commentary…). Creatio's webhook service only
 * fills a column when the key equals the column code, and lookups only accept the record Id, so the
 * campaign values never reached the lead's Source and Channel. This filter adds, from the entry's
 * utm fields:
 *
 *   LeadSourceId  – Creatio "Lead source" lookup (Google AdWords, Facebook, Google, …)
 *   LeadMediumId  – Creatio "Lead channel" lookup (Web: paid search, Web: social, Email, …)
 *   BpmHref       – the page the form was submitted from (Creatio's landing-page tracking column)
 *
 * plus any extra text columns listed in W270_CREATIO_UTM_COLUMNS (the client's own utm_* columns).
 * Lookup Ids come from the client's Creatio instance (List setup of both lookups, 2026-10-06).
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Lead source lookup Ids (Creatio "Lead sources"). */
function w270_creatio_sources() {
	return [
		'google-ads' => '6177c15b-5439-4c60-ba46-4d2eb201270e', // Google AdWords
		'google'     => 'a417d1e3-2029-4c17-8e15-c6a586d1a9b7', // Google (organic)
		'facebook'   => '532429b9-5324-407a-9c17-d1fdf4c3abc9',
		'linkedin'   => '6c7e2194-0b60-4b1c-a084-20a73d8cb06f',
		'twitter'    => '2c97826d-18ab-4e12-9e91-60a709315444',
		'mailchimp'  => '7ea0f0f3-cc41-4516-8ac8-d25f65b18a03',
		'other'      => 'f5e73b24-bd68-45ba-9ec6-dee40a35c615', // Other source
	];
}

/** Lead channel lookup Ids (Creatio "Lead channels"). Empty entries are not sent until the Id is known. */
function w270_creatio_channels() {
	return [
		'paid-search'      => '', // Web: paid search  (Id still to come from the client)
		'organic-search'   => '', // Web: organic search (Id still to come from the client)
		'social'           => 'fa3f5ad8-56da-4fcf-aa79-7033bdf62178', // Web: social
		'referral'         => 'cd64d8c3-746a-4c73-93ad-09a75ae71501', // Web: referrers
		'direct'           => 'e896a7ac-a6fe-43aa-a2cd-161b0faf65bb', // Web: direct traffic
		'display'          => '7e9f5358-e4ff-4139-a23a-0bfc4a1f1bb5', // Web: other online advertising
		'email'            => 'e95c0d56-e773-4a7c-81d8-148619beebb0', // Email
		'other'            => '22bcd15d-99ac-4ed1-bda9-2cdf7ca566ef', // Other channels
	];
}

/**
 * Text columns that carry the raw utm values, keyed by utm parameter. UtmSourceStr and
 * UtmCampaignStr are the codes behind the lead page's "utm_source" / "utm_campaign" fields
 * (client, 2026-10-06); the medium and term codes follow the same pattern and are harmless if absent.
 */
if ( ! defined( 'W270_CREATIO_UTM_COLUMNS' ) ) {
	define( 'W270_CREATIO_UTM_COLUMNS', [
		'utm_source'   => 'UtmSourceStr',
		'utm_campaign' => 'UtmCampaignStr',
		'utm_medium'   => 'UtmMediumStr',
		'utm_term'     => 'UtmTermStr',
	] );
}

/**
 * "Preferred Method of Communication" on the lead is column Column124, a lookup of its own
 * (client, 2026-10-06). The forms store the Ids of a different lookup (UsrCommsMethod), which
 * Creatio rejected with a foreign-key error, so the choice is translated by its label.
 */
if ( ! defined( 'W270_CREATIO_COMMS_COLUMN' ) ) { define( 'W270_CREATIO_COMMS_COLUMN', 'Column124' ); }
function w270_creatio_comms_methods() {
	return [
		'phone' => 'f36e55ef-7ee6-44ad-a71d-715950b17e22', // Phone Call
		'text'  => 'f834df4c-f6e9-4857-bd40-e50a8b661f76', // Text Message
		'email' => 'ba639459-c066-4616-836f-26491728e957', // Email
	];
}
/**
 * "Province of residence" (feed key UsrColumn114id) is a lookup. The forms' choices were seeded with two
 * mistyped Ids, so Creatio left the province blank on those leads (client's lookup list, 2026-12-16).
 * They are corrected on the way out rather than in the forms: Gravity Forms rejects a select value that
 * is not among its choices, so changing the choices would fail visitors still on a cached page.
 */
function w270_creatio_province_fixes() {
	return [
		'73acb466-1d2b-4505-8bf6-08232904f8b'  => '73acb4b6-1d2b-4505-8bf6-082329048fbb', // Alberta
		'aeddc4e2-eb69-438d-8544-110fb2e868b8' => 'aeddc4a2-eb69-438d-8544-110fb2e868b8', // Saskatchewan
	];
}
/** Creatio's province Id for a province name ("Newfoundland & Labrador", "Québec"…), or '' if it has none. */
function w270_creatio_province_id( $name ) {
	$n   = strtolower( remove_accents( trim( (string) $name ) ) );
	$ids = [
		'alberta'              => '73acb4b6-1d2b-4505-8bf6-082329048fbb',
		'british columbia'     => '7937281c-10ef-4937-b808-62e0fbc6267c',
		'manitoba'             => '83d3b453-98ee-43d3-83fc-b98863ecb86e',
		'new brunswick'        => '53a07ff5-d271-4e56-ac80-3c33f625819c',
		'newfoundland'         => '23731958-8e78-4189-afc4-c0e8f2c3bd8a',
		'nova scotia'          => 'ed9de2c0-f797-456a-a60b-d623c88835a8',
		'ontario'              => 'ec45f653-0630-4ed5-a504-7a387371185a',
		'prince edward island' => '23c3807b-aa37-44f0-84ff-904eae1c4cdb',
		'quebec'               => '995b8afd-55b0-4026-b07c-e18aca3eb6d8',
		'saskatchewan'         => 'aeddc4a2-eb69-438d-8544-110fb2e868b8',
	];
	foreach ( $ids as $key => $id ) { if ( str_starts_with( $n, $key ) ) { return $id; } }
	return '';
}
/** The label of the preferred-method choice the entry holds (the select stores Creatio Ids). */
function w270_creatio_entry_method_label( $entry, $form ) {
	foreach ( (array) $form['fields'] as $field ) {
		if ( 'select' !== $field->type || ! is_array( $field->choices ) ) { continue; }
		if ( ! preg_match( '/contact|communication|reach/i', (string) $field->label ) ) { continue; }
		$v = (string) rgar( $entry, (string) $field->id );
		foreach ( $field->choices as $c ) {
			if ( '' !== $v && (string) ( $c['value'] ?? '' ) === $v ) { return (string) $c['text']; }
		}
	}
	return '';
}

/** Classify utm_source (+ medium) into a Lead source key. */
function w270_creatio_source_key( $source, $medium ) {
	$s = strtolower( trim( (string) $source ) );
	$m = strtolower( trim( (string) $medium ) );
	if ( '' === $s ) { return ''; }
	$paid = (bool) preg_match( '/cpc|ppc|paid|sem|ads?$/', $m );
	if ( preg_match( '/google|adwords|gads/', $s ) ) { return ( $paid || str_contains( $s, 'ads' ) || str_contains( $s, 'adwords' ) ) ? 'google-ads' : 'google'; }
	if ( preg_match( '/facebook|^fb$|meta|instagram|^ig$/', $s ) ) { return 'facebook'; }
	if ( str_contains( $s, 'linkedin' ) ) { return 'linkedin'; }
	if ( preg_match( '/twitter|^x$|x\.com/', $s ) ) { return 'twitter'; }
	if ( str_contains( $s, 'mailchimp' ) ) { return 'mailchimp'; }
	return 'other';
}

/** Classify utm_medium (+ source) into a Lead channel key. */
function w270_creatio_channel_key( $source, $medium ) {
	$s = strtolower( trim( (string) $source ) );
	$m = strtolower( trim( (string) $medium ) );
	if ( '' === $m && '' === $s ) { return ''; }
	if ( preg_match( '/social|facebook|instagram|linkedin|twitter|meta/', $m . ' ' . $s ) ) { return 'social'; }
	if ( preg_match( '/cpc|ppc|paid|sem/', $m ) ) { return 'paid-search'; }
	if ( preg_match( '/organic/', $m ) ) { return 'organic-search'; }
	if ( preg_match( '/email|newsletter|mail/', $m ) ) { return 'email'; }
	if ( preg_match( '/display|banner|video|audio|spotify|programmatic/', $m . ' ' . $s ) ) { return 'display'; }
	if ( preg_match( '/referral|referrer/', $m ) ) { return 'referral'; }
	if ( preg_match( '/direct|none/', $m ) ) { return 'direct'; }
	return 'other';
}

/** The entry's utm values, found through each field's dynamic-population parameter name. */
function w270_creatio_entry_utm( $entry, $form ) {
	$utm = [];
	foreach ( (array) $form['fields'] as $field ) {
		if ( ! empty( $field->inputName ) && preg_match( '/^utm_|^gclid$|^msclkid$/', $field->inputName ) ) {
			$utm[ $field->inputName ] = (string) rgar( $entry, (string) $field->id );
		}
	}
	return $utm;
}

add_filter( 'gform_webhooks_request_data', function ( $data, $feed, $entry, $form ) {
	if ( ! is_array( $data ) || empty( $feed['meta']['requestURL'] ) || ! str_contains( $feed['meta']['requestURL'], 'creatio.com' ) ) { return $data; }
	$utm    = w270_creatio_entry_utm( $entry, $form );
	$source = $utm['utm_source'] ?? '';
	$medium = $utm['utm_medium'] ?? '';

	$sk = w270_creatio_source_key( $source, $medium );
	$ck = w270_creatio_channel_key( $source, $medium );
	$sources  = w270_creatio_sources();
	$channels = w270_creatio_channels();
	if ( $sk && ! empty( $sources[ $sk ] ) )   { $data['LeadSourceId'] = $sources[ $sk ]; }
	if ( $ck && ! empty( $channels[ $ck ] ) )  { $data['LeadMediumId'] = $channels[ $ck ]; }

	// Creatio's own source tracking reads the utm marks out of BpmHref (a lead whose BpmHref has
	// none is filed under "Web: direct traffic", whatever LeadMediumId says), so the landing URL
	// always carries the campaign parameters the entry holds.
	// Creatio also picks the Source from the utm_source in that URL, and only under the spellings its
	// Lead sources lookup knows ("adwords" filed under Google AdWords; "google", "googleads" and
	// "Google" all fell to Other source, 2026-10-06). The URL gets the spelling Creatio recognises;
	// UtmSourceStr above keeps the value the ad really sent.
	$page = (string) rgar( $entry, 'source_url' );
	if ( $page && empty( $data['BpmHref'] ) ) {
		$creatio_source = [ 'google-ads' => 'adwords', 'facebook' => 'facebook', 'linkedin' => 'linkedin', 'twitter' => 'twitter', 'mailchimp' => 'mailchimp' ];
		$for_url = $utm;
		if ( $sk && isset( $creatio_source[ $sk ] ) ) { $for_url['utm_source'] = $creatio_source[ $sk ]; }
		$page = remove_query_arg( array_keys( $for_url ), $page );
		$with = array_filter( $for_url, fn( $v ) => '' !== $v );
		$data['BpmHref'] = $with ? add_query_arg( array_map( 'rawurlencode', $with ), $page ) : $page;
	}

	foreach ( (array) W270_CREATIO_UTM_COLUMNS as $param => $column ) {
		if ( $column && isset( $utm[ $param ] ) && '' !== $utm[ $param ] ) { $data[ $column ] = $utm[ $param ]; }
	}

	$province = $data['UsrColumn114id'] ?? '';
	if ( is_string( $province ) && isset( w270_creatio_province_fixes()[ $province ] ) ) { $data['UsrColumn114id'] = w270_creatio_province_fixes()[ $province ]; }

	// In-person event bookings (Calendly "bn-meeting", inc/calendly.php): the same columns the events
	// team's own webhook fills. Absent on every other entry.
	$entry_id = (int) rgar( $entry, 'id' );
	if ( $entry_id ) {
		$event    = (string) gform_get_meta( $entry_id, 'w270_event_name' );
		$rep      = (string) gform_get_meta( $entry_id, 'w270_rep_name' );
		$event_pr = w270_creatio_province_id( gform_get_meta( $entry_id, 'w270_event_province' ) );
		if ( '' !== $event )    { $data['UsrEvents'] = $event; }
		if ( '' !== $rep )      { $data['UsrRepName'] = $rep; }
		if ( '' !== $event_pr ) { $data['UsrColumn114Id'] = $event_pr; }
	}

	// Preferred method: translate the chosen label onto the lead's own lookup.
	$label = strtolower( w270_creatio_entry_method_label( $entry, $form ) );
	$key   = preg_match( '/text|sms/', $label ) ? 'text' : ( preg_match( '/phone|call/', $label ) ? 'phone' : ( str_contains( $label, 'email' ) ? 'email' : '' ) );
	if ( $key && W270_CREATIO_COMMS_COLUMN ) { $data[ W270_CREATIO_COMMS_COLUMN . 'Id' ] = w270_creatio_comms_methods()[ $key ]; }
	return $data;
}, 10, 4 );
