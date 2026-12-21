/**
 * Settings page — Alpine.js components.
 *
 * Loaded before Alpine (deferred), so the components are registered when it
 * starts. The markup lives in `partials/searchable-select`.
 */
document.addEventListener( 'alpine:init', () => {

	/**
	 * Searchable select. The native <select> stays the submitted field and
	 * is only hidden once Alpine runs: without JavaScript the form works as
	 * a plain select.
	 */
	Alpine.data( 'wpmovielibrarySearchableSelect', () => ( {
		open: false,
		query: '',
		value: '',
		active: -1,
		options: [],

		label: '',

		init() {
			const select = this.$refs.select;
			this.value = select.value;
			// The native select is hidden once enhanced: its label names
			// the toggle and the list instead.
			const label = select.id ? document.querySelector( 'label[for="' + select.id + '"]' ) : null;
			this.label = label ? label.textContent.trim() : '';
			this.options = Array.from( select.options ).map( ( option ) => ( {
				value: option.value,
				name: option.dataset.name || option.textContent.trim(),
				flag: option.dataset.flag || '',
			} ) );
		},

		get current() {
			return this.options.find( ( option ) => option.value === this.value ) || { value: '', name: '', flag: '' };
		},

		get filtered() {
			const query = this.query.trim().toLowerCase();
			return this.options.filter( ( option ) => ! query || option.name.toLowerCase().includes( query ) || option.value.toLowerCase().includes( query ) );
		},

		toggle() {
			return this.open ? this.close() : this.show();
		},

		show() {
			this.open = true;
			this.query = '';
			this.active = this.filtered.findIndex( ( option ) => option.value === this.value );
			this.$nextTick( () => {
				this.$refs.search.focus();
				this.reveal();
			} );
		},

		close( focus = false ) {
			this.open = false;
			if ( focus ) {
				this.$refs.toggle.focus();
			}
		},

		search() {
			this.active = this.query.trim() ? ( this.filtered.length ? 0 : -1 ) : this.filtered.findIndex( ( option ) => option.value === this.value );
			this.$nextTick( () => this.reveal() );
		},

		move( step ) {
			this.active = Math.min( Math.max( this.active + step, 0 ), this.filtered.length - 1 );
			this.$nextTick( () => this.reveal() );
		},

		pick( option ) {
			if ( ! option ) {
				return;
			}
			this.value = option.value;
			this.$refs.select.value = option.value;
			this.$refs.select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			this.close( true );
		},

		reveal() {
			this.$refs.list.querySelector( '.is-active' )?.scrollIntoView( { block: 'nearest' } );
		},
	} ) );
} );
