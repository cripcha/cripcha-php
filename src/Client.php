<?php

namespace Cripcha;

use Cripcha\Http\NativeTransport;
use Cripcha\Http\Transport;
use Cripcha\Http\TransportException;

/**
 * checks the token of a form with the Cripcha API (POST /siteverify). Fails closed: only {"success": true} accepts the
 * form; an unreachable API or an unexpected answer refuses it, without exception.
 *
 *   $result = (new Client('cs_…'))->verify($_POST[Client::TOKEN_FIELD] ?? '');
 *   if (!$result->success) { … refuse the form … }
 */
final class Client
{
	public const TOKEN_FIELD = 'cripcha-response';
	public const DEFAULT_API_URL = 'https://cripcha.crispy-medias.fr/api/v1';
	public const ERROR_MISSING = 'missing-input-response';
	/** no secret configured: every form refused, without calling the API */
	public const ERROR_MISSING_SECRET = 'missing-input-secret';
	public const ERROR_BAD_RESPONSE = 'bad-response';
	public const ERROR_NETWORK = 'network-error';

	private readonly Transport $transport;

	public function __construct(
		#[\SensitiveParameter] private readonly string $secret,
		private readonly string $apiUrl = self::DEFAULT_API_URL,
		private readonly float $timeout = 5.0,
		?Transport $transport = null,
	) {
		$this->transport = $transport ?? new NativeTransport();
	}

	public function verify(?string $token): Result {
		if (trim($this->secret) === '') {
			return Result::failure(self::ERROR_MISSING_SECRET);
		}
		$token = trim((string) $token);
		if ($token === '') {
			return Result::failure(self::ERROR_MISSING);
		}
		try {
			$response = $this->transport->post(rtrim($this->apiUrl, '/') . '/siteverify', ['secret' => $this->secret, 'response' => $token], $this->timeout);
		} catch (TransportException) {
			return Result::failure(self::ERROR_NETWORK);
		}
		if ($response['status'] !== 200) {
			return Result::failure(self::ERROR_BAD_RESPONSE);
		}
		$data = json_decode($response['body'], true);
		if (!is_array($data)) {
			return Result::failure(self::ERROR_BAD_RESPONSE);
		}
		$errors = array_values(array_filter((array) ($data['error-codes'] ?? []), 'is_string'));
		if (($data['success'] ?? null) !== true) {
			return new Result(false, $errors);
		}
		return new Result(true, [], is_string($data['challenge_ts'] ?? null) ? $data['challenge_ts'] : null, is_string($data['sitekey'] ?? null) ? $data['sitekey'] : null);
	}

	/**
	 * the token of the current request ($_POST), checked
	 */
	public function verifyRequest(?array $post = null): Result {
		$post ??= $_POST;
		return $this->verify(is_string($post[self::TOKEN_FIELD] ?? null) ? $post[self::TOKEN_FIELD] : '');
	}
}
