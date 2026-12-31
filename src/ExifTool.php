<?php

namespace minga\framework;

class ExifTool
{
	/**
	 * Desde, hasta, desplazamiento y máscara, como los pide mb_encode_numericentity.
	 */
	private const NON_ASCII = [0x80, 0x10FFFF, 0, 0x1FFFFF];

	public static function GetBinary() : string
	{
		$binPath = Context::Paths()->GetBinPath();
		return '"' . $binPath . '/exiftool/exiftool"';
	}

	public static function UpdateMetadata(string $file, string $title, string $authors) : bool
	{
		Profiling::BeginTimer();
		// Borra temporal anterior si existe
		IO::Delete($file . '_exiftool_tmp');
		$title = self::PrepareText($title);
		$authors = self::PrepareText($authors);

		// XMP-dc:Creator es el autor que muestran los lectores cuando el PDF ya trae metadatos XMP.
		// -m: sin esto no escribe en un PDF con defectos menores en sus metadatos, como los XMP mal armados de PDFCreator.
		$args = '-m -overwrite_original -E -Producer="AAcademica.org" -Author='
			. $authors . ' -XMP-dc:Creator=' . $authors . ' -Title=' . $title . ' "' . $file . '"';

		$ret = self::Run($args);
		Profiling::EndTimer();
		return $ret;
	}

	/**
	 * Las letras acentuadas se pasan como entidades (opción -E), porque `escapeshellarg` las descarta según la configuración
	 * regional del servidor.
	 */
	private static function PrepareText(string $text) : string
	{
		$text = trim(str_replace(["\r", "\n"], ' ', $text));
		$text = str_replace('&', '&amp;', $text);
		$text = mb_encode_numericentity($text, self::NON_ASCII, 'UTF-8');
		return escapeshellarg($text);
	}

	private static function Run(string $args) : bool
	{
		// El motivo de una falla sale por la salida de errores.
		$ret = System::RunCommandRaw(self::GetBinary() . ' ' . $args . ' 2>&1');
		if ($ret['return'] != 0)
		{
			$text = 'ExifTool salió con error (código: ' . $ret['return'] . ', error: ' . $ret['output'] . '). '
				. "\n---------------\nExe: " . self::GetBinary() . "\n Args:" . $args . "\n------------\n";
			$text = Str::Replace($text, "\n", '<br>');
			Log::HandleSilentException(new ErrorException($text));
			return false;
		}
		return true;
	}
}
