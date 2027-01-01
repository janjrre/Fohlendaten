/* „Das Sammelalbum“: alle Plätze zeigen, nur die beklebten oder nur die freien. Gespeichert wird nichts. */
( () => {
	const main = document.querySelector( '.sammel' ), knoepfe = [ ...( main?.querySelectorAll( '[data-zeig]' ) ?? [] ) ];
	knoepfe.forEach( ( k ) => k.addEventListener( 'click', () => {
		knoepfe.forEach( ( x ) => x.setAttribute( 'aria-pressed', String( x === k ) ) );
		main.classList.toggle( 'zeigt-da', 'da' === k.dataset.zeig );
		main.classList.toggle( 'zeigt-leer', 'leer' === k.dataset.zeig );
	} ) );
} )();
