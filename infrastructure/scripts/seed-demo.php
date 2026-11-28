<?php
/**
 * Idempotent demo content. Run: wp eval-file /scripts/seed-demo.php
 * Creates only missing content (matched by slug); never overwrites existing.
 */
defined( 'ABSPATH' ) || exit;

function ts_seed_post( string $slug, string $type, string $title, string $content, string $excerpt = '', array $meta = array() ): int {
	$existing = get_page_by_path( $slug, OBJECT, $type );
	if ( $existing ) {
		return (int) $existing->ID;
	}
	$id = wp_insert_post( array(
		'post_type' => $type, 'post_status' => 'publish', 'post_name' => $slug,
		'post_title' => $title, 'post_content' => $content, 'post_excerpt' => $excerpt,
	), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( 'Could not create ' . $slug . ': ' . $id->get_error_message() );
		return 0;
	}
	foreach ( $meta as $key => $value ) {
		update_post_meta( (int) $id, $key, $value );
	}
	return (int) $id;
}

function ts_seed_term( string $term, string $taxonomy ): void {
	if ( ! term_exists( $term, $taxonomy ) ) {
		wp_insert_term( $term, $taxonomy );
	}
}

// Settings: demo company uses EGP.
$settings = get_option( 'tourism_core_settings', array() );
$settings['company_name'] = $settings['company_name'] ?? 'Nomad Trails Travel';
$settings['currency'] = 'EGP';
update_option( 'tourism_core_settings', $settings );

// Taxonomies.
foreach ( array( 'Cultural', 'Adventure', 'Beach', 'Cruise', 'Desert Safari' ) as $term ) {
	ts_seed_term( $term, 'tour_category' );
}
foreach ( array( 'Coastal', 'Desert', 'Historic', 'River' ) as $term ) {
	ts_seed_term( $term, 'destination_type' );
}

// Destinations.
$destinations = array(
	'luxor'  => array( 'Luxor & Thebes', 'The world\'s greatest open-air museum: Karnak, the Valley of the Kings, and the temples of the Nile\'s east and west banks.', 'Upper Egypt, Nile Valley', 'October – April' ),
	'aswan'  => array( 'Aswan & Nubia', 'Nubian villages, Philae Temple, and the calm southern stretch of the Nile — the most beautiful river scenery in Egypt.', 'Southern Egypt', 'November – March' ),
	'siwa'   => array( 'Siwa Oasis', 'Salt lakes, palm groves, and the silence of the Great Sand Sea. A desert escape unlike anywhere else.', 'Western Desert', 'October – March' ),
	'red-sea'=> array( 'Red Sea Coast', 'World-class coral reefs, warm water year-round, and relaxed beach towns from Hurghada to Marsa Alam.', 'Eastern Coast', 'Year-round' ),
	'cairo'  => array( 'Cairo & Giza', 'The Pyramids, the Citadel, and a thousand years of Islamic architecture in one unforgettable city.', 'Lower Egypt', 'October – April' ),
);
$dest_ids = array();
foreach ( $destinations as $slug => $data ) {
	$dest_ids[ $slug ] = ts_seed_post( $slug, 'destination', $data[0], $data[1], wp_trim_words( $data[1], 20 ), array(
		'_destination_location' => $data[2], '_destination_best_time' => $data[3],
	) );
}

// Tours.
$tours = array(
	array( 'luxor-temples-valley-kings', 'Luxor Temples & Valley of the Kings', 'luxor', 'Cultural', 3, 2, 4500, 12, 1,
		"Three days inside the greatest open-air museum on earth. Walk the avenue of sphinxes at Karnak, cross to the west bank at sunrise, and stand inside the painted tombs of pharaohs with an Egyptologist who brings every wall to life.",
		"Arrival in Luxor | Private transfer, check-in, and an evening walk through Luxor Temple.\nKarnak & the West Bank | Sunrise at Karnak, then Valley of the Kings and Hatshepsut's temple.\nHot-air balloon & departure | Optional dawn balloon flight over the Nile; transfer to the airport.",
		"Egyptologist guide\nAll entry tickets\nPrivate A/C transfers\n2 nights boutique hotel", "International flights\nLunches\nBalloon flight (optional)" ),
	array( 'nile-cruise-aswan-luxor', 'Nile Cruise: Aswan to Luxor', 'aswan', 'Cruise', 5, 4, 12500, 20, 1,
		"Five days on the river that built a civilization. Sail from Aswan to Luxor aboard a small boutique dahabiya-style vessel, stopping at Kom Ombo and Edfu, with Nubian villages and riverside sunsets in between.",
		"Aswan embarkation | Philae Temple and boarding.\nNubian villages | Colorful villages and a riverside lunch.\nKom Ombo | The double temple of crocodile and falcon gods.\nEdfu | Horse-carriage ride to the best-preserved temple in Egypt.\nLuxor | Disembarkation and west-bank highlights.",
		"4 nights full-board cruise\nAll temple entries\nGuided visits", "Flights\nDrinks beyond meals" ),
	array( 'siwa-oasis-desert-escape', 'Siwa Oasis Desert Escape', 'siwa', 'Desert Safari', 4, 3, 8900, 10, 1,
		"Four days off the map. Float in salt lakes that hold you like the Dead Sea, watch the sun set over the Great Sand Sea from a 4x4 dune ridge, and sleep under more stars than you have ever seen.",
		"Cairo to Siwa | Scenic desert highway transfer; evening at Shali fortress.\nSalt lakes & springs | Floating in the salt lakes, Cleopatra's spring.\nGreat Sand Sea | 4x4 dune safari, desert camping under the stars.\nReturn | Sunrise in the dunes and transfer back.",
		"4x4 desert safari\n1 night desert camp + 2 nights eco-lodge\nAll meals in the desert", "Flights to Cairo\nPersonal gear" ),
	array( 'red-sea-diving-snorkeling', 'Red Sea Diving & Snorkeling', 'red-sea', 'Beach', 3, 2, 6500, 16, 0,
		"Three days on the house reef and beyond. Two guided boat dives or snorkel sessions daily over coral gardens alive with rays, turtles, and a thousand colors of fish — suitable for beginners and certified divers alike.",
		"Arrival & check dive | Beach check-in and a relaxed afternoon house-reef session.\nBoat day | Two full-day boat spots with lunch on board.\nMorning reef & departure | A final sunrise snorkel before transfer.",
		"2 nights beach resort\nBoat trips & marine fees\nDive/snorkel guide", "Full equipment rental\nFlights" ),
	array( 'cairo-citadel-old-city', 'Cairo: Citadel & Old City', 'cairo', 'Cultural', 1, 0, 1800, 25, 0,
		"One dense, unforgettable day: the Citadel of Saladin and its alabaster mosque, the medieval lanes of Khan el-Khalili, and the 1,000-year-old gates of Al-Azhar — with a historian guide and a proper koshary lunch.",
		"Full day | Citadel, Sultan Hassan, Khan el-Khalili, and Al-Muizz Street.",
		"Historian guide\nAll entries\nLunch", "Hotel pickup outside Cairo\nTips" ),
	array( 'white-desert-camping-safari', 'White Desert Camping Safari', 'siwa', 'Adventure', 2, 1, 0, 12, 1,
		"Two days among the surreal chalk formations of the White Desert. A private 4x4, a Bedouin cook, and a night camped between white monoliths glowing under the moon. Priced per group — bring your people.",
		"Bahariya & Black Desert | Pickup, desert lunch, and the Crystal Mountain.\nWhite Desert camp | Sunset among the chalk formations; overnight camp and return.",
		"Private 4x4 for up to 6\nBedouin guide & cook\nCamping gear & meals", "Transport to Bahariya\nSleeping bags" ),
);
foreach ( $tours as $tour ) {
	$id = ts_seed_post( $tour[0], 'tour', $tour[1], $tour[8], wp_trim_words( $tour[8], 22 ), array(
		'_tour_duration_days' => $tour[4], '_tour_duration_nights' => $tour[5],
		'_tour_price_mode' => 0 === $tour[6] ? 'per_group' : 'per_person',
		'_tour_base_price' => $tour[6], '_tour_group_price' => 0 === $tour[6] ? 15000 : 0,
		'_tour_group_size' => 0 === $tour[6] ? 6 : 1,
		'_tour_price_from' => 0 === $tour[6] ? 2500 : $tour[6],
		'_tour_capacity' => $tour[7], '_tour_featured' => $tour[10],
		'_tour_booking_mode' => 'inherit',
		'_tour_destination_id' => $dest_ids[ $tour[2] ] ?? 0,
		'_tour_itinerary' => $tour[9], '_tour_included' => $tour[11], '_tour_excluded' => $tour[12],
	) );
	if ( $id && term_exists( $tour[3], 'tour_category' ) ) {
		wp_set_object_terms( $id, $tour[3], 'tour_category' );
	}
}

// Testimonials.
$testimonials = array(
	array( 'testimonial-sara', 'Sara from Cairo', 'Sara M.', 'Cairo, Egypt', 5, 'The Luxor trip was flawless — our guide made 3,000 years of history feel like a story told yesterday. Every transfer, every ticket, every sunrise was handled.' ),
	array( 'testimonial-james', 'James from London', 'James W.', 'London, UK', 5, 'We booked the White Desert safari for six friends. Camping between those white formations under the Milky Way is something I will never forget.' ),
	array( 'testimonial-lina', 'Lina from Berlin', 'Lina K.', 'Berlin, Germany', 4, 'The Nile cruise exceeded expectations. Small boat, wonderful crew, and temples without the crowds. Booking was easy and the team replied within hours.' ),
);
foreach ( $testimonials as $item ) {
	ts_seed_post( $item[0], 'testimonial', $item[1], $item[5], '', array(
		'_testimonial_author' => $item[2], '_testimonial_location' => $item[3], '_testimonial_rating' => $item[4],
	) );
}

// FAQs.
$faqs = array(
	array( 'faq-visa', 'Do I need a visa for Egypt?', 'Most nationalities can obtain a visa on arrival or an e-visa before travel. We send a full, nationality-specific checklist after your booking is confirmed.' ),
	array( 'faq-payment', 'How does booking work?', 'Submit a request with your preferred date and group size. Our team confirms availability and final pricing by email — nothing is charged online at request time.' ),
	array( 'faq-groups', 'Are the tours private or shared?', 'Most departures are small shared groups (max 12–25). Private versions of every itinerary are available on request.' ),
	array( 'faq-cancel', 'What is the cancellation policy?', 'Free cancellation up to 14 days before departure for most tours. Exact terms are confirmed in writing with your booking.' ),
);
foreach ( $faqs as $index => $item ) {
	ts_seed_post( $item[0], 'faq', $item[1], $item[2], '', array() );
}

// Pages.
$home_id = ts_seed_post( 'home', 'page', 'Journeys crafted around you',
	"<!-- wp:heading --><h2 class=\"wp-block-heading\">Featured tours</h2><!-- /wp:heading -->\n<!-- wp:shortcode -->[tourism_tours limit=\"3\" featured=\"1\"]<!-- /wp:shortcode -->\n<!-- wp:heading --><h2 class=\"wp-block-heading\">Destinations</h2><!-- /wp:heading -->\n<!-- wp:shortcode -->[tourism_destinations limit=\"4\"]<!-- /wp:shortcode -->\n<!-- wp:heading --><h2 class=\"wp-block-heading\">What travelers say</h2><!-- /wp:heading -->\n<!-- wp:shortcode -->[tourism_testimonials limit=\"3\"]<!-- /wp:shortcode -->\n<!-- wp:heading --><h2 class=\"wp-block-heading\">Common questions</h2><!-- /wp:heading -->\n<!-- wp:shortcode -->[tourism_faqs]<!-- /wp:shortcode -->",
	'Small groups, expert local guides, and itineraries designed with care across Egypt and beyond.' );
$about_id = ts_seed_post( 'about', 'page', 'About Us',
	'Nomad Trails Travel is a team of guides, historians, and desert people who believe a journey should feel personal. We design small-group and private itineraries, work only with licensed local partners, and answer every message ourselves.' );
$contact_id = ts_seed_post( 'contact', 'page', 'Contact',
	"Tell us where you dream of going. We usually reply within a few hours.\n\n[tourism_contact_form]" );
$blog_id = ts_seed_post( 'journal', 'page', 'Travel Journal', '' );

$contact_page = get_page_by_path( 'contact', OBJECT, 'page' );
if ( $contact_page ) {
	update_post_meta( $contact_page->ID, '_wp_page_template', 'page-templates/page-contact.php' );
}

if ( $home_id && 'page' !== get_option( 'show_on_front' ) ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home_id );
	if ( $blog_id ) {
		update_option( 'page_for_posts', $blog_id );
	}
}

// Primary menu (idempotent by menu name).
$menu_name = 'Primary';
$menu = wp_get_nav_menu_object( $menu_name );
if ( ! $menu ) {
	$menu_id = wp_create_nav_menu( $menu_name );
	if ( ! is_wp_error( $menu_id ) ) {
		foreach ( array( $home_id => 'Home', $about_id => 'About Us', $contact_id => 'Contact', $blog_id => 'Journal' ) as $pid => $label ) {
			if ( $pid ) {
				wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => $label, 'menu-item-object-id' => $pid, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			}
		}
		wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'Tours', 'menu-item-url' => home_url( '/tours/' ), 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' ) );
		wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'Destinations', 'menu-item-url' => home_url( '/destinations/' ), 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' ) );
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		$locations['primary'] = $menu_id;
		$locations['footer'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}

WP_CLI::success( 'Demo content ready (existing content untouched).' );
