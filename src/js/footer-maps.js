/** Load the embedded footer map only when its reserved area becomes visible. */
export function initFooterMaps() {
	const frames = document.querySelectorAll( 'iframe[data-fs-map-src]' );
	const load = ( frame ) => {
		frame.src = frame.dataset.fsMapSrc;
		frame.removeAttribute( 'data-fs-map-src' );
	};
	if ( ! ( 'IntersectionObserver' in window ) ) {
		frames.forEach( load );
		return;
	}
	const observer = new IntersectionObserver( ( entries ) => {
		entries.forEach( ( entry ) => {
			if ( entry.isIntersecting ) {
				load( entry.target );
				observer.unobserve( entry.target );
			}
		} );
	} );
	frames.forEach( ( frame ) => observer.observe( frame ) );
}
