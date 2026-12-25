<?php

declare(strict_types = 1);

namespace minga\framework\tests;

use Defuse\Crypto\Key;
use minga\framework\settings\KeysSettings;

/**
 * @group aislada
 * @group core
 */
class KeysSettingsTest extends TestCaseBase
{
	public function testCreateNewRememberKey() : void
	{
		$ks = new KeysSettings();
		$ret = $ks->CreateNewRememberKey();
		$this->assertEquals(strlen($ret), 92);
	}

	public function testANewRememberKeyCanBeLoaded() : void
	{
		$ks = new KeysSettings();
		$ks->RememberKey = $ks->CreateNewRememberKey();

		$loaded = Key::loadFromAsciiSafeString($ks->GetRememberKey());

		$this->assertSame($ks->GetRememberKey(), $loaded->saveToAsciiSafeString());
	}

	public function testDefuseKey() : void
	{
		$key = Key::createNewRandomKey();
		$this->assertEquals(strlen($key->saveToAsciiSafeString()), 136);
		$this->assertEquals(strlen($key->getRawBytes()), Key::KEY_BYTE_SIZE);
	}
}


