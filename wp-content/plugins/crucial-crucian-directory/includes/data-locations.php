<?php
/**
 * Virgin Islands location tree: territories, islands, neighborhoods, shopping centers.
 *
 * @package Crucial_Crucian_Directory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Canonical location tree.
 *
 * Shopping centers sit under a neighborhood when one is named, otherwise under the island.
 *
 * @return array<int, array<string, mixed>>
 */
function cc_directory_location_tree() {
	return array(
		array(
			'name'    => 'U.S. Virgin Islands',
			'slug'    => 'u-s-virgin-islands',
			'aliases' => array( 'us virgin islands', 'u.s. virgin islands', 'usvi', 'virgin islands' ),
			'islands' => array(
				array(
					'name'           => 'St. Croix',
					'slug'           => 'st-croix',
					'aliases'        => array( 'st croix', 'st. croix', 'saint croix', 'stx' ),
					'neighborhoods'  => cc_directory_stx_neighborhoods(),
					'shopping'       => cc_directory_stx_shopping(),
				),
				array(
					'name'           => 'St. Thomas',
					'slug'           => 'st-thomas',
					'aliases'        => array( 'st thomas', 'st. thomas', 'saint thomas', 'stt' ),
					'neighborhoods'  => cc_directory_stt_neighborhoods(),
					'shopping'       => cc_directory_stt_shopping(),
				),
				array(
					'name'           => 'St. John',
					'slug'           => 'st-john',
					'aliases'        => array( 'st john', 'st. john', 'saint john', 'stj' ),
					'neighborhoods'  => cc_directory_stj_neighborhoods(),
					'shopping'       => cc_directory_stj_shopping(),
				),
				array(
					'name'           => 'Water Island',
					'slug'           => 'water-island',
					'aliases'        => array( 'water island' ),
					'neighborhoods'  => cc_directory_water_island_neighborhoods(),
					'shopping'       => cc_directory_water_island_shopping(),
				),
			),
		),
		array(
			'name'    => 'British Virgin Islands',
			'slug'    => 'british-virgin-islands',
			'aliases' => array( 'british virgin islands', 'bvi' ),
			'islands' => array(
				array(
					'name'           => 'Tortola',
					'slug'           => 'tortola',
					'aliases'        => array( 'tortola' ),
					'neighborhoods'  => cc_directory_tortola_neighborhoods(),
					'shopping'       => cc_directory_tortola_shopping(),
				),
				array(
					'name'           => 'Virgin Gorda',
					'slug'           => 'virgin-gorda',
					'aliases'        => array( 'virgin gorda' ),
					'neighborhoods'  => cc_directory_virgin_gorda_neighborhoods(),
					'shopping'       => cc_directory_virgin_gorda_shopping(),
				),
				array(
					'name'           => 'Anegada',
					'slug'           => 'anegada',
					'aliases'        => array( 'anegada' ),
					'neighborhoods'  => cc_directory_anegada_neighborhoods(),
					'shopping'       => cc_directory_anegada_shopping(),
				),
				array(
					'name'           => 'Jost Van Dyke',
					'slug'           => 'jost-van-dyke',
					'aliases'        => array( 'jost van dyke', 'jost van dyke island' ),
					'neighborhoods'  => cc_directory_jvd_neighborhoods(),
					'shopping'       => cc_directory_jvd_shopping(),
				),
			),
		),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_stx_neighborhoods() {
	return array(
		array( 'name' => 'Christiansted', 'slug' => 'christiansted', 'aliases' => array( 'christiansted', 'christiansted town' ) ),
		array( 'name' => 'Christiansted Boardwalk', 'slug' => 'christiansted-boardwalk', 'aliases' => array( 'boardwalk', 'king street', 'king\'s wharf', 'kings wharf', 'strand street', 'company street', 'queen cross' ) ),
		array( 'name' => 'King\'s Alley', 'slug' => 'kings-alley', 'aliases' => array( 'king\'s alley', 'kings alley' ) ),
		array( 'name' => 'Gallows Bay', 'slug' => 'gallows-bay', 'aliases' => array( 'gallows bay' ) ),
		array( 'name' => 'Protestant Cay', 'slug' => 'protestant-cay', 'aliases' => array( 'protestant cay' ) ),
		array( 'name' => 'Altona', 'slug' => 'altona-st-croix', 'aliases' => array( 'altona' ) ),
		array( 'name' => 'Richmond', 'slug' => 'richmond-st-croix', 'aliases' => array( 'richmond' ) ),
		array( 'name' => 'Orange Grove', 'slug' => 'orange-grove', 'aliases' => array( 'orange grove' ) ),
		array( 'name' => 'Sunny Isle', 'slug' => 'sunny-isle', 'aliases' => array( 'sunny isle' ) ),
		array( 'name' => 'Golden Rock', 'slug' => 'golden-rock', 'aliases' => array( 'golden rock' ) ),
		array( 'name' => 'Sion Farm', 'slug' => 'sion-farm', 'aliases' => array( 'sion farm' ) ),
		array( 'name' => 'La Grande Princesse', 'slug' => 'la-grande-princesse', 'aliases' => array( 'la grande princesse', 'princesse' ) ),
		array( 'name' => 'Judith\'s Fancy', 'slug' => 'judiths-fancy', 'aliases' => array( 'judith\'s fancy', 'judiths fancy' ) ),
		array( 'name' => 'Sugar Beach', 'slug' => 'sugar-beach', 'aliases' => array( 'sugar beach' ) ),
		array( 'name' => 'Teague Bay', 'slug' => 'teague-bay', 'aliases' => array( 'teague bay', 'green cay' ) ),
		array( 'name' => 'East End', 'slug' => 'east-end-st-croix', 'aliases' => array( 'east end', 'point udall', 'grapetree', 'jack\'s bay', 'isaacs bay', 'cramer park' ) ),
		array( 'name' => 'Buck Island', 'slug' => 'buck-island-st-croix', 'aliases' => array( 'buck island' ) ),
		array( 'name' => 'Salt River', 'slug' => 'salt-river', 'aliases' => array( 'salt river' ) ),
		array( 'name' => 'Cane Bay', 'slug' => 'cane-bay', 'aliases' => array( 'cane bay' ) ),
		array( 'name' => 'North Shore', 'slug' => 'north-shore-st-croix', 'aliases' => array( 'north shore' ) ),
		array( 'name' => 'Kingshill', 'slug' => 'kingshill', 'aliases' => array( 'kingshill' ) ),
		array( 'name' => 'Grove Place', 'slug' => 'grove-place', 'aliases' => array( 'grove place' ) ),
		array( 'name' => 'Hannah\'s Rest', 'slug' => 'hannahs-rest', 'aliases' => array( 'hannah\'s rest', 'hannahs rest' ) ),
		array( 'name' => 'Williams Delight', 'slug' => 'williams-delight', 'aliases' => array( 'williams delight' ) ),
		array( 'name' => 'Mon Bijou', 'slug' => 'mon-bijou', 'aliases' => array( 'mon bijou' ) ),
		array( 'name' => 'Strawberry', 'slug' => 'strawberry-st-croix', 'aliases' => array( 'strawberry' ) ),
		array( 'name' => 'Upper Love', 'slug' => 'upper-love', 'aliases' => array( 'upper love' ) ),
		array( 'name' => 'Diamond', 'slug' => 'diamond-st-croix', 'aliases' => array( 'diamond' ) ),
		array( 'name' => 'Peter\'s Rest', 'slug' => 'peters-rest', 'aliases' => array( 'peter\'s rest', 'peters rest' ) ),
		array( 'name' => 'La Reine', 'slug' => 'la-reine', 'aliases' => array( 'la reine' ) ),
		array( 'name' => 'Mount Welcome', 'slug' => 'mount-welcome', 'aliases' => array( 'mount welcome', 'mt welcome' ) ),
		array( 'name' => 'Frederiksted', 'slug' => 'frederiksted', 'aliases' => array( 'frederiksted' ) ),
		array( 'name' => 'Frederiksted Town', 'slug' => 'frederiksted-town', 'aliases' => array( 'strand street frederiksted', 'king street frederiksted', 'queen street' ) ),
		array( 'name' => 'Frederiksted Southeast', 'slug' => 'frederiksted-southeast', 'aliases' => array( 'frederiksted southeast' ) ),
		array( 'name' => 'Estate Whim', 'slug' => 'estate-whim', 'aliases' => array( 'estate whim', 'whim' ) ),
		array( 'name' => 'Sandy Point', 'slug' => 'sandy-point', 'aliases' => array( 'sandy point' ) ),
		array( 'name' => 'Sprat Hall', 'slug' => 'sprat-hall', 'aliases' => array( 'sprat hall' ) ),
		array( 'name' => 'Butler Bay', 'slug' => 'butler-bay', 'aliases' => array( 'butler bay' ) ),
		array( 'name' => 'Rainbow Beach', 'slug' => 'rainbow-beach', 'aliases' => array( 'rainbow beach' ) ),
		array( 'name' => 'Estate Bethlehem', 'slug' => 'estate-bethlehem', 'aliases' => array( 'bethlehem' ) ),
		array( 'name' => 'Estate Davis Bay', 'slug' => 'estate-davis-bay', 'aliases' => array( 'davis bay' ) ),
		array( 'name' => 'Estate Plessen', 'slug' => 'estate-plessen', 'aliases' => array( 'plessen' ) ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_stx_shopping() {
	return array(
		cc_directory_center( 'Sunny Isle Shopping Center', 'sunny-isle-shopping-center', 'sunny-isle', array( 'sunny isle shopping', 'sunny isle shopping center', 'sunshine mall' ), 'Sunny Isle Shopping Center', 'Christiansted', 'St. Croix', 17.7218, -64.7584, 'Sunny Isle Shopping Center is the main mid-island shopping plaza on St. Croix, with grocery, retail, dining, and services along the Queen Mary Highway corridor.' ),
		cc_directory_center( 'Ville La Reine Shopping Center', 'ville-la-reine-shopping-center', 'la-reine', array( 'ville la reine', 'la reine shopping' ), 'Ville La Reine Shopping Center', 'Christiansted', 'St. Croix', 17.7306, -64.7865, 'Ville La Reine Shopping Center is a Christiansted-area plaza with shops, services, and everyday businesses for mid-island residents.' ),
		cc_directory_center( 'Golden Rock Shopping Center', 'golden-rock-shopping-center', 'golden-rock', array( 'golden rock shopping' ), 'Golden Rock Shopping Center', 'Christiansted', 'St. Croix', 17.7345, -64.7482, 'Golden Rock Shopping Center serves the Golden Rock neighborhood with retail and service businesses east of Christiansted.' ),
		cc_directory_center( 'Sion Farm Shopping Center', 'sion-farm-shopping-center', 'sion-farm', array( 'sion farm shopping' ), 'Sion Farm Shopping Center', 'Christiansted', 'St. Croix', 17.7372, -64.7378, 'Sion Farm Shopping Center is a neighborhood plaza in the Sion Farm area of St. Croix.' ),
		cc_directory_center( 'Orange Grove Shopping Center', 'orange-grove-shopping-center', 'orange-grove', array( 'orange grove shopping', 'united shopping plaza' ), 'Orange Grove', 'Christiansted', 'St. Croix', 17.7289, -64.7901, 'Orange Grove Shopping Center is a Christiansted plaza used for groceries, dining, and local services.' ),
		cc_directory_center( 'Gallows Bay', 'gallows-bay-shopping', 'gallows-bay', array( 'gallows bay shopping', 'gallows bay harbour', 'gallows bay harbor' ), 'Gallows Bay', 'Christiansted', 'St. Croix', 17.7428, -64.6975, 'Gallows Bay is the harbor-side shopping and dining district just east of downtown Christiansted.' ),
		cc_directory_center( 'King\'s Alley', 'kings-alley-shopping', 'kings-alley', array( 'king\'s alley', 'kings alley' ), 'King\'s Alley Walk', 'Christiansted', 'St. Croix', 17.7466, -64.7032, 'King\'s Alley is a Christiansted shopping walk of boutiques, cafes, and restaurants between the streets and the waterfront.' ),
		cc_directory_center( 'Christiansted Boardwalk', 'christiansted-boardwalk-shopping', 'christiansted-boardwalk', array( 'christiansted boardwalk', 'king\'s wharf', 'kings wharf', 'on the boardwalk' ), 'King\'s Wharf', 'Christiansted', 'St. Croix', 17.7469, -64.7038, 'The Christiansted Boardwalk and King\'s Wharf hold waterfront shops, restaurants, and tour desks along the harbor.' ),
		cc_directory_center( 'Pan Am Pavilion', 'pan-am-pavilion', 'christiansted', array( 'pan am pavilion', 'pan am' ), 'Pan Am Pavilion', 'Christiansted', 'St. Croix', 17.7449, -64.7055, 'Pan Am Pavilion is a downtown Christiansted shopping courtyard with local shops and services.' ),
		cc_directory_center( 'Caravelle Arcade', 'caravelle-arcade', 'christiansted', array( 'caravelle arcade', 'hotel caravelle' ), 'Caravelle Arcade', 'Christiansted', 'St. Croix', 17.7474, -64.7049, 'Caravelle Arcade is a downtown Christiansted shopping arcade beside the harbor hotels.' ),
		cc_directory_center( 'Plaza Extra East', 'plaza-extra-east', 'sunny-isle', array( 'plaza extra east', 'plaza extra' ), 'Plaza Extra East', 'Christiansted', 'St. Croix', 17.7241, -64.7612, 'Plaza Extra East is a large grocery and retail anchor in the Sunny Isle shopping area of St. Croix.' ),
		cc_directory_center( 'Plaza Extra West', 'plaza-extra-west', 'frederiksted', array( 'plaza extra west' ), 'Plaza Extra West', 'Frederiksted', 'St. Croix', 17.7188, -64.8684, 'Plaza Extra West is the west-end grocery and retail plaza serving Frederiksted.' ),
		cc_directory_center( 'Sunshine Mall', 'sunshine-mall', 'sunny-isle', array( 'sunshine mall' ), 'Sunshine Mall', 'Christiansted', 'St. Croix', 17.7234, -64.7569, 'Sunshine Mall is a Sunny Isle shopping mall with retail stores and services on St. Croix.' ),
		cc_directory_center( 'La Grande Princesse Shopping', 'la-grande-princesse-shopping', 'la-grande-princesse', array( 'la grande princesse shopping' ), 'La Grande Princesse', 'Christiansted', 'St. Croix', 17.7412, -64.7188, 'La Grande Princesse is a north-shore commercial area with shops and services near Christiansted.' ),
		cc_directory_center( 'Frederiksted Waterfront', 'frederiksted-waterfront-shopping', 'frederiksted', array( 'frederiksted waterfront' ), 'Strand Street', 'Frederiksted', 'St. Croix', 17.7132, -64.8831, 'The Frederiksted waterfront along Strand Street is the west-end shopping and dining strip by the pier.' ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_stt_neighborhoods() {
	return array(
		array( 'name' => 'Charlotte Amalie', 'slug' => 'charlotte-amalie', 'aliases' => array( 'charlotte amalie' ) ),
		array( 'name' => 'Charlotte Amalie East', 'slug' => 'charlotte-amalie-east', 'aliases' => array( 'charlotte amalie east' ) ),
		array( 'name' => 'Charlotte Amalie West', 'slug' => 'charlotte-amalie-west', 'aliases' => array( 'charlotte amalie west' ) ),
		array( 'name' => 'Downtown Charlotte Amalie', 'slug' => 'downtown-charlotte-amalie', 'aliases' => array( 'main street', 'dronningens gade', 'kongens gade' ) ),
		array( 'name' => 'Frenchtown', 'slug' => 'frenchtown', 'aliases' => array( 'frenchtown' ) ),
		array( 'name' => 'Havensight', 'slug' => 'havensight', 'aliases' => array( 'havensight', 'west indian company' ) ),
		array( 'name' => 'Crown Bay', 'slug' => 'crown-bay', 'aliases' => array( 'crown bay', 'monsanto' ) ),
		array( 'name' => 'Sub Base', 'slug' => 'sub-base', 'aliases' => array( 'sub base' ) ),
		array( 'name' => 'Contant', 'slug' => 'contant', 'aliases' => array( 'contant' ) ),
		array( 'name' => 'Altona', 'slug' => 'altona-st-thomas', 'aliases' => array( 'altona' ) ),
		array( 'name' => 'Nisky', 'slug' => 'nisky', 'aliases' => array( 'nisky' ) ),
		array( 'name' => 'Lindbergh Bay', 'slug' => 'lindbergh-bay', 'aliases' => array( 'lindbergh bay', 'lindberg bay' ) ),
		array( 'name' => 'Estate Thomas', 'slug' => 'estate-thomas', 'aliases' => array( 'estate thomas' ) ),
		array( 'name' => 'Hospital Ground', 'slug' => 'hospital-ground', 'aliases' => array( 'hospital ground' ) ),
		array( 'name' => 'Savanne', 'slug' => 'savanne', 'aliases' => array( 'savanne', 'savan' ) ),
		array( 'name' => 'Tutu', 'slug' => 'tutu', 'aliases' => array( 'tutu' ) ),
		array( 'name' => 'Anna\'s Retreat', 'slug' => 'annas-retreat', 'aliases' => array( 'anna\'s retreat', 'annas retreat' ) ),
		array( 'name' => 'Estate Bovoni', 'slug' => 'estate-bovoni', 'aliases' => array( 'estate bovoni', 'bovoni' ) ),
		array( 'name' => 'Nadir', 'slug' => 'nadir', 'aliases' => array( 'nadir' ) ),
		array( 'name' => 'Bolongo', 'slug' => 'bolongo', 'aliases' => array( 'bolongo' ) ),
		array( 'name' => 'Secret Harbour', 'slug' => 'secret-harbour', 'aliases' => array( 'secret harbour', 'secret harbor' ) ),
		array( 'name' => 'Red Hook', 'slug' => 'red-hook', 'aliases' => array( 'red hook' ) ),
		array( 'name' => 'Smith Bay', 'slug' => 'smith-bay', 'aliases' => array( 'smith bay' ) ),
		array( 'name' => 'Sapphire Bay', 'slug' => 'sapphire-bay', 'aliases' => array( 'sapphire bay', 'sapphire beach' ) ),
		array( 'name' => 'Coki Point', 'slug' => 'coki-point', 'aliases' => array( 'coki point', 'coki beach' ) ),
		array( 'name' => 'Magens Bay', 'slug' => 'magens-bay', 'aliases' => array( 'magens bay' ) ),
		array( 'name' => 'Northside', 'slug' => 'northside', 'aliases' => array( 'northside', 'north side' ) ),
		array( 'name' => 'Hull Bay', 'slug' => 'hull-bay', 'aliases' => array( 'hull bay' ) ),
		array( 'name' => 'Bordeaux', 'slug' => 'bordeaux', 'aliases' => array( 'bordeaux' ) ),
		array( 'name' => 'Mandal', 'slug' => 'mandal', 'aliases' => array( 'mandal', 'mandahl' ) ),
		array( 'name' => 'East End', 'slug' => 'east-end-st-thomas', 'aliases' => array( 'east end' ) ),
		array( 'name' => 'Benner Bay', 'slug' => 'benner-bay', 'aliases' => array( 'benner bay' ) ),
		array( 'name' => 'Frenchman\'s Bay', 'slug' => 'frenchmans-bay', 'aliases' => array( 'frenchman\'s bay', 'frenchmans bay' ) ),
		array( 'name' => 'Yacht Haven', 'slug' => 'yacht-haven', 'aliases' => array( 'yacht haven' ) ),
		array( 'name' => 'Long Bay', 'slug' => 'long-bay-st-thomas', 'aliases' => array( 'long bay' ) ),
		array( 'name' => 'Brewers Bay', 'slug' => 'brewers-bay-st-thomas', 'aliases' => array( 'brewers bay' ) ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_stt_shopping() {
	return array(
		cc_directory_center( 'Tutu Park Mall', 'tutu-park-mall', 'tutu', array( 'tutu park mall', 'tutu park' ), 'Tutu Park Mall', 'Charlotte Amalie', 'St. Thomas', 18.3386, -64.8904, 'Tutu Park Mall is the largest enclosed shopping mall on St. Thomas, with department stores, dining, and services in Tutu.' ),
		cc_directory_center( 'Havensight Mall', 'havensight-mall', 'havensight', array( 'havensight mall' ), 'Havensight Mall', 'Charlotte Amalie', 'St. Thomas', 18.3354, -64.9256, 'Havensight Mall sits beside the cruise dock in Havensight, with shops, restaurants, and visitor services.' ),
		cc_directory_center( 'Yacht Haven Grande', 'yacht-haven-grande', 'yacht-haven', array( 'yacht haven grande', 'yacht haven' ), 'Yacht Haven Grande', 'Charlotte Amalie', 'St. Thomas', 18.3389, -64.9208, 'Yacht Haven Grande is a waterfront shopping and dining marina on the Charlotte Amalie harbor.' ),
		cc_directory_center( 'Crown Bay Center', 'crown-bay-center', 'crown-bay', array( 'crown bay center', 'crown bay marina' ), 'Crown Bay Center', 'Charlotte Amalie', 'St. Thomas', 18.3331, -64.9532, 'Crown Bay Center is the shopping and dining plaza at the Crown Bay cruise and marina district.' ),
		cc_directory_center( 'Lockhart Gardens Shopping Center', 'lockhart-gardens-shopping-center', 'charlotte-amalie', array( 'lockhart gardens' ), 'Lockhart Gardens', 'Charlotte Amalie', 'St. Thomas', 18.3412, -64.9124, 'Lockhart Gardens Shopping Center is a mid-island plaza with grocery, retail, and services on St. Thomas.' ),
		cc_directory_center( 'Red Hook Plaza', 'red-hook-plaza', 'red-hook', array( 'red hook plaza' ), 'Red Hook Plaza', 'Red Hook', 'St. Thomas', 18.3264, -64.8512, 'Red Hook Plaza is the east-end shopping center by the ferry dock to St. John.' ),
		cc_directory_center( 'Nisky Center', 'nisky-center', 'nisky', array( 'nisky center' ), 'Nisky Center', 'Charlotte Amalie', 'St. Thomas', 18.3348, -64.9441, 'Nisky Center is a west-end shopping plaza near the airport and Crown Bay on St. Thomas.' ),
		cc_directory_center( 'Four Winds Plaza', 'four-winds-plaza', 'charlotte-amalie', array( 'four winds plaza', 'four winds' ), 'Four Winds Plaza', 'Charlotte Amalie', 'St. Thomas', 18.3415, -64.9302, 'Four Winds Plaza is a Charlotte Amalie shopping plaza with retail and local services.' ),
		cc_directory_center( 'Wheatley Shopping Center', 'wheatley-shopping-center', 'charlotte-amalie', array( 'wheatley shopping', 'wheatley center' ), 'Wheatley Shopping Center', 'Charlotte Amalie', 'St. Thomas', 18.3431, -64.9288, 'Wheatley Shopping Center serves the Wheatley and hospital area with shops and services.' ),
		cc_directory_center( 'Fort Mylner Shopping Center', 'fort-mylner-shopping-center', 'contant', array( 'fort mylner' ), 'Fort Mylner Shopping Center', 'Charlotte Amalie', 'St. Thomas', 18.3472, -64.9186, 'Fort Mylner Shopping Center is a commercial plaza on the Weymouth Rhymer Highway.' ),
		cc_directory_center( 'Port of Sale Mall', 'port-of-sale-mall', 'sub-base', array( 'port of sale', 'port of $ale' ), 'Port of Sale Mall', 'Charlotte Amalie', 'St. Thomas', 18.3368, -64.9415, 'Port of Sale Mall is a Sub Base shopping mall with retail stores and services on St. Thomas.' ),
		cc_directory_center( 'Al Cohen\'s Plaza', 'al-cohens-plaza', 'sub-base', array( 'al cohen', 'al cohen\'s' ), 'Al Cohen\'s Plaza', 'Charlotte Amalie', 'St. Thomas', 18.3374, -64.9398, 'Al Cohen\'s Plaza is a Sub Base retail plaza on St. Thomas.' ),
		cc_directory_center( 'Downtown Charlotte Amalie', 'downtown-charlotte-amalie-shopping', 'downtown-charlotte-amalie', array( 'main street charlotte', 'downtown charlotte' ), 'Main Street', 'Charlotte Amalie', 'St. Thomas', 18.3419, -64.9307, 'Downtown Charlotte Amalie is the historic shopping district of jewelry stores, galleries, and local shops.' ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_stj_neighborhoods() {
	return array(
		array( 'name' => 'Cruz Bay', 'slug' => 'cruz-bay', 'aliases' => array( 'cruz bay' ) ),
		array( 'name' => 'Coral Bay', 'slug' => 'coral-bay', 'aliases' => array( 'coral bay' ) ),
		array( 'name' => 'Chocolate Hole', 'slug' => 'chocolate-hole', 'aliases' => array( 'chocolate hole' ) ),
		array( 'name' => 'Great Cruz Bay', 'slug' => 'great-cruz-bay', 'aliases' => array( 'great cruz bay' ) ),
		array( 'name' => 'Enighed', 'slug' => 'enighed', 'aliases' => array( 'enighed' ) ),
		array( 'name' => 'Gifft Hill', 'slug' => 'gifft-hill', 'aliases' => array( 'gifft hill' ) ),
		array( 'name' => 'Fish Bay', 'slug' => 'fish-bay', 'aliases' => array( 'fish bay' ) ),
		array( 'name' => 'Rendezvous Bay', 'slug' => 'rendezvous-bay', 'aliases' => array( 'rendezvous bay' ) ),
		array( 'name' => 'Caneel Bay', 'slug' => 'caneel-bay', 'aliases' => array( 'caneel bay' ) ),
		array( 'name' => 'Hawksnest', 'slug' => 'hawksnest', 'aliases' => array( 'hawksnest' ) ),
		array( 'name' => 'Trunk Bay', 'slug' => 'trunk-bay', 'aliases' => array( 'trunk bay' ) ),
		array( 'name' => 'Cinnamon Bay', 'slug' => 'cinnamon-bay', 'aliases' => array( 'cinnamon bay' ) ),
		array( 'name' => 'Maho Bay', 'slug' => 'maho-bay', 'aliases' => array( 'maho bay' ) ),
		array( 'name' => 'Francis Bay', 'slug' => 'francis-bay', 'aliases' => array( 'francis bay' ) ),
		array( 'name' => 'Annaberg', 'slug' => 'annaberg', 'aliases' => array( 'annaberg' ) ),
		array( 'name' => 'Hansen Bay', 'slug' => 'hansen-bay', 'aliases' => array( 'hansen bay' ) ),
		array( 'name' => 'Estate Carolina', 'slug' => 'estate-carolina', 'aliases' => array( 'estate carolina', 'carolina' ) ),
		array( 'name' => 'Bordeaux', 'slug' => 'bordeaux-st-john', 'aliases' => array( 'bordeaux' ) ),
		array( 'name' => 'East End', 'slug' => 'east-end-st-john', 'aliases' => array( 'east end' ) ),
		array( 'name' => 'Salt Pond Bay', 'slug' => 'salt-pond-bay', 'aliases' => array( 'salt pond' ) ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_stj_shopping() {
	return array(
		cc_directory_center( 'Mongoose Junction', 'mongoose-junction', 'cruz-bay', array( 'mongoose junction' ), 'Mongoose Junction', 'Cruz Bay', 'St. John', 18.3416, -64.7968, 'Mongoose Junction is the open-air shopping village in Cruz Bay, with boutiques, galleries, and restaurants.' ),
		cc_directory_center( 'Wharfside Village', 'wharfside-village', 'cruz-bay', array( 'wharfside village', 'wharfside' ), 'Wharfside Village', 'Cruz Bay', 'St. John', 18.3319, -64.7946, 'Wharfside Village is a Cruz Bay waterfront shopping center by the ferry dock.' ),
		cc_directory_center( 'The Marketplace', 'the-marketplace-cruz-bay', 'cruz-bay', array( 'the marketplace', 'marketplace cruz bay' ), 'The Marketplace', 'Cruz Bay', 'St. John', 18.3312, -64.7938, 'The Marketplace is a Cruz Bay shopping and dining courtyard near the waterfront.' ),
		cc_directory_center( 'Boulon Center', 'boulon-center', 'cruz-bay', array( 'boulon center' ), 'Boulon Center', 'Cruz Bay', 'St. John', 18.3328, -64.7955, 'Boulon Center is a Cruz Bay plaza with shops, offices, and services.' ),
		cc_directory_center( 'Coral Bay Shops', 'coral-bay-shopping', 'coral-bay', array( 'coral bay shopping', 'coral bay shops' ), 'Coral Bay', 'Coral Bay', 'St. John', 18.3472, -64.7134, 'Coral Bay Shops covers the small commercial cluster of shops and services on the east end of St. John.' ),
		cc_directory_center( 'Starfish Market Area', 'starfish-market-area', 'cruz-bay', array( 'starfish market' ), 'Starfish Market', 'Cruz Bay', 'St. John', 18.3335, -64.7929, 'The Starfish Market area is a Cruz Bay grocery and shopping stop for residents and visitors.' ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_water_island_neighborhoods() {
	return array(
		array( 'name' => 'Sprat Bay', 'slug' => 'sprat-bay', 'aliases' => array( 'sprat bay' ) ),
		array( 'name' => 'Honeymoon Beach', 'slug' => 'honeymoon-beach-water-island', 'aliases' => array( 'honeymoon beach' ) ),
		array( 'name' => 'Carolina Point', 'slug' => 'carolina-point', 'aliases' => array( 'carolina point' ) ),
		array( 'name' => 'Flamingo Point', 'slug' => 'flamingo-point', 'aliases' => array( 'flamingo' ) ),
		array( 'name' => 'Limestone Bay', 'slug' => 'limestone-bay', 'aliases' => array( 'limestone' ) ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_water_island_shopping() {
	return array(
		cc_directory_center( 'Sprat Bay Landing', 'sprat-bay-landing', 'sprat-bay', array( 'sprat bay landing' ), 'Sprat Bay', 'Water Island', 'Water Island', 18.3186, -64.9512, 'Sprat Bay Landing is the ferry landing and small commercial stop on Water Island.' ),
		cc_directory_center( 'Honeymoon Beach Shops', 'honeymoon-beach-shops', 'honeymoon-beach-water-island', array( 'honeymoon beach shops' ), 'Honeymoon Beach', 'Water Island', 'Water Island', 18.3164, -64.9568, 'Honeymoon Beach Shops cover the beach concessions and visitor services on Water Island.' ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_tortola_neighborhoods() {
	return array(
		array( 'name' => 'Road Town', 'slug' => 'road-town', 'aliases' => array( 'road town' ) ),
		array( 'name' => 'Wickhams Cay', 'slug' => 'wickhams-cay', 'aliases' => array( 'wickhams cay', 'wickham\'s cay' ) ),
		array( 'name' => 'Port Purcell', 'slug' => 'port-purcell', 'aliases' => array( 'port purcell' ) ),
		array( 'name' => 'Sea Cow\'s Bay', 'slug' => 'sea-cows-bay', 'aliases' => array( 'sea cow\'s bay', 'sea cows bay' ) ),
		array( 'name' => 'Pockwood Pond', 'slug' => 'pockwood-pond', 'aliases' => array( 'pockwood pond' ) ),
		array( 'name' => 'Huntums Ghut', 'slug' => 'huntums-ghut', 'aliases' => array( 'huntums ghut' ) ),
		array( 'name' => 'Cane Garden Bay', 'slug' => 'cane-garden-bay', 'aliases' => array( 'cane garden bay' ) ),
		array( 'name' => 'West End', 'slug' => 'west-end-tortola', 'aliases' => array( 'west end', 'soper\'s hole', 'sopers hole' ) ),
		array( 'name' => 'Soper\'s Hole', 'slug' => 'sopers-hole', 'aliases' => array( 'soper\'s hole', 'sopers hole' ) ),
		array( 'name' => 'East End', 'slug' => 'east-end-tortola', 'aliases' => array( 'east end' ) ),
		array( 'name' => 'Trellis Bay', 'slug' => 'trellis-bay', 'aliases' => array( 'trellis bay', 'beef island' ) ),
		array( 'name' => 'Beef Island', 'slug' => 'beef-island', 'aliases' => array( 'beef island' ) ),
		array( 'name' => 'Brewer\'s Bay', 'slug' => 'brewers-bay-tortola', 'aliases' => array( 'brewer\'s bay', 'brewers bay' ) ),
		array( 'name' => 'Josiah\'s Bay', 'slug' => 'josiahs-bay', 'aliases' => array( 'josiah\'s bay', 'josiahs bay' ) ),
		array( 'name' => 'Carrot Bay', 'slug' => 'carrot-bay', 'aliases' => array( 'carrot bay' ) ),
		array( 'name' => 'Apple Bay', 'slug' => 'apple-bay', 'aliases' => array( 'apple bay' ) ),
		array( 'name' => 'Long Bay', 'slug' => 'long-bay-tortola', 'aliases' => array( 'long bay' ) ),
		array( 'name' => 'Smuggler\'s Cove', 'slug' => 'smugglers-cove-tortola', 'aliases' => array( 'smuggler\'s cove', 'smugglers cove' ) ),
		array( 'name' => 'Purcell', 'slug' => 'purcell', 'aliases' => array( 'purcell' ) ),
		array( 'name' => 'Hannah', 'slug' => 'hannah-tortola', 'aliases' => array( 'hannah' ) ),
		array( 'name' => 'Fat Hog\'s Bay', 'slug' => 'fat-hogs-bay', 'aliases' => array( 'fat hog\'s bay', 'fat hogs bay' ) ),
		array( 'name' => 'Baughers Bay', 'slug' => 'baughers-bay', 'aliases' => array( 'baughers bay' ) ),
		array( 'name' => 'Doty', 'slug' => 'doty', 'aliases' => array( 'doty' ) ),
		array( 'name' => 'Great Mountain', 'slug' => 'great-mountain', 'aliases' => array( 'great mountain' ) ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_tortola_shopping() {
	return array(
		cc_directory_center( 'Wickhams Cay', 'wickhams-cay-shopping', 'wickhams-cay', array( 'wickhams cay', 'wickham\'s cay' ), 'Wickhams Cay', 'Road Town', 'Tortola', 18.4235, -64.6184, 'Wickhams Cay is the Road Town waterfront shopping and marina district in Tortola.' ),
		cc_directory_center( 'Road Town Crafts Alive', 'road-town-crafts-alive', 'road-town', array( 'crafts alive' ), 'Road Town', 'Road Town', 'Tortola', 18.4268, -64.6201, 'Road Town Crafts Alive is the waterfront craft market and shopping stop in Road Town.' ),
		cc_directory_center( 'Romasco Place', 'romasco-place', 'road-town', array( 'romasco' ), 'Romasco Place', 'Road Town', 'Road Town', 18.4274, -64.6172, 'Romasco Place is a Road Town shopping plaza with retail and services.' ),
		cc_directory_center( 'Port Purcell', 'port-purcell-shopping', 'port-purcell', array( 'port purcell' ), 'Port Purcell', 'Road Town', 'Tortola', 18.4289, -64.6098, 'Port Purcell is a commercial shopping area east of Road Town with grocery and retail.' ),
		cc_directory_center( 'Soper\'s Hole', 'sopers-hole-shopping', 'sopers-hole', array( 'soper\'s hole', 'sopers hole' ), 'Soper\'s Hole', 'West End', 'Tortola', 18.3856, -64.7008, 'Soper\'s Hole is the West End marina village of shops, restaurants, and visitor services.' ),
		cc_directory_center( 'Pockwood Pond', 'pockwood-pond-shopping', 'pockwood-pond', array( 'pockwood pond' ), 'Pockwood Pond', 'Road Town', 'Tortola', 18.4298, -64.6321, 'Pockwood Pond is a Tortola commercial area with shops and services west of Road Town.' ),
		cc_directory_center( 'One Mart Plaza', 'one-mart-plaza', 'road-town', array( 'one mart' ), 'Road Town', 'Road Town', 'Tortola', 18.4259, -64.6194, 'One Mart Plaza is a Road Town grocery and retail stop.' ),
		cc_directory_center( 'Bobby\'s Marketplace Area', 'bobbys-marketplace-area', 'road-town', array( 'bobby\'s marketplace', 'bob\'s marketplace', 'bobbys' ), 'Road Town', 'Road Town', 'Tortola', 18.4262, -64.6168, 'The Bobby\'s Marketplace area is a Road Town grocery and shopping stop.' ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_virgin_gorda_neighborhoods() {
	return array(
		array( 'name' => 'Spanish Town', 'slug' => 'spanish-town', 'aliases' => array( 'spanish town' ) ),
		array( 'name' => 'The Valley', 'slug' => 'the-valley', 'aliases' => array( 'the valley' ) ),
		array( 'name' => 'The Baths', 'slug' => 'the-baths', 'aliases' => array( 'the baths' ) ),
		array( 'name' => 'North Sound', 'slug' => 'north-sound', 'aliases' => array( 'north sound' ) ),
		array( 'name' => 'Leverick Bay', 'slug' => 'leverick-bay', 'aliases' => array( 'leverick bay' ) ),
		array( 'name' => 'Gun Creek', 'slug' => 'gun-creek', 'aliases' => array( 'gun creek' ) ),
		array( 'name' => 'Nail Bay', 'slug' => 'nail-bay', 'aliases' => array( 'nail bay' ) ),
		array( 'name' => 'Mahoe Bay', 'slug' => 'mahoe-bay', 'aliases' => array( 'mahoe bay' ) ),
		array( 'name' => 'Savannah Bay', 'slug' => 'savannah-bay', 'aliases' => array( 'savannah bay' ) ),
		array( 'name' => 'Little Dix', 'slug' => 'little-dix', 'aliases' => array( 'little dix' ) ),
		array( 'name' => 'Handsomer Bay', 'slug' => 'handsomer-bay', 'aliases' => array( 'handsomer' ) ),
		array( 'name' => 'South Sound', 'slug' => 'south-sound', 'aliases' => array( 'south sound' ) ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_virgin_gorda_shopping() {
	return array(
		cc_directory_center( 'Spanish Town Harbour', 'spanish-town-harbour', 'spanish-town', array( 'spanish town harbour' ), 'Spanish Town', 'Spanish Town', 'Virgin Gorda', 18.4468, -64.4382, 'Spanish Town Harbour is the main shopping and ferry district on Virgin Gorda.' ),
		cc_directory_center( 'The Valley Shopping', 'the-valley-shopping', 'the-valley', array( 'the valley shopping' ), 'The Valley', 'Spanish Town', 'Virgin Gorda', 18.4489, -64.4275, 'The Valley is the inland commercial area of Virgin Gorda with shops and services.' ),
		cc_directory_center( 'Leverick Bay', 'leverick-bay-shopping', 'leverick-bay', array( 'leverick bay shops', 'leverick bay marina' ), 'Leverick Bay', 'Virgin Gorda', 'Virgin Gorda', 18.4972, -64.3921, 'Leverick Bay is a North Sound marina village with shops, dining, and visitor services.' ),
		cc_directory_center( 'Gun Creek', 'gun-creek-shopping', 'gun-creek', array( 'gun creek' ), 'Gun Creek', 'Virgin Gorda', 'Virgin Gorda', 18.4785, -64.4012, 'Gun Creek is a North Sound landing with a small cluster of shops and services.' ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_anegada_neighborhoods() {
	return array(
		array( 'name' => 'The Settlement', 'slug' => 'the-settlement', 'aliases' => array( 'the settlement', 'settlement' ) ),
		array( 'name' => 'Setting Point', 'slug' => 'setting-point', 'aliases' => array( 'setting point' ) ),
		array( 'name' => 'Loblolly Bay', 'slug' => 'loblolly-bay', 'aliases' => array( 'loblolly' ) ),
		array( 'name' => 'Cow Wreck Bay', 'slug' => 'cow-wreck-bay', 'aliases' => array( 'cow wreck' ) ),
		array( 'name' => 'Pomato Point', 'slug' => 'pomato-point', 'aliases' => array( 'pomato point' ) ),
		array( 'name' => 'West End', 'slug' => 'west-end-anegada', 'aliases' => array( 'west end' ) ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_anegada_shopping() {
	return array(
		cc_directory_center( 'The Settlement', 'the-settlement-shopping', 'the-settlement', array( 'settlement shopping' ), 'The Settlement', 'The Settlement', 'Anegada', 18.7268, -64.3294, 'The Settlement is Anegada\'s main village for shops, dining, and local services.' ),
		cc_directory_center( 'Setting Point', 'setting-point-shopping', 'setting-point', array( 'setting point' ), 'Setting Point', 'Anegada', 'Anegada', 18.7342, -64.3851, 'Setting Point is the Anegada ferry landing with a small group of restaurants and shops.' ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_jvd_neighborhoods() {
	return array(
		array( 'name' => 'Great Harbour', 'slug' => 'great-harbour', 'aliases' => array( 'great harbour', 'great harbor' ) ),
		array( 'name' => 'White Bay', 'slug' => 'white-bay', 'aliases' => array( 'white bay' ) ),
		array( 'name' => 'Little Harbour', 'slug' => 'little-harbour', 'aliases' => array( 'little harbour', 'little harbor' ) ),
		array( 'name' => 'Great Bay', 'slug' => 'great-bay-jvd', 'aliases' => array( 'great bay' ) ),
		array( 'name' => 'Diamond Cay', 'slug' => 'diamond-cay', 'aliases' => array( 'diamond cay' ) ),
	);
}

/**
 * @return array<int, array<string, mixed>>
 */
function cc_directory_jvd_shopping() {
	return array(
		cc_directory_center( 'Great Harbour', 'great-harbour-shopping', 'great-harbour', array( 'great harbour shops', 'great harbor shops' ), 'Great Harbour', 'Great Harbour', 'Jost Van Dyke', 18.4438, -64.7502, 'Great Harbour is the main landing on Jost Van Dyke, with shops, bars, and visitor services.' ),
		cc_directory_center( 'White Bay Beach Bars', 'white-bay-beach-bars', 'white-bay', array( 'white bay' ), 'White Bay', 'Jost Van Dyke', 'Jost Van Dyke', 18.4412, -64.7618, 'White Bay is the beach strip of bars, cafes, and small shops on Jost Van Dyke.' ),
		cc_directory_center( 'Little Harbour', 'little-harbour-shopping', 'little-harbour', array( 'little harbour', 'little harbor' ), 'Little Harbour', 'Jost Van Dyke', 'Jost Van Dyke', 18.4475, -64.7374, 'Little Harbour is a quieter Jost Van Dyke landing with dining and a few shops.' ),
	);
}

/**
 * Shopping-center record helper.
 *
 * @param string               $name         Display name.
 * @param string               $slug         Location slug.
 * @param string               $neighborhood Neighborhood slug, or empty.
 * @param array<int, string>   $aliases      Match strings.
 * @param string               $address      Street address.
 * @param string               $city         City.
 * @param string               $state        Island / state.
 * @param float                $lat          Latitude.
 * @param float                $lng          Longitude.
 * @param string               $description  Listing description.
 * @return array<string, mixed>
 */
function cc_directory_center( $name, $slug, $neighborhood, $aliases, $address, $city, $state, $lat, $lng, $description ) {
	return array(
		'name'         => $name,
		'slug'         => $slug,
		'neighborhood' => $neighborhood,
		'aliases'      => $aliases,
		'district'     => false,
		'address'      => $address,
		'city'         => $city,
		'state'        => $state,
		'lat'          => $lat,
		'lng'          => $lng,
		'description'  => $description,
	);
}
