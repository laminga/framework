<?php

declare(strict_types = 1);

namespace minga\framework\tests;

use minga\framework\HtmlFilter;

/**
 * @group aislada
 * @group core
 */
class HtmlFilterTest extends TestCaseBase
{
	private const PIXEL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

	public function testBasicSecurityLeavesTheAltEmptyWhenTheImageHasNone() : void
	{
		foreach ([self::PIXEL, 'https://www.example.com/fotos/afiche.png'] as $src)
		{
			$html = HtmlFilter::BasicSecurity('<p><img src="' . $src . '" /></p>');
			$this->assertStringContainsString('src="' . $src . '"', $html);
			$this->assertStringContainsString('alt=""', $html);
		}
	}

	public function testBasicSecurityKeepsTheAltOfTheImage() : void
	{
		$html = HtmlFilter::BasicSecurity('<p><img src="' . self::PIXEL . '" alt="Afiche del congreso" /></p>');
		$this->assertStringContainsString('alt="Afiche del congreso"', $html);
	}
}
