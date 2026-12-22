const allowedPersonalSections = ['account', 'sessions', 'appearance']
const previousDisplays = new WeakMap()

/**
 * Parse a same-origin settings URL.
 *
 * @param {string|null} href Link URL to inspect
 * @param {string} base Base URL for resolving relative links
 * @return {URL|null}
 */
function parseSettingsUrl(href, base) {
	if (typeof href !== 'string' || href.trim() === '') {
		return null
	}

	try {
		const url = new URL(href, base)

		return url.origin === new URL(base).origin
			? url
			: null
	} catch {
		return null
	}
}

/**
 * Determine whether a personal settings section should be hidden.
 *
 * @param {string|null} href Link URL to inspect
 * @param {string} base Base URL for resolving relative links
 * @return {boolean}
 */
export function isHiddenPersonalSection(href, base = document.baseURI) {
	const url = parseSettingsUrl(href, base)

	if (!url) {
		return false
	}

	const match = url.pathname.match(
		/\/settings\/user(?:\/([^/]+))?(?:\/|$)/,
	)

	return match !== null && !allowedPersonalSections.includes(match[1])
}

/**
 * Change an element's visibility without removing Vue-owned nodes.
 *
 * @param {HTMLElement} element Navigation element
 * @param {boolean} hidden Whether the element should be hidden
 */
function setHidden(element, hidden) {
	if (hidden) {
		if (!previousDisplays.has(element)) {
			previousDisplays.set(element, element.style.display)
		}

		element.style.display = 'none'
	} else if (previousDisplays.has(element)) {
		element.style.display = previousDisplays.get(element)
		previousDisplays.delete(element)
	}
}

/**
 * Filter the settings navigation.
 *
 * @param {HTMLElement} navigation Settings navigation container
 */
export function filterVueNavigation(navigation) {
	const base = navigation.ownerDocument.baseURI

	navigation.querySelectorAll('li.app-navigation-entry-wrapper').forEach((entry) => {
		const link = entry.querySelector('a')

		setHidden(
			entry,
			isHiddenPersonalSection(link?.getAttribute('href'), base),
		)
	})

	const hasAdminSections = Array.from(navigation.querySelectorAll('a[href]'))
		.some((link) => {
			const url = parseSettingsUrl(link.getAttribute('href'), base)
			return url !== null && /\/settings\/admin(?:\/|$)/.test(url.pathname)
		})

	navigation.querySelectorAll('.app-navigation-caption').forEach((caption) => {
		setHidden(caption, !hasAdminSections)
	})
}

/**
 * Wait for Vue navigation and handle subsequent navigation updates.
 *
 * @param {Document} doc Document containing the settings navigation
 * @return {() => void} Function to disconnect the observer
 */
export function observeVueNavigation(doc = document) {
	let observer

	const attach = () => {
		const navigation = doc.getElementById('app-navigation-vue')

		if (!navigation) {
			return false
		}

		observer?.disconnect()

		filterVueNavigation(navigation)

		observer = new MutationObserver(() => {
			filterVueNavigation(navigation)
		})

		observer.observe(navigation, {
			childList: true,
			subtree: true,
			attributes: true,
			attributeFilter: ['href'],
		})

		return true
	}

	if (!attach()) {
		observer = new MutationObserver(() => {
			attach()
		})

		observer.observe(doc.body, {
			childList: true,
			subtree: true,
		})
	}

	return () => observer?.disconnect()
}
