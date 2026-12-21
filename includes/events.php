<?php
/*
============================================
DOKO INA MAFITA
Events shown on the home page (index.php).

HOW TO ADD A NEW EVENT
1. Copy the whole [ ... ] block inside getEvents() and change the text.
   Newest event first.
2. Put the photos in assets/images/events/<folder>/  (jpg, jpeg, png or webp).
   Name them 01.jpg, 02.jpg, 03.jpg ... so they appear in that order.
   The first photo is also the cover picture of the card.
3. Optional: 'samples' shows more photos in a grid below the slider
   (for example the roads). Put them in their own folder.
============================================
*/

function getEvents()
{
    return [

        // ------------------------------------------------------------
        // 15 DEC 2026 - Award of appreciation to the Governor
        // ------------------------------------------------------------
        [
            'slug'     => 'governor-roads-award',
            'folder'   => 'assets/images/events/governor-roads-award',

            'date'     => ['en' => '15 DEC 2026', 'ha' => '15 DEC 2026'],
            'category' => ['en' => 'Appreciation, Award', 'ha' => 'Godiya, Lambar Yabo'],

            'title' => [
                'en' => 'Thank You, Danmodi: Honouring Governor Namadi for the New Roads in Our Town',
                'ha' => 'Mun Gode Danmodi: Karrama Gwamna Namadi Bisa Sabbin Titunan Garinmu',
            ],

            'excerpt' => [
                'en' => 'When the Governor came to inspect the road works in our town, Doko Ina Mafita honoured him with an award of appreciation, right at the roadside.',
                'ha' => 'Lokacin da Gwamna ya zo duba aikin titunan garinmu, ƙungiyar Doko Ina Mafita ta karrama shi da lambar yabo, a bakin titi.',
            ],

            // Short slogans shown as small tags (kept in English for both languages)
            'slogans' => ['Danmodi Again', 'Continue Danmodi'],

            'support' => [
                'en' => 'Thank you, Governor. We are with you.',
                'ha' => 'Mun gode, Mai Girma Gwamna. Muna tare da kai.',
            ],

            'body' => [
                'en' => [
                    'On 15 December 2026, the Governor of Jigawa State, His Excellency Malam Umar A. Namadi, FCA, visited our town to inspect the road works he provided for us, which are being given a new asphalt surface.',
                    'In appreciation of this work, Doko Ina Mafita decided to honour him with an award. There was no hall or formal venue: the presentation was held right at the roadside in our town, and photographs were taken to record the moment.',
                    'The award recognises the new roads being built in our town. For our people, good roads mean easier travel to farms, markets, schools and hospitals.',
                    'Doko Ina Mafita says thank you to Governor Namadi (Danmodi), and we stand with him. Danmodi Again. Continue Danmodi.',
                ],
                'ha' => [
                    'A ranar 15 ga Disamba, 2026, Gwamnan Jihar Jigawa, Mai Girma Malam Umar A. Namadi, FCA, ya kawo ziyara garinmu domin duba aikin tituna da ya bayar, waɗanda ake yi musu kwalta.',
                    'Domin nuna godiya ga wannan aiki, ƙungiyar Doko Ina Mafita ta ga ya dace ta karrama shi da lambar yabo. Ba a yi taro a wani wuri na musamman ba: an gudanar da karramawar ne a bakin titin garinmu, kuma an ɗauki hotuna don tarihi.',
                    'Wannan karramawa tana nuna godiya ga sabbin titunan da ake yi wa garinmu. Ga al\'ummarmu, kyawawan hanyoyi suna sauƙaƙa tafiya zuwa gonaki, kasuwanni, makarantu da asibitoci.',
                    'Ƙungiyar Doko Ina Mafita tana cewa mun gode wa Gwamna Namadi (Danmodi), kuma muna tare da shi. Danmodi Again. Continue Danmodi.',
                ],
            ],

            'facts' => [
                'en' => [
                    ['Date', '15 December 2026'],
                    ['Honouree', 'His Excellency, Malam Umar A. Namadi, FCA, Governor of Jigawa State'],
                    ['Occasion', 'Award of appreciation, presented at the roadside'],
                    ['Reason', 'New roads (asphalt) in our town'],
                ],
                'ha' => [
                    ['Rana', '15 ga Disamba, 2026'],
                    ['Wanda aka karrama', 'Mai Girma Malam Umar A. Namadi, FCA, Gwamnan Jihar Jigawa'],
                    ['Taro', 'Karramawa da lambar yabo a bakin titi'],
                    ['Dalili', 'Sabbin tituna (kwalta) a garinmu'],
                ],
            ],

            // More photos shown in a grid below the slider (the roads)
            'samples' => [
                'folder' => 'assets/images/events/governor-roads-award/roads',
                'title'  => [
                    'en' => 'Samples of the new roads',
                    'ha' => 'Samfurin sabbin hanyoyin',
                ],
            ],
        ],

        // ------------------------------------------------------------
        // 17 DEC 2023 - Recognition ceremony
        // ------------------------------------------------------------
        [
            'slug'     => 'dan-sitta-award',
            'folder'   => 'assets/images/events/dan-sitta-award',

            'date'     => ['en' => '17 DEC 2023', 'ha' => '17 DEC 2023'],
            'category' => ['en' => 'Event, Award', 'ha' => 'Taro, Lambar Yabo'],

            'title' => [
                'en' => 'Honouring Hon. Rabiu Mukhtar Dan Sitta with an Award of Recognition',
                'ha' => 'Karrama Hon. Rabiu Mukhtar Dan Sitta da Lambar Yabo',
            ],

            'excerpt' => [
                'en' => 'A recognition ceremony held by Doko Ina Mafita in appreciation of his support to the youth and the many orphans of our area.',
                'ha' => 'Taron karramawa da ƙungiyar Doko Ina Mafita ta gudanar domin nuna godiya ga taimakonsa ga matasa da marayu masu yawa na yankinmu.',
            ],

            'body' => [
                'en' => [
                    'On 17 December 2023, Doko Ina Mafita held a recognition ceremony to honour Hon. Rabiu Mukhtar Dan Sitta in appreciation of his support to the people of our area.',
                    'The honour recognises what he has done for the young people of our community, and for the many orphans who have benefited from his help.',
                    'At the end of the programme, an award of recognition was presented to him on behalf of the organisation. Photographs of the event can be seen in the gallery on this page.',
                ],
                'ha' => [
                    'A ranar 17 ga Disamba, 2023, ƙungiyar Doko Ina Mafita ta gudanar da taron karramawa domin girmama Hon. Rabiu Mukhtar Dan Sitta bisa taimakon da yake yi wa al\'ummar yankinmu.',
                    'Wannan karramawa ta amince da abin da ya yi wa matasan al\'ummarmu, da kuma marayu masu yawa da suka amfana daga taimakonsa.',
                    'A ƙarshen taron, an ba shi lambar yabo a madadin ƙungiyar. Ana iya ganin hotunan taron a cikin hotunan da ke wannan shafi.',
                ],
            ],

            'facts' => [
                'en' => [
                    ['Date', '17 December 2023'],
                    ['Honouree', 'Hon. Rabiu Mukhtar Dan Sitta'],
                    ['Occasion', 'Recognition ceremony and award'],
                    ['Reason', 'Support to the youth and orphans of our area'],
                ],
                'ha' => [
                    ['Rana', '17 ga Disamba, 2023'],
                    ['Wanda aka karrama', 'Hon. Rabiu Mukhtar Dan Sitta'],
                    ['Taro', 'Taron karramawa da bada lambar yabo'],
                    ['Dalili', 'Taimakon matasa da marayu na yankinmu'],
                ],
            ],
        ],

    ];
}

// Text for the current language (falls back to English)
function eventText($field, $lang)
{
    return $field[$lang] ?? $field['en'];
}

// Words used by the events section
function eventUi($lang)
{
    $ui = [
        'en' => [
            'label'     => 'Latest from Doko',
            'heading'   => 'Events & Honours',
            'read_more' => 'Read More',
            'close'     => 'Close',
            'photos'    => 'Event photos',
            'photo'     => 'Photo',
        ],
        'ha' => [
            'label'     => 'Sabuwa daga Doko',
            'heading'   => 'Taruka da Karramawa',
            'read_more' => 'Karanta Ƙari',
            'close'     => 'Rufe',
            'photos'    => 'Hotunan taron',
            'photo'     => 'Hoto',
        ],
    ];

    return $ui[$lang] ?? $ui['en'];
}

// All photos of a folder, in name order, with a version number so a newly
// uploaded photo shows at once (no old cache).
function eventPhotos($folder)
{
    $root = dirname(__DIR__) . '/';
    $dir  = $root . $folder;

    if (!is_dir($dir)) {
        return [];
    }

    $files = [];
    foreach (scandir($dir) as $file) {
        if (preg_match('/\.(jpe?g|png|webp)$/i', $file)) {
            $files[] = $file;
        }
    }
    natcasesort($files);

    $photos = [];
    foreach ($files as $file) {
        $path     = $folder . '/' . $file;
        $photos[] = $path . '?v=' . filemtime($root . $path);
    }

    return $photos;
}