const { useEffect } = wp.element;

/**
 * Keep one stable per-embed id in `attributes.clientId` (#439).
 *
 * The editor's own `clientId` prop is a new random uuid on every load, so it
 * cannot be the stored id: analytics (`source-<id>`), the content-protection
 * unlock cookie (`password_correct_<md5(id)>`) and share links all key on it.
 *
 * The stored id is set once, when it is empty, and replaced only when another
 * block in the post already holds the same value, which is what duplicating a
 * block produces.
 *
 * @param {string}   clientId      The block's editor clientId prop.
 * @param {string}   storedId      `attributes.clientId`.
 * @param {Function} setAttributes The block's setAttributes.
 */
export default function useStableClientId(clientId, storedId, setAttributes) {
	useEffect(() => {
		if (!clientId) {
			return;
		}
		if (!storedId) {
			setAttributes({ clientId });
			return;
		}
		if (storedId === clientId) {
			return;
		}
		const store = wp.data.select('core/block-editor');
		const taken = store.getClientIdsWithDescendants().some((id) => {
			if (id === clientId) {
				return false;
			}
			const attrs = store.getBlockAttributes(id);
			return !!attrs && attrs.clientId === storedId;
		});
		if (taken) {
			setAttributes({ clientId });
		}
	}, [clientId]);
}
