<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCSettings\Service;

use OCP\Files\FileInfo;
use OCP\IL10N;

class StorageUsageCalculator {

	/** @psalm-api */
	public function __construct(
		private IL10N $l,
	) {
	}

	public function calculate(
		int|float $quota,
		int|float $used,
		int|float $media,
		int|float $trash,
		string $language,
	): array {
		$quota = (float)$quota;
		$used = max(0.0, (float)$used);
		$trash = max(0.0, (float)$trash);

		// Protect against temporarily inconsistent filecache values.
		$media = min($used, max(0.0, (float)$media));
		$files = $used - $media;
		$usage = $used + $trash;

		$usageRelative = null;
		$filesPercentage = 0.0;
		$mediaPercentage = 0.0;
		$trashPercentage = 0.0;

		if ($quota > 0.0) {
			$usageRelative = round(
				$usage / $quota * 100.0,
				2,
			);

			// Keep the visual bar within 100%, even above quota.
			$barTotal = max($quota, $usage);

			$filesPercentage = round(
				$files / $barTotal * 100.0,
				2,
			);

			$mediaPercentage = round(
				$media / $barTotal * 100.0,
				2,
			);

			$trashPercentage = round(
				$trash / $barTotal * 100.0,
				2,
			);
		}

		$totalSpace = match ($quota) {
			(float)FileInfo::SPACE_UNLIMITED
				=> $this->l->t('Unlimited'),
			(float)FileInfo::SPACE_UNKNOWN
				=> $this->l->t('Space unknown'),
			(float)FileInfo::SPACE_NOT_COMPUTED
				=> $this->l->t('Space not computed'),
			default => $this->formatSize($quota, $language, 0),
		};

		return [
			'quota' => $quota,
			'totalSpace' => $totalSpace,
			'tariff' => $this->getTariff($quota),
			'usage' => $this->formatSize($usage, $language),
			'usageRelative' => $usageRelative,
			'trashSize' => $this->formatSize($trash, $language),
			'photoVideoSize' => $this->formatSize($media, $language),
			'filesSize' => $this->formatSize($files, $language),
			'trashSizeInPer' => $trashPercentage,
			'photoVideoSizeInPer' => $mediaPercentage,
			'filesSizeInPer' => $filesPercentage,
		];
	}

	private function getTariff(float $quota): string {
		if ($quota === 0.0) {
			return $this->l->t('No space allocated');
		}

		if ($quota === (float)FileInfo::SPACE_UNLIMITED) {
			return $this->l->t('Unlimited');
		}

		if ($quota === (float)FileInfo::SPACE_UNKNOWN) {
			return $this->l->t('Space unknown');
		}

		if ($quota === (float)FileInfo::SPACE_NOT_COMPUTED) {
			return $this->l->t('Space not computed');
		}

		$quotaInGB = round($quota / 1073741824.0, 1);

		return match ($quotaInGB) {
			1.0, 3.0, 10.0
				=> $this->l->t('MagentaCLOUD Free'),
			5.0, 15.0, 25.0
				=> $this->l->t('MagentaCLOUD S'),
			64.0
				=> $this->l->t('MagentaCLOUD s64'),
			100.0
				=> $this->l->t('MagentaCLOUD M'),
			500.0
				=> $this->l->t('MagentaCLOUD L'),
			1024.0
				=> $this->l->t('MagentaCLOUD XL'),
			5120.0
				=> $this->l->t('MagentaCLOUD XXL'),
			default
			=> $this->l->t('Tariff unknown'),
		};
	}

	private function formatSize(
		float $bytes,
		string $language,
		int $decimals = 2,
	): string {
		if ($bytes <= 0.0) {
			return '0 B';
		}

		if ($bytes < 1024.0) {
			return (int)$bytes . ' B';
		}

		$unit = 'B';
		$size = $bytes;

		foreach (['KB', 'MB', 'GB', 'TB', 'PB'] as $nextUnit) {
			if ($size < 1024.0) {
				break;
			}

			$size /= 1024.0;
			$unit = $nextUnit;
		}

		$languageCode = explode('_', str_replace('-', '_', $language))[0];
		$separator = $languageCode === 'en' ? '.' : ',';

		return number_format(
			$size,
			$decimals,
			$separator,
			'',
		) . ' ' . $unit;
	}
}
