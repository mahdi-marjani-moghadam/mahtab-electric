@php
    $siteName = setting('site_name', 'الکترومهتاب');
    $homeUrl = home_url();
    $logoUrl = media_url('2025/01/لوگو-الکترومهتاب.webp');

    $graph = [];

    $graph[] = [
        '@type' => 'WebSite',
        '@id' => $homeUrl.'#website',
        'url' => $homeUrl,
        'name' => $siteName,
        'inLanguage' => 'fa-IR',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => search_url().'?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];

    $organization = array_filter([
        '@type' => ['Organization', 'LocalBusiness'],
        '@id' => $homeUrl.'#organization',
        'name' => $siteName,
        'url' => $homeUrl,
        'logo' => $logoUrl,
        'image' => $logoUrl,
        'telephone' => setting('phone') ?: setting('mobile'),
        'email' => setting('email'),
        'address' => filled(setting('address')) ? [
            '@type' => 'PostalAddress',
            'streetAddress' => setting('address'),
            'addressLocality' => 'تهران',
            'addressCountry' => 'IR',
        ] : null,
    ], fn ($value): bool => $value !== null && $value !== '');

    $graph[] = $organization;

    $breadcrumbs = [];
    $seoPage = $seoPage ?? null;

    if ($seoPage === 'product' && isset($product)) {
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => 'فروشگاه', 'url' => shop_url()];

        if ($primaryCategory = $product->primaryCategory()) {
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

        $description = trim(strip_tags((string) ($product->meta_description ?: $product->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->body), 300))));

        $graph[] = array_filter([
            '@type' => 'Product',
            '@id' => content_url($product->slug).'#product',
            'name' => $product->title,
            'description' => $description,
            'image' => $images ?: null,
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->title] : null,
            'category' => $product->primaryCategory()?->title,
            'url' => content_url($product->slug),
        ], fn ($value): bool => $value !== null && $value !== '' && $value !== []);
    } elseif ($seoPage === 'category' && isset($category)) {
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => 'فروشگاه', 'url' => shop_url()];

        if ($category->parent) {
            $breadcrumbs[] = ['name' => $category->parent->title, 'url' => content_url($category->parent->slug)];
        }

        $breadcrumbs[] = ['name' => $category->title, 'url' => content_url($category->slug)];
    } elseif ($seoPage === 'post' && isset($post)) {
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];

        if ($post->category) {
            $breadcrumbs[] = ['name' => $post->category->title, 'url' => content_url($post->category->slug)];
        }

        $breadcrumbs[] = ['name' => $post->title, 'url' => content_url($post->slug)];

        $description = trim(strip_tags((string) ($post->meta_description ?: $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->body), 300))));

        $graph[] = array_filter([
            '@type' => ['Article', 'BlogPosting'],
            '@id' => content_url($post->slug).'#article',
            'headline' => $post->title,
            'description' => $description,
            'image' => $post->image ? [media_url($post->image)] : null,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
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
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => $postCategory->title, 'url' => content_url($postCategory->slug)];
    } elseif ($seoPage === 'page' && isset($page)) {
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => $page->title, 'url' => content_url($page->slug)];
    } elseif ($seoPage === 'brand' && isset($brand)) {
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => 'برند '.$brand->title, 'url' => brand_url($brand->slug)];
    } elseif ($seoPage === 'shop') {
        $breadcrumbs[] = ['name' => 'خانه', 'url' => home_url()];
        $breadcrumbs[] = ['name' => 'فروشگاه', 'url' => shop_url()];
    }

    if (count($breadcrumbs) > 1) {
        $items = [];

        foreach ($breadcrumbs as $index => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ];
        }

        $graph[] = [
            '@type' => 'BreadcrumbList',
            '@id' => ($canonical ?? url()->current()).'#breadcrumb',
            'itemListElement' => $items,
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
