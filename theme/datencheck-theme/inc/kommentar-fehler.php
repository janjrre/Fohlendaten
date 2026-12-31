<?php
/**
 * Klappt ein Kommentar nicht, zeigt WordPress sonst eine graue Seite ohne Kopf und Menü. Hier steht der Grund, und das Formular ist noch ausgefüllt.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'wp_die_handler', fn( $wer ) => 'wp-comments-post.php' === ( $GLOBALS['pagenow'] ?? '' ) ? 'dct_kommentar_fehler' : $wer );

/**
 * In der Vorschau sind die Beiträge noch Entwürfe. WordPress bricht dort ohne ein Wort ab, und man sieht eine leere Seite.
 */
function dct_kommentar_im_entwurf() {
	if ( dct_vorschau() ) {
		wp_die( 'Dieser Beitrag ist noch nicht veröffentlicht. Kommentieren kannst du, sobald er online ist.', '', 403 );
	}
}
add_action( 'comment_on_draft', 'dct_kommentar_im_entwurf' );

/**
 * Was der Leser geschrieben hatte. Es kommt aus der eigenen Anfrage und wird nur an ihn zurückgegeben.
 */
function dct_kommentar_eingabe( $feld ) {
	$wert = $_POST[ $feld ] ?? ''; // phpcs:ignore WordPress.Security -- wird nur wieder angezeigt, jede Ausgabe ist escaped
	return is_string( $wert ) ? trim( wp_unslash( $wert ) ) : '';
}

function dct_kommentar_fehler( $meldung, $titel = '', $args = array() ) {
	list( $meldung, , $args ) = _wp_die_process_input( $meldung, $titel, $args );
	$post    = get_post( absint( dct_kommentar_eingabe( 'comment_post_ID' ) ) );
	$offen   = $post && is_post_publicly_viewable( $post );
	$post    = $post && ( $offen || dct_vorschau() ) && ! post_password_required( $post ) ? $post : null;
	$doppelt = 409 === (int) $args['response'];
	$nochmal = $offen && $post && ! $doppelt && ! did_action( 'comment_on_draft' ) && comments_open( $post );
	$meldung = trim( preg_replace( '#^\s*(?:<p>)?\s*<strong>[^<]*</strong>:?\s*#u', '', $meldung ) );
	if ( str_contains( $meldung, 'lade die Seite neu' ) ) {
		// Der Schutz vor Werbung im Plugin. Neu laden hilft auf dieser Seite nicht, noch einmal senden schon.
		$meldung = 'Entweder ging es schneller, als unser Schutz vor Werbung erlaubt, oder die Seite war mehr als zwei Tage offen. Schick ihn einfach noch einmal ab.';
	}

	if ( ! headers_sent() ) {
		status_header( $args['response'] );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
	}
	// Kopf und Fuß fragen ab, auf welcher Seite sie stehen. Hier gibt es keine, also gilt dasselbe wie bei „nicht gefunden“.
	$GLOBALS['wp_query']->set_404();
	add_filter( 'pre_get_document_title', fn() => ( $doppelt ? 'Doppelter Kommentar' : 'Kommentar nicht gesendet' ) . ' – ' . get_bloginfo( 'name' ), 99 );
	add_filter( 'wp_robots', 'wp_robots_no_robots' );

	get_header();
	?>
	<main id="main" class="fehlt">
		<header class="auftakt auftakt--dunkel">
			<div class="auftakt__text">
				<h1><?php echo $doppelt ? 'Den hast du schon geschickt' : 'Dein Kommentar ist noch nicht da'; ?></h1>
				<p class="auftakt__vor"><?php echo $doppelt ? 'Derselbe Kommentar liegt schon bei uns. Er erscheint für alle, sobald wir ihn gelesen haben.' : wp_kses( $meldung, array( 'a' => array( 'href' => array() ) ) ); ?></p>
				<?php if ( $post ) : ?>
					<p><a class="knopf" href="<?php echo esc_url( get_permalink( $post ) . '#kommentare' ); ?>">Zurück zum Beitrag</a></p>
				<?php endif; ?>
			</div>
		</header>
		<?php if ( $nochmal ) : ?>
			<section class="kommentare" id="kommentare">
				<?php dct_kommentar_nochmal( $post ); ?>
			</section>
		<?php endif; ?>
	</main>
	<?php
	get_footer();
	if ( $args['exit'] ) {
		die();
	}
}

/**
 * Das Formular mit allem, was schon drinstand.
 */
function dct_kommentar_nochmal( $post ) {
	$_GET['replytocom'] = absint( dct_kommentar_eingabe( 'comment_parent' ) );
	add_filter( 'wp_get_current_commenter', fn( $wer ) => array_merge( $wer, array(
		'comment_author'       => esc_attr( dct_kommentar_eingabe( 'author' ) ),
		'comment_author_email' => esc_attr( dct_kommentar_eingabe( 'email' ) ),
	) ) );
	// WordPress setzt das Häkchen fürs Merken, sobald eine Adresse im Feld steht. Gesetzt sein darf es nur, wenn der Leser es selbst gesetzt hat.
	add_filter( 'comment_form_field_cookies', fn( $feld ) => dct_kommentar_eingabe( 'wp-comment-cookies-consent' ) === '' ? preg_replace( '/\schecked(?:=(["\'])checked\1)?/', '', $feld ) : $feld );
	add_filter( 'comment_form_field_comment', fn( $feld ) => str_replace( '</textarea>', esc_textarea( dct_kommentar_eingabe( 'comment' ) ) . '</textarea>', $feld ) );
	comment_form( array(
		'title_reply'          => 'Noch einmal versuchen',
		'title_reply_to'       => '%s antworten',
		'cancel_reply_link'    => ' ',
		'label_submit'         => 'Kommentar senden',
		'comment_notes_before' => '<p class="kommentare__hinweis">Dein Text ist noch da. Felder mit * sind Pflicht.</p>',
	), $post );
}
