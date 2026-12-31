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

use InvalidArgumentException;
use Psyhomo\Gearman\Enums\EnumCallback;
use Psyhomo\Gearman\Enums\EnumCommand;
use Psyhomo\Gearman\Enums\EnumJobPriority;
use Psyhomo\Gearman\Enums\EnumPacketMagic;
use Psyhomo\Gearman\Enums\EnumPacketType;
use Psyhomo\Gearman\Exception\ErrorException;
use Psyhomo\Gearman\Job\ClientJob;
use Psyhomo\Gearman\Job\JobDetails;
use Psyhomo\Gearman\Protocol\Connection;
use Psyhomo\Gearman\Protocol\FunctionStatus;
use Psyhomo\Gearman\Protocol\Packet;
use Psyhomo\Gearman\Protocol\TextCommand;
use Psyhomo\Gearman\Protocol\Timeout;
use Psyhomo\Gearman\Protocol\WorkerStatus;
use Psyhomo\Gearman\Status\JobStatus;
use Psyhomo\Gearman\Status\StatusDetails;

/**
 * A class for submitting jobs to a Gearman server.
 * @package Psyhomo\Gearman
 */
class Client {

	/** @var Connection */
	private Connection $connection;

	/** @var JobDetails|null */
	private JobDetails|null $newJobDetails;

	/** @var JobDetails[] */
	private array $jobList = [];

	/** @var StatusDetails[] */
	private array $statusList = [];

	/** @var int|float|null */
	private int|float|null $timeout = null;


	/**
	 * Create a new Gearman Client, used for submitting new jobs or checking the status of existing jobs.
	 * @param array|string|Connection $connection The server(s) to connect to.
	 */
	public function __construct(Connection|array|string $connection = '127.0.0.1:4730') {
		if (!($connection instanceof Connection)) {
			if (!is_array($connection)) {
				$connection = [$connection];
			}
			$connection = new Connection($connection);
		}

		$this->connection = $connection;
	}


	/**
	 * Submit a new job to the server.  Results can be retrieved once the job is complete through the returned
	 * ClientJob object.  Use the wait method to wait for the job to complete.
	 * @param string $function The function to be run.
	 * @param string $workload Data for the function to operate on.
	 * @param EnumJobPriority $priority One of the JobPriority constants.
	 * @param string|null $unique A unique ID for the job.
	 * @return ClientJob
	 * @see wait
	 */
	public function submitJob(string $function, string $workload, EnumJobPriority $priority = EnumJobPriority::NORMAL, null|string $unique = null): ClientJob {
		return $this->doSubmitJob($function, $workload, $priority, $unique, false);
	}


	/**
	 * Submit a new job to the server for execution as a background task.  Background tasks are unable to pass back any
	 * result data, but can provide status information regarding the progress of the job.  Status information must be
	 * obtained by calling the getJobStatus function
	 * @param string $function The function to be run.
	 * @param string $workload Data for the function to operate on.
	 * @param EnumJobPriority $priority One of the JobPriority constants.
	 * @param string|null $unique A unique ID for the job.
	 * @return string The job handle assigned.
	 */
	public function submitBackgroundJob(string $function, string $workload, EnumJobPriority $priority = EnumJobPriority::NORMAL, null|string $unique = null): string {
		return $this->doSubmitJob($function, $workload, $priority, $unique, true)->getJobHandle();
	}


	/**
	 * @param string $function
	 * @param string $workload
	 * @param EnumJobPriority $priority
	 * @param string|null $unique
	 * @param bool $background
	 * @return ClientJob
	 */
	private function doSubmitJob(string $function, string $workload, EnumJobPriority $priority, null|string $unique, bool $background): ClientJob {

		$jobDetails = $this->createJobDetails($function, $workload, $unique, $priority);
		$job = new ClientJob($jobDetails);

		$packetType = $this->getSubmitJobType($priority, $background);
		$arguments = [$jobDetails->function, $jobDetails->unique, $jobDetails->workload];

		$this->newJobDetails = $jobDetails;

		$packet = new Packet(EnumPacketMagic::REQ, $packetType, $arguments);
		$this->connection->writePacket($packet);

		while ($this->newJobDetails->jobHandle === null) {
			$this->packetIteration();
		}

		$this->newJobDetails = null;

		return $job;
	}


	/**
	 * @param float|Timeout|null $timeout
	 * @return array
	 */
	public function getWorkers(null|float|Timeout $timeout = null): array {

		$timeout = $timeout instanceof Timeout ? $timeout : new Timeout($timeout);
		$command = new TextCommand(EnumCommand::Workers);

		$this->connection->writePacket($command, $timeout);

		$dataArray = $this->connection->readCommand($command, $timeout);
		$Result = [];

		foreach ($dataArray as $rowData) {
			$Result[] = new WorkerStatus($rowData);
		}

		return $Result;
	}


	/**
	 * @param float|Timeout|null $timeout
	 * @return FunctionStatus[]
	 */
	public function getQueues(null|float|Timeout $timeout = null): array {

		$timeout = $timeout instanceof Timeout ? $timeout : new Timeout($timeout);
		$command = new TextCommand(EnumCommand::Status);

		$this->connection->writePacket($command, $timeout);

		$dataArray = $this->connection->readCommand($command, $timeout);
		$Result = [];

		foreach ($dataArray as $rowData) {
			$Result[] = new FunctionStatus($rowData);
		}

		return $Result;
	}

	/**
	 * Submit a job status request to determine the status of a background job.
	 * You must wait for the status response by calling the wait method.
	 * @param string $handle The handle of the job to get status information for.
	 * @return JobStatus
	 */
	public function getJobStatus(string $handle): JobStatus {
		$statusDetails = $this->createStatusDetails($handle);
		$status = new JobStatus($statusDetails);

		$this->statusList[ $handle ] = $statusDetails;

		$packet = new Packet(EnumPacketMagic::REQ, EnumPacketType::GET_STATUS, [$handle]);
		$this->connection->writePacket($packet);

		return $status;
	}


	/**
	 * Wait jobs or status requests to complete.
	 * @param ClientJob|JobStatus|null $for A specific job or status request to wait for.
	 * @return void
	 */
	public function wait(ClientJob|JobStatus $for = null): void {
		while ($this->workToBeDone($for)) {
			$this->packetIteration();
		}
	}


	/**
	 * Configure a timeout when waiting for foreground job results.
	 * @param bool|int $timeout Timeout in milliseconds or false for no timeout
	 * @return void
	 */
	public function setTimeout(true|float|int $timeout): void {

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
	private function packetIteration(): void {
		$packet = $this->connection->readPacket($this->timeout);
		$this->processPacket($packet);
	}


	/**
	 * @param ClientJob|JobStatus|null $job
	 * @return bool
	 */
	private function workToBeDone(ClientJob|JobStatus|null $job = null): bool {
		if ($job instanceof ClientJob) {
			return !$job->isFinished();
		} else if ($job instanceof JobStatus) {
			return !$job->isResultReceived();
		} else {
			$count = count($this->jobList) + count($this->statusList);

			return $count > 0;
		}
	}


	/**
	 * @param string $function
	 * @param string $workload
	 * @param string|null $unique
	 * @param EnumJobPriority $priority
	 * @return JobDetails
	 */
	private function createJobDetails(string $function, string $workload, null|string $unique, EnumJobPriority $priority): JobDetails {
		$jobDetails = new JobDetails($function, $workload, $unique, $priority);
		$jobDetails->client = $this;
		$jobDetails->connection = $this->connection;

		return $jobDetails;
	}


	/**
	 * @param string $handle
	 * @return StatusDetails
	 */
	private function createStatusDetails(string $handle): StatusDetails {
		$details = new StatusDetails();
		$details->jobHandle = $handle;
		$details->client = $this;

		return $details;
	}


	/**
	 * @param Packet $packet
	 * @return void
	 */
	private function processPacket(Packet $packet): void {
		switch ($packet->getType()) {
			case EnumPacketType::JOB_CREATED:
			case EnumPacketType::WORK_DATA:
			case EnumPacketType::WORK_WARNING:
			case EnumPacketType::WORK_STATUS:
			case EnumPacketType::WORK_COMPLETE:
			case EnumPacketType::WORK_FAIL:
			case EnumPacketType::WORK_EXCEPTION:
				$this->updateJobDetails($packet);
				break;
			case EnumPacketType::STATUS_RES:
				$this->updateStatusDetails($packet);
				break;
			default:
				throw new ErrorException($packet);
		}
	}


	/**
	 * @param Packet $packet
	 * @return void
	 */
	private function updateJobDetails(Packet $packet): void {
		$packetType = $packet->getType();
		$handle = $packet->getArgument(0);
		if ($packetType === EnumPacketType::JOB_CREATED) {
			$this->newJobDetails->jobHandle = $handle;
			if (!$this->newJobDetails->background) {
				$this->jobList[ $handle ] = $this->newJobDetails;
			}
		} else {
			if (!$this->jobList[ $handle ]) {
				return;
			}

			$job = $this->jobList[ $handle ];
			switch ($packetType) {
				case EnumPacketType::WORK_STATUS:
					$job->numerator = (int)$packet->getArgument(1);
					$job->denominator = (int)$packet->getArgument(2);
					$job->triggerCallback(EnumCallback::Status);
					break;
				case EnumPacketType::WORK_WARNING:
					$job->data = $packet->getArgument(1);
					$job->triggerCallback(EnumCallback::Warning);
					break;
				case EnumPacketType::WORK_COMPLETE:
				case EnumPacketType::WORK_EXCEPTION:
					$job->data = $packet->getArgument(1);
					$job->result = $job->result . $job->data;
					$job->finished = true;
					$job->triggerCallback($packetType == EnumPacketType::WORK_COMPLETE ? EnumCallback::Complete : EnumCallback::Warning);
					unset($this->jobList[ $handle ]);
					break;
				case EnumPacketType::WORK_FAIL:
					$job->finished = true;
					$job->triggerCallback(EnumCallback::Fail);
					unset($this->jobList[ $handle ]);
					break;
				case EnumPacketType::WORK_DATA:
					$job->data = $packet->getArgument(1);
					$job->result = $job->result . $job->data;
					$job->triggerCallback(EnumCallback::Data);
					break;
				default:
					break;
			}
		}
	}


	/**
	 * @param Packet $packet
	 * @return void
	 */
	private function updateStatusDetails(Packet $packet): void {
		$handle = $packet->getArgument(0);
		if (!isset($this->statusList[ $handle ])) {
			return;
		}

		$statusDetails = $this->statusList[ $handle ];
		$statusDetails->isKnown = (bool)(int)$packet->getArgument(1);
		$statusDetails->isRunning = (bool)(int)$packet->getArgument(2);
		$statusDetails->numerator = (int)$packet->getArgument(3);
		$statusDetails->denominator = (int)$packet->getArgument(4);
		$statusDetails->resultReceived = true;
		$statusDetails->triggerCallback(EnumCallback::Complete);

		unset($this->statusList[ $handle ]);
	}


	/**
	 * @param EnumJobPriority $priority
	 * @param bool $background
	 * @return EnumPacketType
	 */
	private function getSubmitJobType(EnumJobPriority $priority, bool $background): EnumPacketType {
		return match ($priority) {
			EnumJobPriority::HIGH => $background ? EnumPacketType::SUBMIT_JOB_HIGH_BG : EnumPacketType::SUBMIT_JOB_HIGH,
			EnumJobPriority::NORMAL => $background ? EnumPacketType::SUBMIT_JOB_BG : EnumPacketType::SUBMIT_JOB,
			EnumJobPriority::LOW => $background ? EnumPacketType::SUBMIT_JOB_LOW_BG : EnumPacketType::SUBMIT_JOB_LOW,
		};
	}
}
