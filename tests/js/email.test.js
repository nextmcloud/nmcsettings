import { vi } from 'vitest'
import {
    convertEmailDomainToASCII,
    convertEmailDomainToUnicode,
} from '../../src/utils/email.js'

import { validateEmail } from '../../src/utils/validate.js'

vi.mock('@nextcloud/l10n', () => ({
    translate: (_app, text) => text,
}))

describe('Email domain conversion', () => {
    test.each([
        ['user@example.org', 'user@example.org'],
        ['user@bücher.de', 'user@xn--bcher-kva.de'],
        ['user@xn--bcher-kva.de', 'user@xn--bcher-kva.de'],
        ['invalid-email', 'invalid-email'],
        ['', ''],
        [null, null],
    ])('converts %s to ASCII', (input, expected) => {
        expect(convertEmailDomainToASCII(input)).toBe(expected)
    })

    test.each([
        ['user@xn--bcher-kva.de', 'user@bücher.de'],
        ['user@example.org', 'user@example.org'],
        ['invalid-email', 'invalid-email'],
        ['', ''],
        [null, null],
    ])('converts %s to Unicode', (input, expected) => {
        expect(convertEmailDomainToUnicode(input)).toBe(expected)
    })

    test('does not convert the local part', () => {
        expect(convertEmailDomainToASCII('müller@bücher.de'))
            .toBe('müller@xn--bcher-kva.de')
    })
})

describe('Email validation', () => {
    test.each([
        'user@example.org',
        'user@bücher.de',
        'user@xn--bcher-kva.de',
        'user+test@example.org',
    ])('accepts %s', email => {
        expect(validateEmail(email)).toBe(true)
    })

    test.each([
        '',
        null,
        'user',
        'user@',
        '@example.org',
        'user@@example.org',
        'user@example.org\n',
        'user name@example.org',
    ])('rejects %s', email => {
        expect(validateEmail(email)).toBe(false)
    })
})

describe('Email validation regression', () => {
	test.each([
		'user@-example.com',
		'user@example-.com',
		'user@example..org',
		'user@exam_ple.org',
		'user@bücher..de',
		'müller@example.org',
		'user@example.org\r',
		'user@example.org\n',
		'user@exam ple.org',
		'user@exam\u00a0ple.org',
		'a'.repeat(65) + '@example.org',
		'user@' + 'a'.repeat(64) + '.org',
		'user@\ud800.de',
	])('rejects invalid address %s', (email) => {
		expect(validateEmail(email)).toBe(false)
	})
})
