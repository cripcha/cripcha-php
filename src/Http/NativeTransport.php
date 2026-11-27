<?php

namespace Cripcha\Http;

/**
 * curl when the extension is there, PHP streams otherwise: no dependency
 */
final class NativeTransport implements Transport
{
	public function post(string $url, array $fields, float $timeout): array {
		$body = http_build_query($fields, '', '&', PHP_QUERY_RFC1738);
		if (function_exists('curl_init')) {
			$curl = curl_init($url);
			curl_setopt_array($curl, [
				CURLOPT_POST => true,
				CURLOPT_POSTFIELDS => $body,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT_MS => (int) ($timeout * 1000),
				CURLOPT_CONNECTTIMEOUT_MS => (int) ($timeout * 1000),
				CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
				CURLOPT_USERAGENT => 'cripcha-php',
			]);
			$response = curl_exec($curl);
			if ($response === false) {
				throw new TransportException(curl_error($curl));
			}
			return ['status' => (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'body' => (string) $response];
		}
		$context = stream_context_create(['http' => [
			'method' => 'POST',
			'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\nUser-Agent: cripcha-php\r\n",
			'content' => $body,
			'timeout' => $timeout,
			'ignore_errors' => true,
		]]);
		$response = @file_get_contents($url, false, $context);
		if ($response === false) {
			throw new TransportException('The Cripcha API could not be reached');
		}
		$status = 0;
		foreach ($http_response_header ?? [] as $header) {
			if (preg_match('@^HTTP/\S+\s+(\d{3})@', $header, $match)) {
				$status = (int) $match[1];
			}
		}
		return ['status' => $status, 'body' => $response];
	}
}
