import { VALIDATE_EMAIL_REGEX } from '../constants/AccountPropertyConstants.js'
import { convertEmailDomainToASCII } from './email.js'

/**
 * Validate the email input
 *
 * Compliant with PHP core FILTER_VALIDATE_EMAIL validator*
 *
 * Reference implementation https://github.com/mpyw/FILTER_VALIDATE_EMAIL.js/blob/71e62ca48841d2246a1b531e7e84f5a01f15e615/src/index.ts*
 *
 * @param {string} input the input
 * @return {boolean}
 */
export function validateEmail(input) {
	if (typeof input !== 'string' || input.length > 320) {
		return false
	}

	const domain = input.slice(input.lastIndexOf('@') + 1)

	if (/\s/.test(domain)) {
		return false
	}

	try {
		if (encodeURIComponent(input).replace(/%../g, 'x').length > 320) {
			return false
		}

		const asciiEmail = convertEmailDomainToASCII(input)

		return asciiEmail.length <= 320
			&& VALIDATE_EMAIL_REGEX.test(asciiEmail)
	} catch {
		return false
	}
}

/**
 * Validate the language input
 *
 * @param {object} input the input
 * @return {boolean}
 */
export function validateLanguage(input) {
	return input.code !== ''
		&& input.name !== ''
		&& input.name !== undefined
}
