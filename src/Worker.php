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

namespace Psyhomo\Gearman;


use Exception;
use InvalidArgumentException;
use Psyhomo\Gearman\Enums\EnumPacketMagic;
use Psyhomo\Gearman\Enums\EnumPacketType;
use Psyhomo\Gearman\Exception\LostConnectionException;
use Psyhomo\Gearman\Exception\NoRegisteredFunctionException;
use Psyhomo\Gearman\Job\JobDetails;
use Psyhomo\Gearman\Job\WorkerJob;
use Psyhomo\Gearman\Protocol\Connection;
use Psyhomo\Gearman\Protocol\Packet;

/**
 * A class for registering functions with and waiting for work from a Gearman server.
 * @package Psyhomo\Gearman
 */
class Worker {

	/** @var Connection */
	private Connection $connection;

	/** @var callable[] */
	private array $workerList = [];

	/** @var bool */
	private bool $sleeping = false;

	/** @var bool */
	private bool $stop = false;

	/** @var int|bool */
	private float|int|bool|null $timeout = null;


	/**
	 * Create a new Gearman Worker to process jobs submitted to the server by clients.
	 * @param string|array|Connection $connection The server(s) to connect to.
	 */
	public function __construct(string|array|Connection $connection = '127.0.0.1:4730') {
		if (!($connection instanceof Connection)) {
			if (!is_array($connection)) {
				$connection = [$connection];
			}

			$connection = new Connection($connection);
		}

		$this->connection = $connection;
	}


	/**
	 * Register a function with the server.
	 * @param string $name The name of the function.
	 * @param callable $callback A callback to be executed when a job is received.
	 * @param float|int|null $timeout A time limit on how the server should wait for a response.
	 * @return $this
	 */
	public function registerFunction(string $name, callable $callback, float|int|null $timeout = null): static {
		$this->workerList[ $name ] = $callback;

		if ($timeout === null) {
			$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::CAN_DO, [$name]);
		} else {
			$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::CAN_DO_TIMEOUT, [$name, $timeout]);
		}

		$this->connection->writePacket($packet, $this->timeout);

		return $this;
	}


	/**
	 * @return void
	 */
	public function workOnce(): void {
		if (!$this->sleeping) {
			$this->grabJob();
		}

		// Always process a new packet - this allows for new NOOP packets to
		// wake the worker back up.
		$packet = $this->connection->readPacket($this->timeout);
		$this->processPacket($packet);
	}


	/**
	 * Go into a loop accepting jobs and performing the work.
	 * @return void
	 */
	public function work(): void {
		if (empty($this->workerList)) {
			throw new NoRegisteredFunctionException;
		}

		while (!$this->stop) {
			$this->workOnce();
		}
	}


	/**
	 * Stop accepting new jobs. Any job currently in progress will be completed.
	 * @return void
	 */
	public function stopWorking(): void {
		$this->stop = true;
	}


	/**
	 * Configure a timeout when waiting for foreground job results.
	 * @param int|bool $timeout Timeout in milliseconds or false for no timeout
	 * @return void
	 */
	public function setTimeout(int|bool $timeout): void {
		if ($timeout === true) {
			$timeout = ini_get('default_socket_timeout');
		} else if ($timeout === -1) {
			$timeout = false;
		}

		if ($timeout < 0) {
			throw new InvalidArgumentException('Timeout must be a positive integer or false.');
		}


		$this->timeout = $timeout;
	}


	/**
	 * @return void
	 */
	private function grabJob(): void {
		$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::GRAB_JOB_UNIQ);
		$this->connection->writePacket($packet, $this->timeout);
	}


	/**
	 * @return void
	 */
	private function sleep(): void {
		$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::PRE_SLEEP);
		$this->connection->writePacket($packet, $this->timeout);
		$this->sleeping = true;
	}


	/**
	 * @param Packet $packet
	 * @return void
	 */
	private function processPacket(Packet $packet): void {
		switch ($packet->getType()) {
			case EnumPacketType::NO_JOB:
				$this->sleep();
				break;
			case EnumPacketType::JOB_ASSIGN:
			case EnumPacketType::JOB_ASSIGN_UNIQ:
				$this->processJob($packet);
				break;
			case EnumPacketType::NOOP:
				$this->sleeping = false;
				break;
			default:
				break;
		}
	}


	/**
	 * @param Packet $packet
	 * @return void
	 */
	private function processJob(Packet $packet): void {
		$workerName = $packet->getArgument(1);
		if (!isset($this->workerList[ $workerName ])) {
			throw new NoRegisteredFunctionException;
		}

		$worker = $this->workerList[ $workerName ];
		$job = $this->createWorkerJob($packet);
		try {
			$result = call_user_func($worker, $job);
			if ($result === false) {
				$job->sendFail();
			} else {
				$job->sendComplete((string)$result);
			}
		} catch (LostConnectionException $e) {
			throw $e;
		} catch (Exception $e) {
			$job->sendException(get_class($e) . ': ' . $e->getMessage());
		}
	}


	/**
	 * @param Packet $packet
	 * @return WorkerJob
	 */
	private function createWorkerJob(Packet $packet): WorkerJob {
		$jobDetails = $this->createJobDetails($packet);

		return new WorkerJob($jobDetails, $this->timeout);
	}


	/**
	 * @param Packet $packet
	 * @return JobDetails
	 */
	private function createJobDetails(Packet $packet): JobDetails {
		if ($packet->getType() === EnumPacketType::JOB_ASSIGN) {
			$details = new JobDetails($packet->getArgument(1), $packet->getArgument(2));
		} else {
			$details = new JobDetails($packet->getArgument(1), $packet->getArgument(3), $packet->getArgument(2));
		}

		$details->jobHandle = $packet->getArgument(0);
		$details->connection = $this->connection;

		return $details;
	}
}
