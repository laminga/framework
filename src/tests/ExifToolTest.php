<?php

declare(strict_types = 1);

namespace minga\framework\tests;

use minga\framework\Context;
use minga\framework\ExifTool;
use minga\framework\IO;
use minga\framework\Str;
use minga\framework\System;

/**
 * @group aislada
 * @group core
 */
class ExifToolTest extends TestCaseBase
{
	protected string $testFile = '';

	public function setUp() : void
	{
		if(file_exists(ExifTool::GetBinary()) == false && file_exists(Str::Replace(ExifTool::GetBinary(), '"', '') . ".exe") == false)
			$this->markTestSkipped('No está instalado ExifTool.');
		if (System::RunCommandRaw(ExifTool::GetBinary() . ' -ver 2>&1')['return'] != 0)
			$this->markTestSkipped('ExifTool está instalado pero no se puede ejecutar (requiere Perl).');

		$this->testFile = IO::GetTempFilename() . '.pdf';
		IO::Copy(Context::Paths()->GetFrameworkTestDataPath() . '/test_file.pdf', $this->testFile);
	}

	public function tearDown() : void
	{
		IO::Delete($this->testFile);
	}

	public function testUpdateMetadata() : void
	{
		$ret = ExifTool::UpdateMetadata($this->testFile, '"a"' . "\n" . "\\" . "`x/b", 'a');
		$this->assertTrue($ret);
	}

	/**
	 * PDFCreator 1.2 escribía distintos `rdf:about` en un mismo XMP; ExifTool lo informa como error menor.
	 */
	public function testUpdateMetadataOfAFileWithInconsistentXmp() : void
	{
		file_put_contents($this->testFile, $this->PdfWithInconsistentXmp());

		$this->assertTrue(ExifTool::UpdateMetadata($this->testFile, 'Titulo nuevo', 'Ana'));
		$this->assertStringContainsString('Titulo nuevo', (string)file_get_contents($this->testFile));
	}

	private function PdfWithInconsistentXmp() : string
	{
		$xmp = "<?xpacket begin='' id='W5M0MpCehiHzreSzNTczkc9d'?><x:xmpmeta xmlns:x='adobe:ns:meta/'>"
			. "<rdf:RDF xmlns:rdf='http://www.w3.org/1999/02/22-rdf-syntax-ns#'>"
			. "<rdf:Description rdf:about='uno' xmlns:pdf='http://ns.adobe.com/pdf/1.3/'><pdf:Producer>P</pdf:Producer></rdf:Description>"
			. "<rdf:Description rdf:about='dos' xmlns:dc='http://purl.org/dc/elements/1.1/' dc:format='application/pdf'/>"
			. "</rdf:RDF></x:xmpmeta><?xpacket end='w'?>";
		$objects = [
			'<</Type /Catalog /Pages 2 0 R /Metadata 4 0 R>>',
			'<</Type /Pages /Kids [3 0 R] /Count 1>>',
			'<</Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources <<>>>>',
			'<</Type /Metadata /Subtype /XML /Length ' . strlen($xmp) . ">>\nstream\n" . $xmp . "\nendstream",
		];
		$pdf = "%PDF-1.4\n";
		$table = "0000000000 65535 f \n";
		foreach ($objects as $index => $object)
		{
			$table .= sprintf("%010d 00000 n \n", strlen($pdf));
			$pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
		}
		return $pdf . "xref\n0 5\n" . $table . "trailer\n<</Size 5 /Root 1 0 R>>\nstartxref\n" . strlen($pdf) . "\n%%EOF\n";
	}
}


