import { loadState } from '@nextcloud/initial-state'
import AuthTokenSection from '../components/AuthTokenSection.vue'
import { createSettingsApp } from '../utils/createSettingsApp.js'

createSettingsApp(AuthTokenSection, {
	tokens: loadState('nmcsettings', 'app_tokens'),
	canCreateToken: loadState('nmcsettings', 'can_create_app_token'),
}).mount('#security-authtokens')
