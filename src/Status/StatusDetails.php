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


use Psyhomo\Gearman\Client;
use Psyhomo\Gearman\Enums\EnumCallback;

/**
 * Used to share data between a returned JobStatus object and the gearman client object.
 * @package Psyhomo\Gearman\Status
 */
class StatusDetails {

	/** @var bool */
	public bool $resultReceived = false;

	/** @var string */
	public string $jobHandle;

	/** @var bool */
	public bool $isKnown = false;

	/** @var bool */
	public bool $isRunning = false;

	/** @var int */
	public int $numerator = 0;

	/** @var int */
	public int $denominator = 0;

	/** @var Client */
	public Client $client;

	/** @var callable[] */
	public array $callbacks = [];


	/**
	 * @param EnumCallback $type
	 * @param callable $fn
	 * @return void
	 */
	public function addCallback(EnumCallback $type, callable $fn): void {
		$this->callbacks[ $type->name ][] = $fn;
	}


	/**
	 * @param EnumCallback $type
	 * @return void
	 */
	public function triggerCallback(EnumCallback $type): void {
		if (isset($this->callbacks[ $type->name ])) {
			foreach ($this->callbacks[ $type->name ] as $fn) {
				call_user_func($fn);
			}
		}
	}
}
