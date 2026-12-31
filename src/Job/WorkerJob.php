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

namespace Psyhomo\Gearman\Job;

use InvalidArgumentException;
use Psyhomo\Gearman\Enums\EnumPacketMagic;
use Psyhomo\Gearman\Enums\EnumPacketType;
use Psyhomo\Gearman\Protocol\Packet;

/**
 * Provides information regarding a job to worker functions.
 * @package Psyhomo\Gearman\Job
 */
class WorkerJob {

	/** @var JobDetails */
	private JobDetails $jobDetails;

	/** @var bool */
	private bool $resultSent = false;

	/** @var null|float */
	private ?float $timeout = null;


	/**
	 * @param JobDetails $details
	 * @param float|null $timeout
	 */
	public function __construct(JobDetails $details, null|float $timeout = null) {
		$this->jobDetails = $details;
		$this->setTimeout($timeout);
	}


	/**
	 * @return string
	 */
	public function getJobHandle(): string {
		return $this->jobDetails->jobHandle;
	}


	/**
	 * @return string
	 */
	public function getWorkload(): string {
		return $this->jobDetails->workload;
	}


	/**
	 * @return string|null
	 */
	public function getUniqueId(): ?string {
		return $this->jobDetails->unique;
	}


	/**
	 * @return string
	 */
	public function getFunction(): string {
		return $this->jobDetails->function;
	}


	/**
	 * Send a data packet back to the client
	 * @param string $data
	 * @return void
	 */
	public function sendData(string $data): void {
		$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::WORK_DATA, [$this->jobDetails->jobHandle, $data]);

		$this->send($packet);
	}


	/**
	 * Send progress status information back to the client.
	 * @param $numerator
	 * @param $denominator
	 * @return void
	 */
	public function sendStatus($numerator, $denominator): void {
		$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::WORK_STATUS, [$this->jobDetails->jobHandle, $numerator, $denominator]);
		$this->send($packet);
	}


	/**
	 * Send warning information back to the client
	 * @param string $data
	 * @return void
	 */
	public function sendWarning(string $data): void {
		$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::WORK_WARNING, [$this->jobDetails->jobHandle, $data]);
		$this->send($packet);
	}


	/**
	 * Send final data back to the client and mark the job as complete.
	 * @param string $data
	 * @return void
	 */
	public function sendComplete(string $data = ''): void {
		if (!$this->resultSent) {
			$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::WORK_COMPLETE, [$this->jobDetails->jobHandle, $data]);
			$this->send($packet);
			$this->resultSent = true;
		}
	}


	/**
	 * Mark the job as failed.
	 * @return void
	 */
	public function sendFail(): void {
		if (!$this->resultSent) {
			$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::WORK_FAIL, [$this->jobDetails->jobHandle]);
			$this->send($packet);
			$this->resultSent = true;
		}
	}


	/**
	 * Send an exception back to the client and mark the job as failed.
	 * @param string $exception
	 * @return void
	 */
	public function sendException(string $exception): void {
		if (!$this->resultSent) {
			$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::WORK_EXCEPTION, [$this->jobDetails->jobHandle, $exception]);
			$this->send($packet);
			$this->sendFail();
		}
	}


	/**
	 * Configure a timeout when waiting for foreground job results.
	 * @param true|float|int $timeout Timeout in milliseconds or false for no timeout
	 * @return void
	 */
	public function setTimeout(true|float|int $timeout): void {
		if ($timeout === true) {
			$timeout = ini_get('default_socket_timeout');
		} else if ($timeout === -1) {
			$timeout = null;
		}

		if ($timeout < 0) {
			throw new InvalidArgumentException('Timeout must be a positive integer or false.');
		}

		$this->timeout = $timeout;
	}


	/**
	 * @param Packet $packet
	 */
	private function send(Packet $packet): void {
		$this->jobDetails->connection->writePacket($packet, $this->timeout);
	}
}
