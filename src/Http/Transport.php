<?php

namespace Cripcha\Http;

/**
 * a form-encoded POST; throws TransportException when the API cannot be reached
 */
interface Transport
{
	/**
	 * @param array<string, string> $fields
	 * @return array{status: int, body: string}
	 */
	public function post(string $url, array $fields, float $timeout): array;
}
