<?php
/**
 * Hinweisseite bis zum Start. Ob sie zu sehen ist und was darauf steht, bestimmt das Plugin (Einstellungen → Hinweisseite).
 * Das Theme gibt ihr nur das Aussehen und zählt herunter, wenn im Text ein Datum mit Uhrzeit steht.
 * Ohne Theme zeigt das Plugin seine einfache Fassung.
 */
defined( 'ABSPATH' ) || exit;

/**
 * „… am 6. Januar 2027 um 18 Uhr“ als Zeitpunkt, sonst null.
 */
function dct_hinweis_zeit( $text ) {
	$monate = array( 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	if ( ! preg_match( '/(\d{1,2})\.\s*(' . implode( '|', $monate ) . ')\s+(\d{4})\s+um\s+(\d{1,2})(?:[:.](\d{2}))?\s*Uhr/u', $text, $m ) ) {
		return null;
	}
	$monat = array_search( $m[2], $monate, true ) + 1;
	return checkdate( $monat, (int) $m[1], (int) $m[3] ) && $m[4] < 24 && ( $m[5] ?? 0 ) < 60
		? new DateTimeImmutable( sprintf( '%d-%02d-%02d %02d:%02d', $m[3], $monat, $m[1], $m[4], $m[5] ?? 0 ), wp_timezone() )
		: null;
}

/**
 * Tage, Stunden und angefangene Minuten bis dahin.
 */
function dct_hinweis_rest( $sekunden ) {
	$minuten = (int) ceil( max( 0, $sekunden ) / 60 );
	return array( intdiv( $minuten, 1440 ), intdiv( $minuten % 1440, 60 ), $minuten % 60 );
}

add_action( 'template_redirect', function () {
	if ( ! function_exists( 'dcw_st_einstellungen' ) || ! function_exists( 'dcw_st_durchlassen' ) || ! function_exists( 'dcw_st_pflichtseiten' ) ) {
		return;
	}
	$d    = dcw_st_einstellungen();
	$link = isset( $_GET['fd_vorschau'] ) && is_string( $_GET['fd_vorschau'] ) ? wp_unslash( $_GET['fd_vorschau'] ) : ''; // phpcs:ignore WordPress.Security -- nur verglichen
	// Den geheimen Link nimmt das Plugin an, es setzt dabei auch das Cookie.
	if ( empty( $d['an'] ) || '' !== $d['schluessel'] && hash_equals( $d['schluessel'], $link ) || dcw_st_durchlassen( $d ) ) {
		return;
	}
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	nocache_headers();
	status_header( 503 );
	$zeit = dct_hinweis_zeit( $d['text'] );
	header( 'Retry-After: ' . ( $zeit ? max( 600, $zeit->getTimestamp() - time() ) : DAY_IN_SECONDS ) );
	header( 'X-Robots-Tag: noindex' );
	header( 'Content-Type: text/html; charset=UTF-8' );
	dct_hinweisseite( $d['text'], $zeit );
	exit;
}, -1 );

function dct_hinweisseite( $text, $zeit ) {
	$basis = get_template_directory_uri();
	$rest  = $zeit ? dct_hinweis_rest( $zeit->getTimestamp() - time() ) : array();
	?>
<!doctype html>
<html lang="de">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<meta name="theme-color" content="#0a1210">
	<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( "$basis/zeichen.svg" ); ?>">
	<link rel="apple-touch-icon" href="<?php echo esc_url( "$basis/zeichen-180.png" ); ?>">
	<link rel="preload" href="<?php echo esc_url( "$basis/fonts/sofia-latin.woff2?v=2" ); ?>" as="font" type="font/woff2" crossorigin>
	<?php // phpcs:disable WordPress.WP.EnqueuedResources -- diese Seite läuft ohne wp_head, damit nichts vom Blog hineingerät ?>
	<link rel="stylesheet" href="<?php echo esc_url( dct_stil_adresse( 'blog' ) . '?ver=' . DCT_VERSION ); ?>">
	<?php if ( $zeit ) : ?>
		<script src="<?php echo esc_url( "$basis/js/hinweis.js?ver=" . DCT_VERSION ); ?>" defer></script>
	<?php endif; ?>
	<?php // phpcs:enable ?>
</head>
<body class="bald">
	<main class="bald__seite">
		<div class="bald__bild"><?php echo dct_motiv( 'abend', 'motiv', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="bald__text">
			<p class="marke">Fohlendaten <span class="marke__zusatz">Der unabhängige Gladbach-Blog</span></p>
			<?php // „6. Januar 2027“ und „um 18 Uhr“ stehen jeweils in einer Zeile. ?>
			<h1><?php echo dct_zusammen( esc_html( preg_replace( '/(?<=\d\.) (?=\p{Lu}\p{L}+ \d{4})|(?<=\p{L}) (?=\d{4}\b)|(?<=\bum) (?=\d)/u', "\u{a0}", $zeit ? rtrim( $text, '. ' ) : $text ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
			<?php if ( $rest && array_sum( $rest ) ) : ?>
				<p class="bald__uhr" role="timer" data-anpfiff="<?php echo esc_attr( $zeit->format( 'c' ) ); ?>">
					<?php foreach ( array( array( 'Tag', 'Tage' ), array( 'Stunde', 'Stunden' ), array( 'Minute', 'Minuten' ) ) as $i => $wort ) : ?>
						<span><b><?php echo (int) $rest[ $i ]; ?></b> <small data-wort="<?php echo esc_attr( implode( '|', $wort ) ); ?>"><?php echo esc_html( $wort[ 1 === $rest[ $i ] ? 0 : 1 ] ); ?></small></span>
					<?php endforeach; ?>
				</p>
			<?php elseif ( $zeit && $zeit->getTimestamp() > time() - DAY_IN_SECONDS ) : ?>
				<p class="bald__uhr ist-soweit" role="timer" data-anpfiff="<?php echo esc_attr( $zeit->format( 'c' ) ); ?>">Gleich geht es los</p>
			<?php endif; ?>
			<?php $links = dcw_st_pflichtseiten(); ?>
			<?php if ( $links ) : // Mehr als den Hinweis gibt es erst, wenn auch das Impressum da ist. ?>
				<p class="bald__worum">Datenchecks, Vorberichte und Geschichten vom Bökelberg. In jedem Beitrag steht, woher die Zahlen kommen.</p>
			<?php endif; ?>
			<p class="bald__klein">Unabhängiger Fanblog, nicht verbunden mit Borussia Mönchengladbach.</p>
			<?php if ( $links ) : ?>
				<p class="bald__links">
					<?php foreach ( $links as $name => $id ) : ?>
						<a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( $name ); ?></a>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>
			<p class="bildtext"><?php echo dct_motiv_nachweis( 'abend' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</div>
	</main>
</body>
</html>
	<?php
}
