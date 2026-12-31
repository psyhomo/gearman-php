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
 * Class WorkerStatus
 */
class WorkerStatus {

	/** @var int */
	protected int $descriptor;

	/** @var string */
	protected string $ip;

	/** @var int|null */
	protected ?int $id;

	/** @var array */
	protected array $abilities;


	/**
	 * @param string $rowData
	 */
	public function __construct(string $rowData) {

		[$info, $abilities] = explode(":", $rowData);

		$abilities = trim($abilities);
		[$fd, $ip, $id] = explode(' ', trim($info));

		$this->descriptor = (int) $fd;
		$this->ip = $ip;
		$this->id = intval($id) ? (int) $id : null;

		$this->abilities = empty($abilities) ? [] : explode(' ', $abilities);
	}


	/**
	 * @return int
	 */
	public function getDescriptor(): int {
		return $this->descriptor;
	}


	/**
	 * @return string
	 */
	public function getIp(): string {
		return $this->ip;
	}


	/**
	 * @return ?int
	 */
	public function getId(): ?int {
		return $this->id;
	}


	/**
	 * @return array
	 */
	public function getAbilities(): array {
		return $this->abilities;
	}


}