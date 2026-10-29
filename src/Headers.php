<?php

namespace minga\framework;

class Headers
{
	//CORS: Cross-Origin Resource Sharing
	public static function AcceptAnyCORS() : void
	{
		$origin = Params::SafeServer('HTTP_ORIGIN', '*');

		header("Access-Control-Allow-Credentials: true");
		header("Access-Control-Allow-Origin: $origin");
		header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
		header("Access-Control-Allow-Headers: Origin,X-Requested-With,Content-Type,Accept,Full-Url,Access-Link,Error-Header,Session-Id,Remember-Token,Authorization,Cache-Control");
//		header("Access-Control-Allow-Headers: Origin,X-Requested-With,Content-Type,Accept,Full-Url,Access-Link,Session-Id");
	}

	public static function SetErrorHeader(string $error) : void
	{
		if (!mb_check_encoding($error, 'UTF-8')) {
        $error = mb_convert_encoding($error, 'UTF-8', 'ISO-8859-1');
    }
		header('Error-Header: ' . rawurlencode($error));
	}
}
