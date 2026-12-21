import { loadState } from '@nextcloud/initial-state'
import Vue from 'vue'
import { getRequestToken } from '@nextcloud/auth'
import { translate as t } from '@nextcloud/l10n'
import VTooltip from 'v-tooltip' // eslint-disable-line

import AuthTokenSection from '../components/AuthTokenSection.vue'

__webpack_nonce__ = btoa(getRequestToken()) // eslint-disable-line

Vue.use(VTooltip, { defaultHtml: false })
Vue.prototype.t = t

const AuthTokensView = Vue.extend(AuthTokenSection)
new AuthTokensView({
	propsData: {
		tokens: loadState('nmcsettings', 'app_tokens'),
		canCreateToken: loadState('nmcsettings', 'can_create_app_token'),
	},
}).$mount('#security-authtokens')
