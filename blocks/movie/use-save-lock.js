/**
 * Hold the block editor's saves and autosaves while something writes the
 * movie outside its store: a save would send stale values back, or miss a
 * term being created.
 */
import { useDispatch } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { useCallback, useRef } from '@wordpress/element';

/**
 * @param {string} name Lock name: each place that locks has its own.
 * @return {function(boolean): void} Lock or unlock. Locks add up: saving is
 *         released when every one is.
 */
export default function useSaveLock( name ) {
	const {
		lockPostSaving,
		unlockPostSaving,
		lockPostAutosaving,
		unlockPostAutosaving,
	} = useDispatch( editorStore );

	const locks = useRef( 0 );

	return useCallback(
		( busy ) => {
			locks.current = Math.max( 0, locks.current + ( busy ? 1 : -1 ) );
			if ( locks.current ) {
				lockPostSaving( name );
				lockPostAutosaving( name );
			} else {
				unlockPostSaving( name );
				unlockPostAutosaving( name );
			}
		},
		[
			name,
			lockPostSaving,
			unlockPostSaving,
			lockPostAutosaving,
			unlockPostAutosaving,
		]
	);
}
