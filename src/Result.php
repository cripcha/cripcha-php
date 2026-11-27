<?php

namespace Cripcha;

/**
 * the answer of /siteverify: only success === true accepts the form
 */
final class Result
{
	/**
	 * @param string[] $errorCodes
	 */
	public function __construct(
		public readonly bool $success,
		public readonly array $errorCodes = [],
		public readonly ?string $challengeTs = null,
		public readonly ?string $siteKey = null,
	) {
	}

	public static function failure(string $errorCode): self {
		return new self(false, [$errorCode]);
	}

	public function isSuccess(): bool {
		return $this->success;
	}
}
