<?php

namespace minga\framework;

class MessageBox
{
	public static bool $IsThrowingMessage = false;

	public static function ThrowInternalError(string $message) : void
	{
		if(Context::Settings()->isTesting)
			echo "ERROR. " . $message . "<br>\n";
		Log::HandleSilentException(new ErrorException($message));
	}

	public static function ThrowAndLogMessage(string $message, string $action = '') : void
	{
		Log::HandleSilentException(new ErrorException($message));
		self::ThrowMessage($message, $action);
	}

	/**
	 * @param string $message Texto: la aplicación lo muestra tal cual. Un mensaje con marcado usa `ThrowHtmlMessage`.
	 */
	public static function ThrowMessage(string $message, string $action = '', string $title = '__Atención', string $caption = '__Continuar') : void
	{
		self::ShowWithAction($message, false, $action, $title, $caption);
	}

	/**
	 * @param string $html Marcado armado por el código; quien llama escapa con `htmlspecialchars` cada dato que intercala.
	 */
	public static function ThrowHtmlMessage(string $html, string $action = '', string $title = '__Atención', string $caption = '__Continuar') : void
	{
		self::ShowWithAction($html, true, $action, $title, $caption);
	}

	private static function ShowWithAction(string $message, bool $isHtml, string $action, string $title, string $caption) : void
	{
		if($title == '__Atención')
			$title = Context::Trans('Atención');

		if($caption == '__Continuar')
			$caption = Context::Trans('Continuar');


		self::$IsThrowingMessage = true;
		if (Context::Settings()->isFramed)
		{
			$call = 'parent.ThrowMessage(' . json_encode($message, JSON_INVALID_UTF8_SUBSTITUTE) . ');';
			echo "<!doctype html><html><head><meta charset='utf-8'></head><body onload=\"" . htmlspecialchars($call) . "\"></body></html>";
			exit();
		}

		if ($action == '')
			$action = 'history.back();';
		else if ($action == '2')
			$action = 'history.go(-1);';
		else
			$action = "document.location='" . $action . "';";

		$params = [
			'page' => $title,
			'message' => $message,
			'isHtml' => $isHtml,
			'caption' => $caption,
			'action' => $action,
		];
		self::Render($params);
	}

	/**
	 * Muestra un mensaje con estado 403: el contenido existe pero la persona no puede verlo. Con el estado 200
	 * un archivo privado, pedido desde una imagen o un enlace, parecía un archivo válido.
	 */
	public static function ThrowForbiddenMessage(string $message) : void
	{
		self::Set403AccessDeniedHeaders();
		self::ThrowMessage($message);
	}

	public static function ThrowWaitMessage(string $message, string $action = '', string $title = '__Atención') : void
	{
		if($title == '__Atención')
			$title = Context::Trans('Atención');

		$action = "document.location='" . $action . "';";

		$params = [
			'page' => $title,
			'message' => $message,
			'action' => $action,
			'isWaiting' => true,
		];
		self::Render($params);
	}

	public static function ThrowBackMessage(string $message) : void
	{
		self::ShowWithReturn($message, false);
	}

	/**
	 * @param string $html Como en `ThrowHtmlMessage`.
	 */
	public static function ThrowHtmlBackMessage(string $html) : void
	{
		self::ShowWithReturn($html, true);
	}

	private static function ShowWithReturn(string $message, bool $isHtml) : void
	{
		$params = [
			'page' => 'Oops!',
			'message' => $message,
			'isHtml' => $isHtml,
			'useSearchBar' => 'false',
			'caption' => Context::Trans('Volver'),
			'action' => 'history.back();',
		];
		self::Render($params);
	}

	private static function Render(array $params) : void
	{
		$params['useSearchBar'] = false;
		if (Context::Settings()->isTesting == false)
		{
			$params['html_title'] = (string)$params['page'];
			Context::Calls()->RenderTemplate('message.html.twig', $params);
		}
		else
		{
			echo "Test Failed.<br>Error: " . $params['message'] . "\n";
			return;
		}
		Context::EndRequest();
	}

	private static function Set500InternalServerErrorHeaders() : void
	{
		if(System::IsCli())
		{
			echo "Status: 500 Internal Server Error\n";
			return;
		}
		header('HTTP/1.1 ');
		header($_SERVER['SERVER_PROTOCOL'] . ' 500 Internal Server Error', true, 500);
		header('Status: 500 Internal Server Error');
	}

	private static function Set403AccessDeniedHeaders() : void
	{
		Context::Settings()->section = 'accessDenied';
		if(System::IsCli())
		{
			echo "Status: 403 Forbidden\n";
			return;
		}
		header($_SERVER['SERVER_PROTOCOL'] . ' 403 Forbidden', true, 403);
		header('Status: 403 Forbidden');
	}

	public static function Set404NotFoundHeaders() : void
	{
		Context::Settings()->section = 'notFound';
		if(System::IsCli())
		{
			echo "Status: 404 Not Found\n";
			return;
		}
		header($_SERVER['SERVER_PROTOCOL'] . ' 404 Not Found', true, 404);
		header('Status: 404 Not Found');
	}

	public static function ShowMessagePopup(string $message, string $title = '__Enviar mensaje') : void
	{
		if($title == '__Enviar mensaje')
			$title = Context::Trans('Enviar mensaje');

		$params = [
			'message' => $message,
			'page' => $title,
			'popup' => true,
		];
		Context::Calls()->RenderTemplate('messagePopup.html.twig', $params);
	}

	public static function ShowDialogPopup(string $message, string $title = '__Enviar mensaje', array $params = []) : void
	{
		if($title == '__Enviar mensaje')
			$title = Context::Trans('Enviar mensaje');
		$params = array_merge($params, [
			'message' => $message,
			'page' => $title,
			'popup' => true,
		]);
		Context::Calls()->RenderTemplate('dialogPopup.html.twig', $params);
	}

	public static function ShowDocNotFoundById(int $id, bool $onlyFiles, string $url, string $fullName, string $location) : void
	{
		self::ShowDocNotFound((string)$id, $onlyFiles, $url, $fullName, $location);
	}

	public static function ShowDocNotFound(string $file, bool $onlyFiles, string $url, string $fullName, string $location) : void
	{
		if ($onlyFiles)
			self::ThrowFileNotFound($file);

		self::Set404NotFoundHeaders();
		Performance::SetController('cErrDocNotFound', 'Show');
		$link = '<a href="' . htmlspecialchars($url) . '">' . htmlspecialchars($fullName) . '</a>';
		self::ThrowHtmlMessage(Context::Trans('El documento <b>{file}</b> no está disponible.<p>Sin embargo, '
			. 'si así lo desea, lo invitamos a visitar el perfil de {link} para consultar otros documentos relacionados.</p>',
			['{file}' => htmlspecialchars($file), '{link}' => $link]), $url, $fullName . ' - ' . $location);
	}

	public static function ThrowInternalServerError(?\Exception $exception = null) : void
	{
		self::Set500InternalServerErrorHeaders();
		if (Context::Settings()->Debug()->debug)
		{
			$log = '<p>' . Log::FormatTraceLog(debug_backtrace());
			$msg = '';
			if ($exception != null)
				$msg = htmlspecialchars($exception->getMessage());
			MessageBox::ThrowHtmlMessage(Context::Trans('Oops. Se produjo un error… por favor, intente nuevamente en unos instantes.')
				. ' ' . $msg . $log, Context::Settings()->GetMainServerPublicUrl());
		}
		MessageBox::ThrowMessage(Context::Trans('Oops. Se produjo un error… por favor, intente nuevamente en unos instantes.'),
			Context::Settings()->GetMainServerPublicUrl());
	}

	public static function ThrowFileNotFound(string $extraInfo = '') : void
	{
		self::Set404NotFoundHeaders();
		Performance::SetController('cErrPageNotFound', 'Show');
		if (Context::Settings()->Debug()->debug)
		{
			$log = Log::FormatTraceLog(debug_backtrace());
			MessageBox::ThrowHtmlMessage(Context::Trans('Página no encontrada.')
				. ' ' . htmlspecialchars($extraInfo) . $log, Context::Settings()->GetMainServerPublicUrl());
		}
		MessageBox::ThrowMessage(Context::Trans('Página no encontrada.'), Context::Settings()->GetMainServerPublicUrl());
	}

	public static function ThrowAccessDenied(string $extraInfo = '') : void
	{
		self::Set403AccessDeniedHeaders();
		Performance::SetController('cErrAccessDenied', 'Show');
		if (Context::Settings()->Debug()->debug)
		{
			$log = Log::FormatTraceLog(debug_backtrace());
			MessageBox::ThrowHtmlMessage(Context::Trans('Acceso denegado.')
				. ' ' . htmlspecialchars($extraInfo) . $log, Context::Settings()->GetMainServerPublicUrl());
		}
		MessageBox::ThrowMessage(Context::Trans('Acceso denegado.'), Context::Settings()->GetMainServerPublicUrl());
	}
}
