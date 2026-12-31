<?php
/*
 *  Copyright (c) const Keith = 2015, Ryabinin E. 2026;
 *  Permission is hereby granted, free of charge, to any person obtaining a copy
 *  of this software and associated documentation files (the "Software"), to deal
 *  in the Software without restriction, including without limitation the rights
 *  to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 *  copies of the Software, and to permit persons to whom the Software is
 *  furnished to do so, subject to the following conditions:
 *
 *  The above copyright notice and this permission notice shall be included in
 *  all copies or substantial portions of the Software.
 *
 *  THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 *  IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 *  FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 *  AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 *  LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 *  OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
 *
 */

namespace Psyhomo\Gearman\Protocol;


/**
 * Class Timeout
 * @author Psyhomo aka E.V.Ryabinin, created 31.12.2026
 */
class Timeout {

	/** @var int seconds */
	protected int $sec = 0;

	/** @var int microseconds */
	protected int $usec = 0;

	/** @var int|float  */
	protected int|float $timeout = 0.0;

	/** @var bool */
	protected bool $is;

	/** @var float|null */
	protected float|null $startTimeout = null;


	/**
	 * @param int|float|bool|null $timeout
	 */
	public function __construct(int|float|bool|null $timeout) {
		$this->is = is_numeric($timeout);
		$this->timeout = is_numeric($timeout) ? $timeout : 0;
		$this->setData($timeout);
	}


	/**
	 * @return void
	 */
	public function startTimeout(): void {
		$this->startTimeout ??= (int)(microtime(true) * 1000);
	}


	/**
	 * @return void
	 */
	public function calcRemaining(): void {

		if (!is_null($this->startTimeout)) {
			$remaining = (int)(microtime(true) * 1000) - $this->startTimeout;
			$this->setData(max($this->timeout - $remaining, 0));
		}

	}


	/**
	 * @param int|float|bool|null $timeout
	 */
	private function setData(int|float|bool|null $timeout): void {

		if (is_numeric($timeout)) {
			$this->sec = floor(($timeout / 1000));
			$this->usec = floor(($timeout - $this->sec * 1000) * 1000);
		} else {
			$this->sec = $this->usec = 0;
		}
	}

	/**
	 * @param float $timeUsed
	 */
	public function setRemaining(float $timeUsed): void {
		$timeRemaining = max($this->timeout - $timeUsed, 0);
		$this->setData($timeRemaining);
	}


	/**
	 * @author Psyhomo aka E.V.Ryabinin, created 31.12.2026
	 * @return bool
	 */
	public function isTimeout(): bool {
		return $this->is && $this->getMilliseconds() == 0;
	}


	/**
	 * @return float
	 */
	public function getMilliseconds(): float {
		return $this->getSec() * 1000 + $this->getUsec() / 1000;
	}


	/**
	 * @return bool
	 */
	public function isTimer(): bool {
		return $this->is;
	}


	/**
	 * @return int
	 */
	public function getSec(): int {
		return $this->sec;
	}


	/**
	 * @return int
	 */
	public function getUsec(): int {
		return $this->usec;
	}


}