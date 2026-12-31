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


use Psyhomo\Gearman\Enums\EnumCommand;

/**
 * Class TextCommand
 * @author Psyhomo aka E.V.Ryabinin, created 31.12.2026
 */
class TextCommand {

	/** @var EnumCommand  */
	protected EnumCommand $command;


	/**
	 * @author Psyhomo aka E.V.Ryabinin, created 31.12.2026
	 * @param EnumCommand $command
	 */
	public function __construct(EnumCommand $command) {
		$this->command = $command;
	}


	/**
	 * @author Psyhomo aka E.V.Ryabinin, created 31.12.2026
	 * @return string
	 */
	public function __toString(): string {
		return $this->command->value . "\n";
	}


	/**
	 * @return EnumCommand
	 */
	public function getCommand(): EnumCommand {
		return $this->command;
	}
}