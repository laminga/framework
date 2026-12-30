<?php

declare(strict_types = 1);

namespace minga\framework\tests;

use minga\framework\Crawlers;

/**
 * @group aislada
 * @group core
 */
class CrawlersTest extends TestCaseBase
{
	public function testTheListedAndTheOnesThatIntroduceThemselvesAreCrawlers() : void
	{
		$agents = [
			'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
			'python-requests/2.28.2',
			'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
			'Mozilla/5.0 (compatible; ExaSearchBot/1.0)',
			'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot',
			'DocumentFetcher/2.0',
		];
		foreach ($agents as $agent)
			$this->assertTrue(Crawlers::IsCrawlerAgent($agent), $agent);
	}

	public function testTheBrowsersOfPeopleAreNotCrawlers() : void
	{
		$agents = [
			'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36',
			'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1',
			'Mozilla/5.0 (Linux; Android 11; CUBOT X50) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
		];
		foreach ($agents as $agent)
			$this->assertFalse(Crawlers::IsCrawlerAgent($agent), $agent);
	}
}
