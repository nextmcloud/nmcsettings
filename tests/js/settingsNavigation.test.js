import {
    isHiddenPersonalSection,
    filterVueNavigation,
    observeVueNavigation,
} from '../../src/utils/settingsNavigation.js'

describe('Settings navigation', () => {
    test.each([
        '/settings/user/account',
        '/settings/user/sessions',
        '/settings/user/appearance',
        '/index.php/settings/user/account',
        '/nextcloud/index.php/settings/user/appearance',
        '/settings/user/account?foo=bar',
        '/settings/admin/overview',
        '/settings/admin/sharing',
        '/apps/files',
        '/apps/files?redirect=/settings/user/privacy',
        'https://example.org/settings/user/privacy',
        '',
        null,
        '#',
    ])('keeps %s visible', href => {
        expect(isHiddenPersonalSection(href)).toBe(false)
    })

    test.each([
        '/settings/user',
        '/settings/user/security',
        '/settings/user/notifications',
        '/settings/user/sharing',
        '/settings/user/profile',
        '/settings/user/privacy',
        '/settings/user/language-locale',
        '/index.php/settings/user/security',
        '/settings/user/unknown-section',
    ])('hides %s', href => {
        expect(isHiddenPersonalSection(href)).toBe(true)
    })

    test('preserves allowed entries and hides other personal sections', () => {
        document.body.innerHTML = `
            <nav id="app-navigation-vue">
                <div class="app-navigation-caption">Personal</div>
                <li class="app-navigation-entry-wrapper" id="account">
                    <a href="/settings/user/account">Account</a>
                </li>
                <li class="app-navigation-entry-wrapper" id="security">
                    <a href="/settings/user/security">Security</a>
                </li>
                <li class="app-navigation-entry-wrapper" id="sessions">
                    <a href="/settings/user/sessions">Sessions</a>
                </li>
            </nav>
        `

        filterVueNavigation(document.getElementById('app-navigation-vue'))

        expect(document.getElementById('account').style.display).toBe('')
        expect(document.getElementById('security').style.display).toBe('none')
        expect(document.getElementById('sessions').style.display).toBe('')
        expect(document.querySelector('.app-navigation-caption').style.display).toBe('none')
    })

    test('preserves administrative navigation and captions', () => {
        document.body.innerHTML = `
            <nav id="app-navigation-vue">
                <div class="app-navigation-caption">Personal</div>
                <div class="app-navigation-caption">Administration</div>
                <li class="app-navigation-entry-wrapper" id="admin">
                    <a href="/settings/admin/overview">Administration</a>
                </li>
            </nav>
        `

        filterVueNavigation(document.getElementById('app-navigation-vue'))

        expect(document.getElementById('admin').style.display).toBe('')

        document.querySelectorAll('.app-navigation-caption').forEach(caption => {
            expect(caption.style.display).toBe('')
        })
    })

    test('restores visibility when Vue reuses an entry', () => {
        document.body.innerHTML = `
            <nav id="app-navigation-vue">
                <li class="app-navigation-entry-wrapper" id="entry">
                    <a href="/settings/user/security">Security</a>
                </li>
            </nav>
        `

        const navigation = document.getElementById('app-navigation-vue')
        const entry = document.getElementById('entry')

        filterVueNavigation(navigation)
        expect(entry.style.display).toBe('none')

        entry.querySelector('a').setAttribute('href', '/settings/user/account')

        filterVueNavigation(navigation)
        expect(entry.style.display).toBe('')
    })

    test('handles navigation rendered after initialization', async () => {
        document.body.innerHTML = ''

        const stopObserver = observeVueNavigation()

        try {
            document.body.innerHTML = `
                <nav id="app-navigation-vue">
                    <li class="app-navigation-entry-wrapper" id="entry">
                        <a href="/settings/user/security">Security</a>
                    </li>
                </nav>
            `

            await new Promise(resolve => setTimeout(resolve, 0))

            expect(document.getElementById('entry').style.display).toBe('none')
        } finally {
            stopObserver()
        }
    })
})
