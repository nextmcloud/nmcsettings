<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCSettings\Service;

use OCP\Config\IUserConfig;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\IConfig;
use OCP\IDBConnection;
use OCP\IUser;
use OCP\L10N\IFactory;

class StorageUsageService {

	/** @psalm-api */
	public function __construct(
		private IRootFolder $rootFolder,
		private IDBConnection $db,
		private IConfig $config,
		private IUserConfig $userConfig,
		private IFactory $l10nFactory,
		private StorageUsageCalculator $calculator,
	) {
	}

	public function getUsage(IUser $user): array {
		$userId = $user->getUID();

		$folder = $this->rootFolder->getUserFolder($userId);

		$includeExternalStorage = $this->config->getSystemValueBool(
			'quota_include_external_storage',
			false,
		);

		$used = $folder->getSize($includeExternalStorage);
		$media = $this->getMediaSize($folder);
		$trash = $this->getTrashSize($userId);

		$language = $this->userConfig->getValueString(
			$userId,
			'core',
			'lang',
			$this->l10nFactory->findLanguage(),
		);

		return $this->calculator->calculate(
			$user->getQuotaBytes(),
			$used,
			$media,
			$trash,
			$language,
		);
	}

	private function getMediaSize(Folder $folder): int {
		$storageId = $folder->getStorage()
			->getCache()
			->getNumericStorageId();

		$qb = $this->db->getQueryBuilder();

		$qb->selectAlias($qb->func()->sum('fc.size'), 'bytes')
			->from('filecache', 'fc')
			->innerJoin(
				'fc',
				'mimetypes',
				'mt',
				$qb->expr()->eq('fc.mimepart', 'mt.id'),
			)
			->where(
				$qb->expr()->eq(
					'fc.storage',
					$qb->createNamedParameter($storageId),
				),
			)
			->andWhere(
				$qb->expr()->orX(
					$qb->expr()->eq(
						'mt.mimetype',
						$qb->createNamedParameter('image'),
					),
					$qb->expr()->eq(
						'mt.mimetype',
						$qb->createNamedParameter('video'),
					),
				),
			)
			->andWhere(
				$qb->expr()->gte(
					'fc.size',
					$qb->createNamedParameter(0),
				),
			);

		$internalPath = trim($folder->getInternalPath(), '/');

		if ($internalPath !== '') {
			$qb->andWhere(
				$qb->expr()->like(
					'fc.path',
					$qb->createNamedParameter(
						$this->db->escapeLikeParameter($internalPath) . '/%',
					),
				),
			);
		}

		$result = $qb->executeQuery();

		try {
			return (int)$result->fetchOne();
		} finally {
			$result->closeCursor();
		}
	}

	private function getTrashSize(string $userId): int|float {
		try {
			return $this->rootFolder
				->get('/' . $userId . '/files_trashbin')
				->getSize(false);
		} catch (NotFoundException) {
			return 0;
		}
	}
}
