/**
 * Ambil screenshot semua halaman aplikasi untuk Manual Book.
 *
 * Pemakaian (PowerShell):
 *   cd tools/manual
 *   npm install
 *   $env:MANUAL_USER = "admin"; $env:MANUAL_PASS = "password-anda"; node capture.js
 *   node build.js
 *
 * Pakai akun Owner/Super Admin agar semua menu bisa dibuka. Password hanya
 * dibaca dari environment variable, tidak disimpan di file mana pun.
 * Opsional: BASE_URL (default http://localhost/semen_app), CHROME_PATH,
 * COMPANY_ID (perusahaan yang dipakai untuk screenshot, default 1).
 */
const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');

const BASE = (process.env.BASE_URL || 'http://localhost/semen_app').replace(/\/$/, '');
const USER = process.env.MANUAL_USER;
const PASS = process.env.MANUAL_PASS;
const COMPANY = process.env.COMPANY_ID || '1';
const OUT = path.resolve(__dirname, '../../application/views/panduan/img');
const CHROME = process.env.CHROME_PATH || [
	'C:/Program Files/Google/Chrome/Application/chrome.exe',
	'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
].find(p => fs.existsSync(p));

// [nama file, url, tinggi maksimum potongan]
const PAGES = [
	['dashboard', 'dashboard', 1100],
	['produk', 'produk', 760], ['produk-form', 'produk/add'],
	['gudang', 'gudang', 760], ['gudang-form', 'gudang/add'],
	['pelanggan', 'pelanggan', 760], ['pelanggan-form', 'pelanggan/add'],
	['supplier', 'supplier', 760], ['supplier-form', 'supplier/add'],
	['armada', 'armada', 760], ['armada-form', 'armada/add'],
	['po', 'purchase-order', 760], ['po-form', 'purchase-order/add'], ['po-view', 'purchase-order/view/{po}'],
	['penerimaan', 'penerimaan-barang', 760], ['penerimaan-view', 'penerimaan-barang/view/{penerimaan}'],
	['hutang', 'hutang-supplier', 760], ['hutang-view', 'hutang-supplier/view/{hutang}'],
	['so', 'sales-order', 760], ['so-form', 'sales-order/add'], ['so-view', 'sales-order/view/{so}'],
	['invoice', 'sales-order/cetak-invoice/{so}', 900], ['sj', 'surat-jalan', 900], ['suratjalan', 'surat-jalan/cetak/{sj}', 900],
	['piutang', 'piutang-pelanggan', 760],
	['retur', 'retur-penjualan', 760], ['retur-form', 'retur-penjualan/add/{so}'],
	['stok', 'stok', 760], ['kartu', 'stok/kartu', 760],
	['mutasi', 'mutasi-stok', 760], ['mutasi-form', 'mutasi-stok/add'],
	['opname', 'stok-opname', 760], ['opname-form', 'stok-opname/add', 900],
	['transfer', 'transfer-antar-pt', 760], ['transfer-form', 'transfer-antar-pt/add'],
	['kas', 'kas', 760], ['kas-form', 'kas/add'],
	['tagihan', 'tagihan-antar-pt', 760],
	['lap-penjualan', 'laporan/penjualan', 1200], ['lap-pembelian', 'laporan/pembelian', 1200],
	['lap-stok', 'laporan/stok', 1100], ['lap-labarugi', 'laporan/laba-rugi', 1100],
	['company', 'company', 760], ['company-form', 'company/edit/{company}'],
	['user', 'user', 760], ['user-form', 'user/add', 1100],
	['role', 'role', 760], ['role-perm', 'role/permissions/{role}', 1100],
	['log', 'log', 760],
];

// ID dokumen contoh: ambil baris pertama dari tombol detail di halaman daftar.
const SAMPLE = {
	po: ['purchase-order', /purchase-order\/view\/(\d+)/],
	penerimaan: ['penerimaan-barang', /penerimaan-barang\/view\/(\d+)/],
	hutang: ['hutang-supplier', /hutang-supplier\/view\/(\d+)/],
	so: ['sales-order', /sales-order\/view\/(\d+)/],
	sj: ['surat-jalan', /surat-jalan\/cetak\/(\d+)/],
	company: ['company', /company\/edit\/(\d+)/],
	role: ['role', /role\/permissions\/(\d+)/],
};

async function shot(page, name, maxH = 1000, clip) {
	const h = await page.evaluate(() => document.documentElement.scrollHeight);
	const height = clip ? clip.height : Math.max(Math.min(h, maxH), 400);
	// Viewport disamakan dengan tinggi potongan supaya sidebar (position: fixed;
	// height: 100vh) ikut penuh sampai bawah gambar.
	await page.setViewport({ width: 1366, height: Math.max(height, 768) });
	await new Promise(r => setTimeout(r, 250));
	await page.screenshot({
		path: path.join(OUT, name + '.jpg'), type: 'jpeg', quality: 72,
		clip: clip || { x: 0, y: 0, width: 1366, height },
	});
	await page.setViewport({ width: 1366, height: 768 });
	console.log('  ok', name);
}

(async () => {
	if (!USER || !PASS) { console.error('Set MANUAL_USER dan MANUAL_PASS dulu.'); process.exit(1); }
	if (!CHROME) { console.error('Chrome/Edge tidak ditemukan, set CHROME_PATH.'); process.exit(1); }
	fs.mkdirSync(OUT, { recursive: true });

	const browser = await puppeteer.launch({ executablePath: CHROME, headless: true, defaultViewport: { width: 1366, height: 768 } });
	const page = await browser.newPage();
	const go = async u => { await page.goto(BASE + '/' + u, { waitUntil: 'networkidle0', timeout: 60000 }); await new Promise(r => setTimeout(r, 400)); };

	await go('login');
	await shot(page, 'login', 768);
	await page.type('input[name=username]', USER);
	await page.type('input[name=password]', PASS);
	await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), page.click('button[type=submit]')]);
	if (page.url().includes('/login') && !page.url().includes('pilih')) { console.error('Login gagal.'); await browser.close(); process.exit(1); }

	await go('login/pilih-perusahaan');
	if (page.url().includes('pilih')) await shot(page, 'pilih', 768);
	await go('login/masuk/' + COMPANY);

	const ids = {};
	for (const [k, [u, re]] of Object.entries(SAMPLE)) {
		await go(u);
		const m = (await page.content()).match(re);
		if (m) ids[k] = m[1];
	}

	await go('dashboard');
	const chip = await page.$('.company-chip.dropdown-toggle');
	if (chip) {
		await chip.click(); await new Promise(r => setTimeout(r, 400));
		await shot(page, 'topbar', 0, { x: 566, y: 0, width: 800, height: 330 });
	} else {
		await shot(page, 'topbar', 0, { x: 566, y: 0, width: 800, height: 90 });
	}

	const skipped = [];
	for (const [name, url, maxH] of PAGES) {
		const u = url.replace(/\{(\w+)\}/, (_, k) => ids[k] || '');
		if (/\/$/.test(u)) { skipped.push(name + ' (belum ada data contoh)'); continue; }
		await go(u);
		const body = await page.evaluate(() => document.body.innerText);
		if (/Akses Ditolak|404 Page Not Found/i.test(body) || page.url().includes('/login')) { skipped.push(name + ' (' + u + ')'); continue; }
		const want = url.replace(/\{\w+\}/, '');
		if (!page.url().includes(want.split('/')[0])) { skipped.push(name + ' (dialihkan ke ' + page.url() + ')'); continue; }
		// Telepon supplier hanya untuk Owner, sedangkan Manual Book dibuka semua user: samarkan nomornya.
		if (name === 'supplier') {
			await page.evaluate(() => {
				const i = [...document.querySelectorAll('thead th')].findIndex(th => th.textContent.trim() === 'Telepon');
				if (i < 0) return;
				const rows = [...document.querySelectorAll('tbody tr')].filter(tr => tr.cells.length > i);
				rows.forEach(tr => { if (tr.cells[i].textContent.trim()) tr.cells[i].textContent = '••••••••'; });
			});
		}
		await shot(page, name, maxH || 1000);
	}

	await browser.close();
	if (skipped.length) console.log('\nDilewati:\n  ' + skipped.join('\n  '));
	console.log('\nSelesai. Jalankan: node build.js');
})();
