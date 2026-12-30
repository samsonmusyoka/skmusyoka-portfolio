<?php
/**
 * JSON-LD structured data builders.
 *
 * The base graph (Person + WebSite + ProfessionalService) is emitted on every
 * public page. Pages append their own WebPage, FAQPage, Article, ItemList and
 * BreadcrumbList nodes via $schemaNodes before header.php is included.
 */
declare(strict_types=1);

function iso_date(?string $date): string
{
    if ($date === null || trim($date) === '') {
        return gmdate('c');
    }
    try {
        return (new DateTimeImmutable($date))->format('c');
    } catch (Throwable) {
        return gmdate('c');
    }
}

function schema_person(): array
{
    $base = base_url();
    $sameAs = array_values(array_filter(array_values(social_links())));

    return [
        '@type' => 'Person',
        '@id' => $base . '/#person',
        'name' => 'Samson Musyoka',
        'alternateName' => ['SK Musyoka', '@skmusyoka_'],
        'url' => $base . '/',
        'image' => [
            '@type' => 'ImageObject',
            'url' => $base . '/assets/img/og-cover.svg',
            'width' => 1200,
            'height' => 630,
        ],
        'jobTitle' => [
            'Cloud Engineer',
            'AWS Solutions Architect',
            'n8n Automation Expert',
            'ICT Consultant',
        ],
        'description' => 'Samson Musyoka (SK Musyoka) is a Nairobi-based cloud engineer, AWS Solutions Architect, n8n automation expert, and ICT consultant serving SMEs and startups in Kenya and worldwide.',
        'disambiguatingDescription' => 'Kenyan cloud engineer, AWS Solutions Architect, n8n automation expert, and ICT consultant based in Nairobi. He is a different person from the Kenyan gospel musician and footballer who share the name Samson Musyoka.',
        'email' => contact_email(),
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Nairobi',
            'addressRegion' => 'Nairobi County',
            'addressCountry' => 'KE',
        ],
        'knowsAbout' => [
            'Amazon Web Services (AWS)',
            'Cloud Migration',
            'Cloud Architecture',
            'n8n Workflow Automation',
            'ICT Consulting',
            'DevOps',
            'Linux',
            'Docker',
            'PHP',
            'Python',
            'MySQL',
            'API Integration',
            'Cloud Cost Optimisation',
            'Disaster Recovery',
        ],
        'hasOccupation' => [
            '@type' => 'Occupation',
            'name' => 'Cloud Engineer and ICT Consultant',
            'occupationLocation' => [
                '@type' => 'City',
                'name' => 'Nairobi',
            ],
            'skills' => 'AWS, cloud migration, n8n workflow automation, Linux, Docker, PHP, Python, MySQL, API integration, ICT strategy',
        ],
        'worksFor' => ['@id' => $base . '/#business'],
        'sameAs' => $sameAs,
    ];
}

function schema_website(): array
{
    $base = base_url();

    return [
        '@type' => 'WebSite',
        '@id' => $base . '/#website',
        'url' => $base . '/',
        'name' => 'Samson Musyoka — Cloud Engineer & ICT Consultant',
        'alternateName' => 'SK Musyoka',
        'description' => 'Portfolio and consulting website of Samson Musyoka (SK Musyoka), a Cloud Engineer, AWS Solutions Architect, n8n Automation Expert, and ICT Consultant in Nairobi, Kenya.',
        'inLanguage' => 'en-KE',
        'publisher' => ['@id' => $base . '/#person'],
        'about' => ['@id' => $base . '/#person'],
    ];
}

function schema_professional_service(): array
{
    $base = base_url();
    $services = [
        ['AWS Cloud Migration', 'Cloud migration, landing zones, backup, disaster recovery, and AWS cost optimisation for SMEs and startups.'],
        ['n8n Workflow Automation', 'Self-hosted or cloud n8n workflows, API integrations, error handling, and monitoring.'],
        ['ICT Consulting', 'Technology audits, ICT roadmaps, vendor selection, security baselines, and fractional CTO advisory.'],
        ['Custom Software Development', 'PHP 8 and MySQL web applications, client portals, dashboards, and API integrations.'],
    ];

    $catalogItems = [];
    foreach ($services as $index => $service) {
        $catalogItems[] = [
            '@type' => 'Offer',
            'position' => $index + 1,
            'itemOffered' => [
                '@type' => 'Service',
                'name' => $service[0],
                'description' => $service[1],
                'provider' => ['@id' => $base . '/#business'],
                'areaServed' => [
                    ['@type' => 'Country', 'name' => 'Kenya'],
                    ['@type' => 'Place', 'name' => 'Worldwide'],
                ],
            ],
        ];
    }

    return [
        '@type' => 'ProfessionalService',
        '@id' => $base . '/#business',
        'name' => 'SK Musyoka — Cloud & Automation Consulting',
        'alternateName' => 'Samson Musyoka Consulting',
        'url' => $base . '/',
        'image' => $base . '/assets/img/og-cover.svg',
        'logo' => $base . '/assets/img/logo-mark.svg',
        'description' => 'Independent cloud engineering, AWS migration, n8n workflow automation, ICT consulting, and custom software development for SMEs and startups in Kenya and worldwide.',
        'founder' => ['@id' => $base . '/#person'],
        'employee' => ['@id' => $base . '/#person'],
        'priceRange' => '$$',
        'email' => contact_email(),
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Nairobi',
            'addressRegion' => 'Nairobi County',
            'addressCountry' => 'KE',
        ],
        'geo' => [
            '@type' => 'GeoCoordinates',
            'latitude' => -1.2921,
            'longitude' => 36.8219,
        ],
        'areaServed' => [
            ['@type' => 'Country', 'name' => 'Kenya'],
            ['@type' => 'Place', 'name' => 'Worldwide'],
        ],
        'serviceType' => [
            'AWS Cloud Migration',
            'n8n Workflow Automation',
            'ICT Consulting',
            'Custom Software Development',
        ],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'Cloud, Automation & ICT Consulting Services',
            'itemListElement' => $catalogItems,
        ],
        'sameAs' => array_values(array_filter(array_values(social_links()))),
    ];
}

/**
 * @param array<int, array{name: string, url: string}> $items
 */
function schema_breadcrumbs(array $items, string $pageUrl): array
{
    $list = [];
    foreach (array_values($items) as $index => $item) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $item['name'],
            'item' => $item['url'],
        ];
    }

    return [
        '@type' => 'BreadcrumbList',
        '@id' => $pageUrl . '#breadcrumb',
        'itemListElement' => $list,
    ];
}

function schema_webpage(string $type, string $url, string $name, string $description, array $extra = []): array
{
    return array_merge([
        '@type' => $type,
        '@id' => $url . '#webpage',
        'url' => $url,
        'name' => $name,
        'description' => $description,
        'isPartOf' => ['@id' => base_url() . '/#website'],
        'about' => ['@id' => base_url() . '/#person'],
        'inLanguage' => 'en-KE',
    ], $extra);
}

/**
 * @param array<int, array{question: string, answer: string}> $faqs
 */
function schema_faq_page(array $faqs, string $pageUrl): array
{
    $questions = [];
    foreach ($faqs as $faq) {
        $questions[] = [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faq['answer'],
            ],
        ];
    }

    return [
        '@type' => 'FAQPage',
        '@id' => $pageUrl . '#faq',
        'mainEntity' => $questions,
    ];
}

function schema_article(array $post): array
{
    $url = (string) $post['url'];
    return [
        '@type' => 'BlogPosting',
        '@id' => $url . '#article',
        'headline' => (string) $post['title'],
        'description' => (string) $post['excerpt'],
        'datePublished' => iso_date($post['published_at'] ?? null),
        'dateModified' => iso_date($post['updated_at'] ?? $post['published_at'] ?? null),
        'inLanguage' => 'en-KE',
        'author' => ['@id' => base_url() . '/#person'],
        'publisher' => ['@id' => base_url() . '/#person'],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        'image' => [base_url() . '/assets/img/og-cover.svg'],
        'articleSection' => category_label((string) $post['category'], 'post'),
        'keywords' => implode(', ', (array) ($post['tags'] ?? [])),
        'wordCount' => str_word_count(strip_tags((string) ($post['content'] ?? ''))),
        'isPartOf' => ['@id' => base_url() . '/#website'],
    ];
}

function schema_case_study(array $project): array
{
    $url = (string) $project['url'];
    return [
        '@type' => 'Article',
        '@id' => $url . '#case-study',
        'headline' => (string) $project['title'],
        'description' => (string) $project['summary'],
        'about' => (string) $project['title'],
        'datePublished' => iso_date($project['published_at'] ?? null),
        'dateModified' => iso_date($project['updated_at'] ?? $project['published_at'] ?? null),
        'inLanguage' => 'en-KE',
        'author' => ['@id' => base_url() . '/#person'],
        'publisher' => ['@id' => base_url() . '/#person'],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        'image' => [base_url() . '/assets/img/og-cover.svg'],
        'articleSection' => category_label((string) $project['category'], 'project'),
        'keywords' => implode(', ', (array) ($project['tech_stack'] ?? [])),
        'isPartOf' => ['@id' => base_url() . '/#website'],
    ];
}

/**
 * @param array<int, array<string, mixed>> $items Each item needs url + title (or name).
 */
function schema_item_list(array $items, string $name, string $pageUrl, string $itemType = 'CreativeWork'): array
{
    $elements = [];
    foreach (array_values($items) as $index => $item) {
        $url = (string) ($item['url'] ?? '');
        $title = (string) ($item['title'] ?? $item['name'] ?? '');
        $elements[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'url' => $url,
            'item' => [
                '@type' => $itemType,
                '@id' => $url,
                'url' => $url,
                'name' => $title,
            ],
        ];
    }

    return [
        '@type' => 'ItemList',
        '@id' => $pageUrl . '#itemlist',
        'name' => $name,
        'numberOfItems' => count($elements),
        'itemListElement' => $elements,
    ];
}

/**
 * Assemble the final JSON-LD document.
 *
 * @param array<int, array<string, mixed>> $extraNodes
 */
function schema_graph(array $extraNodes = []): array
{
    $graph = [schema_person(), schema_website(), schema_professional_service()];
    foreach ($extraNodes as $node) {
        $graph[] = $node;
    }

    return [
        '@context' => 'https://schema.org',
        '@graph' => $graph,
    ];
}
