<?php

namespace minga\framework;

class Qpdf
{
	private const EXIT_OK = 0;
	/**
	 * El archivo se generó, pero el original tenía defectos que se repararon al leerlo.
	 */
	private const EXIT_WARNINGS = 3;

	/**
	 * Antepone la carátula al original y quita la protección que no exige una clave para abrirlo.
	 */
	public static function Merge(string $coverFile, string $originalFile, string $targetFile, string $title, string $authors) : bool
	{
		Profiling::BeginTimer();
		try
		{
			// El original es el documento base: con --empty se pierden sus marcadores y dejan de funcionar sus enlaces internos.
			$args = '"' . $originalFile . '" --decrypt --pages "' . $coverFile . '" "' . $originalFile . '" 1-z -- "' . $targetFile . '"';

			IO::Delete($targetFile);
			if (self::Run($args) == false || file_exists($targetFile) == false)
			{
				IO::Delete($targetFile);
				return false;
			}
			ExifTool::UpdateMetadata($targetFile, $title, $authors);
			return true;
		}
		finally
		{
			Profiling::EndTimer();
		}
	}

	private static function Run(string $args) : bool
	{
		$bits = System::GetArchitecture();

		$exe = Context::Paths()->GetBinPath() . '/qpdf/' . $bits . '/qpdf';

		$ret = System::RunCommandRaw($exe . ' ' . $args);

		if ($ret['return'] != self::EXIT_OK && $ret['return'] != self::EXIT_WARNINGS)
		{
			$text = 'Qpdf salió con error (código: ' . $ret['return'] . ', error: ' . $ret['output'] . '. '
				. "\n---------------\nExe: " . $exe . "\n Args:" . $args . "\n------------\n";
			$text = Str::Replace($text, "\n", '<br>');
			Log::HandleSilentException(new ErrorException($text));
			return false;
		}
		return true;
	}
}
