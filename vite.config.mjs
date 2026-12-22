import { createAppConfig } from '@nextcloud/vite-config'

export default createAppConfig({
	account: 'src/js/account.js',
	devices: 'src/js/devices.js',
	nmcsettings: 'src/js/nmcsettings.js',
	personal: 'src/js/personal.js',
	sessions: 'src/js/sessions.js',
	themes: 'src/js/themes.js',
})
