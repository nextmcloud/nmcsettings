<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCSettings\Tests\Unit;

use OCP\Settings\IIconSection;
use OCP\Settings\ISettings;
use PHPUnit\Framework\TestCase;

class CompatibilityTest extends TestCase {

	public function testRegisteredSettingsClasses(): void {
		$info = simplexml_load_file(
			dirname(__DIR__, 2) . '/appinfo/info.xml',
		);

		self::assertNotFalse($info);
		self::assertGreaterThan(0, count($info->settings->personal));

		foreach ($info->settings->personal as $entry) {
			$class = (string)$entry;

			self::assertTrue(class_exists($class), $class);
			self::assertTrue(
				is_subclass_of($class, ISettings::class),
				$class,
			);
		}
	}

	public function testRegisteredSettingsSections(): void {
		$info = simplexml_load_file(
			dirname(__DIR__, 2) . '/appinfo/info.xml',
		);

		self::assertNotFalse($info);
		self::assertGreaterThan(
			0,
			count($info->settings->{'personal-section'}),
		);

		foreach ($info->settings->{'personal-section'} as $entry) {
			$class = (string)$entry;

			self::assertTrue(class_exists($class), $class);
			self::assertTrue(
				is_subclass_of($class, IIconSection::class),
				$class,
			);
		}
	}
}
