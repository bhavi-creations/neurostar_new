<?php
/**
 * seo_head.php
 * Prints one title, one description, the canonical address, sharing tags and schema for the page.
 * Include it once inside <head>, in place of the old <title> line.
 *
 * Article page (fullblog.php) only: before the shared header is included, set
 *   $seo_blog = ['title' => ..., 'desc' => ..., 'image' => ..., 'date' => 'YYYY-MM-DD'];
 * from the values fullblog.php already reads. The present 8 articles also work without it.
 */
(function ($blog) {
    $base = 'https://neurostarhospital.com/';
    $data = require __DIR__ . '/seo_data.php';
    $file = basename($_SERVER['SCRIPT_NAME']);
    if (strtolower($file) === 'home.php') {
        $file = 'index.php';
    }
    $name = 'Neurostar Multi Speciality Hospital';
    $logo = $base . 'assets/img/111_11.png';
    $photo = $base . 'assets/img/neurostar-hospital-new.png';
    $hid = $base . '#hospital';
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };

    $page = $data['pages'][$file] ?? null;
    $title = $page['title'] ?? $name . ', Kakinada';
    $desc = $page['desc'] ?? '';
    $url = $base . ($file === 'index.php' ? '' : $file);
    $image = $photo;
    $type = 'website';
    $article = null;

    if ($file === 'fullblog.php') {
        $slug = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
        $known = $data['blogs'][$slug] ?? [];
        $blog = is_array($blog) ? array_filter($blog) : [];
        $article = [
            'title' => $known['title'] ?? $blog['title'] ?? $name,
            'desc' => $known['desc'] ?? $blog['desc'] ?? '',
            'image' => $known['image'] ?? $blog['image'] ?? '',
            'date' => ($known['date'] ?? '') ?: ($blog['date'] ?? ''),
        ];
        $title = $article['title'];
        $desc = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($article['desc']), ENT_QUOTES, 'UTF-8')));
        if (mb_strlen($desc, 'UTF-8') > 155) {
            $desc = preg_replace('/\s+\S*$/u', '', mb_substr($desc, 0, 152, 'UTF-8')) . '...';
        }
        $url = $base . 'fullblog.php?id=' . rawurlencode($slug);
        if ($article['image'] !== '') {
            $image = $base . 'admin/uploads/photos/' . rawurlencode(basename($article['image']));
        }
        $type = 'article';
    }

    echo '<title>' . $e($title) . "</title>\n";
    if ($desc !== '') {
        echo '<meta name="description" content="' . $e($desc) . "\">\n";
    }
    echo '<link rel="canonical" href="' . $e($url) . "\">\n";
    echo '<link rel="icon" type="image/png" href="/assets/img/favicon.png">' . "\n";
    foreach (['og:type' => $type, 'og:site_name' => $name, 'og:locale' => 'en_IN', 'og:title' => $title,
              'og:description' => $desc, 'og:url' => $url, 'og:image' => $image] as $k => $v) {
        if ($v !== '') {
            echo '<meta property="' . $k . '" content="' . $e($v) . "\">\n";
        }
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

    $address = [
        '@type' => 'PostalAddress',
        'streetAddress' => '67-19-1, opposite Ashram School, Nagamalli Thota',
        'addressLocality' => 'Kakinada',
        'addressRegion' => 'Andhra Pradesh',
        'postalCode' => '533003',
        'addressCountry' => 'IN',
    ];
    $graph = [];
    $graph[] = [
        '@type' => 'Hospital',
        '@id' => $hid,
        'name' => $name,
        'alternateName' => ['Neurostar Hospital', 'న్యూరోస్టార్ మల్టీ స్పెషాలిటీ హాస్పిటల్'],
        'url' => $base,
        'logo' => $logo,
        'image' => $photo,
        'telephone' => '+919121476777',
        'address' => $address,
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => 16.9864821, 'longitude' => 82.2398183],
        'hasMap' => 'https://www.google.com/maps?cid=706015184884681270',
        'openingHoursSpecification' => [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            'opens' => '00:00',
            'closes' => '23:59',
        ],
        'medicalSpecialty' => ['Neurologic', 'Cardiovascular', 'Surgical', 'Emergency', 'Musculoskeletal', 'Gynecologic', 'Pediatric', 'Psychiatric'],
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'telephone' => '+919121476777',
            'contactType' => 'emergency and appointments',
            'areaServed' => 'IN',
            'availableLanguage' => ['Telugu', 'English'],
        ],
        'sameAs' => [
            'https://www.facebook.com/NeurostarMultiSpecialityHospital/',
            'https://www.instagram.com/neurostar_multispeciality_/',
            'https://www.youtube.com/@neurostarkakinada2455',
        ],
    ];
    $graph[] = ['@type' => 'WebSite', '@id' => $base . '#website', 'url' => $base, 'name' => $name, 'publisher' => ['@id' => $hid]];

    $crumbs = [['Home', $base]];
    $special = !empty($page['specialty']);
    if ($article) {
        $crumbs[] = ['Blogs', $base . 'blogs.php'];
        $crumbs[] = [$title, $url];
    } elseif ($page && $page['crumb'] !== '') {
        if ($special) {
            $crumbs[] = ['Specialities', $base . 'specilities.php'];
        }
        $crumbs[] = [$page['crumb'], $url];
    }
    if (count($crumbs) > 1) {
        $items = [];
        foreach ($crumbs as $i => $c) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]];
        }
        $graph[] = ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items];
    }

    if ($article) {
        $post = [
            '@type' => 'BlogPosting',
            '@id' => $url . '#article',
            'headline' => $title,
            'description' => $desc,
            'image' => $image,
            'inLanguage' => ['en-IN', 'te-IN'],
            'mainEntityOfPage' => $url,
            'author' => ['@id' => $hid],
            'publisher' => ['@id' => $hid],
        ];
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $article['date'], $m)) {
            $post['datePublished'] = $m[0];
        }
        $graph[] = $post;
    } elseif ($page) {
        $kinds = ['aboutus.php' => 'AboutPage', 'contactus.php' => 'ContactPage', 'specilities.php' => 'CollectionPage', 'blogs.php' => 'CollectionPage'];
        $web = [
            '@type' => $special ? 'MedicalWebPage' : ($kinds[$file] ?? 'WebPage'),
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
            'inLanguage' => 'en-IN',
            'isPartOf' => ['@id' => $base . '#website'],
            'about' => ['@id' => $special ? $url . '#department' : $hid],
        ];
        if (!empty($page['sources'])) {
            $web['citation'] = array_column($page['sources'], 1);
        }
        $graph[] = $web;
        if ($special) {
            $graph[] = [
                '@type' => 'MedicalClinic',
                '@id' => $url . '#department',
                'name' => $page['crumb'] . ', ' . $name,
                'url' => $url,
                'image' => $photo,
                'telephone' => '+919121476777',
                'address' => $address,
                'medicalSpecialty' => $page['specialty'],
                'parentOrganization' => ['@id' => $hid],
            ];
        }
        if ($file === 'doctors.php') {
            foreach ($data['doctors'] as $d) {
                $person = [
                    '@type' => 'Person',
                    'name' => $d[0],
                    'jobTitle' => $d[1],
                    'hasCredential' => ['@type' => 'EducationalOccupationalCredential', 'credentialCategory' => 'degree', 'name' => $d[2]],
                    'worksFor' => ['@id' => $hid],
                ];
                if ($d[3] !== '') {
                    $person['image'] = $base . 'assets/img/' . $d[3];
                }
                $graph[] = $person;
            }
        }
        if (!empty($page['faqs'])) {
            $qs = [];
            foreach ($page['faqs'] as $f) {
                $qs[] = ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]];
            }
            $graph[] = ['@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $qs];
        }
    }
    echo '<script type="application/ld+json">'
        . json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)
        . "</script>\n";
})($seo_blog ?? null);
