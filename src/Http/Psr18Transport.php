<?php

namespace Cripcha\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * the PSR-18 HTTP client of the project (its timeouts are the ones of that client)
 */
final class Psr18Transport implements Transport
{
	public function __construct(
		private readonly ClientInterface $client,
		private readonly RequestFactoryInterface $requests,
		private readonly StreamFactoryInterface $streams,
	) {
	}

	public function post(string $url, array $fields, float $timeout): array {
		$request = $this->requests->createRequest('POST', $url)
			->withHeader('Content-Type', 'application/x-www-form-urlencoded')
			->withHeader('Accept', 'application/json')
			->withBody($this->streams->createStream(http_build_query($fields, '', '&', PHP_QUERY_RFC1738)));
		try {
			$response = $this->client->sendRequest($request);
		} catch (ClientExceptionInterface $exception) {
			throw new TransportException($exception->getMessage(), 0, $exception);
		}
		return ['status' => $response->getStatusCode(), 'body' => (string) $response->getBody()];
	}
}
