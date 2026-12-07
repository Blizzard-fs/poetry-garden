function readPreference(key: string) {
	try { return localStorage.getItem(key) } catch { return null }
}
function savePreference(key: string, value: string) {
	try { localStorage.setItem(key, value) } catch {}
}
function initialiseReader() {
	const poem = document.getElementById('poem-text')
	if (!poem) return
	const root = document.documentElement
	root.classList.add('reader-page')
	const savedMode = readPreference('poetry-garden-theme')
	if (savedMode === 'dark' || savedMode === 'light') root.dataset.theme = savedMode
	let size = Number(readPreference('poetry-garden-size') || 1.5)
	if (!Number.isFinite(size)) size = 1.5
	const resize = (change: number) => {
		size = Math.max(.95, Math.min(2.175, Math.round((size + change)*1000)/1000))
		root.style.setProperty('--reading-size', size + 'rem')
		;(document.getElementById('smaller') as HTMLButtonElement).disabled = size === .95
		;(document.getElementById('larger') as HTMLButtonElement).disabled = size === 2.175
	}
	resize(0)
	for (const [id, step] of [['smaller', -.125], ['larger', .125]] as const) {
		document.getElementById(id)?.addEventListener('click', () => { resize(step); savePreference('poetry-garden-size', String(size)) })
	}
	const dark = matchMedia('(prefers-color-scheme: dark)')
	const theme = document.getElementById('theme')!
	const isDark = () => root.dataset.theme ? root.dataset.theme === 'dark' : dark.matches
	const updateTheme = () => { theme.textContent = isDark() ? 'Lichte modus' : 'Donkere modus' }
	updateTheme()
	dark.addEventListener('change', updateTheme)
	theme.addEventListener('click', () => {
		root.dataset.theme = isDark() ? 'light' : 'dark'
		savePreference('poetry-garden-theme', root.dataset.theme)
		updateTheme()
	})
	document.getElementById('copy')?.addEventListener('click', async () => {
		const status = document.getElementById('copy-status')!
		try {
			await navigator.clipboard.writeText(poem.textContent || '')
			status.textContent = 'Gedicht gekopieerd.'
		} catch {
			const range = document.createRange()
			range.selectNodeContents(poem)
			const selection = window.getSelection()
			selection?.removeAllRanges()
			selection?.addRange(range)
			status.textContent = 'Selecteer Kopiëren in het menu van je apparaat.'
		}
	})
	document.querySelectorAll<HTMLElement>('.reader-tools').forEach(el => { el.hidden = false })
}
initialiseReader()
const island = document.getElementById('book-island')
const reduced = matchMedia('(prefers-reduced-motion: reduce)')
const nav = navigator as Navigator & {connection?: {saveData?: boolean, effectiveType?: string},deviceMemory?:number}
if (island && !reduced.matches && !nav.connection?.saveData && !['slow-2g','2g'].includes(nav.connection?.effectiveType || '') && (nav.deviceMemory ?? 8) >= 4 && 'IntersectionObserver' in window) {
	const observer = new IntersectionObserver(entries => {
		if (entries.some(entry => entry.isIntersecting)) {
			observer.disconnect()
			import('./book').then(module => module.mountBook(island)).catch(() => {})
		}
	})
	observer.observe(island)
}
