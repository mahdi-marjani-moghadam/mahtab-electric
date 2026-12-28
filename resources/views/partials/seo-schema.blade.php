@php
    $siteName = setting('site_name', 'الکترومهتاب');
    $homeUrl = home_url();
    $logoUrl = media_url('2025/01/لوگو-الکترومهتاب.webp');
    $pageUrl = $resolvedCanonical ?? url()->current();
    $pageTitle = $resolvedTitle ?? $siteName;

    $seoPage = $seoPage ?? null;
    $breadcrumbs = [];
    $primaryImage = null;
    $primaryImageCaption = null;
    $datePublished = null;
    $dateModified = null;
    $entitySchema = null;
    $productFaqs = [];
    $pageSchemaType = 'WebPage';

    if ($seoPage === 'product' && isset($product)) {
        $productFaqs = \App\Support\ProductFaq::extract($product->body);
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];

        if ($primaryCategory = $product->primaryCategory()) {
            foreach ($primaryCategory->ancestorTrail() as $ancestor) {
                $breadcrumbs[] = ['name' => $ancestor->title, 'url' => content_url($ancestor->slug)];
            }

            $breadcrumbs[] = ['name' => $primaryCategory->title, 'url' => content_url($primaryCategory->slug)];
        }

        $breadcrumbs[] = ['name' => $product->title, 'url' => content_url($product->slug)];

        $images = collect([$product->image])
            ->merge($product->images->pluck('path'))
            ->filter()
            ->map(fn (string $path): ?string => media_url($path))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $primaryImage = $images[0] ?? null;
        $primaryImageCaption = $product->title;
        $datePublished = $product->published_at?->toIso8601String();
        $dateModified = $product->updated_at?->toIso8601String();
    } elseif ($seoPage === 'category' && isset($category)) {
        $pageSchemaType = 'CollectionPage';
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];

        foreach ($category->ancestorTrail() as $ancestor) {
            $breadcrumbs[] = ['name' => $ancestor->title, 'url' => content_url($ancestor->slug)];
        }

        $breadcrumbs[] = ['name' => $category->title, 'url' => content_url($category->slug)];
    } elseif ($seoPage === 'post' && isset($post)) {
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];

        if ($post->category) {
            $breadcrumbs[] = ['name' => $post->category->title, 'url' => content_url($post->category->slug)];
        }

        $breadcrumbs[] = ['name' => $post->title, 'url' => content_url($post->slug)];

        $primaryImage = $post->image ? media_url($post->image) : null;
        $primaryImageCaption = $post->title;
        $datePublished = $post->published_at?->toIso8601String();
        $dateModified = $post->updated_at?->toIso8601String();

        $description = trim(strip_tags((string) ($post->meta_description ?: $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->body), 300))));

        $entitySchema = array_filter([
            '@type' => ['Article', 'BlogPosting'],
            '@id' => content_url($post->slug).'#article',
            'headline' => $post->title,
            'description' => $description,
            'image' => $primaryImage ? [$primaryImage] : null,
            'datePublished' => $datePublished,
            'dateModified' => $dateModified,
            'author' => ['@type' => 'Organization', 'name' => $siteName, 'url' => home_url()],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'logo' => ['@type' => 'ImageObject', 'url' => $logoUrl],
            ],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => content_url($post->slug)],
            'url' => content_url($post->slug),
        ], fn ($value): bool => $value !== null && $value !== '' && $value !== []);
    } elseif ($seoPage === 'postCategory' && isset($postCategory)) {
        $pageSchemaType = 'CollectionPage';
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => $postCategory->title, 'url' => content_url($postCategory->slug)];
    } elseif ($seoPage === 'page' && isset($page)) {
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => $page->title, 'url' => content_url($page->slug)];
    } elseif ($seoPage === 'brand' && isset($brand)) {
        $pageSchemaType = 'CollectionPage';
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => 'برند '.$brand->title, 'url' => brand_url($brand->slug)];
    } elseif ($seoPage === 'search') {
        $pageSchemaType = 'SearchResultsPage';
    }

    $breadcrumbId = $pageUrl.'#breadcrumb';
    $breadcrumbNode = null;

    if (count($breadcrumbs) > 1) {
        $items = [];

        foreach ($breadcrumbs as $index => $crumb) {
            $item = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
            ];

            if ($index < count($breadcrumbs) - 1) {
                $item['item'] = $crumb['url'];
            }

            $items[] = $item;
        }

        $breadcrumbNode = [
            '@type' => 'BreadcrumbList',
            '@id' => $breadcrumbId,
            'itemListElement' => $items,
        ];
    }

    $webPage = array_filter([
        '@type' => $pageSchemaType,
        '@id' => $pageUrl,
        'url' => $pageUrl,
        'name' => $pageTitle,
        'isPartOf' => ['@id' => $homeUrl.'#website'],
        'about' => ['@id' => $homeUrl.'#organization'],
        'primaryImageOfPage' => $primaryImage ? ['@id' => $pageUrl.'#primaryimage'] : null,
        'image' => $primaryImage ? ['@id' => $pageUrl.'#primaryimage'] : null,
        'thumbnailUrl' => $primaryImage,
        'datePublished' => $datePublished,
        'dateModified' => $dateModified,
        'breadcrumb' => $breadcrumbNode ? ['@id' => $breadcrumbId] : null,
        'inLanguage' => 'fa-IR',
        'potentialAction' => [
            '@type' => 'ReadAction',
            'target' => [$pageUrl],
        ],
    ], fn ($value): bool => $value !== null && $value !== '');

    $graph = [$webPage];

    if ($primaryImage) {
        $graph[] = array_filter([
            '@type' => 'ImageObject',
            'inLanguage' => 'fa-IR',
            '@id' => $pageUrl.'#primaryimage',
            'url' => $primaryImage,
            'contentUrl' => $primaryImage,
            'caption' => $primaryImageCaption,
        ], fn ($value): bool => $value !== null && $value !== '');
    }

    if ($breadcrumbNode) {
        $graph[] = $breadcrumbNode;
    }

    $graph[] = [
        '@type' => 'WebSite',
        '@id' => $homeUrl.'#website',
        'url' => $homeUrl,
        'name' => $siteName,
        'description' => setting('site_description', ''),
        'publisher' => ['@id' => $homeUrl.'#organization'],
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => search_url().'?q={search_term_string}',
            ],
            'query-input' => [
                '@type' => 'PropertyValueSpecification',
                'valueRequired' => true,
                'valueName' => 'search_term_string',
            ],
        ],
        'inLanguage' => 'fa-IR',
    ];

    $logoObject = [
        '@type' => 'ImageObject',
        'inLanguage' => 'fa-IR',
        '@id' => $homeUrl.'#/schema/logo/image/',
        'url' => $logoUrl,
        'contentUrl' => $logoUrl,
        'caption' => $siteName,
    ];

    $graph[] = array_filter([
        '@type' => ['Organization', 'LocalBusiness'],
        '@id' => $homeUrl.'#organization',
        'name' => $siteName,
        'url' => $homeUrl,
        'logo' => $logoObject,
        'image' => ['@id' => $logoObject['@id']],
        'telephone' => setting('phone') ?: setting('mobile'),
        'email' => setting('email'),
        'address' => filled(setting('address')) ? [
            '@type' => 'PostalAddress',
            'streetAddress' => setting('address'),
            'addressLocality' => 'تهران',
            'addressCountry' => 'IR',
        ] : null,
    ], fn ($value): bool => $value !== null && $value !== '');

    if ($productFaqs !== []) {
        $graph[] = [
            '@type' => 'FAQPage',
            '@id' => $pageUrl.'#faq',
            'mainEntity' => array_map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer'],
                ],
            ], $productFaqs),
        ];
    }

    if ($entitySchema) {
        $graph[] = $entitySchema;
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => $graph,
    ];
@endphp
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
