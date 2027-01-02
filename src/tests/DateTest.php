<?php

declare(strict_types = 1);

namespace minga\framework\tests;

use minga\framework\Date;
use minga\framework\ErrorException;

/**
 * @group aislada
 * @group core
 */
class DateTest extends TestCaseBase
{
	public function testFormattedDateToDateTime() : void
	{
		$this->assertInstanceOf(\DateTime::class, Date::FormattedDateToDateTime('2010-01-01@00.00.01'));
		$this->expectException(ErrorException::class);
		Date::FormattedDateToDateTime('random text');
	}

	public function testUserFormattedArIsArgentineTimeIn24HoursInAnyTimeZone() : void
	{
		$previous = date_default_timezone_get();
		try
		{
			foreach (['UTC', 'America/Argentina/Buenos_Aires'] as $zone)
			{
				date_default_timezone_set($zone);
				$this->assertSame('30/12/2026 19:20:27 (GMT-3)', Date::UserFormattedAr(gmmktime(22, 20, 27, 12, 30, 2026)));
			}
		}
		finally
		{
			date_default_timezone_set($previous);
		}
	}

	public function testDateNotPast() : void
	{
		$this->assertEquals(Date::DateNotPast('', 1), false);
		$this->assertEquals(Date::DateNotPast('2010-01-01@00.00.01', 1), false);
		$this->assertEquals(Date::DateNotPast('2010-01-01@00.00.01', 100000), true);
		$this->assertEquals(Date::DateNotPast('2222-01-01@00.00.01', 1), true);
	}

	public function testDateNotPastException() : void
	{
		$this->expectException(ErrorException::class);
		Date::DateNotPast('random text', 9);
	}

	public function testDateNotPastException1() : void
	{
		$this->expectException(ErrorException::class);
		Date::DateNotPast('2222-01-01@00.00.01', -1);
	}

	public function testDateNotPastException2() : void
	{
		$this->expectException(ErrorException::class);
		Date::DateNotPast('2222-01-01@00.00.01', 0);
	}
}

