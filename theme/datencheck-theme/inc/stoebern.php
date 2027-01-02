<?php
/**
 * Alles zum Nachschlagen und Ausprobieren an einem Ort: das Gladbach-Archiv mit seiner Seite, sein Auftakt und die Kacheln auf
 * der Startseite, Links in der Fußzeile und Stichworte für die Suche.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Die Werkzeuge, die es schon als Seite gibt: slug, name, text, url, worte (für die Suche), art (Farbe der Kachel).
 */
function dct_werkzeuge() {
	static $liste = null;
	if ( null !== $liste ) {
		return $liste;
	}
	$liste = array();
	$alle  = array(
		'prognose'        => array( 'Steigt Gladbach ab?', 'Der Rest der Saison, 20.000-mal durchgespielt. Und wem du am Wochenende die Daumen drückst.', 'prognose abstieg steigt-gladbach absteigen wahrscheinlichkeit relegation klassenerhalt simulation chance restprogramm', 'hell' ),
		'spieltag'        => array( 'Spieltag live', 'Alle Stände, die Tabelle dazu und was sie für Gladbach heißen. Dazu jeder Spieltag der Saison.', 'spieltag live liveticker blitztabelle ergebnisse konferenz stand', 'gruen' ),
		'spieler'         => array( 'Gladbachs Kader', 'Jeder Profi, jeder Einsatz, jedes Tor', 'spieler kader profi profis mannschaft team torwart torhueter verteidiger mittelfeld stuermer rueckennummer trikotnummer vertrag vertraege staerken schwaechen', 'dunkel' ),
		'vergleich'       => array( 'Spielervergleich', 'Zwei Gladbacher nebeneinander, Wert für Wert', 'vergleich vergleichen spielervergleich besser', 'dunkel' ),
		'transfers'       => array( 'Transfers und Gerüchte', 'Wer kommt, wer geht und wie wahrscheinlich das ist. Mit allen Quellen.', 'transfer transfers wechsel geruecht geruechte zugang abgang neuzugang leihe abloese winterpause transferfenster', 'gruen' ),
		'jedes-spiel'     => array( 'Jedes Spiel', 'Alle Ligaspiele seit 1965 in einem Bild', 'alle spiele bild grafik ueberblick geschichte serie heim auswaerts', 'dunkel' ),
		'minute-fuer-minute' => array( 'Minute für Minute', 'Wann Gladbachs Tore fielen, von der 1. bis zur 90.', 'minute minuten tor tore spaet frueh schnell nachspielzeit schlussphase wann viertelstunde', 'dunkel' ),
		'gladbacher'      => array( 'Alle Gladbacher', 'Jeder, der hier spielte, mit eigener Seite', 'gladbacher spieler ehemalige alle-spieler legende legenden rekordspieler nationalspieler mannschaft namen steckbrief frueher', 'dunkel' ),
		'torjaeger'       => array( 'Gladbachs Torjäger', 'Wer die Tore seit 1965 schoss, Saison für Saison', 'torjaeger torschuetze torschuetzen torschuetzenliste torschuetzenkoenig rekordtorschuetze meisten-tore meiste-tore knipser stuermer angreifer treffer', 'dunkel' ),
		'juengste-torschuetzen' => array( 'So jung waren die Fohlen', 'Jedes Tor nach dem Alter des Schützen, vom Jüngsten bis zum Ältesten', 'jung juengste juengster aelteste aeltester alter teenager fohlen talent talente nachwuchs torschuetze altersschnitt durchschnittsalter', 'dunkel' ),
		'ueberraschungen' => array( 'Größte Überraschungen', 'Welche Siege keiner kommen sah, und wie die Chancen vor jedem Bundesligaspiel standen', 'ueberraschung ueberraschungen sensation wunder aussenseiter favorit chance chancen wahrscheinlichkeit quote unerwartet blamage', 'dunkel' ),
		'saisonschal'     => array( 'Der Saisonschal', 'Jede Saison seit 1965 als Schal, ein Streifen je Spiel, zum Teilen und Nachstricken', 'schal schals fanschal stricken strickanleitung wolle handarbeit streifen hintergrund hintergrundbild wallpaper handy geschenk', 'dunkel' ),
		'praesidenten-und-manager' => array( 'Präsidenten und Manager', 'Wer den Verein geführt hat, und was auf der Brust stand', 'praesident praesidenten vorstand manager sportdirektor sportchef geschaeftsfuehrer boss chef verein fuehrung sponsor sponsoren hauptsponsor trikot trikots trikotsponsor werbung ausruester puma beyer grashoff koenigs bonhof eberl ruessmann schroeder virkus hochstaetter pander ruhrgas erdgas datsun tuborg trigema diebels belinea jever kyocera postbank flatex reuter', 'dunkel' ),
		'kamen-und-gingen' => array( 'Kamen und gingen', 'Woher die Gladbacher kamen, wohin sie gingen und wer zurückkam', 'wechsel transfer transfers zugang zugaenge abgang abgaenge gewechselt verkauft gekauft verein vereine rueckkehr rueckkehrer zurueck bayern muenchen leihe frueher', 'gruen' ),
		'wm-und-em'       => array( 'Gladbacher bei WM und EM', 'Wer als Gladbacher mitfuhr und wer mit dem Titel zurückkam', 'wm em weltmeister europameister weltmeisterschaft europameisterschaft turnier turniere nationalspieler nationalmannschaft laenderspiel laenderspiele deutschland schweiz', 'dunkel' ),
		'nationalspieler' => array( 'Nationalspieler', 'Alle Gladbacher mit Länderspielen, dazu Deutschland gegen die Weltauswahl', 'nationalspieler nationalelf nationalmannschaft laenderspiel laenderspiele laender land deutschland dfb dfb-elf auswahl weltauswahl rekordnationalspieler daenemark schweiz oesterreich schweden belgien norwegen japan usa', 'dunkel' ),
		'ausgerechnet'    => array( 'Ausgerechnet', 'Wer gegen Gladbach traf und selbst Gladbacher war oder wurde', 'ausgerechnet ex-gladbacher ex-spieler ehemalige ehemaliger alte bekannte gegentor gegentore tore-gegen-gladbach wiedersehen rueckkehr gegner reus siegtor', 'dunkel' ),
		'kalender'        => array( 'Kalender', 'Jeder Tag im Jahr mit allen Spielen, Geburtstagen und Fotos von Gladbach', 'kalender jahrestag jahrestage kalenderblatt heute-vor tag-fuer-tag datum monat januar februar maerz april mai juni juli august september oktober november dezember schalttag weihnachten silvester', 'dunkel' ),
		'titelrennen'     => array( 'Titelrennen', 'Acht Saisons, in denen es um die Meisterschaft ging, Spieltag für Spieltag zum Ansehen', 'titelrennen titelkampf meister meisterschaft meisterschaften meisterjahre meisterkampf deutscher-meister schale meisterschale tabellenfuehrer tabellenfuehrung tabellenspitze spitzenreiter herbstmeister vizemeister zweiter punktgleich vorsprung rueckstand drei-punkte zwei-punkte drei-punkte-regel 12:0', 'dunkel' ),
		'wie-ging-das-aus' => array( 'Wie ging das aus?', 'Minute und Spielstand einstellen und sehen, wie Gladbachs Spiele von da an endeten', 'pausenstand halbzeitstand zur-pause fuehrung rueckstand vorsprung halbzeit gedreht drehen wende aufholjagd verspielt noch-gewonnen noch-verloren wahrscheinlichkeit reicht-das wie-endeten verlauf spielverlauf', 'dunkel' ),
		'wo-stand-gladbach' => array( 'Wo stand Gladbach?', 'Jeder Tabellenplatz nach jedem Ligaspiel seit 1965 in einem Bild', 'tabellenplatz tabellenplaetze tabelle platz platzierung verlauf tabellenverlauf tabellenfuehrer tabellenfuehrung spitzenreiter erster letzter schlusslicht abstiegsplatz abstiegsplaetze fieberkurve stand damals aufholjagd absturz', 'dunkel' ),
		'vornamen'        => array( 'Heißt einer wie du?', 'Tipp deinen Namen und sieh, welche Gladbacher so hießen', 'vorname vornamen name namen nachname nachnamen heisst heissen heisse wie heisst du haeufigster haeufigste namensvetter thomas', 'gruen' ),
		'anstosszeiten'   => array( 'Samstag, halb vier', 'Ein Stundenplan mit allen Anstoßzeiten seit 2009 und was dabei herauskam', 'anstoss anstosszeit anstosszeiten anpfiff anpfiffzeit anpfiffzeiten uhrzeit uhrzeiten wochentag wochentage samstag samstags sonntag sonntags freitag freitags freitagabend samstagabend sonntagabend montag montags montagsspiel montagsspiele dienstag mittwoch donnerstag englische-woche halb-vier halb-sieben halb-neun topspiel abendspiel abendspiele flutlicht flutlichtspiel stundenplan 15-30 18-30 20-30 17-30', 'dunkel' ),
		'zuschauer'       => array( 'Volle Hütte', 'Wie viele Zuschauer seit 1965 kamen, jede Saison als Blick ins Stadion', 'zuschauer zuschauerzahl zuschauerzahlen zuschauerschnitt besucher besucherzahl kulisse ausverkauft auslastung voll leer stadion fans raenge geisterspiel geisterspiele corona minuskulisse zuschauerrekord zuschauerminusrekord tasmania 827', 'dunkel' ),
		'ewige-tabelle'   => array( 'Ewige Tabelle', 'Alle Bundesligaspiele seit 1963 in einer Tabelle, mit Gladbachs Weg und dem Vergleich mit jedem anderen Verein', 'ewige tabelle bundesliga ewig aller-zeiten alltime all-time gesamttabelle bundesligatabelle rangliste platz punkte vergleich drei-punkte-regel vorsprung rueckstand abstand koeln bayern hsv dino tasmania', 'dunkel' ),
		'ueber-ecken'     => array( 'Über wie viele Ecken?', 'Wähl zwei Gladbacher und sieh, über welche Mitspieler sie sich kennen', 'ueber-wie-viele-ecken wie-viele-ecken ueber-ecken mitspieler teamkollege teamkollegen mannschaftskamerad mannschaftskameraden zusammengespielt verbindung verbindungen kennen kennt bekannte kette kevin-bacon', 'dunkel' ),
		'schiedsrichter'  => array( 'Die Schiedsrichter', 'Wer Gladbach bis 2008 am häufigsten pfiff und wie die Spiele ausgingen', 'schiedsrichter schiri schiris pfeife unparteiischer unparteiische referee gespann linienrichter gelbe karte phantomtor', 'dunkel' ),
		'rekorde'         => array( 'Gladbachs Rekorde', 'Höchste Siege, größte Aufholjagden, längste Serien', 'rekord rekorde hoechster hoechste groesste groesster laengste meiste wenigste bestmarke superlative aufholjagd 12:0 rekordspieler rekordsieg rekordniederlage', 'dunkel' ),
		'jahrhundertelf'  => array( 'Die Jahrhundertelf', 'Die Elf der Fans von 2000, und wer sonst noch gewählt wurde', 'jahrhundertelf jahrhundert elf jahrhundertmannschaft traumelf beste spieler legende legenden wahl gewaehlt fussballer des jahres torschuetzenkoenig torschuetzenkoenige goldener ball ballon dor weltfussballer hall of fame auszeichnung ehrung mannschaft des jahres', 'dunkel' ),
		'tore-des-monats' => array( 'Tore des Monats', 'Die schönsten Tore seit 1971, gewählt in der Sportschau', 'tor tore monat monats jahr jahres sportschau schoenstes schoenste traumtor fallrueckzieher volley hacke scorpion-kick wahl gewaehlt auszeichnung', 'dunkel' ),
		'elfmeter'        => array( 'Vom Punkt', 'Alle Elfmeter seit 1965 in einem Tor', 'elfmeter elfer strafstoss strafstoesse elfmeterpunkt elfmeterschuetze elfmeterschuetzen punkt verschossen verwandelt', 'dunkel' ),
		'geburtsorte'     => array( 'Geburtsorte', 'Jeder Gladbacher auf einer Karte, in deren Mitte Mönchengladbach liegt', 'geburtsort geburtsorte geboren herkunft heimat woher land laender ausland nationalitaet karte weltkarte stadt stadtkind einheimisch', 'dunkel' ),
		'sammelalbum'     => array( 'Das Sammelalbum', 'Alle Gladbacher als Klebebilder, und von wem uns noch eins fehlt', 'sammelalbum album sammelbild sammelbilder klebebild klebebilder sticker tauschen foto schicken einsenden mitmachen portraet portraets', 'dunkel' ),
		'die-u23'         => array( 'Die U23', 'Gladbachs zweite Mannschaft: jede Saison seit 1980 und jedes Ligaspiel seit 1997', 'u23 die-u23 u-23 zweite zweite-mannschaft reserve amateure amateur regionalliga oberliga verbandsliga regionalliga-west nachwuchs talente gladbach-ii', 'dunkel' ),
		'jugend'          => array( 'Die Jugend', 'U17 und U19: zwei Meistertitel, jede Saison seit 2003 und jedes Spiel, das wir gefunden haben', 'jugend u17 u-17 u19 u-19 junioren a-jugend b-jugend a-junioren b-junioren nachwuchs nachwuchsliga junioren-bundesliga youth-league talente fohlenstall fohlenplatz niederrheinpokal jugendmeister deutscher-jugendmeister', 'dunkel' ),
		'frauen'          => array( 'Die Frauen', '23 Spielzeiten, vier Ligen, zweimal Bundesliga und dazwischen kaum ein Jahr Ruhe', 'frauen frauenfussball fussballerinnen damen frauenmannschaft frauen-bundesliga grenzlandstadion spielerin spielerinnen maedchen juniorinnen torschuetzenkoenigin sabbah tichelkamp giesen frehse spengler cameron bellinghoven bogenschuetz zielinski', 'dunkel' ),
		'geschichte'      => array( 'Rauf und runter', 'Gladbachs Geschichte von 1900 bis heute', 'geschichte chronik historie gruendung gegruendet titel meister abstieg aufstieg fohlen fohlenelf boekelberg legende', 'dunkel' ),
		'fotos'           => array( 'Gladbach in Bildern', 'Alle Fotos nach Jahren, vom Bökelberg bis heute', 'foto fotos bild bilder album fotoalbum galerie aufnahme fotograf boekelberg frueher damals', 'dunkel' ),
		'zu-hause'        => array( 'Zu Hause', 'Alle Heimspiele auf zwei Tribünen, Bökelberg und Park', 'stadion zuhause heim heimspiel heimspiele heimstaerke heimbilanz boekelberg borussia park tribuene platz sitz zuschauer ausverkauft besucher rheinstadion', 'dunkel' ),
		'auswaerts'       => array( 'Auswärts', 'Alle Reisen seit 1965 auf einer Karte', 'auswaerts auswaertsfahrt karte landkarte reise kilometer entfernung stadt fahrt europa', 'dunkel' ),
		'spielarchiv'     => array( 'Spielarchiv', 'Jedes Ligaspiel seit 1965, nach Ergebnis und Gegner', 'archiv spielarchiv ergebnisse statistik statistiken rekord hoechster hoechste', 'dunkel' ),
		'spielzeiten'     => array( 'Alle Spielzeiten', 'Gladbachs Weg durch jede Saison', 'spielzeit spielzeiten saisons 2-liga zweite-liga zweiten-liga meister pokalsieg titel abschlusstabelle geschichte oberliga oberliga-west regionalliga fuenfziger sechziger', 'dunkel' ),
		'duelle'          => array( 'Alle Gegner', 'Bilanz und jedes Duell, von Aachen bis Wuppertal', 'gegner bilanz duell duelle angstgegner lieblingsgegner', 'dunkel' ),
		'pokal'           => array( 'Pokal und Europa', 'Wie weit kam Gladbach in jedem Jahr?', 'pokal pokalsieg dfb europapokal europa uefa uefa-cup champions league landesmeister pokalsieger pokalfinale finale endspiel elfmeterschiessen elfmeter elfer titel', 'dunkel' ),
		'grosse-abende'   => array( 'Große Abende', 'Pokal und Europa, mit dem Spielstand als Kurve', 'abend abende pokal pokalsieg europa europapokal uefa champions league landesmeister finale endspiel halbfinale legendaer unvergessen spielstand kurve', 'dunkel' ),
		'trainer'         => array( 'Alle Trainer', 'Wer wie lange blieb und was es brachte', 'trainer coach', 'dunkel' ),
		'rettungsrechner' => array( 'Reicht das noch?', 'Tipp das Restprogramm im Rettungsrechner', 'rettung rechner klassenerhalt abstieg relegation tabellenrechner', 'gruen' ),
		'abpfiff'         => array( 'Wann müsste Schluss sein?', 'Die Tabelle für jede Minute', 'abpfiff minute schlussphase nachspielzeit pause halbzeit tabelle gegentore spaet uhr', 'gruen' ),
		'deine-spiele'    => array( 'Deine Spiele', 'Bei welchen warst du im Stadion?', 'stadion besuch stadionbesuch dabei dauerkarte heimspiele bilanz gesehen groundhopping meine', 'dunkel' ),
		'geburtstag'      => array( 'Dein Geburtstag', 'Wo stand Gladbach, als du geboren wurdest?', 'geburt geboren', 'gruen' ),
		'deine-elf'       => array( 'Deine Elf', 'Wen würdest du aufstellen?', 'elf aufstellung formation startelf kader taktik', 'gruen' ),
		'stadionheft'     => array( 'Das Stadionheft', 'Das nächste Spiel auf einem Blatt A4, zum Drucken und Falten', 'stadionheft heft programmheft drucken ausdrucken falten papier basteln pdf vorschau mitschreiben', 'gruen' ),
		'raetsel'         => array( 'Rätsel des Tages', 'Jeden Tag eine Saison, ein Gesicht und einen Torjäger erraten', 'raetsel erraten wer ist das foto', 'gruen' ),
		'tippspiel'       => array( 'Tippspiel', 'Jedes Spiel von Gladbach tippen, gegen unsere Rechnung', 'tipp tipps tippen tippspiel tipprunde kicktipp ergebnis vorhersage naechstes punkte', 'gruen' ),
		'quiz'            => array( 'Quiz zur Kull', 'Wie gut kennst du die alten Geschichten?', 'quiz', 'gruen' ),
		'begriffe'        => array( 'Begriffe erklärt', 'Was Expected Goals und Co. bedeuten', 'begriff lexikon glossar statistik', 'dunkel' ),
	);
	if ( ! dct_spieler_daten()['spieler'] ) {
		unset( $alle['spieler'], $alle['vergleich'] ); // Ohne Zahlen wären beide Seiten leer.
	}
	foreach ( $alle as $slug => $w ) {
		$seite = dct_seite( $slug );
		if ( $seite && 'publish' === get_post_status( $seite ) ) {
			$liste[] = array( 'slug' => $slug, 'id' => $seite->ID, 'name' => $w[0], 'text' => $w[1], 'worte' => $w[2], 'art' => $w[3], 'url' => get_permalink( $seite ) );
		}
	}
	return $liste;
}

/** Die Seite „Das Gladbach-Archiv“. Bis Fassung 4.85 hieß sie „Zum Stöbern“. */
function dct_stoebern_seite() {
	$seite = dct_seite( 'archiv' ) ?? dct_seite( 'stoebern' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/** Was in welchem Regal steht. Ein Feld mit Namen wird eine eigene Gruppe mit Überschrift. */
function dct_regale() {
	return array(
		'archiv' => array(
			'jedes-spiel',
			'geschichte',
			'Spieler und Trainer'    => array( 'gladbacher', 'torjaeger', 'vornamen', 'jahrhundertelf', 'geburtsorte', 'kamen-und-gingen', 'ueber-ecken', 'ausgerechnet', 'nationalspieler', 'wm-und-em', 'juengste-torschuetzen', 'trainer', 'praesidenten-und-manager' ),
			'Spiele und Gegner'      => array( 'rekorde', 'wo-stand-gladbach', 'titelrennen', 'ewige-tabelle', 'duelle', 'tore-des-monats', 'elfmeter', 'spielarchiv', 'zu-hause', 'zuschauer', 'auswaerts', 'anstosszeiten', 'minute-fuer-minute', 'wie-ging-das-aus', 'ueberraschungen', 'schiedsrichter' ),
			'Jahre und Bilder'       => array( 'spielzeiten', 'kalender', 'saisonschal', 'pokal', 'grosse-abende', 'geburtstag', 'deine-spiele', 'sammelalbum', 'fotos' ),
			'Frauen, U23 und Jugend' => array( 'frauen', 'die-u23', 'jugend' ),
		),
		'saison' => array( 'prognose', 'spieler', 'spieltag', 'vergleich', 'transfers', 'abpfiff', 'rettungsrechner', 'deine-elf', 'stadionheft' ),
		'raten'  => array( 'raetsel', 'tippspiel', 'quiz', 'begriffe' ),
	);
}

/** Steht die Seite, die gerade zu sehen ist, in einem dieser Regale? */
function dct_im_regal( ...$regale ) {
	$slugs = array();
	foreach ( $regale as $regal ) {
		foreach ( dct_regale()[ $regal ] as $w ) {
			$slugs = array_merge( $slugs, (array) $w );
		}
	}
	return is_page( array_column( array_filter( dct_werkzeuge(), fn( $w ) => in_array( $w['slug'], $slugs, true ) ), 'id' ) );
}

/**
 * Auftakt des Archivs und was alles da ist. Auf der Startseite mit einer Wand aus Gesichtern, zwei Gladbacher sind heute groß, morgen andere.
 * Auf der eigenen Seite steht dort die Suche, sonst sähen beide am Handy gleich aus.
 *
 * @param string $ebene h2 auf der Startseite, h1 auf der eigenen Seite.
 */
function dct_archiv_auftakt( $ebene = 'h2' ) {
	$seite = dct_stoebern_seite();
	$zahl  = fn( $n ) => number_format( $n, 0, ',', '.' );
	$da    = array(
		'gladbacher'  => array( count( dct_gladbacher() ), 'Gladbacher' ),
		'jedes-spiel' => array( count( dct_alle_spiele() ), 'Ligaspiele' ),
		'spielzeiten' => array( count( dct_spielzeit_jahre() ), 'Spielzeiten' ),
		'trainer'     => array( count( array_unique( array_merge( array_column( dct_trainer_liste(), 0 ), ...array_column( dct_vorzeit_baenke(), 'wer' ) ) ) ), 'Trainer' ),
		'duelle'      => array( count( dct_duell_vereine() ), 'Gegner' ),
		'sammelalbum' => array( dct_sammel_da( dct_sammel_plaetze() ), 'Klebebilder' ),
	);
	$zahlen = '';
	foreach ( $da as $slug => $z ) {
		$zahlen .= dct_seite_url( $slug ) && $z[0] ? '<li><a href="' . esc_url( dct_seite_url( $slug ) ) . '"><b>' . $zahl( $z[0] ) . '</b> ' . esc_html( $z[1] ) . '</a></li>' : '';
	}
	if ( ! $seite || '' === $zahlen ) {
		return '';
	}
	$eigen    = 'h1' === $ebene;
	$gross    = $eigen ? array() : dct_gladbacher_heute( 2 );
	$gross    = 2 === count( $gross ) ? $gross : array();
	$gesichter = $gross ? dct_archiv_gesichter( 56, array_keys( $gross ) ) : array();
	$wand     = '';
	foreach ( count( $gesichter ) > 55 ? $gross : array() as $id => $k ) {
		$wand .= '<li><a href="' . esc_url( dct_gladbacher_url( $id ) ) . '">' . dct_foto_html( $k, '(min-width:960px) 25vw, 50vw', dct_gladbacher_blick( $k ) ) . '<span><b>' . esc_html( dct_gladbacher()[ $id ]['n'] ) . '</b> <small>' . esc_html( dct_gladbacher_texte()[ $id ]['satz'] ?? '' ) . '</small></span></a></li>';
	}
	// Die kleinen Gesichter sind zum Antippen da. Wer mit der Tastatur kommt, nimmt die Zahl darunter und findet dort alle Namen.
	$wand = $wand ? '<div class="halle__wand"><ul role="list">' . $wand . '</ul>' . implode( '', array_map( fn( $id, $bild ) => '<a href="' . esc_url( dct_gladbacher_url( $id ) ) . '" title="' . esc_attr( dct_gladbacher()[ $id ]['n'] ) . '" tabindex="-1" aria-hidden="true">' . $bild . '</a>', array_keys( $gesichter ), $gesichter ) ) . '</div>' : '';
	ob_start();
	if ( $eigen ) {
		$beispiel = fn( $wort ) => '<a href="' . esc_url( add_query_arg( 's', rawurlencode( $wort ), home_url( '/' ) ) ) . '" rel="nofollow">' . esc_html( $wort ) . '</a>';
		get_search_form( array( 'aria_label' => 'Im Archiv suchen', 'frage' => 'Spieler, Gegner oder Saison suchen' ) );
		echo '<p class="halle__beispiele">Etwa ' . $beispiel( 'Netzer' ) . ', ' . $beispiel( '1976/77' ) . ' oder ' . $beispiel( 'Inter Mailand' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
	}
	$suche = ob_get_clean();
	ob_start();
	if ( $wand ) {
		dct_fotozeile_zu( $gross );
	}
	$fuss = ob_get_clean();
	$fuss = $eigen ? '' : '<div class="halle__fuss"><p><a class="knopf" href="' . esc_url( get_permalink( $seite ) ) . '">Ins Archiv</a></p>' . $fuss . '</div>';
	$name = $eigen ? esc_html( get_the_title( $seite ) ) : '<a href="' . esc_url( get_permalink( $seite ) ) . '">' . esc_html( get_the_title( $seite ) ) . '</a>';
	return '<section class="halle" aria-labelledby="halle-titel"><div class="halle__oben"><' . $ebene . ' id="halle-titel">' . $name . '</' . $ebene . '><div><p>Wer hier spielte, wie es ausging und wo Gladbach am Ende stand: Hier kannst du alles nachschlagen. Und es kommt laufend etwas dazu.</p>' . $suche . '</div></div>'
		. $wand . '<ul class="halle__zahlen">' . $zahlen . '</ul>' . $fuss . '</section>';
}

/** So viele kleine Porträts, jeden Tag in anderer Reihenfolge, zuerst die alten Aufnahmen und die im Trikot von Gladbach: Kürzel => Bild. */
function dct_archiv_gesichter( $anzahl, $ohne = array() ) {
	$tag = wp_date( 'Ymd' );
	$da  = array();
	foreach ( array_diff( array_keys( dct_gladbacher() ), $ohne ) as $id ) {
		$f = dct_lager_gesicht_foto( $id );
		if ( $f ) {
			$da[ $id ] = array( empty( $f['wir'] ) && $f['jahr'] > 1989, crc32( $tag . $id ) );
		}
	}
	asort( $da );
	return array_map( 'dct_lager_gesicht', array_combine( $ids = array_keys( array_slice( $da, 0, $anzahl, true ) ), $ids ) );
}

/**
 * Das Bild einer Kachel, gezeichnet aus den echten Daten der Seite. Feld 160 mal 90.
 */
function dct_werkzeug_bild( $slug ) {
	$svg = '';
	switch ( $slug ) {
		case 'jedes-spiel':
			return dct_feld_silhouette();
		case 'stadionheft':
			return dct_heft_kachel();
		case 'minute-fuer-minute':
			return dct_minuten_silhouette();
		case 'gladbacher':
			return dct_gladbacher_silhouette();
		case 'torjaeger':
			return dct_torjaeger_silhouette();
		case 'juengste-torschuetzen':
			return dct_fohlen_silhouette();
		case 'kamen-und-gingen':
			return dct_wechsel_silhouette();
		case 'praesidenten-und-manager':
			return dct_amt_silhouette();
		case 'schiedsrichter':
			return dct_pfeife_silhouette();
		case 'wm-und-em':
			return dct_turniere_silhouette();
		case 'rekorde':
			return dct_rekord_silhouette();
		case 'jahrhundertelf':
			return dct_jelf_silhouette();
		case 'tore-des-monats':
			return dct_monatstor_silhouette();
		case 'elfmeter':
			return dct_vompunkt_silhouette();
		case 'geburtsorte':
			return dct_wiege_silhouette();
		case 'nationalspieler':
			return dct_nation_silhouette();
		case 'ausgerechnet':
			return dct_ausger_silhouette();
		case 'ueber-ecken':
			return dct_ecken_silhouette();
		case 'titelrennen':
			return dct_rennen_silhouette();
		case 'wie-ging-das-aus':
			return dct_ausgang_silhouette();
		case 'zuschauer':
			return dct_zuschauer_silhouette();
		case 'wo-stand-gladbach':
			return dct_wostand_silhouette();
		case 'vornamen':
			$svg = dct_vornamen_silhouette();
			break;
		case 'anstosszeiten':
			$svg = dct_anstoss_silhouette();
			break;
		case 'ewige-tabelle':
			return dct_ewig_silhouette();
		case 'kalender':
			return dct_tage_silhouette();
		case 'sammelalbum':
			return dct_sammel_silhouette();
		case 'frauen':
			return dct_frauen_silhouette();
		case 'die-u23':
			return dct_u23_silhouette();
		case 'jugend':
			return dct_jugend_silhouette();
		case 'ueberraschungen':
			return dct_chancen_silhouette();
		case 'saisonschal':
			return dct_schal_silhouette();
		case 'geschichte':
			return dct_chronik_kurve();
		case 'zu-hause':
			return dct_heim_silhouette();
		case 'auswaerts':
			return dct_reise_svg( 'reise__svg' );
		case 'spielarchiv':
			$zahl = array();
			foreach ( dct_alle_spiele() as $s ) {
				$zahl[ $s['tore'] . ':' . $s['gegen'] ] = ( $zahl[ $s['tore'] . ':' . $s['gegen'] ] ?? 0 ) + 1;
			}
			$hoch = $zahl ? max( $zahl ) : 1;
			for ( $g = 0; $g < 6; $g++ ) {
				for ( $t = 0; $t < 10; $t++ ) {
					$n    = $zahl[ "$t:$g" ] ?? 0;
					$svg .= '<rect class="' . ( $n ? 'ist-' . ( $t > $g ? 's' : ( $t === $g ? 'u' : 'n' ) ) : 'ist-leer' ) . '" x="' . $t * 16 . '" y="' . $g * 15 . '" width="15" height="14" opacity="' . ( $n ? round( .25 + .75 * sqrt( $n / $hoch ), 2 ) : 1 ) . '"/>';
				}
			}
			break;
		case 'prognose':
			$p = dct_prognose();
			if ( ! $p ) {
				return '';
			}
			$teile = dct_prognose_jetzt( $p );
			for ( $i = 0; $i < 100; $i++ ) {
				$svg .= '<rect class="ist-' . ( $i < $teile[2] ? 's' : ( $i < $teile[2] + $teile[1] ? 'u' : 'schwarz' ) ) . '" x="' . $i % 20 * 8 . '" y="' . intdiv( $i, 20 ) * 8 . '" width="7" height="7"/>';
			}
			return '<svg viewBox="0 0 159 39" aria-hidden="true" focusable="false">' . $svg . '</svg>';
		case 'spieltag':
			// Der letzte Spieltag, von dem alle Ergebnisse da sind.
			$l    = dct_liga();
			$tage = $l ? array_filter( dct_spieltage( $l ), fn( $t ) => count( array_column( $t['spiele'], 'tore' ) ) === count( $t['spiele'] ) ) : array();
			foreach ( $tage ? array_slice( array_values( end( $tage )['spiele'] ), 0, 9 ) : array() as $i => $s ) {
				$wir  = DCT_VEREIN === $s['heim'] || DCT_VEREIN === $s['gast'];
				$svg .= '<g transform="translate(' . $i % 3 * 54 . ' ' . intdiv( $i, 3 ) * 31 . ')"><rect class="ist-' . ( $wir ? 'schwarz' : 'weiss' ) . '" width="52" height="28"/><text x="26" y="21" class="stand' . ( $wir ? ' ist-weiss' : '' ) . '">' . implode( ':', dct_liga_stand( $s, DCT_ABPFIFF ) ) . '</text></g>';
			}
			break;
		case 'deine-spiele':
			$svg = dct_dein_kachel();
			break;
		case 'tippspiel':
			$svg = dct_tipp_kachel();
			break;
		case 'transfers':
			$svg = dct_transfers_silhouette();
			break;
		case 'spieler':
			$svg = dct_spieler_feld();
			break;
		case 'vergleich':
			$svg = dct_spieler_waage();
			break;
		case 'spielzeiten':
			$zeiten = array_values( array_filter( array_map( 'dct_spielzeit', array( 1969, 1970, 1974, 1975, 1976, 1998, 2000, 2010, 2025 ) ), fn( $z ) => $z && $z['plaetze'] ) );
			foreach ( $zeiten as $i => $z ) {
				$svg .= '<path class="linie" transform="translate(' . ( $i % 3 * 55 ) . ' ' . ( intdiv( $i, 3 ) * 31 + 2 ) . ') scale(' . round( 49 / count( $z['plaetze'] ), 3 ) . ' ' . round( 24 / $z['vereine'], 3 ) . ')" d="' . dct_platzlinie( $z['plaetze'] ) . '"/>';
			}
			break;
		case 'duelle':
			foreach ( dct_duell_vereine()['Köln'] ?? array() as $s ) {
				$j    = dct_spielzeit_von( dct_tag( $s['datum'] ) );
				$svg .= '<rect class="ist-' . dct_duell_art( $s ) . '" x="' . $j % 10 * 16 . '" y="' . ( ( intdiv( $j, 10 ) - 196 ) * 13 + ( $s['heim'] ? 0 : 6 ) ) . '" width="15" height="5.4"/>';
			}
			break;
		case 'pokal':
			$weg = dct_pokal_jahre()[1978]['europa']['schritte'] ?? array();
			foreach ( $weg as $i => $s ) {
				$svg .= '<rect class="ist-' . ( 'Finale' === $s['runde'] ? 'weiss' : 's' ) . '" x="' . $i * 27 . '" y="' . ( 70 - $i * 14 ) . '" width="25.4" height="' . ( 20 + $i * 14 ) . '"/>';
			}
			break;
		case 'fotos':
			$svg = '<path class="ist-remis" d="M8 8h62v40H8zM106 8h46v40h-46zM40 52h64v32H40z"/><path class="ist-weiss" d="M74 8h28v40H74zM8 52h28v32H8zM108 52h44v32h-44z"/>';
			break;
		case 'grosse-abende':
			$svg = dct_abende_kachel();
			break;
		case 'trainer':
			$zeiten = dct_trainer_amtszeiten();
			usort( $zeiten, fn( $a, $b ) => count( $b['spiele'] ) <=> count( $a['spiele'] ) );
			foreach ( array_slice( $zeiten, 0, 9 ) as $i => $a ) {
				$x = 0;
				foreach ( array( 's', 'u', 'n' ) as $k => $art ) {
					$b    = $a['bilanz'][ $k ] / count( $zeiten[0]['spiele'] ) * 158;
					$svg .= '<rect class="ist-' . $art . '" x="' . round( $x, 1 ) . '" y="' . $i * 10 . '" width="' . round( max( 0, $b - .8 ), 1 ) . '" height="8"/>';
					$x   += $b;
				}
			}
			break;
		case 'rettungsrechner':
			$zahl = array_count_values( array_map( fn( $g ) => (int) $g[0], array_filter( dct_grenzen() ) ) );
			$von  = $zahl ? min( array_keys( $zahl ) ) : 0;
			foreach ( $zahl as $p => $n ) {
				for ( $i = 0; $i < $n; $i++ ) {
					$svg .= '<rect class="' . ( $p > 37 ? 'ist-grau' : 'ist-s' ) . '" x="' . ( ( $p - $von ) * 15 + 4 ) . '" y="' . ( 76 - $i * 13 ) . '" width="13.6" height="11.6"/>';
				}
			}
			$svg .= '<path class="kante" d="M0 89.5H160"/>';
			break;
		case 'geburtstag':
			// Der 29. April 1978 war der letzte Spieltag, daneben läuft die Saison bis zu diesem Tag.
			$z   = dct_spielzeit( 1977 );
			$svg = '<rect class="ist-weiss" x="0" y="1" width="72" height="88"/><rect class="ist-schwarz" x="0" y="1" width="72" height="21"/><text x="36" y="17" class="klein">April</text><text x="36" y="77" class="tag">29</text>'
				. ( ! empty( $z['plaetze'] ) ? '<path class="linie dick" transform="translate(84 6) scale(' . round( 70 / count( $z['plaetze'] ), 3 ) . ' ' . round( 80 / $z['vereine'], 3 ) . ')" d="' . dct_platzlinie( $z['plaetze'] ) . '"/>' : '' );
			break;
		case 'deine-elf':
			foreach ( dct_formationen()['3-4-2-1'] as $p ) {
				$svg .= '<circle class="ist-weiss" cx="' . round( ( 100 - $p[2] ) * 1.62 - 6, 1 ) . '" cy="' . round( $p[1] * .86 + 2, 1 ) . '" r="6"/>';
			}
			$svg = '<path class="linie duenn" d="M1 1H159V89H1ZM106 1V89M1 20H27V70H1M1 34H10V56H1"/><circle class="linie duenn" cx="106" cy="45" r="15"/>' . $svg;
			break;
		case 'raetsel':
			$r   = dct_raetsel();
			$svg = $r ? '<path class="hilfe" d="M2 ' . round( 4 + 40 / $r['zeit']['vereine'], 1 ) . 'H158M2 ' . round( 84 - 40 / $r['zeit']['vereine'], 1 ) . 'H158"/><path class="linie dick" transform="translate(2 4) scale(' . round( 156 / count( $r['zeit']['plaetze'] ), 3 ) . ' ' . round( 80 / $r['zeit']['vereine'], 3 ) . ')" d="' . dct_platzlinie( $r['zeit']['plaetze'] ) . '"/>' : '';
			break;
		case 'abpfiff':
			$l = dct_liga();
			if ( $l ) {
				$m    = dct_abpfiff_minute( $l );
				$pfad = dct_platzlinie( array_column( $l['reihe'], 0 ) );
				$svg  = '<g transform="translate(2 5) scale(' . round( 156 / DCT_ABPFIFF, 3 ) . ' ' . round( 80 / count( $l['vereine'] ), 3 ) . ')"><path class="linie dick ist-dunkel" d="' . $pfad . '"/><path class="linie dick" d="' . dct_platzlinie( array_column( array_slice( $l['reihe'], 0, $m ), 0 ) ) . '"/></g><rect class="ist-weiss" x="' . round( 1 + $m * 156 / DCT_ABPFIFF, 1 ) . '" y="1" width="2" height="88"/>';
			}
			break;
		case 'quiz':
			foreach ( array( 118, 160, 134, 98 ) as $i => $b ) {
				$svg .= '<rect class="' . ( 1 === $i ? 'ist-s' : 'rahmen' ) . '" x=".5" y="' . ( $i * 23 + .5 ) . '" width="159" height="18"/><rect class="' . ( 1 === $i ? 'ist-schwarz' : 'ist-u' ) . '" x="7" y="' . ( $i * 23 + 7.5 ) . '" width="' . ( $b / 2 ) . '" height="4"/>';
			}
			$svg .= '<path class="haken" d="M141 32.5l4 4 8-9"/>';
			break;
		case 'begriffe':
			$svg = '<text x="80" y="82" class="gross">xG</text>';
			break;
		case 'zufall':
			$svg = '<text x="80" y="82" class="gross">?:?</text>';
			break;
	}
	// Linien sitzen zwei Einheiten vom Rand. Ohne den Rand schließen sie bündig mit dem Text ab.
	return '<svg viewBox="' . ( str_contains( $svg, 'class="hilfe" d="M2 ' ) ? '2 0 156 90' : '0 0 160 90' ) . '" aria-hidden="true" focusable="false">' . $svg . '</svg>';
}

/**
 * Die Kacheln, alle oder nur die genannten in dieser Reihenfolge.
 */
function dct_stoebern_kacheln( $welche = array(), $ebene = 'h2', $klasse = '' ) {
	$da    = array_column( dct_werkzeuge(), null, 'slug' );
	$html  = '';
	$sechs = str_contains( $klasse, '--sechs' );
	foreach ( $welche ? $welche : array_keys( $da ) as $slug ) {
		if ( isset( $da[ $slug ] ) && ! is_page( $da[ $slug ]['id'] ) ) {
			$w     = $da[ $slug ];
			$art   = $sechs ? ( substr_count( $html, '<li' ) % 2 ? 'gruen' : 'dunkel' ) : $w['art'];
			$html .= '<li class="stoeber stoeber--' . esc_attr( $art ) . '">' . dct_werkzeug_bild( $slug ) . '<div><' . $ebene . '><a href="' . esc_url( $w['url'] ) . '">' . esc_html( $w['name'] ) . '</a></' . $ebene . '><p>' . esc_html( $w['text'] ) . '</p></div></li>';
		}
	}
	return $html ? '<ul class="stoebern__wand' . $klasse . '">' . $html . '</ul>' : '';
}

/**
 * Was auf der Seite gerade zu finden ist, in ein bis zwei Sätzen aus den Daten. Ohne Daten steht dort, was sie kann.
 */
function dct_werkzeug_fund( $w ) {
	$mal = 'dct_mal';
	switch ( $w['slug'] ) {
		case 'prognose':
			$p = dct_prognose();
			return $p ? 'Gerade steht der direkte Abstieg bei ' . dct_hundert( $p['vereine'][ DCT_VEREIN ]['ab'] ) . "\u{a0}Prozent. Dazu, was jedes Spiel ändert und wem du am Wochenende die Daumen drückst." : $w['text'];
		case 'transfers':
			$t = dct_transfers_kurz();
			return $t && $t['fazit'] ? $t['fazit'] . ' Alle Namen mit Einschätzung und Quellen.' : $w['text'];
		case 'spieler':
			return dct_spieler_spitze() . ' Alle ' . count( dct_spieler_daten()['spieler'] ) . ' Profis mit ' . dct_spieler_was() . '.';
		case 'vergleich':
			$z = dct_spieler_paare();
			return ( $z ? dct_spieler_ganz( $z[0][0] ) . ' oder ' . dct_spieler_ganz( $z[0][1] ) . '? ' : '' ) . $w['text'] . '.';
		case 'abpfiff':
			$l = dct_liga();
			return $l ? dct_abpfiff_satz( $l, dct_abpfiff_minute( $l ) ) . '. Stell die Uhr selbst.' : $w['text'];
		case 'rettungsrechner':
			$z = dct_ziel( array_filter( dct_grenzen() ) );
			return "{$z[0]} Punkte reichten in {$z[1]} von " . count( array_filter( dct_grenzen() ) ) . ' Jahren zum Klassenerhalt. Tipp das Restprogramm und schau, wo Gladbach landet.';
		case 'deine-elf':
			$n = dct_naechstes_spiel();
			return $n ? 'Wen würdest du ' . dct_gegen( $n ) . ' aufstellen?' : $w['text'];
		case 'duelle':
			$b = array_map( 'dct_bilanz', dct_duell_vereine() );
			$s = array_map( fn( $x ) => $x[0], $b );
			$n = array_map( fn( $x ) => $x[2], $b );
			return 'Am häufigsten gewann Gladbach gegen ' . dct_gegner_den( (string) array_search( max( $s ), $s, true ) ) . ', nämlich ' . $mal( max( $s ) ) . '. Am häufigsten verloren hat es gegen ' . dct_gegner_den( (string) array_search( max( $n ), $n, true ) ) . ', ' . $mal( max( $n ) ) . '.';
		case 'trainer':
			$n = array();
			foreach ( dct_trainer_amtszeiten() as $a ) {
				$n[ $a['name'] ] = ( $n[ $a['name'] ] ?? 0 ) + count( $a['spiele'] );
			}
			arsort( $n );
			return key( $n ) . ' saß bei ' . reset( $n ) . ' Ligaspielen auf der Bank, länger als jeder andere. Dazu die Bilanz von allen, die danach kamen.';
		case 'jedes-spiel':
			return 'Vom 1:1 in Neunkirchen 1965 bis heute: ' . number_format( count( dct_alle_spiele() ), 0, ',', '.' ) . ' Kästchen, und jedes kannst du antippen.';
		case 'minute-fuer-minute':
			$m = dct_minuten_warten( 1 )[0];
			return 'In der ' . $m . '. Minute traf Gladbach zuletzt ' . dct_minuten_her( dct_minuten_tore()[ $m ][0]['tag'] ) . '. Alle Ligatore, nach der Uhr sortiert.';
		case 'gladbacher':
			$e = dct_gladbacher();
			usort( $e, fn( $a, $b ) => $b['sp'] <=> $a['sp'] );
			return $e ? count( $e ) . ' Namen, von ' . $e[0]['n'] . ' mit ' . $e[0]['sp'] . ' Ligaspielen bis zu denen, die nur einmal ran durften. Jeder hat seine eigene Seite.' : $w['text'] . '.';
		case 'rekorde':
			$s = dct_rekord_hoechster();
			return $s ? 'Vom ' . $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) . ' bis zu den Spielen, die schon verloren waren und dann doch nicht.' : $w['text'] . '.';
		case 'schiedsrichter':
			return 'Markus Merk pfiff 34-mal, und nur acht davon gewann Gladbach. Ob das an ihm lag, haben wir nachgerechnet.';
		case 'praesidenten-und-manager':
			return 'Zehn Präsidenten, neun Manager, zwölf Trikots: Seit 1949 liegt alles übereinander wie in einem Bohrkern.';
		case 'jahrhundertelf':
			return 'Kleff, Vogts, Netzer, Heynckes: Im Jahr 2000 wählten die Fans ihre beste Elf. Reus und Sommer kamen erst danach. Du darfst tauschen.';
		case 'die-u23':
			$n = count( dct_u23_spiele() );
			return $n ? $n . ' Ligaspiele seit 1997, das höchste gewann die Zweite 11:0 gegen Teveren. Viermal wurde sie Erster, und einmal stand sie im DFB-Pokal.' : $w['text'] . '.';
		case 'jugend':
			$n = dct_jugend_anzahl();
			return $n ? 'Die U17 holte 1981 und 2025 die deutsche Meisterschaft, beide Endspiele waren in Mönchengladbach. ' . $n . ' Spiele von U17 und U19 stehen schon drin.' : $w['text'] . '.';
		case 'frauen':
			$s = dct_frauen_spielzeiten();
			return $s ? ucfirst( dct_mal( count( array_filter( array_column( $s, 'dann' ) ) ) ) ) . ' in ' . count( $s ) . ' Jahren ging es eine Liga rauf oder runter. Einmal mit ' . implode( ':', $s[2008]['tore'] ) . ' Toren, einmal mit ' . implode( ':', $s[2018]['tore'] ) . '.' : $w['text'] . '.';
		case 'sammelalbum':
			$p = dct_sammel_plaetze();
			return dct_sammel_da( $p ) ? dct_sammel_da( $p ) . ' Gladbacher kleben schon drin, ' . ( count( $p ) - dct_sammel_da( $p ) ) . ' fehlen noch. Hast du einen von ihnen fotografiert?' : $w['text'] . '.';
		case 'geburtsorte':
			$n = array_reverse( dct_wiege_liste(), true );
			return $n ? count( array_filter( $n, fn( $e ) => 0 === $e['km'] ) ) . ' sind in der Stadt geboren, ' . current( $n )['n'] . ' in ' . current( $n )['o'] . '. Jeder ist ein Punkt auf einer Karte, in deren Mitte Mönchengladbach liegt.' : $w['text'] . '.';
		case 'ausgerechnet':
			$n = array_map( 'count', dct_ausger_schuetzen() );
			arsort( $n );
			return $n ? array_sum( $n ) . '-mal traf in der Liga ein früherer oder späterer Gladbacher gegen uns. ' . dct_gladbacher()[ array_key_first( $n ) ]['n'] . ' war es allein ' . dct_mal( current( $n ) ) . '.' : $w['text'] . '.';
		case 'kalender':
			return dct_tage_satz( dct_tage_heute() ) . ' Welcher Tag ist deiner?';
		case 'vornamen':
			$n = dct_vornamen_haeufig();
			return $n ? dct_mal( current( $n ), true ) . ' ' . key( $n ) . ', ' . dct_mal( array_values( $n )[1] ) . ' ' . array_keys( $n )[1] . '. Und wie viele hießen wie du?' : $w['text'] . '.';
		case 'anstosszeiten':
			return dct_anstoss_fund( $w['text'] );
		case 'wo-stand-gladbach':
			$n = dct_wostand_plaetze();
			return ( $n[1] ?? 0 ) > 1 ? 'Nach jedem der ' . number_format( array_sum( $n ), 0, ',', '.' ) . ' Bundesligaspiele ein Tabellenplatz, alle in einem Bild. Am häufigsten war es Platz ' . array_keys( $n, max( $n ), true )[0] . '.' : $w['text'] . '.';
		case 'zuschauer':
			$z = dct_heim_zuschauer();
			return isset( $z[1972], $z[2007] ) ? 'Als Gladbach 1973 den Pokal holte, kamen in der Liga im Schnitt ' . dct_zuschauer_zahl( $z[1972] ) . '. In der zweiten Liga waren es 2007/08 ' . dct_zuschauer_zahl( $z[2007] ) . '.' : $w['text'] . '.';
		case 'wie-ging-das-aus':
			$b = dct_ausgang_kurz( 45, 0, 1 );
			return array_sum( $b ) ? 'Zur Pause lag Gladbach in ' . array_sum( $b ) . ' Ligaspielen 0:1 hinten. ' . dct_satzanfang( dct_zahlwort( $b[0] ) ) . ' davon hat es noch gewonnen.' : $w['text'] . '.';
		case 'ewige-tabelle':
			return dct_ewig() ? 'In der ewigen Tabelle der Bundesliga ist Gladbach ' . dct_platz_wort( dct_ewig_platz( array_key_last( dct_ewig() ) ), 0 ) . ', ' . dct_ewig_titel( DCT_EWIG_GEGNER, array_slice( dct_ewig_abstand( DCT_EWIG_GEGNER ), -1 )[0] ) . '.' : $w['text'] . '.';
		case 'titelrennen':
			$n = array_sum( array_map( fn( $p ) => count( array_keys( $p, 1, true ) ), dct_rennen_oben() ) );
			return $n . '-mal war Gladbach nach einem Spieltag Erster der Bundesliga. Aus fünf dieser Jahre wurden Meisterschaften, 1978 fehlten am Ende drei Tore.';
		case 'ueber-ecken':
			$n = dct_ecken_ringe( DCT_ECKEN_MITTE );
			return $n ? dct_gladbacher()[ DCT_ECKEN_MITTE ]['n'] . ' stand mit ' . $n[0] . ' anderen Gladbachern im Kader. Zu jedem übrigen sind es von ihm aus höchstens ' . dct_zahlwort( max( array_keys( $n ) ) ) . ' Ecken.' : $w['text'] . '.';
		case 'nationalspieler':
			$n = dct_nation_liste();
			return $n ? count( $n ) . ' Gladbacher spielten für ihr Land, ' . count( array_filter( $n, fn( $e ) => $e['d'] ) ) . ' davon für Deutschland. Auf einem Feld treten die elf mit den meisten Länderspielen gegen die Weltauswahl an.' : $w['text'] . '.';
		case 'elfmeter':
			$s = dct_vompunkt_schuetzen();
			return $s ? array_sum( array_column( $s, 'n' ) ) . ' waren drin, und alle hängen in einem Tor. Die meisten schoss ' . current( $s )['name'] . ( current( $s )['v'] === max( array_column( $s, 'v' ) ) ? '. Die meisten verschoss er auch.' : '.' ) : $w['text'] . '.';
		case 'tore-des-monats':
			$n = dct_monatstore();
			return $n ? dct_mal( count( $n ), true ) . ' wählten die Zuschauer der Sportschau ein Tor von Gladbach. Allein 1973 waren es ' . dct_zahlwort( count( array_filter( $n, fn( $t ) => 1973 === (int) $t['monat'] ) ) ) . '.' : $w['text'] . '.';
		case 'wm-und-em':
			$e = dct_turniere_wer();
			return $e ? count( $e ) . ' Spieler fuhren als Gladbacher zu einem Turnier. Am häufigsten ' . dct_gladbacher()[ key( $e ) ]['n'] . ', ' . dct_mal( count( current( $e ) ) ) . '.' : $w['text'] . '.';
		case 'kamen-und-gingen':
			$n = count( dct_wechsel_muenchen()[1] );
			return $n ? dct_mal( $n, true ) . ' ging es nach München. Woher die anderen kamen, wohin sie gingen und wer zurückkam.' : $w['text'] . '.';
		case 'juengste-torschuetzen':
			$j = dct_fohlen_rang( 1 );
			$j = reset( $j );
			return $j ? $j[0]['n'] . ' war ' . dct_fohlen_alter( $j[0]['g'], $j[1][1] ) . ' alt, als er traf. Alle Tore nach dem Alter des Schützen.' : $w['text'] . '.';
		case 'torjaeger':
			$s = current( dct_torjaeger() );
			return $s ? $s['name'] . ' traf ' . $mal( $s['liga'] ) . ' in der Bundesliga. Alle Torschützen, auch Jahr für Jahr.' : $w['text'];
		case 'ueberraschungen':
			$s = dct_chancen_liste( 's', 1 )[0] ?? null;
			return $s ? 'Das ' . $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) . ' ' . wp_date( 'Y', $s['datum'] ) . ' hätte vorher kaum einer getippt: ' . $s['prozent'][0] . ' Prozent. Die zehn Siege und Niederlagen, mit denen keiner rechnete.' : $w['text'];
		case 'saisonschal':
			$s = dct_schal_besondere()[0] ?? null;
			return $s ? 'Ein Streifen für jedes Spiel. Am grünsten ist der Schal von ' . dct_zeit_name( $s[0] ) . '. Als Bild zum Teilen, fürs Handy und zum Nachstricken.' : $w['text'] . '.';
		case 'deine-spiele':
			return 'Tipp an, wo du im Stadion warst. Dann steht hier, wie viele Siege du gesehen hast und ob du Glück bringst.';
		case 'geschichte':
			return dct_chronik_satz() . ' Gladbachs Geschichte von 1900 bis heute.';
		case 'fotos':
			$a = dct_album();
			return $a ? count( $a ) . ' Fotos von ' . intdiv( $a[0]['tag'], 10000 ) . ' bis ' . intdiv( end( $a )['tag'], 10000 ) . ': der Bökelberg in der Kiesgrube, der UEFA-Cup in Enschede, das letzte Heimspiel vor dem Abstieg.' : $w['text'];
		case 'zu-hause':
			$b = dct_heim_spiele( 'berg' );
			$p = dct_heim_spiele( 'park' );
			return $b && $p ? count( $b ) . ' Ligaspiele am Bökelberg, ' . count( $p ) . ' im Borussia-Park. Jedes hat hier seinen Platz auf der Tribüne.' : $w['text'] . '.';
		case 'auswaerts':
			return number_format( dct_reise_km( dct_reisen() ), 0, ',', '.' ) . ' Kilometer Luftlinie in ' . count( dct_reise_orte() ) . ' Städte. Dazu die Orte, an denen nie etwas zu holen war.';
		case 'spielzeiten':
			return count( dct_spielzeit_jahre() ) . ' Spielzeiten haben eine eigene Seite, seit dem Aufstieg 1965 mit jedem Spieltag. Die Liste reicht zurück bis 1904.';
		case 'spielarchiv':
			$n = array_count_values( array_map( fn( $s ) => $s['tore'] . ':' . $s['gegen'], dct_alle_spiele() ) );
			arsort( $n );
			return 'Am häufigsten endete ein Spiel ' . key( $n ) . ', nämlich ' . $mal( reset( $n ) ) . ( isset( $n['12:0'] ) ? '. Ein 12:0 gab es ' . $mal( $n['12:0'] ) : '' ) . '.';
		case 'pokal':
			$e = dct_pokal_endspiele();
			return ucfirst( dct_zahlwort( count( $e ) ) ) . ' Endspiele, ' . dct_zahlwort( count( array_filter( array_column( $e, 2 ) ) ) ) . ' davon gewonnen. Und wie weit es in den anderen Jahren ging.';
		case 'grosse-abende':
			return 'In Florenz lag Gladbach 2017 insgesamt drei Tore zurück und kam trotzdem weiter. Dazu ' . ( count( dct_abende() ) - 1 ) . ' andere Abende, jeder mit seiner Kurve.';
		case 'geburtstag':
			$n = count( array_filter( dct_alle_spiele(), fn( $s ) => $s['sicher'] && wp_date( 'md', $s['datum'] ) === wp_date( 'md' ) ) );
			return 'An einem ' . wp_date( 'j. F' ) . ' hat Gladbach ' . ( $n ? 'schon ' . $mal( $n ) : 'noch nie' ) . ' in der Liga gespielt. Und an deinem Geburtstag?';
		case 'tippspiel':
			$n = dct_naechstes_spiel();
			return $n ? 'Wie geht das Spiel ' . dct_gegen( $n ) . ' aus? Tipp mit und schau, ob du besser liegst als unsere Rechnung.' : $w['text'];
		case 'stadionheft':
			$n = dct_heft_spiel();
			return $n ? 'Das Spiel gegen ' . dct_gegner_den( dct_heft_gegner( $n ) ) . ' auf einem Blatt A4. Drucken, einmal schneiden, falten, mitnehmen.' : $w['text'] . '.';
		case 'raetsel':
			return 'Eine Kurve, ein Jahr. Erkennst du die Saison? Dazu jeden Tag ein Gesicht und ein Torjäger.';
		case 'begriffe':
			$n = dct_begriffe();
			return count( $n ) > 4 ? 'Von ' . $n[0]['worte'][0] . ' bis ' . end( $n )['worte'][0] . ': ' . count( $n ) . ' Begriffe aus den Datenchecks, kurz erklärt.' : $w['text'];
	}
	return $w['text'];
}

/**
 * Ein Regal im Archiv: das Erste groß mit Bild, der Rest als Liste. Ein Eintrag wie 'Spiele' => array( … ) wird ein eigenes Fach mit Überschrift.
 * Das Fotoalbum steht unter seinem Fach groß, mit dem Foto des Tages.
 */
function dct_stoebern_regal( $titel, $art, $welche, $dazu_li = '', $gross = 1 ) {
	$da      = array_column( dct_werkzeuge(), null, 'slug' );
	$nimm    = fn( $slugs ) => array_values( array_filter( array_map( fn( $slug ) => $da[ $slug ] ?? null, $slugs ) ) );
	$gruppen = array_filter( array_map( $nimm, array_filter( $welche, 'is_array' ) ) );
	$liste   = $nimm( array_filter( $welche, 'is_string' ) );
	if ( ! $liste && ! $gruppen ) {
		return '';
	}
	$text = fn( $w ) => '<h3><a href="' . esc_url( $w['url'] ) . '">' . esc_html( $w['name'] ) . '</a></h3><p>' . esc_html( dct_werkzeug_fund( $w ) ) . '</p>';
	$zeile = fn( $w ) => '<li class="regal__zeile"><div>' . $text( $w ) . '</div><div class="regal__bild stoeber stoeber--' . ( 'hell' === $art ? 'dunkel' : esc_attr( $art ) ) . '">' . dct_werkzeug_bild( $w['slug'] ) . '</div></li>';
	// Groß mit Bild, das Fotoalbum mit dem Foto des Tages.
	$kachel = function ( $oben ) use ( $text, $art ) {
		$foto = 'fotos' === $oben['slug'] ? dct_album_heute() : 0;
		if ( $foto ) {
			return '<div class="stoeber stoeber--' . esc_attr( $art ) . '"><div>' . $text( $oben ) . '</div><figure class="regal__foto">' . dct_foto_html( $foto, '(min-width:960px) 32vw, 100vw' ) . '<figcaption class="regal__dazu">' . dct_unterschrift( $foto ) . '</figcaption></figure></div>';
		}
		$p    = 'prognose' === $oben['slug'] ? dct_prognose() : null;
		$p    = $p ? dct_prognose_jetzt( $p ) : null;
		$dazu = $p ? "Von 100 Fällen: $p[2] gerettet, $p[1] in die Relegation, $p[0] abgestiegen." : ( array(
			'spieler'     => 'Die elf mit den meisten Minuten, jedes Feld ist ein Ligaspiel. Grün steht für die Zeit auf dem Platz.',
			'jedes-spiel' => 'Jede Zeile ist eine Spielzeit, links die Siege, rechts die Niederlagen.',
			'geschichte'  => 'Der Tabellenplatz am Ende jeder Saison seit 1950. Grau sind die Jahre vor der Bundesliga.',
			'duelle'      => 'Jedes Ligaspiel gegen Köln seit 1965. Hellgrün sind die Siege.',
		)[ $oben['slug'] ] ?? '' );
		return '<div class="stoeber stoeber--' . esc_attr( $art ) . '"><div>' . $text( $oben ) . '</div><div>' . ( 'spieler' === $oben['slug'] ? '<svg viewBox="0 0 159 54" aria-hidden="true" focusable="false">' . dct_spieler_feld( 11, 55 ) . '</svg>' : dct_werkzeug_bild( $oben['slug'] ) ) . ( $dazu ? '<p class="regal__dazu">' . esc_html( $dazu ) . '</p>' : '' ) . '</div></div>';
	};
	// Ohne Album bleibt auch sein Eintrag eine Zeile.
	$album = fn( $w ) => 'fotos' === $w['slug'] && dct_album_heute();
	$fach  = fn( $name, $drin ) => '<div class="regal__fach"><p class="regal__gruppe" id="' . esc_attr( 'regal-' . sanitize_title( $name ) ) . '">' . esc_html( $name ) . '</p><ul class="regal__liste" aria-labelledby="' . esc_attr( 'regal-' . sanitize_title( $name ) ) . '">' . implode( '', array_map( $zeile, array_filter( $drin, fn( $w ) => ! $album( $w ) ) ) ) . '</ul>' . implode( '', array_map( $kachel, array_filter( $drin, $album ) ) ) . '</div>';
	return '<section class="regal regal--' . esc_attr( $art ) . ( $gruppen ? ' regal--faecher' : '' ) . '"><h2>' . esc_html( $titel ) . '</h2><div class="regal__gross">' . implode( '', array_map( $kachel, array_splice( $liste, 0, $gross ) ) ) . '</div>'
		. '<div class="regal__rest">' . ( $liste || ! $gruppen && $dazu_li ? '<ul class="regal__liste">' . implode( '', array_map( $zeile, $liste ) ) . $dazu_li . '</ul>' : '' ) . implode( '', array_map( $fach, array_keys( $gruppen ), $gruppen ) ) . '</div></section>';
}

/**
 * Eintrag im Regal: ein Spiel, das der Zufall aussucht.
 */
function dct_stoebern_zufall() {
	$url = dct_zufall_url();
	$n   = $url ? array_sum( array_map( fn( $z ) => count( dct_zettel_frueher( $z[0], false ) ), dct_archiv()['zeiten'] ) ) : 0;
	return $n ? '<li class="regal__zeile"><div><h3><a href="' . esc_url( $url ) . '" rel="nofollow">Irgendein Spiel</a></h3><p>' . esc_html( 'Der Zufall sucht eins von ' . number_format( $n, 0, ',', '.' ) . ' Spielen zwischen 1965 und ' . ( max( array_column( dct_archiv()['zeiten'], 0 ) ) + 1 ) . ' aus, mit allen Toren und wer wann vorn lag.' ) . '</p></div><div class="regal__bild stoeber stoeber--gruen">' . dct_werkzeug_bild( 'zufall' ) . '</div></li>' : '';
}

/**
 * Was auf der Startseite im Wechsel steht: zwei Seiten, deren Bild auf Grün und auf Schwarz wirkt, und eine, die Schwarz braucht.
 *
 * @param int $tag Tag des Jahres.
 */
function dct_stoebern_drei( $tag ) {
	$beides  = array( array( 'duelle', 'spielzeiten' ), array( 'zu-hause', 'kamen-und-gingen' ), array( 'saisonschal', 'trainer' ), array( 'grosse-abende', 'zu-hause' ), array( 'trainer', 'duelle' ) );
	// Am 6. Januar steht die sechste vorn: die stärksten Bilder kommen zum Start zuerst.
	$schwarz = array( 'rekorde', 'schiedsrichter', 'torjaeger', 'tore-des-monats', 'wm-und-em', 'wo-stand-gladbach', 'titelrennen', 'zuschauer', 'jahrhundertelf', 'anstosszeiten', 'vornamen', 'ewige-tabelle', 'geburtsorte', 'frauen', 'wie-ging-das-aus', 'minute-fuer-minute', 'praesidenten-und-manager', 'ueberraschungen', 'elfmeter', 'nationalspieler', 'ausgerechnet', 'ueber-ecken', 'die-u23', 'kalender', 'jugend' );
	return array_merge( $beides[ $tag % count( $beides ) ], array( $schwarz[ $tag % count( $schwarz ) ] ) );
}

/**
 * Kacheln auf der Startseite, der leeren Suche und der Fehlerseite, sobald mindestens drei der Seiten da sind.
 */
function dct_stoebern_reihe() {
	// Sechs Kacheln, am Laptop zwei Reihen im Wechsel Schwarz und Grün. Drei bleiben stehen, drei wechseln jeden Tag.
	// Gibt es noch zu wenige Seiten, bleiben es vier in einer Reihe.
	$da    = array_column( array_filter( dct_werkzeuge(), fn( $w ) => ! is_page( $w['id'] ) ), 'slug' );
	$drei  = dct_stoebern_drei( (int) apply_filters( 'dct_stoebern_tag', (int) wp_date( 'z' ) ) );
	$sechs = array( 'jedes-spiel', 'geburtstag', 'deine-spiele', $drei[0], $drei[2], $drei[1] );
	// Fehlt eine davon, kommen die, die zuerst da waren.
	$sechs = array_diff( $sechs, $da ) ? array( 'jedes-spiel', 'geburtstag', 'grosse-abende', 'duelle', 'deine-spiele', 'spielzeiten' ) : $sechs;
	$alle  = ! array_diff( $sechs, $da );
	$html  = $alle ? dct_stoebern_kacheln( $sechs, 'h3', ' stoebern__wand--sechs' ) : dct_stoebern_kacheln( array( dct_chronik_seite() && dct_jedes_seite() ? 'jedes-spiel' : 'trainer', 'deine-elf', dct_dein_seite() ? 'deine-spiele' : 'duelle', 'geburtstag' ), 'h3' );
	return substr_count( $html, '<li' ) < 3 ? '' : '<section class="stoebern stoebern--reihe" aria-labelledby="reihe-titel"><h2 class="screen-reader-text" id="reihe-titel">Seiten aus dem Archiv</h2>' . $html . '</section>';
}
