/**
 * Hold the block editor's saves and autosaves while something writes the
 * movie outside its store: a save would send stale values back, or miss a
 * term being created.
 */
import { useDispatch } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { useCallback } from '@wordpress/element';

/**
 * @param {string} name Lock name: each place that locks has its own.
 * @return {function(boolean): void} Lock or unlock.
 */
export default function useSaveLock( name ) {
	const {
		lockPostSaving,
		unlockPostSaving,
		lockPostAutosaving,
		unlockPostAutosaving,
	} = useDispatch( editorStore );

	return useCallback(
		( busy ) => {
			if ( busy ) {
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
