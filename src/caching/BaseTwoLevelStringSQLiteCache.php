<?php

namespace minga\framework\caching;

use minga\framework\Context;
use minga\framework\IO;
use minga\framework\settings\CacheSettings;
use minga\framework\SQLiteList;
use minga\framework\Str;

class BaseTwoLevelStringSQLiteCache
{
	private string $path;
	private SQLiteList $db;
	private int $LimitMB;

	public function __construct(string $path, bool $isAbsolutePath = false, int $limitMB = -1)
	{
		$this->LimitMB = $limitMB;
		if ($isAbsolutePath)
			$this->path = $path;
		else
			$this->path = Context::Paths()->GetStorageCaches() . '/services/' . $path;
		IO::EnsureExists($this->path);
		$this->db = new SQLiteList('k', ['v']);
	}

	/**
	 * @phpstan-impure
	 */
	private function OpenRead($key = null, bool $throwLockErrors = true) : bool
	{
		try
		{
			$this->db->Open($this->ResolveFilename($key), true);
			return true;
		}
		catch(\Exception $e)
		{
			if (Str::Contains($e->getMessage(), "Unable to execute statement: attempt to write a readonly database"))
				unlink($this->ResolveFilename($key));

			if (Str::Contains($e->getMessage(), "database is locked") == false || $throwLockErrors)
				throw $e;

			return false;
		}
	}

	/**
	 * @phpstan-impure
	 */
	private function OpenWrite($key = null, bool $throwLockErrors = true) : bool
	{
		try
		{
			$this->db->Open($this->ResolveFilename($key));
			return true;
		}
		catch(\Exception $e)
		{
			if (Str::Contains($e->getMessage(), "database is locked") == false || $throwLockErrors)
				throw $e;
			return false;
		}
	}

	private function Close() : void
	{
		$this->db->Close();
	}

	public function Clear($key1 = null, $key2 = null) : void
	{
		if ($key1 == null)
		{
			IO::ClearDirectory($this->path, true);
			return;
		}
		$levelKey = ($key2 === null ? null : $key1);
		$valueKey = ($key2 === null ? $key1 : $key2);
		if ($levelKey !== null)
		{
			// Es de 2 niveles
			$this->OpenWrite($levelKey);
			$this->db->Delete($valueKey);
			$this->db->Close();
		}
		else
		{
			$file = $this->ResolveFilename(null);
			if (file_exists($file))
			{
				// Es de 1 nivel y pide borrar el key
				$this->OpenWrite(null);
				$this->db->Delete($valueKey);
				$this->db->Close();
			}
			else
			{
				$file = $this->ResolveFilename($key1);
				// Es de 2 niveles y pide borrar todo
				IO::Delete($file . "-wal");
				IO::Delete($file . "-shm");
				IO::Delete($file);
			}
		}
	}

	public function DataSizeMB($key) : int
	{
		$this->OpenRead($key);
		$ret = $this->db->DataSizeMB();
		$this->db->Close();
		return $ret;
	}

	public function DiskSizeMB($key) : int
	{
		$this->OpenRead($key);
		$ret = $this->db->DiskSizeMB();
		$this->db->Close();
		return $ret;
	}

	public function HasData($key1, $key2, &$value = null, bool $overriteTwoState = false) : bool
	{
		if (Context::Settings()->Cache()->Enabled !== CacheSettings::Enabled && $overriteTwoState == false)
			return false;

		$levelKey = ($key2 === null ? null : $key1);
		$valueKey = ($key2 === null ? $key1 : $key2);

		if ($this->OpenRead($levelKey, false) == false)
		{
			sleep(1);
			if ($this->OpenRead($levelKey, false) == false)
				return false;
		}
		try
		{
			$value = $this->db->ReadValue($valueKey, 'v');
		}
		catch(\Exception $exception)
		{
			$err = $exception->getMessage();
			if (Str::Contains($err, "no such table: data"))
			{
				$this->Close();
				$filename = $this->ResolveFilename($levelKey);
				IO::Delete($filename);
				if ($this->OpenRead($levelKey, false) == false)
					return false;
				$value = $this->db->ReadValue($valueKey, 'v');
			}
		}
		finally
		{
			$this->Close();
		}
		if ($value !== null)
		{
			$value = $value[1];
			if (Context::Settings()->Cache()->SQliteCompressionEnabled)
				$value = $this->cache_unpack($value);
			return true;
		}

		return false;
	}

	private function cache_pack(string $data) : string
	{
		return base64_encode(gzcompress($data, 6));
	}

	private function cache_unpack(string $data) : string
	{
		return gzuncompress(base64_decode($data));
	}

	private function CheckLimits($levelKey) : void
	{
		if ($this->LimitMB === -1)
			return;
		// Le toca?
		if (mt_rand(1, 50) !== 1)
			return;
		// Puede leer?
		if ($this->OpenRead($levelKey, false) == false)
			return;
		try
		{
			// Excedió la cuota?
			if ($this->db->DataSizeMB() > $this->LimitMB)
			{
				$this->Close();
				if ($this->OpenWrite($levelKey, false))
					$this->db->FreeQuota(10);
			}
		}
		finally
		{
			$this->Close();
		}
	}

	private function ResolveFilename($key1) : string
	{
		if ($key1 === null)
			$key1 = 'cache';

		return $this->path . "/" . $key1 . (Context::Settings()->Cache()->SQliteCompressionEnabled ? '-z' : '') . ".db";
	}

	public function PutDataIfMissing($key1, $key2, $value) : void
	{
		if (Context::Settings()->Cache()->Enabled === CacheSettings::Disabled || $this->HasData($key1, $key2))
			return;
		$this->PutData($key1, $key2, $value);
	}

	public function PutData($key1, $key2, $value) : void
	{
		if (Context::Settings()->Cache()->Enabled === CacheSettings::Disabled)
			return;
		$levelKey = ($key2 === null ? null : $key1);
		$valueKey = ($key2 === null ? $key1 : $key2);

		$this->CheckLimits($levelKey);

		if ($this->OpenWrite($levelKey, false) == false)
		{
			sleep(1);
			if ($this->OpenWrite($levelKey, false) == false)
				return;
		}
		try
		{
			if (Context::Settings()->Cache()->SQliteCompressionEnabled)
				$value = $this->cache_pack($value);
			$this->db->InsertOrUpdate($valueKey, $value);
		}
		catch(\Exception $e)
		{
			$err = $e->getMessage();
			if (Str::Contains($err, "Unable to prepare statement: 1, no such table: data"))
				$this->db->Truncate();
			throw $e;
		}
		finally
		{
			$this->Close();
		}
	}
}

