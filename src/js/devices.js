import WebDavSection from '../components/WebDavSection.vue'
import { createSettingsApp } from '../utils/createSettingsApp.js'

createSettingsApp(WebDavSection, {
	url: 'https://magentacloud.de/remote.php/webdav',
}).mount('#security-webdav')
