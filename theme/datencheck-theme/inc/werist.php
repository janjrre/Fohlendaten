<?php
/**
 * Das dritte Rätsel des Tages: Und wer ist das? Ein Foto, zwölf Namen, vier Versuche.
 *
 * Die Reihenfolge ist von Hand gelegt, alte und neue Spieler im Wechsel. Neue kommen nur ans Ende, sonst
 * änderte sich das Rätsel mitten am Tag.
 */
defined( 'ABSPATH' ) || exit;

/** Spieler => array( Foto aus dem Lager, sichtbarer Ausschnitt ). Auf jedem Foto ist einer gut zu erkennen und kein Name zu lesen. */
const DCT_WERIST = array(
	'filip-daems'         => array( 'filip-daems-2015' ),
	'henning-jensen'      => array( 'henning-jensen-1979' ),
	'marko-marin'         => array( 'marko-marin-2009' ),
	'uwe-kamps'           => array( 'uwe-kamps-2015' ),
	'granit-xhaka'        => array( 'granit-xhaka-2012' ),
	'ewald-lienen'        => array( 'ewald-lienen-2006', '10% 0%' ),
	'alassane-plea'       => array( 'alassane-plea-2022' ),
	'martin-dahlin'       => array( 'martin-dahlin-2014' ),
	'juan-arango'         => array( 'juan-arango-2010' ),
	'guenter-netzer'      => array( 'guenter-netzer-1979' ),
	'jannik-vestergaard'  => array( 'jannik-vestergaard-2015' ),
	'peer-kluge'          => array( 'peer-kluge-2011', '77% 0%' ),
	'lothar-matthaeus'    => array( 'lothar-matthaeus-2012' ),
	'manu-kone'           => array( 'manu-kone-2026' ),
	'max-eberl'           => array( 'max-eberl-2008' ),
	'ulrik-le-fevre'      => array( 'ulrik-le-fevre-2017' ),
	'oscar-wendt'         => array( 'oscar-wendt-2011', '10% 0%' ),
	'norbert-meier'       => array( 'norbert-meier-2011', '50% 0%' ),
	'kasey-keller'        => array( 'kasey-keller-2010' ),
	'breel-embolo'        => array( 'breel-embolo-2018', '62% 0%' ),
	'winfried-schaefer'   => array( 'winfried-schaefer-2011' ),
	'marcel-ndjeng'       => array( 'marcel-ndjeng-2012' ),
	'lars-stindl'         => array( 'lars-stindl-mikrofon' ),
	'patrik-andersson'    => array( 'patrik-andersson-2012' ),
	'havard-nordtveit'    => array( 'havard-nordtveit-2012' ),
	'klaus-dieter-sieloff' => array( 'klaus-dieter-sieloff-1965' ),
	'rob-friend'          => array( 'rob-friend-2008' ),
	'ibrahima-traore'     => array( 'ibrahima-traore-2015' ),
	'michael-frontzeck'   => array( 'michael-frontzeck-2008' ),
	'dante'               => array( 'dante-2012', '0% 0%' ),
	'jeff-strasser'       => array( 'jeff-strasser-2017', '50% 0%' ),
	'yann-sommer'         => array( 'yann-sommer-2015', '50% 0%' ),
	'wilfried-hannes'     => array( 'wilfried-hannes-2014' ),
	'roel-brouwers'       => array( 'roel-brouwers-2010' ),
	'joachim-stadler'     => array( 'joachim-stadler-2022' ),
	'jordan-beyer'        => array( 'jordan-beyer-2022', '30% 0%' ),
	'allan-simonsen'      => array( 'allan-simonsen-2012' ),
	'karim-matmour'       => array( 'karim-matmour-2012' ),
	'max-kruse'           => array( 'max-kruse-2015' ),
	'heiko-herrlich'      => array( 'heiko-herrlich-2017' ),
	'thorgan-hazard'      => array( 'thorgan-hazard-2014', '10% 0%' ),
	'bo-svensson'         => array( 'bo-svensson-2019' ),
	'armin-veh'           => array( 'armin-veh-2012' ),
	'patrick-herrmann'    => array( 'patrick-herrmann-2010' ),
	'ivo-ulich'           => array( 'ivo-ulich-2008' ),
	'hannes-wolf'         => array( 'hannes-wolf-2018' ),
	'nando-rafael'        => array( 'nando-rafael-2007' ),
	'martin-max'          => array( 'martin-max-2018' ),
	'marc-andre-ter-stegen' => array( 'marc-andre-ter-stegen-2012', '57% 0%' ),
	'berti-vogts'         => array( 'enschede1975-pokal', '50% 50%' ),
	'fabian-johnson'      => array( 'fabian-johnson-2015' ),
	'andrzej-juskowiak'   => array( 'andrzej-juskowiak-2009' ),
	'sascha-roesler'      => array( 'sascha-roesler-2009' ),
	'raffael'             => array( 'raffael-2015', '0% 0%' ),
	'jupp-heynckes'       => array( 'jupp-heynckes-1975', '50% 0%' ),
	'marcell-jansen'      => array( 'marcell-jansen-2005' ),
	'denis-zakaria'       => array( 'denis-zakaria-2025' ),
	'bachirou-salou'      => array( 'bachirou-salou-2016' ),
	'tony-jantschke'      => array( 'tony-jantschke-2015' ),
	'ioan-lupescu'        => array( 'ioan-lupescu-2018' ),
	'luca-netz'           => array( 'luca-netz-2022' ),
	'igor-de-camargo'     => array( 'igor-de-camargo-2011' ),
	'vaclav-sverkos'      => array( 'vaclav-sverkos-2007' ),
	'branimir-hrgota'     => array( 'branimir-hrgota-2012' ),
	'patrick-paauwe'      => array( 'patrick-paauwe-2008' ),
	'michael-cuisance'    => array( 'michael-cuisance-2019' ),
	'marco-reus'          => array( 'marco-reus-2009' ),
	'stephane-stassin'    => array( 'stephane-stassin-1997' ),
	'roberto-colautti'    => array( 'roberto-colautti-2007' ),
	'mahmoud-dahoud'      => array( 'mahmoud-dahoud-2015' ),
	'roman-neustaedter'   => array( 'roman-neustaedter-2015' ),
	'marcel-ketelaer'     => array( 'marcel-ketelaer-2014' ),
	'andre-hahn'          => array( 'andre-hahn-2015', '50% 0%' ),
	'marvin-compper'      => array( 'marvin-compper-2006' ),
	'nathan-ngoumou'      => array( 'nathan-ngoumou-2022' ),
	'steffen-korell'      => array( 'steffen-korell-2008' ),
	'josip-drmic'         => array( 'josip-drmic-2015', '60% 0%' ),
	'thomas-kleine'       => array( 'thomas-kleine-2008' ),
	'laszlo-benes'        => array( 'laszlo-benes-2026' ),
	'kasper-bogelund'     => array( 'kasper-bogelund-2008' ),
	'julian-weigl'        => array( 'julian-weigl-2015' ),
);

/** Wer heute drankommen kann: Spieler mit eigener Seite, deren Foto im Lager liegt. */
function dct_werist_leute() {
	return array_filter( DCT_WERIST, fn( $f, $id ) => isset( dct_gladbacher()[ $id ] ) && dct_lager_foto( $f[0] ), ARRAY_FILTER_USE_BOTH );
}

/** Die übrigen elf Namen: Spieler, die etwa zur selben Zeit kamen und wieder weg sind. Wer jung gestorben ist oder wessen Geschichte Hilfe-Nummern braucht, gehört nicht in ein Ratespiel. */
function dct_werist_andere( $id, $nr ) {
	$alle = dct_gladbacher();
	$von  = $alle[ $id ]['z'][0][0];
	$ok   = array_filter( $alle, fn( $e ) => $e['id'] !== $id && $e['sp'] > 29 && ! empty( end( $e['z'] )[1] ) && empty( dct_gladbacher_texte()[ $e['id'] ]['hinweis'] ) && ( empty( $e['x'] ) || (int) $e['x'] - (int) $e['g'] > 50 ) );
	uasort( $ok, fn( $a, $b ) => array( abs( $a['z'][0][0] - $von ), $a['id'] ) <=> array( abs( $b['z'][0][0] - $von ), $b['id'] ) );
	$ok = array_keys( array_slice( $ok, 0, 20, true ) );
	usort( $ok, fn( $a, $b ) => md5( "gesicht $nr $a" ) <=> md5( "gesicht $nr $b" ) );
	return array_slice( $ok, 0, 11 );
}

/**
 * Der Gesuchte des Tages: Nummer, Spieler, Foto ohne Namen in der Beschreibung, zwölf Namen und drei Hinweise, vom schweren zum leichten. Null ohne Fotos.
 */
function dct_werist( $nr = null ) {
	$nr    = $nr ?? dct_raetsel_nummer();
	$leute = dct_werist_leute();
	$n     = count( $leute );
	if ( $n < 24 ) {
		return null;
	}
	$id        = array_keys( $leute )[ ( ( $nr - 1 ) % $n + $n ) % $n ];
	$e         = dct_gladbacher()[ $id ];
	$f         = dct_lager_foto( $leute[ $id ][0] );
	$f['a']    = dct_werist_ohne_namen( $f['a'], $e );
	$wahl      = array_intersect_key( dct_gladbacher(), array_flip( array_merge( array( $id ), dct_werist_andere( $id, $nr ) ) ) );
	$nach      = fn( $x ) => strtolower( remove_accents( dct_gladbacher_nach( $x ) . ' ' . $x['n'] ) );
	uasort( $wahl, fn( $a, $b ) => $nach( $a ) <=> $nach( $b ) );
	return array(
		'nr'         => $nr,
		'kurz'       => $id,
		'wer'        => $e,
		'foto'       => $f,
		'ausschnitt' => $leute[ $id ][1] ?? '50% 5%',
		'wahl'       => array_map( fn( $x ) => $x['n'], $wahl ),
		'hinweise'   => array(
			array( 'Position', dct_gladbacher_position( $e ) ),
			array( 'Geboren', substr( $e['g'], 0, 4 ) . ' in ' . $e['o'] ),
			array( 'In Gladbach', dct_gladbacher_zeit( $e ) . ', ' . dct_menge( $e['sp'], 'Ligaspiel', 'Ligaspiele' ) ),
		),
	);
}

/** „Daems lacht“ wird zu „Der Gesuchte lacht“. */
function dct_werist_ohne_namen( $text, $e ) {
	$namen = array_unique( array_filter( array( $e['n'], dct_gladbacher_nach( $e ), preg_replace( '/^.*\s/u', '', $e['n'] ) ) ) );
	usort( $namen, fn( $a, $b ) => strlen( $b ) <=> strlen( $a ) );
	return preg_replace( '/(?<!\pL)(?:' . implode( '|', array_map( fn( $n ) => preg_quote( $n, '/' ), $namen ) ) . ')(?!\pL)/iu', 'Der Gesuchte', $text );
}

/** Der Nachweis unter dem Foto, solange geraten wird: Urheber und Lizenz. Die Quelle nennt den Namen, sie steht in der Auflösung. */
function dct_werist_nachweis( $f ) {
	return preg_replace( '~, <a [^>]*>Quelle</a>~', '', dct_lager_nachweis( $f ) );
}
