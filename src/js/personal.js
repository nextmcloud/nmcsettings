import Vue from 'vue'
import { getRequestToken } from '@nextcloud/auth'
import { generateUrl } from '@nextcloud/router'

import EmptySettingsContent from '../components/EmptySettingsContent.vue'

__webpack_nonce__ = btoa(getRequestToken()) // eslint-disable-line

const EmptySettingsView = Vue.extend(EmptySettingsContent)
new EmptySettingsView({
	propsData: {
		url: generateUrl('/settings/user/account'),
	},
}).$mount('#app-content')
