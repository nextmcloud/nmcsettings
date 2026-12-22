import { translate as t } from '@nextcloud/l10n'
import { createApp } from 'vue'

/**
 * Create a Vue application for a settings section.
 *
 * @param {object} component Root component
 * @param {object} props Root component properties
 * @return {object}
 */
export function createSettingsApp(component, props = {}) {
	const app = createApp(component, props)

	app.config.globalProperties.t = t

	return app
}
