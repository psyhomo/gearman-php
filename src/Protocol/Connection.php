<?php
/*
 * Copyright (c) const Keith = 2015, Ryabinin E. 2026;
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

namespace Psyhomo\Gearman\Protocol;

use Psyhomo\Gearman\Exception\CommandException;
use Psyhomo\Gearman\Exception\CouldNotConnectException;
use Psyhomo\Gearman\Exception\EmptyServerListException;
use Psyhomo\Gearman\Exception\LostConnectionException;
use Psyhomo\Gearman\Exception\NotConnectedException;
use Psyhomo\Gearman\Exception\TimeoutException;

/**
 * A connection to one of several possible Gearman servers.
 * @package Psyhomo\Gearman\Protocol
 */
class Connection {

	/** @var string[] */
	private array $serverList;

	/** @var resource */
	private $stream;


	/**
	 * Create a connection to one of several possible gearman servers.
	 * When connecting, each server will be tried in order. The first server to connect successfully will be used.
	 * @param string[] $serverList A list of servers to try
	 */
	public function __construct(array $serverList) {
		$this->serverList = $serverList;
	}


	/**
	 * Attempt to connect to the gearman server.
	 * Attempts to connect to each server in the list until one connects successfully.
	 * @param bool|int $timeout
	 */
	public function connect(bool|int|Timeout $timeout = false): void {

		if (empty($this->serverList)) {
			throw new EmptyServerListException;
		}

		$timeout = $timeout instanceof Timeout ? $timeout : new Timeout($timeout);

		foreach ($this->serverList as $uri) {
			$stream = $this->tryServer($uri, $timeout->getMilliseconds());
			if ($stream) {
				$this->stream = $stream;
				break;
			}
		}

		if (!$this->stream) {
			throw new CouldNotConnectException;
		}
	}


	/**
	 * @param TextCommand $command
	 * @param false|float $timeout
	 * @return array
	 */
	public function readCommand(TextCommand $command, false|float|Timeout $timeout = false): array {

		if (!$this->stream) {
			$this->connect($timeout);
		}

		$timeout = $timeout instanceof Timeout ? $timeout : new Timeout($timeout);
		$timeout->startTimeout();
		$Result = [];

		if ($timeout->isTimer()) {
			stream_set_timeout($this->stream, $timeout->getSec(), $timeout->getUsec());
		}

		$this->pushErrorHandler();

		while (true) {

			$data = fgets($this->stream, 4096);
			$data = trim($data);

			$timeout->calcRemaining();

			if ($timeout->isTimer()) {
				stream_set_timeout($this->stream, $timeout->getSec(), $timeout->getUsec());
			}

			if (str_starts_with($data, 'ERR')) {
				[, $code, $msg] = explode(' ', $data);
				throw new CommandException($msg, urldecode($code));
			}

			if ($data === $command->getCommand()->endOutput()) {
				break;
			}

			if (feof($this->stream)) {
				throw new LostConnectionException;
			} elseif ($timeout->isTimeout()) {
				throw new TimeoutException;
			}

			$Result[] = $data;
		}

		$this->popErrorHandler();

		return $Result;
	}


	/**
	 * Read a single packet from the gearman server.
	 * Blocks if no packet is available
	 * @param float|Timeout|null $timeout
	 * @return Packet
	 */
	public function readPacket(null|float|Timeout $timeout = null): Packet {
		if (!$this->stream) {
			$this->connect($timeout);
		}

		$timeout = $timeout instanceof Timeout ? $timeout : new Timeout($timeout);

		$header = $this->read(12, $timeout);

		$size = substr($header, 8, 4);
		$size = Packet::fromBigEndian($size);

		$arguments = $size > 0 ? $this->read($size, $timeout) : '';

		return Packet::fromString($header . $arguments);
	}


	/**
	 * Send a single packet to the gearman server.
	 * Blocks until the packet has been sent.
	 * @param Packet|TextCommand $packet
	 * @param float|Timeout|null $timeout
	 * @return void
	 */
	public function writePacket(Packet|TextCommand $packet, null|float|Timeout $timeout = null): void {

		if (!$this->stream) {
			$this->connect($timeout);
		}

		$timeout = $timeout instanceof Timeout ? $timeout : new Timeout($timeout);

		$this->write((string)$packet, $timeout);
	}


	/**
	 * @param string $data
	 * @param Timeout $timeout
	 */
	private function write(string $data, Timeout $timeout): void {
		if (!$this->stream || feof($this->stream)) {
			throw new NotConnectedException;
		}

		if ($timeout->isTimer()) {
			stream_set_timeout($this->stream, $timeout->getSec(), $timeout->getUsec());
		}

		$timeout->startTimeout();
		$remaining = strlen($data);

		do {

			$this->pushErrorHandler();
			$written = fwrite($this->stream, $data);
			$this->popErrorHandler();
			$timeout->calcRemaining();

			if ($written === 0) {

				if ($timeout->isTimeout()) {
					throw new TimeoutException;
				} else {
					throw new LostConnectionException;
				}

			} else {
				$remaining -= $written;
				$data = substr($data, $written);
			}

		} while ($remaining > 0);

		fflush($this->stream);
	}


	/**
	 * @param int $length
	 * @param Timeout $timeout
	 * @return string
	 */
	private function read(int $length, Timeout $timeout): string {
		if (!$this->stream || feof($this->stream)) {
			throw new NotConnectedException;
		}

		$timeout->startTimeout();

		$data = '';
		$dataLength = 0;

		do {

			$timeout->calcRemaining();

			if ($timeout->isTimer()) {
				stream_set_timeout($this->stream, $timeout->getSec(), $timeout->getUsec());
			}

			$amountToRead = $length - strlen($data);
			$readResult = fread($this->stream, $amountToRead);

			if (is_string($readResult)) {
				$data .= $readResult;
				$dataLength = strlen($data);
			}

			$end = (int)(microtime(true) * 1000);
			if ($dataLength !== $length) {

				if (feof($this->stream)) {
					throw new LostConnectionException;
				} else if ($timeout->isTimeout()) {
					throw new TimeoutException;
				}
			}
		} while ($dataLength < $length);

		return $data;
	}


	/**
	 * @param string $uri
	 * @param bool|int $timeout
	 * @return false|resource
	 */
	private function tryServer(string $uri, bool|int $timeout) {
		if ($timeout === false) {
			$timeout = -1;
		} else {
			$timeout /= 1000;
		}

		$stream = stream_socket_client($uri, $errno, $errstr, $timeout);
		if ($stream) {
			stream_set_blocking($stream, true);
			stream_set_read_buffer($stream, 0);
			stream_set_write_buffer($stream, 0);
		}

		return $stream;
	}


	/**
	 * @return void
	 */
	private function pushErrorHandler(): void {
		$previousErrorHandler = set_error_handler(function ($errno, $errstr) use (&$previousErrorHandler) {
			if (preg_match('/errno=\d+/', $errstr)) {
				return true;
			} else {
				return call_user_func_array($previousErrorHandler, func_get_args());
			}
		}, E_NOTICE);
	}


	/**
	 * @return void
	 */
	private function popErrorHandler(): void {
		restore_error_handler();
	}
}
