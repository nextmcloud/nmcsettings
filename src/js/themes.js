import Vue from 'vue'
import { getRequestToken } from '@nextcloud/auth'
import { translate as t } from '@nextcloud/l10n'
import App from '../components/UserThemes.vue'

__webpack_nonce__ = btoa(getRequestToken()) // eslint-disable-line

Vue.prototype.t = t

const View = Vue.extend(App)
const theming = new View()
theming.$mount('#theming')

theming.$on('update:background', () => {
	// Refresh server-side generated theming CSS
	[...document.head.querySelectorAll('link.theme')].forEach(theme => {
		const url = new URL(theme.href)
		url.searchParams.set('v', Date.now())
		const newTheme = theme.cloneNode()
		newTheme.href = url.toString()
		newTheme.onload = () => theme.remove()
		document.head.append(newTheme)
	})
})
