import UserThemes from '../components/UserThemes.vue'
import { createSettingsApp } from '../utils/createSettingsApp.js'

/**
 *
 */
function refreshThemeStylesheets() {
	document.head.querySelectorAll('link.theme').forEach((theme) => {
		const url = new URL(theme.href)
		url.searchParams.set('v', Date.now())

		const newTheme = theme.cloneNode()
		newTheme.href = url.toString()
		newTheme.onload = () => theme.remove()

		document.head.append(newTheme)
	})
}

createSettingsApp(UserThemes, {
	'onUpdate:background': refreshThemeStylesheets,
}).mount('#theming')
