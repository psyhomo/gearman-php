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

namespace Psyhomo\Gearman\Status;

use Psyhomo\Gearman\Enums\EnumCallback;

/**
 * Provides access to status information regarding a job.
 * @param StatusDetails $details
 */
class JobStatus {

	/** @var StatusDetails */
	private StatusDetails $statusDetails;


	/**
	 * @param StatusDetails $details
	 */
	public function __construct(StatusDetails $details) {
		$this->statusDetails = $details;
	}


	/**
	 * @return bool
	 */
	public function isResultReceived(): bool {
		return $this->statusDetails->resultReceived;
	}


	/**
	 * @return string
	 */
	public function getJobHandle(): string {
		return $this->statusDetails->jobHandle;
	}


	/**
	 * @return bool
	 */
	public function isKnown(): bool {
		return $this->statusDetails->isKnown;
	}


	/**
	 * @return bool
	 */
	public function isRunning(): bool {
		return $this->statusDetails->isRunning;
	}


	/**
	 * @return int
	 */
	public function getNumerator(): int {
		return $this->statusDetails->numerator;
	}


	/**
	 * @return int
	 */
	public function getDenominator(): int {
		return $this->statusDetails->denominator;
	}


	/**
	 * @return float
	 */
	public function getProgressPercentage(): float {
		if ($this->statusDetails->denominator === 0) {
			return 0;
		}

		return $this->statusDetails->numerator / $this->statusDetails->denominator;
	}


	/**
	 * @param callable $fn
	 * @return void
	 */
	public function onComplete(callable $fn): void {
		$wrapper = function () use ($fn) {
			return call_user_func($fn, $this);
		};

		$this->statusDetails->addCallback(EnumCallback::Complete, $wrapper);
	}
}
