<?php

namespace minga\framework\settings;

class WordConversionSettings
{
	public int $ItemsPerQueueRun = 20;
	public string $LibreOfficeWindowsPath = '';

	//Algunas instalaciones en linux necesitan este
	//parámetro: -env:UserInstallation=file:///tmp
	//Agregarlo al path en settings si hace falta.
	public string $LibreOfficeLinuxPath = 'libreoffice';
}
