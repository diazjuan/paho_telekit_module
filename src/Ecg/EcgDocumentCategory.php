<?php

/**
 * The Documents category that holds ECG reports.
 *
 * Its name is the display of the FHIR DiagnosticReport category the app sends,
 * HL7 v2-0074 "EC" (Electrocardiac), and its OpenEMR codes field carries the
 * document type LOINC 11524-6 "EKG study". The module creates it under the
 * Documents root the first time an ECG arrives, with the same core tree code the
 * Documents admin screen uses, and adds the Spanish display to the translation
 * tables. Both are data rows; no OpenEMR code changes.
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303\Ecg;

final class EcgDocumentCategory
{
    public const NAME = 'Electrocardiac';
    public const CODES = 'LOINC:11524-6';
    public const ACO = 'patients|docs';
    public const SPANISH_NAME = 'Electrocardiograma';

    /** id of the Documents root ("Categories") in a standard OpenEMR install. */
    private const ROOT_ID = 1;

    /** MySQL named lock that keeps two requests from creating the category twice. */
    private const LOCK_NAME = 'paho_telekit_ecg_category';
    private const LOCK_TIMEOUT_SECONDS = 10;

    /**
     * @return int categories.id of the ECG category, created when missing.
     * @throws \RuntimeException When the lock cannot be taken or the row cannot be created.
     */
    public function ensure(): int
    {
        $id = $this->find();
        if ($id > 0 && $this->hasSpanishName()) {
            return $id;
        }
        $lock = sqlQueryNoLog('SELECT GET_LOCK(?, ?) AS got', [self::LOCK_NAME, self::LOCK_TIMEOUT_SECONDS]);
        if ((int)($lock['got'] ?? 0) !== 1) {
            throw new \RuntimeException('Could not lock the ECG category creation.');
        }
        try {
            $id = $this->find();
            if ($id <= 0) {
                $id = (int)(new \CategoryTree(self::ROOT_ID))->add_node(self::ROOT_ID, self::NAME, '', self::ACO, self::CODES);
            }
            $this->ensureSpanishName();
        } finally {
            sqlQueryNoLog('SELECT RELEASE_LOCK(?) AS released', [self::LOCK_NAME]);
        }
        if ($id <= 0) {
            throw new \RuntimeException('The ECG category could not be created.');
        }
        return $id;
    }

    private function hasSpanishName(): bool
    {
        $row = sqlQueryNoLog(
            'SELECT COUNT(*) AS missing FROM lang_languages l WHERE l.lang_description LIKE ? AND NOT EXISTS ('
            . 'SELECT 1 FROM lang_definitions d JOIN lang_constants c ON c.cons_id = d.cons_id'
            . ' WHERE c.constant_name = ? AND d.lang_id = l.lang_id)',
            ['Spanish%', self::NAME]
        );
        return (int)($row['missing'] ?? 1) === 0;
    }

    private function find(): int
    {
        $row = sqlQueryNoLog('SELECT id FROM categories WHERE parent = ? AND name = ?', [self::ROOT_ID, self::NAME]);
        return (int)($row['id'] ?? 0);
    }

    /**
     * Adds the Spanish display for every Spanish language that has none yet.
     * Matched by description: OpenEMR codes Spanish (Latin American) as "el", not "es".
     */
    private function ensureSpanishName(): void
    {
        $constant = sqlQueryNoLog('SELECT cons_id FROM lang_constants WHERE constant_name = ?', [self::NAME]);
        $consId = (int)($constant['cons_id'] ?? 0);
        if ($consId <= 0) {
            $consId = (int)sqlInsert('INSERT INTO lang_constants (constant_name) VALUES (?)', [self::NAME]);
        }
        sqlStatementNoLog(
            'INSERT INTO lang_definitions (cons_id, lang_id, definition)'
            . ' SELECT ?, l.lang_id, ? FROM lang_languages l WHERE l.lang_description LIKE ?'
            . ' AND NOT EXISTS (SELECT 1 FROM lang_definitions d WHERE d.cons_id = ? AND d.lang_id = l.lang_id)',
            [$consId, self::SPANISH_NAME, 'Spanish%', $consId]
        );
    }
}
