<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCSettings\Tests\Unit;

use OCA\NMCSettings\Service\StorageUsageCalculator;
use OCP\Files\FileInfo;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;

class StorageUsageCalculatorTest extends TestCase {

	private StorageUsageCalculator $calculator;

	protected function setUp(): void {
		parent::setUp();

		$l = $this->createMock(IL10N::class);

		$l->method('t')->willReturnCallback(
			static fn (string $text): string => $text,
		);

		$this->calculator = new StorageUsageCalculator($l);
	}

	/**
	 * @dataProvider tariffProvider
	 */
	public function testTariff(
		int $gigabytes,
		string $tariff,
	): void {
		$data = $this->calculator->calculate(
			$gigabytes * 1073741824,
			0,
			0,
			0,
			'de',
		);

		self::assertSame($tariff, $data['tariff']);
	}

	public static function tariffProvider(): array {
		return [
			'Free 1 GB' => [1, 'MagentaCLOUD Free'],
			'Free 3 GB' => [3, 'MagentaCLOUD Free'],
			'Free 10 GB' => [10, 'MagentaCLOUD Free'],
			'S 5 GB' => [5, 'MagentaCLOUD S'],
			'S 15 GB' => [15, 'MagentaCLOUD S'],
			'S 25 GB' => [25, 'MagentaCLOUD S'],
			's64' => [64, 'MagentaCLOUD s64'],
			'M' => [100, 'MagentaCLOUD M'],
			'L' => [500, 'MagentaCLOUD L'],
			'XL' => [1024, 'MagentaCLOUD XL'],
			'XXL' => [5120, 'MagentaCLOUD XXL'],
			'unknown tariff' => [42, 'Tariff unknown'],
		];
	}

	/**
	 * @dataProvider specialQuotaProvider
	 */
	public function testSpecialQuota(
		int $quota,
		string $tariff,
	): void {
		$data = $this->calculator->calculate(
			$quota,
			1000,
			500,
			100,
			'de',
		);

		self::assertSame($tariff, $data['tariff']);
		self::assertNull($data['usageRelative']);
		self::assertSame(0.0, $data['filesSizeInPer']);
		self::assertSame(0.0, $data['photoVideoSizeInPer']);
		self::assertSame(0.0, $data['trashSizeInPer']);
	}

	public static function specialQuotaProvider(): array {
		return [
			'zero' => [0, 'No space allocated'],
			'unlimited' => [FileInfo::SPACE_UNLIMITED, 'Unlimited'],
			'unknown' => [FileInfo::SPACE_UNKNOWN, 'Space unknown'],
			'not computed' => [
				FileInfo::SPACE_NOT_COMPUTED,
				'Space not computed',
			],
		];
	}

	public function testUsageBreakdown(): void {
		$data = $this->calculator->calculate(
			1000,
			500,
			200,
			100,
			'de',
		);

		self::assertSame('600 B', $data['usage']);
		self::assertSame('300 B', $data['filesSize']);
		self::assertSame('200 B', $data['photoVideoSize']);
		self::assertSame('100 B', $data['trashSize']);
		self::assertSame(60.0, $data['usageRelative']);
		self::assertSame(30.0, $data['filesSizeInPer']);
		self::assertSame(20.0, $data['photoVideoSizeInPer']);
		self::assertSame(10.0, $data['trashSizeInPer']);
	}

	public function testQuotaExceeded(): void {
		$data = $this->calculator->calculate(
			1000,
			1500,
			500,
			500,
			'de',
		);

		self::assertSame(200.0, $data['usageRelative']);
		self::assertSame(50.0, $data['filesSizeInPer']);
		self::assertSame(25.0, $data['photoVideoSizeInPer']);
		self::assertSame(25.0, $data['trashSizeInPer']);
	}

	public function testInconsistentMediaSize(): void {
		$data = $this->calculator->calculate(
			1000,
			100,
			200,
			0,
			'de',
		);

		self::assertSame('0 B', $data['filesSize']);
		self::assertSame('100 B', $data['photoVideoSize']);
		self::assertSame('100 B', $data['usage']);
	}

	public function testNegativeStorageValues(): void {
		$data = $this->calculator->calculate(
			1000,
			-1,
			-1,
			-1,
			'de',
		);

		self::assertSame('0 B', $data['usage']);
		self::assertSame(0.0, $data['usageRelative']);
	}

	/**
	 * @dataProvider languageProvider
	 */
	public function testSizeFormatting(
		string $language,
		string $expected,
	): void {
		$data = $this->calculator->calculate(
			5 * 1073741824,
			1610612736,
			0,
			0,
			$language,
		);

		self::assertSame($expected, $data['usage']);
	}

	public static function languageProvider(): array {
		return [
			'German' => ['de', '1,50 GB'],
			'English' => ['en', '1.50 GB'],
			'British English' => ['en_GB', '1.50 GB'],
			'US English' => ['en-US', '1.50 GB'],
		];
	}
}
