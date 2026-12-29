<?php

namespace minga\framework;

class Params
{
	//Método usado en aacademica.
	public static function SafeGetCheckbox(string $param, $default = '0')
	{
		$value = self::SafeGet($param, $default);
		if ($value == 'on')
			$value = '1';
		return $value;
	}

	public static function SafeServer(string $param, $default = '')
	{
		if (isset($_SERVER[$param]) == false)
			return $default;

		$ret = $_SERVER[$param];
		if (is_array($ret) == false)
			$ret = trim($ret);

		return $ret;
	}

	public static function SafePost(string $param, $default = '')
	{
		if (isset($_POST[$param]) == false)
			return $default;

		$ret = $_POST[$param];
		if (is_array($ret) == false)
			$ret = trim($ret);

		return $ret;
	}

	//Método usado en aacademica.
	public static function SafeGet(string $param, $default = '')
	{
		$ret = $default;
		if (isset($_GET[$param]))
			$ret = $_GET[$param];
		else if (isset($_POST[$param]))
			$ret = $_POST[$param];
		if (is_array($ret) == false)
		{
			if($ret !== null && is_string($ret))
				$ret = trim($ret);
		}
		return $ret;
	}

	/**
	 * Un parámetro de texto de la dirección. Uno enviado como lista (`?q[]=x`) no es un texto y se toma como ausente.
	 */
	public static function SafeGetText(string $param, string $default = '') : string
	{
		$value = self::SafeGet($param, $default);
		if (is_array($value))
			return $default;
		return (string)$value;
	}

	//Método usado en mapas.
	public static function Get(string $key, $default = null)
	{
		if (isset($_GET[$key]))
		{
			$ret = $_GET[$key];
			if($ret === 'null')
				$ret = null;
		}
		else
		{
			if (isset($_POST[$key]))
			{
				$ret = $_POST[$key];
				if($ret === 'null')
					$ret = null;
			}
			else
				$ret = $default;
		}
		return $ret;
	}

	public static function CheckMandatoryValue($value, $key = '')
	{
		if ($value === null)
			throw new ErrorException(Context::Trans('Parámetro "{param}" requerido.', ['{param}' => $key]));
		return $value;
	}

	public static function GetMandatory(string $key)
	{
		$ret = self::Get($key, null);
		self::CheckMandatoryValue($ret, $key);
		return $ret;
	}

	public static function GetIntRangeMandatory(string $param, $min, $max) : int
	{
		$value = self::GetMandatory($param);
		$value = self::CheckParseIntValue($value);
		return self::CheckRange($value, $min, $max);
	}

	public static function GetIntMandatory(string $param) : int
	{
		$value = self::GetMandatory($param);
		return self::CheckParseIntValue($value);
	}

	public static function GetFloatMandatory(string $param) : float
	{
		$value = self::GetMandatory($param);
		return self::CheckParseFloatValue($value);
	}

	public static function GetMonthMandatory(string $param) : string
	{
		$value = self::GetMandatory($param);
		return self::CheckParseMonthValue($value);
	}

	public static function GetBoolMandatory(string $param) : bool
	{
		$value = self::GetMandatory($param);
		if(strtolower($value) == 'false')
			return false;
		if(strtolower($value) == 'true')
			return true;
		return self::CheckParseIntValue($value) != 0;
	}

	public static function GetBool(string $param, bool $default = false) : bool
	{
		$value = self::SafeGet($param, $default);
		if(strtolower($value) == 'false')
			return false;
		if(strtolower($value) == 'true')
			return true;
		return (bool)$value;
	}

	public static function GetInt(string $param, ?int $default = null) : ?int
	{
		$value = self::Get($param, $default);
		if ($value === null || $value === '' || $value === $default)
			return $default;
		return self::CheckParseIntValue($value);
	}

	public static function GetFloat(string $param, ?float $default = null) : ?float
	{
		$value = self::Get($param, $default);
		if ($value === null || $value === '' || $value === $default)
			return $default;
		return self::CheckParseFloatValue($value);
	}

	public static function GetMonth(string $param, $default = null) : ?string
	{
		$value = self::Get($param, $default);
		if ($value === null || $value === '')
			return null;
		return self::CheckParseMonthValue($value);
	}

	public static function GetIntArray(string $param, array $default = []) : array
	{
		$arr = self::GetArray($param, $default);
		for($n = 0; $n < count($arr); $n++)
			$arr[$n] = self::CheckParseIntValue($arr[$n]);
		return $arr;
	}

	public static function GetArray(string $param, $default = [])
	{
		$value = self::Get($param, null);
		if ($value === null || $value === '' || $value === '[]')
			return $default;
		if (is_array($value))
			return $value;
		if (Str::StartsWith($value, "[") && Str::EndsWith($value, "]"))
			$value = substr($value, 1, strlen($value) - 2);
		return explode(',', $value);
	}

	public static function CheckRange($value, $min, $max)
	{
		if ($value < $min || $value > $max)
			throw new ErrorException(Context::Trans('El valor del parámetro {param} está fuera de rango.', ['{param}' => $value]));
		return $value;
	}

	public static function GetUploadedImageMemory(string $field, int $maxFileSize = -1) : string
	{
		$file = self::GetUploadedImage($field, $maxFileSize);
		return IO::ReadAllBytes($file);
	}

	public static function GetUploadedFileMemory(string $field, array $validExtensions, int $maxFileSize = -1) : string
	{
		$file = self::GetUploadedFile($field, $validExtensions, $maxFileSize);
		return IO::ReadAllBytes($file);
	}

	public static function GetUploadedImage(string $field, int $maxFileSize = -1) : string
	{
		return self::GetUploadedFile($field, Extensions::Images, $maxFileSize);
	}

	public static function GetUploadedFile(string $field, array $validExtensions, int $maxFileSize = -1) : string
	{
		//No hay archivo...
		if (isset($_FILES[$field]) == false || $_FILES[$field]['size'] == 0)
			return '';

		if ($_FILES[$field]['error'] != 0)
			throw new ErrorException(Context::Trans('Error al subir el archivo.'));

		if ($maxFileSize != -1 && $_FILES[$field]['size'] > $maxFileSize)
			throw new ErrorException(Context::Trans('El archivo excede el tamaño máximo.'));

		$ext = self::GetValidExtension($_FILES[$field]['type'], $validExtensions);
		if($ext == '')
			throw new ErrorException(Context::Trans('El formato del archivo no es válido.'));

		$tmpFile = IO::GetTempFilename() . '.' . $ext;

		if (move_uploaded_file($_FILES[$field]['tmp_name'], $tmpFile) == false)
			throw new ErrorException(Context::Trans('Error al guardar el archivo.'));

		return $tmpFile;
	}

	private static function GetValidExtension(string $mime, array $validExtensions) : string
	{
		$exts = Extensions::GetAllExtensionsFromMimeType($mime);
		foreach($exts as $ext)
		{
			if(in_array($ext, $validExtensions))
				return $ext;
		}
		return '';
	}

	public static function FromPath(int $position, ?string $default = null) : ?string
	{
		$uri = Request::GetRequestURI(true);
		$parts = explode('/', $uri);
		if (count($parts) <= $position)
			return $default;

		return $parts[$position];
	}

	public static function CheckParseFloatValue($value) : float
	{
		if (is_numeric($value) == false)
			throw new ErrorException(Context::Trans('El valor del parámetro "{value}" no es válido.', ['{value}' => $value]));

		$f = (float)$value;
		if ((string)(float)$value !== (string)$f && trim((string)$value) !== (string)$f)
			throw new ErrorException(Context::Trans('El valor del parámetro "{value}" no es válido.', ['{value}' => $value]));
		return $f;
	}

	public static function CheckParseIntValue($value) : int
	{
		$i = (int)$value;
		if ((string)$i !== (string)$value)
			throw new ErrorException(Context::Trans('El valor del parámetro "{value}" no es válido.', ['{value}' => $value]));
		return $i;
	}

	public static function CheckParseMonthValue(string $value) : string
	{
		if (strlen($value) != 7 || substr($value, 4, 1) != '-')
			throw new ErrorException(Context::Trans('El valor del parámetro "{value}" no es válido.', ['{value}' => $value]));
		$y = self::CheckParseIntValue(substr($value, 0, 4));
		$m = self::CheckParseIntValue(ltrim(substr($value, 5, 2), '0'));
		if ($y < 2000 || $y > 3000 || $m < 1 || $m > 12)
			throw new ErrorException(Context::Trans('El valor del parámetro "{value}" no es válido.', ['{value}' => $value]));
		return $value;
	}

	public static function GetJsonMandatory(string $param, bool $assoc = false)
	{
		$value = self::GetMandatory($param);
		return json_decode($value, $assoc);
	}

	public static function GetJson(string $param, bool $assoc = false)
	{
		$value = self::Get($param);
		if ($value === null)
			return null;
		return json_decode($value, $assoc);
	}
}

