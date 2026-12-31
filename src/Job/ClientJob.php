<?php
/**
 * Copyright (c) 2015 Keith
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

namespace Psyhomo\Gearman\Job;

use Psyhomo\Gearman\Enums\EnumCallback;
use Psyhomo\Gearman\Enums\EnumJobPriority;

/**
 * Provides information regarding a job to a client.
 * @package Psyhomo\Gearman\Job
 */
class ClientJob {

	/** @var JobDetails */
	private JobDetails $jobDetails;


	/**
	 * @param JobDetails $jobDetails
	 */
	public function __construct(JobDetails $jobDetails) {
		$this->jobDetails = $jobDetails;
	}


	/**
	 * @return string
	 */
	public function getJobHandle(): string {
		return $this->jobDetails->jobHandle;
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
	 * @return bool
	 */
	public function isBackgroundJob(): bool {
		return $this->jobDetails->background;
	}


	/**
	 * @return bool
	 */
	public function isFinished(): bool {
		return $this->jobDetails->finished;
	}


	/**
	 * @return EnumJobPriority
	 */
	public function getPriority(): EnumJobPriority {
		return $this->jobDetails->priority;
	}


	/**
	 * @return string
	 */
	public function getWorkload(): string {
		return $this->jobDetails->workload;
	}


	/**
	 * @return int
	 */
	public function getNumerator(): int {
		return $this->jobDetails->numerator;
	}


	/**
	 * @return int
	 */
	public function getDenominator(): int {
		return $this->jobDetails->denominator;
	}


	/**
	 * @return float|int
	 */
	public function getProgressPercentage(): float|int {
		return $this->jobDetails->numerator / $this->jobDetails->denominator;
	}


	/**
	 * @return string
	 */
	public function getResult(): string {
		return $this->jobDetails->result;
	}


	/**
	 * @return string
	 */
	public function getData(): string {
		return $this->jobDetails->data;
	}


	/**
	 * @author Psyhomo aka E.V.Ryabinin, created 30.12.2026
	 */
	public function wait(): void {
		$this->jobDetails->client->wait($this);
	}


	/**
	 * @param callable $fn
	 * @return $this
	 */
	public function onStatus(callable $fn): static {
		$this->addCallback(EnumCallback::Status, $fn);

		return $this;
	}


	/**
	 * @param callable $fn
	 * @return $this
	 */
	public function onData(callable $fn): static {
		$this->addCallback(EnumCallback::Data, $fn);

		return $this;
	}


	/**
	 * @param callable $fn
	 * @return $this
	 */
	public function onWarning(callable $fn): static {
		$this->addCallback(EnumCallback::Warning, $fn);

		return $this;
	}


	/**
	 * @param callable $fn
	 * @return $this
	 */
	public function onComplete(callable $fn): static {
		$this->addCallback(EnumCallback::Complete, $fn);

		return $this;
	}


	/**
	 * @param callable $fn
	 * @return $this
	 */
	public function onFail(callable $fn): static {
		$this->addCallback(EnumCallback::Fail, $fn);

		return $this;
	}


	/**
	 * @param callable $fn
	 * @return $this
	 */
	public function onException(callable $fn): static {
		$this->addCallback(EnumCallback::Exception, $fn);

		return $this;
	}


	/**
	 * @param EnumCallback $type
	 * @param callable $fn
	 * @return void
	 */
	private function addCallback(EnumCallback $type, callable $fn): void {
		$wrapper = function () use ($fn) {
			return call_user_func($fn, $this);
		};

		$this->jobDetails->addCallback($type, $wrapper);
	}
}
