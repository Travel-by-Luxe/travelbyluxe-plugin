<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Travel by Luxe field types — shared data and helpers.
 *
 * The site's inquiry form needs more than the generic field set: a country
 * picker, region "pills" that follow the chosen countries, a budget slider whose
 * floor is worked out from the party and the trip, a consent box with links, and
 * a note box that opens on demand. These helpers back the `countries`,
 * `destinations`, `budget` and `consent` field types (rendered in
 * class-tf-render.php, behaviour in assets/tbl-fields.js, settings in
 * assets/builder.js + TF_Builder::sanitize_def()).
 *
 * The region lists were ported from the static site's js/form-destinations.js
 * (20 Oct 2026). Change them here, or through the `travelbyluxe/destinations`
 * filter; the front end reads the same array (localized as TF_TBL.destinations).
 */

/** Country → ISO code + the regions a guest can pick. Keys are the names shown to visitors. */
function tbl_destinations() {
	static $data = null;
	if ( null !== $data ) { return $data; }
	$countries = array(
		'Italy' => array( 'code' => 'IT', 'regions' => array(
			'Rome & Vatican', 'Amalfi Coast & Capri', 'Florence & Tuscany', 'Venice & Veneto', 'Italian Lakes', 'Sicily',
			'Puglia', 'Cinque Terre & Liguria', 'Sardinia', 'Umbria', 'Dolomites', 'Milan & Piedmont',
		) ),
		'France' => array( 'code' => 'FR', 'regions' => array(
			'Paris & Ile-de-France', 'Provence & French Riviera', 'Bordeaux & Dordogne', 'Loire Valley', 'Normandy & Brittany',
			'French Alps', 'Lyon & Rhone Valley', 'Alsace',
		) ),
		'Greece' => array( 'code' => 'GR', 'regions' => array(
			'Athens & Ancient Greece', 'Santorini', 'Mykonos', 'Crete', 'Rhodes & Dodecanese', 'Peloponnese', 'Meteora & Northern Greece',
		) ),
		'Croatia' => array( 'code' => 'HR', 'regions' => array(
			'Dubrovnik & Dalmatian Coast', 'Split & Islands', 'Zagreb & Inland', 'Istria', 'Hvar & Brac',
		) ),
		'Spain' => array( 'code' => 'ES', 'regions' => array(
			'Barcelona & Catalonia', 'Madrid & Central Spain', 'Andalusia', 'Seville & Granada', 'Basque Country',
		) ),
		'Portugal' => array( 'code' => 'PT', 'regions' => array(
			'Lisbon & Porto', 'Algarve',
		) ),
		'UK' => array( 'code' => 'GB', 'regions' => array(
			'London & Southeast', 'Scottish Highlands', 'Cotswolds & Lake District',
		) ),
		// Part of the UK, offered on its own; GB-SCT (ISO 3166-2) keeps it apart from UK in the lead.
		'Scotland' => array( 'code' => 'GB-SCT', 'regions' => array(
			'Edinburgh', 'Highlands & Loch Ness', 'Isle of Skye & the Islands', 'Speyside & whisky country', 'Stirling & Loch Lomond',
		) ),
		'Ireland' => array( 'code' => 'IE', 'regions' => array(
			'Dublin', 'Kilkenny & the castles', 'Kerry & Dingle', 'Galway & Connemara', 'The Burren & the Cliffs of Moher',
		) ),
		'Switzerland' => array( 'code' => 'CH', 'regions' => array(
			'Zurich & Northeast', 'Lucerne & Central Switzerland', 'Geneva & Lake Geneva', 'Bernese Oberland', 'Zermatt & Valais',
			'Engadin & Graubünden', 'Ticino & Italian Switzerland',
		) ),
		'Morocco' => array( 'code' => 'MA', 'regions' => array(
			'Marrakech & Atlas Mountains', 'Fes & Imperial Cities', 'Sahara Desert & Merzouga', 'Casablanca & Rabat',
			'Chefchaouen & Blue City', 'Essaouira & Atlantic Coast', 'Ouarzazate & Desert Gateways',
		) ),
	);
	$data = apply_filters( 'travelbyluxe/destinations', array(
		'order'     => array_keys( $countries ),
		'countries' => $countries,
	) );
	return $data;
}

/**
 * The two answers no region list can supply, appended after the regions:
 * "Not sure yet" (exclusive — clears the regions) and "Somewhere else"
 * (reveals a free-text box, submitted as `<key>_other`).
 */
function tbl_destinations_open_pills() {
	return apply_filters( 'travelbyluxe/destinations_open_pills', array(
		array( 'value' => 'Not sure yet — recommend for me', 'exclusive' => true ),
		array( 'value' => 'Somewhere else', 'reveals' => true ),
	) );
}

/**
 * Names a page may still carry in its shortcode from before they were split, and
 * what they stand for now ("Spain & Portugal" was one option until 3.0.23).
 */
function tbl_country_aliases() {
	return array( 'Spain & Portugal' => array( 'Spain', 'Portugal' ) );
}

/** Only the country names tbl_destinations() knows, in catalogue order. */
function tbl_valid_countries( $names ) {
	$data  = tbl_destinations();
	$names = is_array( $names ) ? $names : explode( ',', (string) $names );
	$names = array_map( 'trim', $names );
	foreach ( tbl_country_aliases() as $old => $new ) {
		if ( in_array( $old, $names, true ) ) { $names = array_merge( $names, $new ); }
	}
	$out   = array();
	foreach ( $data['order'] as $name ) {
		if ( in_array( $name, $names, true ) ) { $out[] = $name; }
	}
	return $out;
}

/** "Italy" · "Italy & France" · "Italy, France & Spain". */
function tbl_format_country_list( $names ) {
	$names = array_values( array_filter( (array) $names ) );
	$n     = count( $names );
	if ( 0 === $n ) { return ''; }
	if ( 1 === $n ) { return $names[0]; }
	if ( 2 === $n ) { return $names[0] . ' & ' . $names[1]; }
	return implode( ', ', array_slice( $names, 0, -1 ) ) . ' & ' . $names[ $n - 1 ];
}

/** Replace {country} in a label or step title with the chosen countries (or a neutral fallback). */
function tbl_template( $text, $names ) {
	$label = $names ? tbl_format_country_list( $names ) : apply_filters( 'travelbyluxe/destination_fallback', 'your destination' );
	return str_replace( '{country}', $label, (string) $text );
}

/**
 * The phone dial-code list the site's inquiry form ships (33 countries, A–Z),
 * for a `tel` field set to "curated" instead of every country.
 */
function tbl_curated_phone_countries() {
	$keep = apply_filters( 'travelbyluxe/curated_phone_countries', array(
		'AU', 'AT', 'BE', 'BR', 'CA', 'CN', 'DK', 'FI', 'FR', 'DE', 'GR', 'HK', 'IN', 'IE', 'IL', 'IT', 'JP',
		'MX', 'NL', 'NZ', 'NO', 'PL', 'PT', 'SA', 'SG', 'ZA', 'KR', 'ES', 'SE', 'CH', 'AE', 'GB', 'US',
	) );
	$out = array();
	foreach ( tf_countries() as $c ) {
		if ( in_array( $c[0], $keep, true ) ) { $out[] = $c; }
	}
	usort( $out, function ( $a, $b ) { return strcasecmp( $a[2], $b[2] ); } );
	return $out;
}

/** HTML a consent label may carry (links to Terms / Privacy, emphasis, line breaks). */
function tbl_consent_allowed_html() {
	return array(
		'a'      => array( 'href' => true, 'target' => true, 'rel' => true, 'title' => true ),
		'strong' => array(),
		'em'     => array(),
		'br'     => array(),
	);
}

/** Version stamp sent with a call-consent tick when the field sets none (matches the LP site). */
function tbl_call_consent_default_version() {
	return 'tbl-call-consent-v1-20261106';
}

/**
 * The call-consent wording as plain text, for the record sent with the lead:
 * tags dropped, each link kept as "Text: URL".
 */
function tbl_call_consent_plain_text( $html ) {
	$text = preg_replace( '~<a\b[^>]*\bhref="([^"]*)"[^>]*>(.*?)</a>~is', '$2: $1', (string) $html );
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

/**
 * Budget field defaults — the static site's js/form-destinations.js numbers:
 * a 7-day trip for 2 adults starts at €10,000; France and Switzerland are
 * double. Every value is editable per field in the builder.
 */
function tbl_budget_defaults() {
	return apply_filters( 'travelbyluxe/budget_defaults', array(
		'currency'       => '€',
		'rate_adult'     => 5000,
		'rate_child'     => 3000,
		'rate_adult_day' => 700,
		'rate_child_day' => 500,
		'included_days'  => 7,
		'range_mult'     => 5,
		'step'           => 1000,
		'country_rates'  => "France: 10000, 6000, 1400, 1000\nSwitzerland: 10000, 6000, 1400, 1000",
		'adults_key'     => 'adults',
		'children_key'   => 'children',
		'days_key'       => 'trip_length',
		'country_key'    => 'trip_country',
	) );
}

/**
 * Budget tiers — the five "how extraordinary" levels marked on the budget slider
 * (design: TBL-SEO/refFiles/form_intake, Dec 2026).
 *
 * `uplift` is what each level adds per traveller above the party's floor (a child
 * counts as `child_weight` of an adult); the front end keeps the marks at least
 * `min_gap` of the track apart and inside the first `max_pos` of it. With 0.2 and
 * 0.8 the five levels sit evenly and the top stop closes the row. `sets` holds
 * the copy: one set per country (keys match tbl_destinations()), and `default`
 * for a trip with no country yet or one with no set of its own. Each level is
 * [ name, [ idea, idea, … ] ].
 *
 * Within a level, position i is the same kind of idea in every set — a slot:
 * level 1 is [ the room, the indulgence ], level 2 [ the drive, the view from
 * above, the arrival ], level 3 [ the dinner, the door opened ], level 4 [ the
 * house, the chef, the transport ]. Keep new copy in its slot.
 *
 * A trip with several countries mixes their sets level by level: slot i comes
 * from country i mod n (catalogue order), the next country when that one repeats
 * a line already shown, up to `max_ideas`. With three or more countries every level
 * shows `max_ideas` ideas, one per country; with four or more the countries also
 * rotate from level to level, so each one shows up somewhere. A level keeps its name when every
 * country agrees on it, else takes the `default` name ("Make Italy your own" →
 * "Make it your own").
 *
 * `top` is the last stop, at the very end of the track ("€100,000+"): a budget with
 * no ceiling. It is [ name, [ ideas ], eyebrow ], the same for every country, and is
 * counted as the last circle: every circle reads "Level n" by position
 * (floor = 1, top = last), the floor and the top with their own words after it.
 * Leave it empty for a slider without it.
 *
 * Copy rules (BRAND_MANIFEST §5–6): no supplier names, after-hours access
 * qualified "based on availability", American spelling.
 */
function tbl_budget_tiers() {
	return apply_filters( 'travelbyluxe/budget_tiers', array(
		'uplift'       => array( 0, 2500, 6000, 11000, 16000 ),
		'child_weight' => 0.6,
		'min_gap'      => 0.2,
		'max_pos'      => 0.8,
		'max_ideas'    => 3,
		'top'          => array( 'Without limits', array( 'Start with the dream. The budget follows.', 'The finest of everything, from the first day to the last.' ), 'No ceiling' ),
		'sets'         => array(
			'default' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the view from your own balcony suite.', 'Trade the boat day for a private yacht.' ) ),
				array( 'Signature experiences', array( 'Take the wheel of a supercar on the open road.', 'Rise over the countryside by balloon at dawn.', 'Skip the road. Arrive by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Dinner in a private family home few visitors ever see.', 'Landmarks and galleries opened for you alone.' ) ),
				array( 'Make it your own', array( 'A villa or a castle that is yours for the stay.', 'A Michelin-starred chef, cooking in your kitchen.', 'City to city by private jet.' ) ),
			),
			'Italy'   => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the sea from your own balcony suite.', 'Trade the boat day for a private yacht.' ) ),
				array( 'Signature experiences', array( 'Take the wheel of a supercar through the Tuscan hills.', 'Rise over Tuscany by balloon at dawn.', 'Skip the road. Arrive by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Dinner with a noble family, above the rooftops of Rome.', 'The Vatican or the Accademia, opened for you alone.' ) ),
				array( 'Make Italy your own', array( 'A villa or a castle that is yours for the stay.', 'A Michelin-starred chef, cooking in your kitchen.', 'City to city by private jet.' ) ),
			),
			'France' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the Eiffel Tower from your own suite.', 'A private cellar tasting in Bordeaux or Champagne.' ) ),
				array( 'Signature experiences', array( 'Take the wheel of a supercar along the Riviera.', 'Rise over the Loire châteaux by balloon at dawn.', 'Skip the road. Arrive by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Dinner at a family château few visitors ever see.', 'Behind closed doors at a Paris couture atelier.' ) ),
				array( 'Make France your own', array( 'A château in the vineyards, yours for the stay.', 'A Michelin-starred chef, cooking in your kitchen.', 'The Riviera from your own crewed yacht.' ) ),
			),
			'Greece' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the caldera from your own Santorini suite.', 'Trade the ferry for a private yacht.' ) ),
				array( 'Signature experiences', array( 'Sail the Cyclades on a private catamaran.', 'A sunset dinner set on a quiet beach.', 'Skip the ferry. Arrive by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Dinner with a family in their island home.', 'Ancient sites at quiet hours, based on availability.' ) ),
				array( 'Make Greece your own', array( 'An island villa, staffed and yours alone.', 'A Michelin-starred chef, cooking in your kitchen.', 'A crewed yacht through the islands for the week.' ) ),
			),
			'Croatia' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the Adriatic from your own sea-view suite.', 'Trade the ferry for a private boat.' ) ),
				array( 'Signature experiences', array( 'Sail the Dalmatian islands on a private yacht.', 'Hunt for truffles in the hills of Istria.', 'Skip the ferry. Arrive by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Lunch with a winemaking family on their island estate.', 'A stone palace opened by the family who lives there.' ) ),
				array( 'Make Croatia your own', array( 'A villa on the coast, staffed and yours alone.', 'A Michelin-starred chef, cooking in your kitchen.', 'A crewed yacht along the coast for the week.' ) ),
			),
			'Spain' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the Alhambra from your own terrace suite.', 'A private cellar tasting in Rioja.' ) ),
				array( 'Signature experiences', array( 'Take the wheel of a supercar on the Andalusian coast.', 'Rise over the countryside by balloon at dawn.', 'Skip the road. Arrive by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'A private flamenco performance, staged for you alone.', 'Dinner at a family estate few visitors ever see.' ) ),
				array( 'Make it your own', array( 'A villa or a castle that is yours for the stay.', 'A Michelin-starred chef, cooking in your kitchen.', 'City to city by private jet.' ) ),
			),
			'Portugal' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the view from your own balcony suite.', 'A private cellar tasting in the Douro.' ) ),
				array( 'Signature experiences', array( 'Take the wheel of a supercar on the open road.', 'Up the Douro by private boat, lunch on board.', 'Skip the road. Arrive by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Landmarks and galleries opened for you alone.', 'Dinner at a family estate few visitors ever see.' ) ),
				array( 'Make it your own', array( 'A quinta in the Douro, staffed and yours alone.', 'A Michelin-starred chef, cooking in your kitchen.', 'City to city by private jet.' ) ),
			),
			'UK' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the London skyline from your own suite.', 'A private whisky tasting in the Highlands.' ) ),
				array( 'Signature experiences', array( 'A classic car and the lanes of the Cotswolds.', 'A morning of falconry on a country estate.', 'Over the Highlands by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Dinner in a stately home, hosted by the family.', 'A London gallery after hours, based on availability.' ) ),
				array( 'Make the UK your own', array( 'A Scottish castle, staffed and yours alone.', 'A Michelin-starred chef, cooking in your kitchen.', 'City to city by private jet.' ) ),
			),
			'Scotland' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to Edinburgh Castle from your own suite.', 'A private whisky tasting at a Speyside distillery.' ) ),
				array( 'Signature experiences', array( 'A classic car and the open road through Glencoe.', 'A morning of falconry on a Highland estate.', 'Over Skye and the sea lochs by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Dinner in a clan castle, hosted by the family.', 'An Edinburgh landmark after hours, based on availability.' ) ),
				array( 'Make Scotland your own', array( 'A Highland castle, staffed and yours alone.', 'A Michelin-starred chef, cooking in your kitchen.', 'The Hebrides from your own crewed yacht.' ) ),
			),
			'Ireland' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake in a castle, in a suite of your own.', 'A private whiskey tasting, poured for you alone.' ) ),
				array( 'Signature experiences', array( 'A round on a links course above the Atlantic.', 'A morning of falconry on a castle estate.', 'Over the Cliffs of Moher by helicopter.' ) ),
				array( "Money-can't-buy access", array( 'Dinner in a country house, hosted by the family.', 'The Book of Kells after hours, based on availability.' ) ),
				array( 'Make Ireland your own', array( 'A castle, staffed and yours alone for the stay.', 'A Michelin-starred chef, cooking in your kitchen.', 'Coast to coast by private helicopter.' ) ),
			),
			'Switzerland' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'Wake to the Matterhorn from your own suite.', 'A private fondue and wine evening in a mountain chalet.' ) ),
				array( 'Signature experiences', array( 'Take the wheel of a supercar over the Alpine passes.', 'Rise over the lakes by balloon at dawn.', 'By helicopter to a glacier, lunch above the clouds.' ) ),
				array( "Money-can't-buy access", array( 'Behind closed doors at a Swiss watchmaking atelier.', 'Dinner in a family chalet few visitors ever see.' ) ),
				array( 'Make Switzerland your own', array( 'An Alpine chalet, staffed and yours alone.', 'A Michelin-starred chef, cooking in your kitchen.', 'City to city by private jet.' ) ),
			),
			'Morocco' => array(
				array( 'Private touring, beautifully done', array( 'Your own guide and your own driver, throughout.', 'Hotels chosen for you, every detail confirmed.' ) ),
				array( 'A step up', array( 'A riad suite in the heart of the medina.', 'A private hammam ritual, just for your party.' ) ),
				array( 'Signature experiences', array( 'A night in a private desert camp under the stars.', 'Rise over the Atlas by balloon at dawn.', 'Dinner in the dunes, set for your party alone.' ) ),
				array( "Money-can't-buy access", array( 'Dinner in a family riad few visitors ever see.', 'Behind closed doors at a Fes artisan workshop.' ) ),
				array( 'Make Morocco your own', array( 'A riad or a kasbah, staffed and yours alone.', 'Your own camp in the Sahara, staffed for your party.', 'City to city by private jet.' ) ),
			),
		),
	) );
}

/** "France: 10000, 6000, 1400, 1000" per line → [ France => { adult, child, adult_day, child_day } ]. */
function tbl_parse_country_rates( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		if ( false === strpos( $line, ':' ) ) { continue; }
		list( $name, $nums ) = array_map( 'trim', explode( ':', $line, 2 ) );
		$parts = array_map( 'trim', explode( ',', $nums ) );
		if ( '' === $name || count( $parts ) < 4 ) { continue; }
		$out[ $name ] = array(
			'adult'     => (float) $parts[0],
			'child'     => (float) $parts[1],
			'adult_day' => (float) $parts[2],
			'child_day' => (float) $parts[3],
		);
	}
	return $out;
}

/** A budget field's effective settings (its own values, defaults where blank). */
function tbl_budget_settings( $f ) {
	$d   = tbl_budget_defaults();
	$out = array();
	foreach ( $d as $k => $v ) {
		$out[ $k ] = ( isset( $f[ $k ] ) && '' !== $f[ $k ] && null !== $f[ $k ] ) ? $f[ $k ] : $v;
	}
	foreach ( array( 'rate_adult', 'rate_child', 'rate_adult_day', 'rate_child_day', 'included_days', 'range_mult', 'step' ) as $k ) {
		$out[ $k ] = (float) $out[ $k ];
	}
	return $out;
}

/** True if the form has an enabled "Thank-you summary" action (sessionStorage handoff). */
function tf_form_has_handoff( $post_id ) {
	foreach ( tf_get_actions( $post_id ) as $a ) {
		if ( ! empty( $a['enabled'] ) && isset( $a['type'] ) && 'handoff' === $a['type'] ) { return true; }
	}
	return false;
}
