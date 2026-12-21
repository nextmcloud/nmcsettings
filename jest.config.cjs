const path = require('node:path')

module.exports = {
    roots: ['<rootDir>/tests/js'],
    testEnvironment: 'jsdom',
    clearMocks: true,
    transform: {
        '^.+\\.js$': ['ts-jest', {
            isolatedModules: true,
            tsconfig: path.join(__dirname, 'tests/js/tsconfig.json'),
        }],
    },
}
