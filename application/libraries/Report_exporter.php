<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Export generik untuk seluruh halaman Laporan ke Excel (.xlsx) dan PDF.
 * Dipakai oleh Laporan::export_excel() / Laporan::export_pdf() -- satu
 * implementasi dipakai bersama oleh keempat jenis laporan (penjualan,
 * pembelian, stok, laba rugi) karena bentuknya sama: judul + sub-judul
 * periode + tabel kolom/baris + opsional ringkasan di bawah tabel.
 */
class Report_exporter {

	/**
	 * @param string $filename   nama file tanpa ekstensi
	 * @param string $title      judul laporan
	 * @param string $subtitle   mis. rentang tanggal / filter aktif
	 * @param array  $headers    label kolom
	 * @param array  $rows       array of array, nilai mentah (angka tetap angka)
	 * @param array  $summary    array label => nilai, ditampilkan di bawah tabel
	 */
	public function excel($filename, $title, $subtitle, $headers, $rows, $summary = array())
	{
		$spreadsheet = new Spreadsheet();
		$sheet = $spreadsheet->getActiveSheet();
		$last_col = $this->_col_letter(count($headers));

		$sheet->setCellValue('A1', $title);
		$sheet->mergeCells('A1:' . $last_col . '1');
		$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

		$sheet->setCellValue('A2', $subtitle);
		$sheet->mergeCells('A2:' . $last_col . '2');
		$sheet->getStyle('A2')->getFont()->setItalic(true);

		$header_row = 4;
		foreach (array_values($headers) as $i => $label)
		{
			$sheet->setCellValue($this->_col_letter($i + 1) . $header_row, $label);
		}
		$sheet->getStyle('A' . $header_row . ':' . $last_col . $header_row)->getFont()->setBold(true);

		$r = $header_row + 1;
		foreach ($rows as $row)
		{
			foreach (array_values($row) as $i => $value)
			{
				$sheet->setCellValue($this->_col_letter($i + 1) . $r, $value);
			}
			$r++;
		}

		if (!empty($summary))
		{
			$r++;
			foreach ($summary as $label => $value)
			{
				$sheet->setCellValue('A' . $r, $label);
				$sheet->getStyle('A' . $r)->getFont()->setBold(true);
				$sheet->setCellValue($this->_col_letter(count($headers)) . $r, $value);
				$r++;
			}
		}

		foreach (range(1, count($headers)) as $c)
		{
			$sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
		}

		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
		header('Cache-Control: max-age=0');

		$writer = new Xlsx($spreadsheet);
		$writer->save('php://output');
		exit;
	}

	/**
	 * @param string $filename nama file tanpa ekstensi
	 * @param string $title    judul laporan
	 * @param string $subtitle rentang tanggal / filter aktif
	 * @param array  $headers  label kolom
	 * @param array  $rows     array of array, nilai sudah diformat untuk tampilan (mis. Rp)
	 * @param array  $summary  label => nilai (sudah diformat), tampil di bawah tabel
	 * @param string $orientation 'portrait' atau 'landscape'
	 */
	public function pdf($filename, $title, $subtitle, $headers, $rows, $summary = array(), $orientation = 'landscape')
	{
		$CI =& get_instance();
		$html = $CI->load->view('laporan/pdf_template', array(
			'title'    => $title,
			'subtitle' => $subtitle,
			'headers'  => $headers,
			'rows'     => $rows,
			'summary'  => $summary,
		), true);

		$options = new Options();
		$options->set('isRemoteEnabled', false);
		$options->set('defaultFont', 'DejaVu Sans');

		$dompdf = new Dompdf($options);
		$dompdf->loadHtml($html);
		$dompdf->setPaper('A4', $orientation);
		$dompdf->render();
		$dompdf->stream($filename . '.pdf', array('Attachment' => true));
		exit;
	}

	/** Konversi indeks kolom (1-based) ke huruf kolom Excel (A, B, ..., Z, AA, ...). */
	private function _col_letter($index)
	{
		$letter = '';
		while ($index > 0)
		{
			$mod = ($index - 1) % 26;
			$letter = chr(65 + $mod) . $letter;
			$index = (int) (($index - $mod) / 26);
		}
		return $letter;
	}
}
