<?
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
 * Class FunctionStatus
 */
class FunctionStatus {

	/** @var string  */
	protected string $jobName;

	/** @var int */
	protected int $inQueue;

	/** @var int */
	protected int $jobsRunning;

	/** @var int */
	protected int $capableWorkers;


	/**
	 * @param string $rowData
	 */
	public function __construct(string $rowData) {
		[$this->jobName, $this->inQueue, $this->jobsRunning, $this->capableWorkers]
			= explode("\t", $rowData, 4);
	}


	/**
	 * @return string
	 */
	public function getJobName(): string {
		return $this->jobName;
	}


	/**
	 * @return int
	 */
	public function getInQueue(): int {
		return $this->inQueue;
	}


	/**
	 * @return int
	 */
	public function getJobsRunning(): int {
		return $this->jobsRunning;
	}


	/**
	 * @return int
	 */
	public function getCapableWorkers(): int {
		return $this->capableWorkers;
	}





}