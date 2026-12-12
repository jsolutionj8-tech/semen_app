/**
 * Gabungkan template.html + screenshot menjadi satu file HTML mandiri
 * (gambar ditanam sebagai base64) di application/views/panduan/manual_book.html.
 * Gambar yang belum ada diganti kotak keterangan.
 */
const fs = require('fs');
const path = require('path');

const IMG = path.resolve(__dirname, '../../application/views/panduan/img');
const OUT = path.resolve(__dirname, '../../application/views/panduan/manual_book.html');

const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const d = new Date();
let html = fs.readFileSync(path.join(__dirname, 'template.html'), 'utf8')
	.replace('{{TANGGAL}}', d.getDate() + ' ' + bulan[d.getMonth()] + ' ' + d.getFullYear());

let ada = 0, kosong = [];
html = html.replace(/<img data-shot="([\w-]+)" alt="([^"]*)">/g, (_, name, alt) => {
	const f = path.join(IMG, name + '.jpg');
	if (!fs.existsSync(f)) { kosong.push(name); return '<div class="noimg">Gambar belum tersedia: ' + alt + '</div>'; }
	ada++;
	return '<img src="data:image/jpeg;base64,' + fs.readFileSync(f).toString('base64') + '" alt="' + alt + '" loading="lazy">';
});

fs.mkdirSync(path.dirname(OUT), { recursive: true });
fs.writeFileSync(OUT, html);
console.log('Ditulis: ' + OUT + ' (' + (fs.statSync(OUT).size / 1048576).toFixed(1) + ' MB, ' + ada + ' gambar)');
if (kosong.length) console.log('Belum ada gambar: ' + kosong.join(', '));
