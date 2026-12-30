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


/**
 * Class EnumPacketType
 * @author Psyhomo aka E.V.Ryabinin, created 30.12.2026
 */
enum EnumPacketType: int {

	case CAN_DO = 1;
	case CANT_DO = 2;
	case RESET_ABILITIES = 3;
	case PRE_SLEEP = 4;
	case NOOP = 6;
	case SUBMIT_JOB = 7;
	case JOB_CREATED = 8;
	case GRAB_JOB = 9;
	case NO_JOB = 10;
	case JOB_ASSIGN = 11;
	case WORK_STATUS = 12;
	case WORK_COMPLETE = 13;
	case WORK_FAIL = 14;
	case GET_STATUS = 15;
	case ECHO_REQ = 16;
	case ECHO_RES = 17;
	case SUBMIT_JOB_BG = 18;
	case ERROR = 19;
	case STATUS_RES = 20;
	case SUBMIT_JOB_HIGH = 21;
	case SET_CLIENT_ID = 22;
	case CAN_DO_TIMEOUT = 23;
	case ALL_YOURS = 24;
	case WORK_EXCEPTION = 25;
	case OPTION_REQ = 26;
	case OPTION_RES = 27;
	case WORK_DATA = 28;
	case WORK_WARNING = 29;
	case GRAB_JOB_UNIQ = 30;
	case JOB_ASSIGN_UNIQ = 31;
	case SUBMIT_JOB_HIGH_BG = 32;
	case SUBMIT_JOB_LOW = 33;
	case SUBMIT_JOB_LOW_BG = 34;
	case SUBMIT_JOB_SCHED = 35;
	case SUBMIT_JOB_EPOCH = 36;


//	public function isOne(): bool {
//		return $this === self::One;
//	}


	/**
	 * Convert an integer from big endian format to machine format.
	 * @param string $data
	 * @return $this
	 */
	public static function fromBigEndian(string $data): self {
		$data = unpack('Nnum', $data);

		return self::fromValue($data['num']);
	}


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
}
