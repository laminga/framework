<?php

declare(strict_types = 1);

namespace minga\framework\tests;

use minga\framework\IO;
use minga\framework\WebConnection;

/**
 * Los pedidos se hacen a un servidor integrado de PHP que levanta la propia prueba, sin acceso a la red.
 *
 * @group aislada
 * @group core
 */
class WebConnectionTest extends TestCaseBase
{
	private const CONTENT = "Contenido de prueba\ncon acentos: áéí\n";

	private string $folder = '';

	private string $serverUrl = '';

	/** @var ?resource */
	private $server = null;

	/** @var ?resource */
	private $serverLog = null;

	public function setUp() : void
	{
		$this->folder = sys_get_temp_dir() . '/minga_web_connection_' . uniqid();
		mkdir($this->folder . '/public', 0777, true);
		mkdir($this->folder . '/client');
		file_put_contents($this->folder . '/public/file.txt', self::CONTENT);
		file_put_contents($this->folder . '/public/echo.php', '<?php echo $_SERVER["REQUEST_METHOD"] . " " . ($_REQUEST["name"] ?? "");');
		file_put_contents($this->folder . '/public/redirect.php', '<?php header("Location: /file.txt", true, 302);');
		$this->StartServer();
	}

	public function tearDown() : void
	{
		$this->StopServer();
		IO::RemoveDirectory($this->folder);
	}

	private function StartServer() : void
	{
		// Con el puerto 0, el sistema asigna uno libre, que el servidor informa al iniciar.
		$command = [PHP_BINARY, '-S', '127.0.0.1:0', '-t', $this->folder . '/public'];
		$this->server = proc_open($command, [2 => ['pipe', 'w']], $pipes);
		$this->serverLog = $pipes[2];
		$firstLine = (string)fgets($this->serverLog);
		if (preg_match('#\((http://127\.0\.0\.1:\d+)\) started#', $firstLine, $matches) !== 1)
			$this->fail('El servidor de prueba no inició: ' . $firstLine);
		$this->serverUrl = $matches[1];
	}

	private function StopServer() : void
	{
		proc_terminate($this->server);
		fclose($this->serverLog);
		proc_close($this->server);
	}

	private function Connect() : WebConnection
	{
		$connection = new WebConnection();
		$connection->Initialize($this->folder . '/client');
		return $connection;
	}

	public function testGetDownloadsTheFile() : void
	{
		$client = $this->folder . '/client';
		$connection = $this->Connect();

		$response = $connection->Get($this->serverUrl . '/file.txt', $client . '/downloaded.txt');
		$connection->Finalize();

		$this->assertTrue($response->success);
		$this->assertSame(200, $response->httpCode);
		$this->assertSame(self::CONTENT, file_get_contents($client . '/downloaded.txt'));
		$this->assertFileExists($client . '/log.txt');
		$this->assertFileExists($client . '/log.txt.extra.txt');
		$this->assertFileExists($client . '/cookie.txt');
		$this->assertNotEmpty(glob($client . '/response*.dat'));
	}

	public function testGetAddsTheArgumentsToTheAddress() : void
	{
		$connection = $this->Connect();

		$response = $connection->Get($this->serverUrl . '/echo.php', $this->folder . '/client/echo.txt', 0, ['name' => 'Ana Pérez']);
		$connection->Finalize();

		$this->assertSame('GET Ana Pérez', $response->GetString());
	}

	public function testPostSendsTheArguments() : void
	{
		$connection = $this->Connect();

		$response = $connection->Post($this->serverUrl . '/echo.php', $this->folder . '/client/echo.txt', ['name' => 'Ana Pérez']);
		$connection->Finalize();

		$this->assertSame('POST Ana Pérez', $response->GetString());
	}

	public function testGetFollowsARedirection() : void
	{
		$connection = $this->Connect();

		$response = $connection->Get($this->serverUrl . '/redirect.php', $this->folder . '/client/downloaded.txt');
		$connection->Finalize();

		$this->assertSame(200, $response->httpCode);
		$this->assertSame($this->serverUrl . '/file.txt', $response->uri);
		$this->assertSame(self::CONTENT, $response->GetString());
	}

	public function testAMissingAddressAnswers404() : void
	{
		$connection = $this->Connect();

		$response = $connection->Get($this->serverUrl . '/missing.txt', $this->folder . '/client/missing.txt');
		$connection->Finalize();

		$this->assertSame(404, $response->httpCode);
	}
}
