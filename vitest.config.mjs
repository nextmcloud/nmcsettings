import { defineConfig } from 'vitest/config'

export default defineConfig({
	test: {
		environment: 'jsdom',
		globals: true,
		clearMocks: true,
		include: ['tests/js/**/*.test.js'],
		coverage: {
			provider: 'v8',
			reportsDirectory: './coverage',
		},
	},
})
