import Vue from 'vue'
import { getRequestToken } from '@nextcloud/auth'
import { translate as t } from '@nextcloud/l10n'
import VTooltip from 'v-tooltip' // eslint-disable-line

import WebDavSection from '../components/WebDavSection.vue'

__webpack_nonce__ = btoa(getRequestToken()) // eslint-disable-line

Vue.use(VTooltip, { defaultHtml: false })
Vue.prototype.t = t

const WebDavView = Vue.extend(WebDavSection)
new WebDavView({
	propsData: {
		url: 'https://magentacloud.de/remote.php/webdav',
	},
}).$mount('#security-webdav')
