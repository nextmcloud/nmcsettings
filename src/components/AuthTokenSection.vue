<template>
	<div id="security" class="section">
		<h2>{{ t('nmcsettings', 'Devices & sessions', {}, undefined, {sanitize: false}) }}</h2>
		<AuthTokenList
			:tokens="tokenList"
			@toggleScope="toggleTokenScope"
			@rename="rename"
			@delete="deleteToken"
			@wipe="wipeToken" />
		<p class="settings-hint hidden-when-empty">
			{{ t('nmcsettings', 'You can terminate individual sessions here or remove them completely. When terminating, a new login is necessary. If you delete a session, all data of your MagentaCLOUD on the respective device will also be removed.') }}
		</p>
		<p class="settings-hint second hidden-when-empty">
			{{ t('nmcsettings', 'You can manually create a new session here and connect a new device to your MagentaCLOUD via login data or QR code.') }}
		</p>
		<AuthTokenSetupDialogue v-if="canCreateToken" :add="addNewToken" />
	</div>
</template>

<script>
import axios from '@nextcloud/axios'
import { showConfirmation, showError } from '@nextcloud/dialogs'
import { translate as t } from '@nextcloud/l10n'
import { addPasswordConfirmationInterceptors, confirmPassword, PwdConfirmationMode } from '@nextcloud/password-confirmation'
import { generateUrl } from '@nextcloud/router'
import AuthTokenList from './AuthTokenList.vue'
import AuthTokenSetupDialogue from './AuthTokenSetupDialogue.vue'
import logger from '../logger.js'

import '@nextcloud/password-confirmation/style.css'

addPasswordConfirmationInterceptors(axios)

/**
 * Request explicit confirmation before remotely wiping a device.
 */
function confirm() {
	return showConfirmation({
		name: t('nmcsettings', 'Confirm wipe'),
		text: t('nmcsettings', 'Do you really want to wipe your data from this device?'),
		labelConfirm: t('nmcsettings', 'Wipe session'),
		labelReject: t('core', 'Cancel'),
		severity: 'warning',
	})
}

/**
 * Tap into a promise without losing the value
 *
 * @template T
 * @param {(value: T) => void} cb Callback to execute
 * @return {(value: T) => T}
 */
function tap(cb) {
	return (val) => {
		cb(val)
		return val
	}
}

export default {
	name: 'AuthTokenSection',
	components: {
		AuthTokenSetupDialogue,
		AuthTokenList,
	},

	props: {
		tokens: {
			type: Array,
			required: true,
		},

		canCreateToken: {
			type: Boolean,
			required: true,
		},
	},

	data() {
		return {
			baseUrl: generateUrl('/settings/personal/authtokens'),
			tokenList: this.tokens.map((token) => ({
				...token,
				scope: { ...token.scope },
			})),

			pendingDeletionIds: new Set(),
		}
	},

	methods: {
		addNewToken(name) {
			logger.debug('Creating a new app token')

			const data = {
				name,
			}
			return axios.post(this.baseUrl, data, { confirmPassword: PwdConfirmationMode.Strict })
				.then((resp) => resp.data)
				.then(tap(() => logger.debug('app token created')))
				.then(tap((data) => this.tokenList.push(data.deviceToken)))
				.catch((err) => {
					logger.error('could not create app password', { status: err?.response?.status, code: err?.code })
					showError(t('nmcsettings', 'Error while creating device token'))
					throw err
				})
		},

		toggleTokenScope(token, scope, value) {
			logger.debug('Updating app token scope')

			const oldVal = token.scope[scope]
			token.scope[scope] = value

			return this.updateToken(token)
				.then(tap(() => logger.debug('app token scope updated')))
				.catch((err) => {
					logger.error('could not update app token scope', { status: err?.response?.status, code: err?.code })
					showError(t('nmcsettings', 'Error while updating device token scope'))

					// Restore
					token.scope[scope] = oldVal

					throw err
				})
		},

		rename(token, newName) {
			logger.debug('Renaming app token')

			const oldName = token.name
			token.name = newName

			return this.updateToken(token)
				.then(tap(() => logger.debug('app token name updated')))
				.catch((err) => {
					logger.error('could not update app token name', { status: err?.response?.status, code: err?.code })
					showError(t('nmcsettings', 'Error while updating device token name'))

					// Restore
					token.name = oldName
				})
		},

		updateToken(token) {
			return axios.put(this.baseUrl + '/' + token.id, token, { confirmPassword: PwdConfirmationMode.Strict })
				.then((resp) => resp.data)
		},

		async deleteToken(token) {
			if (this.pendingDeletionIds.has(token.id)) {
				return
			}

			this.pendingDeletionIds.add(token.id)

			try {
				await axios.delete(this.baseUrl + '/' + token.id, { confirmPassword: PwdConfirmationMode.Strict })
				this.tokenList = this.tokenList.filter((item) => item.id !== token.id)
				logger.debug('App token deleted')
			} catch (err) {
				logger.error('Could not delete app token', { status: err?.response?.status, code: err?.code })
				showError(t('nmcsettings', 'Error while deleting the token'))
			} finally {
				this.pendingDeletionIds.delete(token.id)
			}
		},

		async wipeToken(token) {
			logger.debug('Marking app token for remote wipe')

			try {
				await confirmPassword()

				if ((await confirm()) !== true) {
					logger.debug('wipe aborted by user')
					return
				}
				await axios.post(this.baseUrl + '/wipe/' + token.id)
				logger.debug('app token marked for wipe')

				token.type = 2
				token.canRename = false
			} catch (err) {
				logger.error('could not wipe app token', { status: err?.response?.status, code: err?.code })
				showError(t('nmcsettings', 'Error while wiping the device with the token'))
			}
		},
	},
}
</script>
