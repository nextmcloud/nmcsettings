import { generateUrl } from '@nextcloud/router'
import EmptySettingsContent from '../components/EmptySettingsContent.vue'
import { createSettingsApp } from '../utils/createSettingsApp.js'

createSettingsApp(EmptySettingsContent, {
	url: generateUrl('/settings/user/account'),
}).mount('#app-content')
