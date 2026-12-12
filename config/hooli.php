<?php

return [
    // Where people write to us: the footer, the FAQ and the structured data name it.
    'contact' => env('HOOLI_CONTACT', 'hello@gethooli.app'),

    // Where to get the app, for the home page's store badges.
    'stores' => [
        'android' => env('HOOLI_PLAY_URL', 'https://play.google.com/store/apps/details?id=dev.independence.hooli'),
        'ios' => env('HOOLI_APP_STORE_URL', 'https://apps.apple.com/us/app/hooli-hormone-scanner/id6828442716'),
    ],

    // Hooli's accounts, in the order the footer shows them. One without an address is left out of the footer and of
    // what search engines are told (sameAs).
    'socials' => [
        'facebook' => env('HOOLI_FACEBOOK_URL', 'https://www.facebook.com/hooli.scanner/'),
        'instagram' => env('HOOLI_INSTAGRAM_URL', 'https://www.instagram.com/hooli_app/'),
        'youtube' => env('HOOLI_YOUTUBE_URL', 'https://www.youtube.com/@hooli_app'),
        'tiktok' => env('HOOLI_TIKTOK_URL', 'https://www.tiktok.com/@hooli.app'),
    ],

    // The site's languages, by the prefix of their URLs: English has none (/), French is /fr. Each language names
    // itself, and gives its own words for the addresses of the guides, the privacy policy and each kind of topic.
    'locales' => [
        'en' => [
            'name' => 'English', 'guides' => 'guides', 'privacy' => 'privacy', 'og' => 'en_GB',
            'kinds' => ['ingredients' => 'ingredients', 'medicines' => 'medicines', 'conditions' => 'conditions'],
        ],
        'fr' => [
            'name' => 'Français', 'guides' => 'guides', 'privacy' => 'confidentialite', 'og' => 'fr_FR',
            'kinds' => ['ingredients' => 'ingredients', 'medicines' => 'medicaments', 'conditions' => 'sante'],
        ],
    ],

    // Addresses the site no longer has. The Estonian guides went when Estonian left the site, but the app still opens
    // /et/juhendid/{slug}: each old slug goes to the guide's English page, by the guide's key.
    'retired' => [
        'et_guides' => [
            'hormoonhairijad' => 'endocrine-disruptors',
            'progestiinid-meningeoom' => 'progestins-meningioma',
            'kosmeetika-koostisosad-hormoonid' => 'cosmetic-ingredients',
        ],
    ],

    // The guides, in the order the site lists them. Each is written once per language, in
    // resources/guides/{locale}/{key}.md.
    'guides' => ['endocrine-disruptors', 'progestins-meningioma', 'cosmetic-ingredients'],

    // Guides a topic takes the place of, by the guide's key: the topic, as kind/key. Each language goes by itself: once
    // the topic is out in it, its guide leaves the lists, and the guide's address leads to the topic for good. Until
    // then the guide stays as it is, whatever the other languages do.
    'replaced_guides' => ['progestins-meningioma' => 'medicines/meningioma-pill-list'],

    // The topics: a page per ingredient, medicine or condition, by kind, in the order the site lists them. Each is
    // written once per language, in {topics_path}/{locale}/{kind}/{key}.md, and stays a draft until its front matter
    // says `live: true`. Drafts answer 404 and are linked from nowhere, except where HOOLI_SHOW_DRAFTS is true: on
    // the machine they are read on before they go live. No other setting shows them, so none does by mistake.
    'topics' => [
        'ingredients' => [
            'phthalates', 'pfas', 'parabens', 'bpa', 'sunscreen-filters', 'oxybenzone', 'homosalate', 'octocrylene',
            'octinoxate', '4-mbc', 'triclosan', 'bha', 'siloxanes', 'lilial', 'resorcinol', 'nonylphenol', 'retinol',
        ],
        'conditions' => ['pcos', 'meningioma', 'endometriosis', 'thyroid', 'pregnancy', 'menopause'],
        'medicines' => [
            'meningioma-pill-list', 'depo-provera', 'desogestrel', 'androcur', 'lutenyl', 'luteran', 'visanne', 'combined-pill',
            'levothyroxine',
        ],
    ],
    'topics_path' => resource_path('topics'),
    'show_drafts' => filter_var(env('HOOLI_SHOW_DRAFTS', false), FILTER_VALIDATE_BOOL),

    // What the app's Discover shows, from /api/v1/discover: short reads, in the order it lists them, each in a folder of
    // articles_path with its words in every language the app speaks, and in Estonian, which its older versions still ask for. The tips and the week's checks sit beside them.
    'app_locales' => ['en', 'fr', 'ru', 'et'],
    'articles' => [
        'lotion', 'ketchup', 'plastic', 'thyroid-tablet', 'parfum', 'smoothie', 'receipts', 'sunscreen', 'pan', 'tap-water',
    ],
    'articles_path' => resource_path('discover/articles'),

    // Whether the app's API may ask Claude to read the photo of a product. Off, the photos are refused, and the app
    // reads labels on the phone and sends us their text.
    'ai' => env('HOOLI_AI', false),

    // The Claude models that read photos: a fast, low-cost one for every photo, and a stronger one for a photo the
    // first can't make out. The same retry model as the first, or none, skips the retry.
    'models' => [
        'label' => env('HOOLI_LABEL_MODEL', 'claude-haiku-5-5'),
        'retry' => env('HOOLI_RETRY_MODEL', 'claude-sonnet-5-5'),
    ],

    // The markets Hooli imports products for, by their ISO 3166-1 codes in lower case: every week, the products the
    // open databases say are sold there.
    'countries' => explode(',', env('HOOLI_COUNTRIES', 'ee')),

    // What a product is, for the app's API: its kind, and its category, within which the app offers better swaps.
    'kinds' => ['cosmetic', 'food', 'household', 'medicine', 'other'],
    'categories' => [
        'face-care', 'body-care', 'hair-care', 'sun-care', 'deodorant', 'oral-care', 'makeup', 'intimate-care',
        'baby-care', 'fragrance', 'dairy', 'meat-fish', 'bread-cereals', 'fruit-veg', 'snacks-sweets', 'ready-meals',
        'sauces-spreads', 'baby-food', 'food', 'drink', 'supplement', 'cleaning', 'laundry', 'kitchenware', 'medicine',
        'other',
    ],
    // The aisles of food, whose swaps go the richest in fibre first. Food is what fits none of the others.
    'food_categories' => [
        'dairy', 'meat-fish', 'bread-cereals', 'fruit-veg', 'snacks-sweets', 'ready-meals', 'sauces-spreads', 'baby-food',
        'food',
    ],

    // Changes to EU rules, which the app checks the user's products against. Substances go by the ids the app knows
    // them by; the words are in the app's languages.
    'updates' => [
        [
            'id' => 'vitamin-a-limits',
            'date' => '2024-04-03',
            'substances' => ['vitamin-a'],
            'title' => [
                'en' => 'Lower limits for vitamin A in cosmetics',
                'fr' => 'Vitamine A : des limites plus basses dans les cosmétiques',
                'et' => 'A-vitamiinile kosmeetikas madalamad piirnormid',
                'ru' => 'Более низкие нормы витамина A в косметике',
            ],
            'body' => [
                'en' => 'The EU has set lower limits for vitamin A (retinol and its esters) in cosmetics, especially in body lotions.',
                'fr' => 'L’UE a fixé des limites plus basses pour la vitamine A (le rétinol et ses esters) dans les cosmétiques, surtout dans les laits pour le corps.',
                'et' => 'EL on kehtestanud kosmeetikas A-vitamiinile (retinoolile ja selle estritele) madalamad piirnormid, eriti ihupiimades.',
                'ru' => 'ЕС установил более низкие нормы содержания витамина A (ретинола и его эфиров) в косметике, особенно в лосьонах для тела.',
            ],
            'source' => 'Commission Regulation (EU) 2024/996',
        ],
    ],
];
