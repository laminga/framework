<?php

declare(strict_types = 1);

namespace minga\framework\tests;

use GeoIp2\Database\Reader;
use minga\framework\Context;
use minga\framework\Date;
use minga\framework\GeoIp;
use minga\framework\System;

/**
 * @group aislada
 * @group core
 */
class GeoIpTest extends TestCaseBase
{
	private const COUNTRY_DATABASE = 'GeoLite2-Country/GeoLite2-Country.mmdb';
	private const CITY_DATABASE = 'GeoLite2-City/GeoLite2-City.mmdb';

	public function setUp() : void
	{
		if (class_exists(Reader::class) == false)
			$this->markTestSkipped('GeoIP2 no está disponible: falta vendor/.');
	}

	/**
	 * Las bases se descargan aparte y el ejecutor aislado usa un almacenamiento vacío, que no las tiene.
	 */
	private function RequireDatabase(string $path) : void
	{
		$inFramework = Context::Paths()->GetFrameworkDataPath() . '/' . $path;
		$inStorage = Context::Paths()->GetStorageRoot() . '/geoip/' . $path;
		if (file_exists($inFramework) == false && file_exists($inStorage) == false)
			$this->markTestSkipped('No está instalada la base ' . basename($path) . '.');
	}

	public function testGetCurrentLatLong() : void
	{
		$loc = GeoIp::GetCurrentLatLong();
		if(System::IsCli() && GeoIp::GetCurrentIp() == "")
			$this->assertNull($loc);
		else
		{
			$this->assertIsNumeric($loc['lat']);
			$this->assertIsNumeric($loc['lon']);
		}
	}

	public function testDatabaseUpdated() : void
	{
		$this->RequireDatabase(self::COUNTRY_DATABASE);
		$this->RequireDatabase(self::CITY_DATABASE);

		$now = Date::DateTimeNow();

		$date = GeoIp::GetCountryDatabaseDatetime();
		$this->assertLessThan(360, Date::DaysDiff($now, $date), "La base de datos de países de GeoIP tiene más de un año de antigüedad. Debe ser actualizada para proveer de resultados confiables.");

		$date = GeoIp::GetCityDatabaseDatetime();
		$this->assertLessThan(360, Date::DaysDiff($now, $date), "La base de datos de ciudades de GeoIP tiene más de un año de antigüedad. Debe ser actualizada para proveer de resultados confiables.");
	}

	public function testGetCountryName() : void
	{
		$this->RequireDatabase(self::COUNTRY_DATABASE);

		$loc = GeoIp::GetCountryName('123.123.123.123');
		$this->assertEquals('China', $loc);
	}

	public function testGetClientCountryCode() : void
	{
		$this->RequireDatabase(self::COUNTRY_DATABASE);

		$_SERVER['REMOTE_ADDR'] = '';
		$loc = GeoIp::GetClientCountryCode();
		$this->assertEquals('--', $loc, $_SERVER['REMOTE_ADDR']);

		$_SERVER['REMOTE_ADDR'] = '77.111.247.71';
		$loc = GeoIp::GetClientCountryCode();
		$this->assertEquals('NO', $loc, $_SERVER['REMOTE_ADDR']);

		$_SERVER['REMOTE_ADDR'] = '100.64.1.2';
		$loc = GeoIp::GetClientCountryCode();
		$this->assertEquals('--', $loc, $_SERVER['REMOTE_ADDR']);

		$_SERVER['REMOTE_ADDR'] = '152.170.72.21';
		$loc = GeoIp::GetClientCountryCode();
		$this->assertEquals('AR', $loc, $_SERVER['REMOTE_ADDR']);

		$_SERVER['REMOTE_ADDR'] = '23.12.155.1';
		$loc = GeoIp::GetClientCountryCode();
		$this->assertEquals('US', $loc, $_SERVER['REMOTE_ADDR']);
	}

		public function testGetNameFromCode() : void
		{
			$loc = GeoIp::GetNameFromCode('AR');
			$this->assertEquals('Argentina', $loc);
	}
}


