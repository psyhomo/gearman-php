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

namespace Psyhomo\Gearman\Protocol;


use Psyhomo\Gearman\Enums\EnumPacketMagic;
use Psyhomo\Gearman\Enums\EnumPacketType;
use Psyhomo\Gearman\Exception\UnexpectedPacketException;
use RangeException;

/**
 * Represents a packet of data received from or sent to the gearman server.
 * @package Psyhomo\Gearman\Protocol
 */
class Packet {

	/** @var EnumPacketMagic */
	private EnumPacketMagic $magic;

	/** @var EnumPacketType */
	private EnumPacketType $type;

	/** @var array */
	private array $arguments;


	/**
	 * Construct a new packet of data.
	 * @param EnumPacketMagic $magic The magic code for the packet
	 * @param EnumPacketType $type The type of packet to send
	 * @param array $arguments Arguments to include with the packet
	 */
	public function __construct(EnumPacketMagic $magic, EnumPacketType $type, array $arguments = []) {
		$this->magic = $magic;
		$this->type = $type;
		$this->arguments = $arguments;
	}


	/**
	 * Create a new packet from a string of binary packet data.
	 * @param string $data Packet data
	 * @return Packet
	 */
	public static function fromString(string $data): Packet {
		$magic = EnumPacketMagic::fromValue(substr($data, 0, 4));
		$type = EnumPacketType::fromBigEndian(substr($data, 4, 4));
		$size = substr($data, 8, 4);
		$size = static::fromBigEndian($size);
		$arguments = substr($data, 12, $size);

		$validSize = strlen($arguments) === $size;
		if (!$validSize) {
			throw new UnexpectedPacketException;
		}

		$arguments = explode(chr(0), $arguments);

		return new static($magic, $type, $arguments);
	}


	/**
	 * Convert an integer from machine to big endian format
	 * @param int $num
	 * @return string
	 */
	public static function toBigEndian(int $num): string {
		return pack('N', $num);
	}


	/**
	 * Convert an integer from big endian format to machine format.
	 * @param string $data
	 * @return mixed
	 */
	public static function fromBigEndian(string $data): mixed {
		$data = unpack('Nnum', $data);

		return $data['num'];
	}


	/**
	 * Get the packet type.
	 * @return EnumPacketType
	 */
	public function getType(): EnumPacketType {
		return $this->type;
	}


	/**
	 * Get the argument data at the specified index.
	 * @param int $index Which argument to get
	 * @return mixed
	 */
	public function getArgument(int $index): mixed {
		if (isset($this->arguments[ $index ])) {
			return $this->arguments[ $index ];
		}

		throw new RangeException('Argument index out of range.');
	}


	/**
	 * Compile a packet into a binary string to be sent across the connection.
	 * @return string
	 */
	public function __toString(): string {
		$argumentData = implode(chr(0), $this->arguments);
		$size = strlen($argumentData);

		return $this->magic->value
			. $this->toBigEndian($this->type->value)
			. $this->toBigEndian($size)
			. $argumentData;
	}
}
