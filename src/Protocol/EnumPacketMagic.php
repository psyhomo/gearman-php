<?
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

namespace Psyhomo\Gearman\Protocol;


/**
 * Class EnumPacketMagic
 * @author Psyhomo aka E.V.Ryabinin, created 30.12.2026
 */
enum EnumPacketMagic: string {

	case ERROR = "\x00ERR";
	case REQ = "\x00REQ";
	case RES = "\x00RES";


	/**
	 * @param int|string|null $value
	 * @return $this
	 */
	public static function fromValue(null|int|string $value): self {

		if (!is_null($value)) {
			$value = (int)$value;
		}

		return self::tryFrom($value) ?? self::ERROR;
	}


	/**
	 * Convert an integer from big endian format to machine format.
	 * @param string $data
	 * @return $this
	 */
	public static function fromBigEndian(string $data): self {
		$data = unpack('Nnum', $data);

		return self::fromValue($data['num']);
	}

}
