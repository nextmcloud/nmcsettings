import { toASCII, toUnicode } from 'punycode/punycode.js'

/**
 * Convert the domain part of an email address to ASCII (punycode) if needed.
 * Returns the original email if conversion fails or input is malformed.
 *
 * @param {string} email Email address to convert
 * @return {string}
 */
export function convertEmailDomainToASCII(email) {
	if (typeof email !== 'string') {
		return email
	}
	const parts = email.split('@')
	if (parts.length !== 2) {
		return email
	}
	const [local, domain] = parts
	if (/[\u0080-\uFFFF]/.test(domain)) {
		try {
			const ascii = toASCII(domain)
			return `${local}@${ascii}`
		} catch {
			return email
		}
	}
	return email
}

/**
 * Convert punycode domain back to Unicode for display purposes.
 * If the domain is not punycoded, returns the original email.
 *
 * @param {string} email Email address to convert
 * @return {string}
 */
export function convertEmailDomainToUnicode(email) {
	if (typeof email !== 'string') {
		return email
	}
	const parts = email.split('@')
	if (parts.length !== 2) {
		return email
	}
	const [local, domain] = parts
	if (/\bxn--/i.test(domain)) {
		try {
			const unicode = toUnicode(domain)
			return `${local}@${unicode}`
		} catch {
			return email
		}
	}
	return email
}
