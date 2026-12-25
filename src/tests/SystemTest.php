<?php

declare(strict_types = 1);

namespace minga\framework\tests;

use minga\framework\Context;
use minga\framework\IO;
use minga\framework\System;

/**
 * @group aislada
 * @group core
 */
class SystemTest extends TestCaseBase
{
	private ?string $previousRoot = null;

	private string $temporaryRoot = '';

	/**
	 * `touch` con fecha exige ser propietario del archivo, y en una carpeta compartida el propietario puede ser otro usuario:
	 * la prueba usa una raíz propia en la carpeta temporal del sistema.
	 */
	public function setUp() : void
	{
		$this->previousRoot = Context::Settings()->rootPath;
		$this->temporaryRoot = sys_get_temp_dir() . '/minga_system_' . uniqid();
		mkdir($this->temporaryRoot);
		Context::Settings()->rootPath = $this->temporaryRoot;
	}

	public function tearDown() : void
	{
		IO::Delete($this->temporaryRoot . '/testSystem');
		rmdir($this->temporaryRoot);
		Context::Settings()->rootPath = $this->previousRoot;
	}

	public function testIsNearRelease() : void
	{
		$file = Context::Paths()->GetRoot() . '/testSystem';
		\touch($file);
		$this->assertTrue(System::IsNearRelease(2, basename($file)));
		IO::Delete($file);

		\touch($file, strtotime("now -1 day"));
		$this->assertTrue(System::IsNearRelease(2, basename($file)));
		IO::Delete($file);

		\touch($file, strtotime("now -2 day"));
		usleep(10000);
		$this->assertFalse(System::IsNearRelease(2, basename($file)));
		IO::Delete($file);

		\touch($file, strtotime("now -3 day"));
		$this->assertFalse(System::IsNearRelease(2, basename($file)));
		IO::Delete($file);
	}
}

