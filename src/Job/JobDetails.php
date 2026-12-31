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


use Psyhomo\Gearman\Client;
use Psyhomo\Gearman\Enums\EnumCallback;
use Psyhomo\Gearman\Enums\EnumJobPriority;
use Psyhomo\Gearman\Protocol\Connection;

/**
 * Used to share data between the Client and ClientJob classes.
 * @package Psyhomo\Gearman\Job
 */
class JobDetails {

	/** @var string */
	public string $jobHandle;

	/** @var null|string */
	public ?string $unique;

	/** @var string */
	public string $function;

	/** @var bool */
	public bool $background = false;

	/** @var bool */
	public bool $finished = false;

	/** @var EnumJobPriority */
	public EnumJobPriority $priority;

	/** @var string */
	public string $workload;

	/** @var int */
	public int $numerator = 0;

	/** @var int */
	public int $denominator = 0;

	/** @var string */
	public string $result;

	/** @var string */
	public string $data;

	/** @var Client */
	public Client $client;

	/** @var Connection */
	public Connection $connection;

	/** @var callable[] */
	public array $callbacks = [];


	/**
	 * @param string $function
	 * @param string $workload
	 * @param string|null $unique
	 * @param EnumJobPriority $priority
	 */
	public function __construct(string $function, string $workload, null|string $unique = null, EnumJobPriority $priority = EnumJobPriority::NORMAL) {
		$this->function = $function;
		$this->workload = $workload;
		$this->unique = $unique ?: uniqid();
		$this->priority = $priority;
	}


	/**
	 * @param EnumCallback $type
	 * @param callable $fn
	 */
	public function addCallback(EnumCallback $type, callable $fn): void {
		$this->callbacks[ $type->name ][] = $fn;
	}


	/**
	 * @param EnumCallback $type
	 */
	public function triggerCallback(EnumCallback $type): void {
		if (isset($this->callbacks[ $type->name ])) {
			foreach ($this->callbacks[ $type->name ] as $fn) {
				call_user_func($fn);
			}
		}
	}
}
