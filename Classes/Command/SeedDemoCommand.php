<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Seeds the demo page tree (Home/About/Services/Portfolio/Pricing/Blog/
 * Contact with filled content elements) via DataHandler.
 *
 * This is the alternative to the automatic Initialisation/data.xml import:
 * use it when the extension was already activated once (the impexp import
 * runs only on first activation), or to seed into an existing page tree.
 * Both paths read the same source: Initialisation/demo-content.json.
 *
 *   vendor/bin/typo3 as-freelancer:seed-demo
 *   vendor/bin/typo3 as-freelancer:seed-demo --parent-page=42
 *
 * Afterwards create/adjust the site configuration (Sites module) so its
 * rootPageId points at the new Home page and the set
 * "as/as-freelancer-theme" is a dependency. Dummy content only — replace
 * the placeholder name/texts in Site Settings and the page tree.
 */
#[AsCommand(
    name: 'as-freelancer:seed-demo',
    description: 'Create the AS Freelancer Theme demo page tree with dummy content (DataHandler).'
)]
final class SeedDemoCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addOption(
                'parent-page',
                null,
                InputOption::VALUE_REQUIRED,
                'Page uid to create the demo tree under (0 = new root page).',
                '0'
            )
            ->addOption(
                'force',
                null,
                InputOption::VALUE_NONE,
                'Create the tree even if a page with the demo root slug already exists there.'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        // DataHandler needs an authenticated (CLI admin) backend user,
        // otherwise it refuses with "Attempt to modify table pages
        // without permission" (verified TYPO3 14.3).
        Bootstrap::initializeBackendAuthentication();
        $parentPage = (int)$input->getOption('parent-page');

        $jsonFile = GeneralUtility::getFileAbsFileName(
            'EXT:as_freelancer_theme/Initialisation/demo-content.json'
        );
        $demo = json_decode((string)file_get_contents($jsonFile), true);
        if (!is_array($demo) || empty($demo['pages'])) {
            $io->error('Could not read demo content from ' . $jsonFile);
            return Command::FAILURE;
        }

        if (!$input->getOption('force') && $this->demoTreeExists($parentPage)) {
            $io->warning(
                'A page titled "Home" already exists under page ' . $parentPage
                . '. Re-run with --force to create another demo tree.'
            );
            return Command::SUCCESS;
        }

        // 1) Pages (NEW ids, remapped by DataHandler).
        $pageData = [];
        foreach ($demo['pages'] as $page) {
            $newId = 'NEWpage' . $page['uid'];
            $pid = (int)$page['pid'] === 0
                ? $parentPage
                : 'NEWpage' . $page['pid'];
            $pageData[$newId] = [
                'pid' => $pid,
                'title' => $page['title'],
                'slug' => $page['slug'],
                'subtitle' => $page['subtitle'] ?? '',
                'description' => $page['description'] ?? '',
                'doktype' => 1,
                'hidden' => 0,
                'is_siteroot' => $parentPage === 0 ? (int)($page['is_siteroot'] ?? 0) : 0,
                'backend_layout' => $page['backend_layout'] ?? '',
                'backend_layout_next_level' => $page['backend_layout_next_level'] ?? '',
            ];
        }
        $pageUids = $this->runDataHandler(['pages' => $pageData], $io);
        if ($pageUids === null) {
            return Command::FAILURE;
        }

        // Demo page uid => new page uid, to remap t3://page?uid=N button
        // links in flexform values to the pages just created.
        $pageUidMap = [];
        foreach ($demo['pages'] as $page) {
            $pageUidMap[(int)$page['uid']] = (int)($pageUids['NEWpage' . $page['uid']] ?? 0);
        }

        // 2) Content elements, then container children (need parent uid).
        $contentData = [];
        $childData = [];
        foreach ($demo['pages'] as $page) {
            $pageUid = $pageUids['NEWpage' . $page['uid']] ?? 0;
            foreach ($page['elements'] ?? [] as $element) {
                $contentData['NEWelement' . $element['uid']] = $this->elementRow($element, $pageUid, 0, 0, $pageUidMap);
                foreach ($element['children'] ?? [] as $child) {
                    $childData[] = [$child, $pageUid, 'NEWelement' . $element['uid']];
                }
            }
        }
        $elementUids = $this->runDataHandler(['tt_content' => $contentData], $io);
        if ($elementUids === null) {
            return Command::FAILURE;
        }

        if ($childData !== []) {
            $children = [];
            foreach ($childData as [$child, $pageUid, $parentNewId]) {
                $children['NEWchild' . $child['uid']] = $this->elementRow(
                    $child,
                    $pageUid,
                    (int)($elementUids[$parentNewId] ?? 0),
                    (int)($child['column'] ?? 1),
                    $pageUidMap
                );
            }
            if ($this->runDataHandler(['tt_content' => $children], $io) === null) {
                return Command::FAILURE;
            }
        }

        $rootUid = $pageUids['NEWpage' . $demo['pages'][0]['uid']] ?? 0;
        $io->success(sprintf(
            'Demo tree created: %d pages, root page uid %d. Next: Sites module — '
            . 'point a site at root page %d and add the set "as/as-freelancer-theme", '
            . 'then clear caches. Environment: %s',
            count($demo['pages']),
            $rootUid,
            $rootUid,
            Environment::getContext()
        ));
        return Command::SUCCESS;
    }

    /** @param array<int,int> $pageUidMap demo page uid => new page uid */
    private function elementRow(array $element, int $pageUid, int $parentUid, int $column, array $pageUidMap = []): array
    {
        $flex = $element['flex'] ?? [];
        foreach ($flex as $key => $value) {
            $flex[$key] = preg_replace_callback(
                '/t3:\/\/page\?uid=(\d+)/',
                static fn (array $m): string => 't3://page?uid=' . ($pageUidMap[(int)$m[1]] ?? $m[1]),
                (string)$value
            );
        }
        return [
            'pid' => $pageUid,
            'CType' => $element['CType'],
            'colPos' => $parentUid > 0 ? 200 + $column : (int)($element['colPos'] ?? 0),
            'header' => $element['header'] ?? '',
            'subheader' => $element['subheader'] ?? '',
            'bodytext' => $element['bodytext'] ?? '',
            'frame_class' => $element['frame_class'] ?? 'default',
            'space_before_class' => $element['space_before_class'] ?? '',
            'space_after_class' => $element['space_after_class'] ?? '',
            'pi_flexform' => $this->flexformXml($flex),
            'tx_asft_container_parent' => $parentUid,
            'tx_asft_container_column' => $column,
            'hidden' => 0,
        ];
    }

    private function flexformXml(array $flex): string
    {
        if ($flex === []) {
            return '';
        }
        $fields = '';
        foreach ($flex as $key => $value) {
            $fields .= '<field index="settings.' . htmlspecialchars((string)$key, ENT_XML1) . '">'
                . '<value index="vDEF">' . htmlspecialchars((string)$value, ENT_XML1) . '</value></field>';
        }
        return '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>'
            . '<T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
            . $fields . '</language></sheet></data></T3FlexForms>';
    }

    /** @return array<string,int>|null NEW-id => uid map, null on error */
    private function runDataHandler(array $data, SymfonyStyle $io): ?array
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            foreach ($dataHandler->errorLog as $error) {
                $io->error((string)$error);
            }
            return null;
        }
        return array_map('intval', $dataHandler->substNEWwithIDs);
    }

    private function demoTreeExists(int $parentPage): bool
    {
        $queryBuilder = GeneralUtility::makeInstance(
            \TYPO3\CMS\Core\Database\ConnectionPool::class
        )->getQueryBuilderForTable('pages');
        $count = $queryBuilder
            ->count('uid')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq(
                    'pid',
                    $queryBuilder->createNamedParameter($parentPage, \TYPO3\CMS\Core\Database\Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->eq(
                    'title',
                    $queryBuilder->createNamedParameter('Home')
                )
            )
            ->executeQuery()
            ->fetchOne();
        return (int)$count > 0;
    }
}
