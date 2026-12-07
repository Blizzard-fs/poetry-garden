import { defineConfig } from 'vite'

export default defineConfig({
	base: '/build/',
	publicDir: false, resolve: {preserveSymlinks:true},
	build: {
		outDir: 'public/build',
		manifest: 'manifest.json',
		rollupOptions: {
			input: { app: 'resources/js/app.ts', style: 'resources/css/style.css' },
		},
	},
})
