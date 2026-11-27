<?php

namespace Cripcha\Tests;

use Cripcha\Client;
use Cripcha\Http\Transport;
use Cripcha\Http\TransportException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * the shared cases of spec/cases.json
 */
final class ClientTest extends TestCase
{
	public static function cases(): iterable {
		// spec/ of the monorepo, or a copy next to the tests in the public repository (scripts/publish-split.sh)
		$file = is_file(__DIR__ . '/../../spec/cases.json') ? __DIR__ . '/../../spec/cases.json' : __DIR__ . '/cases.json';
		$spec = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
		foreach ($spec['cases'] as $case) {
			yield $case['name'] => [$case];
		}
	}

	#[DataProvider('cases')]
	public function testTheSharedCases(array $case): void {
		$transport = new class($case['response']) implements Transport {
			public array $calls = [];

			public function __construct(private readonly mixed $response) {
			}

			public function post(string $url, array $fields, float $timeout): array {
				$this->calls[] = [$url, $fields];
				if ($this->response === 'network-error') {
					throw new TransportException('down');
				}
				return $this->response;
			}
		};
		$result = (new Client('cs_secret', 'https://api.example.test/api/v1/', 2.0, $transport))->verify($case['token']);
		self::assertSame($case['expected']['success'], $result->success);
		self::assertSame($case['expected']['error_codes'], $result->errorCodes);
		self::assertSame($case['expected']['challenge_ts'], $result->challengeTs);
		self::assertSame($case['expected']['sitekey'], $result->siteKey);
		if ($case['response'] === null) {
			self::assertSame([], $transport->calls);
			return;
		}
		self::assertSame([['https://api.example.test/api/v1/siteverify', ['secret' => 'cs_secret', 'response' => $case['token']]]], $transport->calls);
	}

	/**
	 * no secret configured: refused without calling the API
	 */
	public function testNoSecretRefusesWithoutCallingTheApi(): void {
		$transport = new class implements Transport {
			public int $calls = 0;

			public function post(string $url, array $fields, float $timeout): array {
				$this->calls++;
				return ['status' => 200, 'body' => '{"success":true}'];
			}
		};
		foreach (['', '  '] as $secret) {
			$result = (new Client($secret, transport: $transport))->verify('tok');
			self::assertFalse($result->success);
			self::assertSame([Client::ERROR_MISSING_SECRET], $result->errorCodes);
		}
		self::assertSame(0, $transport->calls);
	}

	public function testTheTokenOfTheRequest(): void {
		$transport = new class implements Transport {
			public ?string $token = null;

			public function post(string $url, array $fields, float $timeout): array {
				$this->token = $fields['response'];
				return ['status' => 200, 'body' => '{"success":true}'];
			}
		};
		self::assertTrue((new Client('cs', transport: $transport))->verifyRequest(['cripcha-response' => 'tok'])->success);
		self::assertSame('tok', $transport->token);
		self::assertFalse((new Client('cs', transport: $transport))->verifyRequest(['cripcha-response' => ['array']])->success);
	}

	/**
	 * against a running API (CRIPCHA_E2E_API=http://127.0.0.1:8030/api/v1), with the public test keys
	 */
	public function testAgainstTheApi(): void {
		$api = getenv('CRIPCHA_E2E_API');
		if (!$api) {
			self::markTestSkipped('CRIPCHA_E2E_API not set');
		}
		self::assertTrue((new Client('cs_test_always_pass', $api))->verify('test.test.0.0')->success);
		self::assertFalse((new Client('cs_test_always_fail', $api))->verify('test.test.0.0')->success);
		self::assertSame(['invalid-input-secret'], (new Client('cs_wrong', $api))->verify('test.test.0.0')->errorCodes);
	}
}
