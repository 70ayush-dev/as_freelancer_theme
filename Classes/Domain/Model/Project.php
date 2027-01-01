<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Domain\Model;

use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

class Project extends AbstractEntity
{
    protected string $title = '';
    protected string $slug = '';
    protected string $teaser = '';
    protected string $description = '';
    protected string $client = '';
    protected string $year = '';
    protected string $services = '';
    protected string $category = 'websites';
    protected string $link = '';
    protected ?FileReference $mainImage = null;
    /** @var ObjectStorage<FileReference> */
    protected ObjectStorage $galleryImages;
    protected string $results = '';
    protected bool $featured = false;
    protected string $seoTitle = '';
    protected string $seoDescription = '';
    protected ?FileReference $ogImage = null;

    public function __construct()
    {
        $this->galleryImages = new ObjectStorage();
    }

    public function initializeObject(): void
    {
        $this->galleryImages = $this->galleryImages ?? new ObjectStorage();
    }

    public function getTitle(): string { return $this->title; }
    public function getSlug(): string { return $this->slug; }
    public function getTeaser(): string { return $this->teaser; }
    public function getDescription(): string { return $this->description; }
    public function getClient(): string { return $this->client; }
    public function getYear(): string { return $this->year; }
    public function getServices(): string { return $this->services; }
    public function getCategory(): string { return $this->category; }
    public function getLink(): string { return $this->link; }
    public function getMainImage(): ?FileReference { return $this->mainImage; }
    /** @return ObjectStorage<FileReference> */
    public function getGalleryImages(): ObjectStorage { return $this->galleryImages; }
    public function getResults(): string { return $this->results; }
    public function isFeatured(): bool { return $this->featured; }
    public function getSeoTitle(): string { return $this->seoTitle; }
    public function getSeoDescription(): string { return $this->seoDescription; }
    public function getOgImage(): ?FileReference { return $this->ogImage; }

    /** @return list<string> */
    public function getServiceTags(): array
    {
        if (trim($this->services) === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $this->services))));
    }

    /** @return list<array{value: string, label: string}> */
    public function getResultItems(): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', trim($this->results)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $out[] = ['value' => $parts[0], 'label' => $parts[1] ?? ''];
        }
        return $out;
    }
}
