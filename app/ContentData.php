<?php
declare(strict_types=1);

namespace App;

/**
 * Editable portal content for Home features, News, Wiki guides, Downloads, and Donate tiers.
 */
final class ContentData
{
    public static function features(): array
    {
        return [
            [
                'badge' => 'Rates & Progression',
                'title' => 'Balanced 10x / 10x Mid-Rate',
                'desc'  => 'Smooth leveling curve designed for solo adventurers and party grinds, paired with boosted 5x Equipment and 10x Card drops.',
                'tone'  => 'amber',
                'icon'  => 'spark',
            ],
            [
                'badge' => 'Episode 19+',
                'title' => 'Modern Renewal Mechanics',
                'desc'  => '4th Job classes, Trait Statuses (POW/STA/WIS/SPL/CON/CRT), Enchant Grade, and latest official instances ready to explore.',
                'tone'  => 'cyan',
                'icon'  => 'compass',
            ],
            [
                'badge' => 'Fair Play',
                'title' => 'Protected & Transparent Economy',
                'desc'  => 'Live WhoSell market indexing, full server logging, and clean anti-bot safeguards to keep Zeny and MVP hunting rewarding.',
                'tone'  => 'rose',
                'icon'  => 'shield',
            ],
            [
                'badge' => 'Quality of Life',
                'title' => 'Player-First Control Panel',
                'desc'  => 'Instant web registration, live server status checks, character position reset, and searchable Item/Monster databases.',
                'tone'  => 'orange',
                'icon'  => 'crown',
            ],
        ];
    }

    public static function news(): array
    {
        return [
            [
                'tag'   => 'Launch',
                'date'  => '2026-11-28',
                'title' => SITE_NAME . ' Web Portal & Control Panel Live',
                'body'  => 'Register your game account, track live server population, browse active player vendings in WhoSell, and inspect full Renewal Item & Monster stats.',
            ],
            [
                'tag'   => 'Rates',
                'date'  => '2026-11-25',
                'title' => 'Server Rates & Renewal Configuration',
                'body'  => 'Base & Job EXP are set to 10x with 5x Equipment drops and 10x Card drops (1x MVP Card). Join our Discord for WoE & Event schedules.',
            ],
            [
                'tag'   => 'Event',
                'date'  => '2026-11-20',
                'title' => 'Weekend Hunting & MVP Challenge',
                'body'  => 'Form a party and climb the Level, Guild, and MVP leaderboards. Top guilds earn War of Emperium castle recognition directly on the portal.',
            ],
        ];
    }

    public static function wikiSections(): array
    {
        return [
            [
                'id'      => 'server-info',
                'title'   => 'Server Information & Rates',
                'summary' => 'Core configuration synced with ' . SITE_NAME . ' emulator settings.',
                'rows'    => [
                    ['Episode / Mode', SITE_EPISODE],
                    ['Base & Job EXP', RATES_DETAIL['base_exp'] . ' / ' . RATES_DETAIL['job_exp']],
                    ['Common / Heal / Usable Drops', RATES_DETAIL['common']],
                    ['Equipment Drops', RATES_DETAIL['equip']],
                    ['Normal Card Drops', RATES_DETAIL['card']],
                    ['MVP Card Drops', RATES_DETAIL['mvp_card']],
                    ['Server Timezone', 'UTC+7 (Asia/Bangkok)'],
                ],
            ],
            [
                'id'      => 'commands',
                'title'   => 'Useful Player Commands',
                'summary' => 'Essential @commands available in-game (subject to your group permissions).',
                'rows'    => [
                    ['@rates', 'Display current server EXP and drop rates'],
                    ['@commands', 'List all player commands available to your account'],
                    ['@mi / @mobinfo <name|id>', 'Check monster HP, element, race, and drop rates'],
                    ['@ii / @iteminfo <name|id>', 'Check item stats, weight, and NPC buy/sell value'],
                    ['@whodrops <item>', 'Find which monsters drop a specific item'],
                    ['@autotrade / @at', 'Keep your vending shop open while offline'],
                    ['@refresh', 'Synchronize character position and visual state with client'],
                ],
            ],
            [
                'id'      => 'rules',
                'title'   => 'Community & Fair-Play Rules',
                'summary' => 'Keep ' . SITE_NAME . ' welcoming and competitive for everyone.',
                'rows'    => [
                    ['No Bots / Macros', 'Automated farming, pixel bots, or unattended macro scripts are strictly prohibited.'],
                    ['No RMT', 'Real-money trading of accounts, Zeny, or items outside official channels results in permanent bans.'],
                    ['Respectful Conduct', 'No harassment, hate speech, or impersonating Staff/GM members.'],
                    ['Bug Reporting', 'Exploiting bugs instead of reporting them to Staff will lead to item/account rollback.'],
                ],
            ],
        ];
    }

    public static function donatePackages(): array
    {
        return [
            [
                'id'      => 1,
                'name'    => 'Regular',
                'badge'   => 'Regular',
                'price'   => 5.00,
                'popular' => false,
                'rewards' => [
                    ['item_id' => 7179, 'label' => 'Donation Points', 'qty' => '+5'],
                ],
            ],
            [
                'id'      => 2,
                'name'    => 'Rare',
                'badge'   => 'Best Seller',
                'price'   => 15.00,
                'popular' => false,
                'rewards' => [
                    ['item_id' => 7179, 'label' => 'Donation Points', 'qty' => '+15'],
                    ['item_id' => 674,  'label' => 'Extra Donation',  'qty' => '+1'],
                ],
            ],
            [
                'id'      => 3,
                'name'    => 'Special',
                'badge'   => 'Best Seller',
                'price'   => 25.00,
                'popular' => true,
                'rewards' => [
                    ['item_id' => 7179, 'label' => 'Donation Points', 'qty' => '+25'],
                    ['item_id' => 674,  'label' => 'Extra Donation',  'qty' => '+2'],
                    ['item_id' => 7539, 'label' => 'Wish Coin',       'qty' => '+1'],
                ],
            ],
            [
                'id'      => 4,
                'name'    => 'Deluxe',
                'badge'   => 'Best Seller',
                'price'   => 50.00,
                'popular' => true,
                'rewards' => [
                    ['item_id' => 7179, 'label' => 'Donation Points', 'qty' => '+50'],
                    ['item_id' => 674,  'label' => 'Extra Donation',  'qty' => '+5'],
                    ['item_id' => 7539, 'label' => 'Wish Coin',       'qty' => '+3'],
                ],
            ],
            [
                'id'      => 5,
                'name'    => 'Epic Donation',
                'badge'   => 'Best Seller',
                'price'   => 80.00,
                'popular' => false,
                'rewards' => [
                    ['item_id' => 7179, 'label' => 'Donation Points', 'qty' => '+80'],
                    ['item_id' => 674,  'label' => 'Extra Donation',  'qty' => '+8'],
                    ['item_id' => 7539, 'label' => 'Wish Coin',       'qty' => '+6'],
                ],
            ],
            [
                'id'      => 6,
                'name'    => 'Legendary',
                'badge'   => 'Regular',
                'price'   => 120.00,
                'popular' => false,
                'rewards' => [
                    ['item_id' => 7179, 'label' => 'Donation Points', 'qty' => '+120'],
                    ['item_id' => 674,  'label' => 'Extra Donation',  'qty' => '+12'],
                    ['item_id' => 7539, 'label' => 'Wish Coin',       'qty' => '+10'],
                ],
            ],
        ];
    }

    public static function wikiCategories(): array
    {
        return [
            [
                'category' => 'General',
                'items'    => [
                    ['slug' => 'server-info',     'icon' => 'ℹ️',  'title' => 'Server Information'],
                    ['slug' => 'beginners-guide', 'icon' => '🔰',  'title' => 'Beginners Guide'],
                    ['slug' => 'commands',        'icon' => '⌨️',  'title' => 'Commands & Shortcuts'],
                    ['slug' => 'currencies',      'icon' => '💎',  'title' => 'Currencies & Cash'],
                    ['slug' => 'troubleshooting', 'icon' => '🛠️', 'title' => 'Troubleshooting & GRF'],
                    ['slug' => 'rules',           'icon' => '🛡️', 'title' => 'Rules & Fair Play'],
                ],
            ],
            [
                'category' => 'Systems',
                'items'    => [
                    ['slug' => 'pokemon-season',    'icon' => '🌟', 'title' => 'Pokemon Season'],
                    ['slug' => 'battle-pass',       'icon' => '🎟️', 'title' => 'Battle Pass'],
                    ['slug' => 'pet-evolution',     'icon' => '🐾', 'title' => 'Pet Evolution System'],
                    ['slug' => 'woe-guilds',        'icon' => '🏰', 'title' => 'Guilds & War of Emperium'],
                    ['slug' => 'pvp-battlegrounds', 'icon' => '⚔️', 'title' => 'PvP & Battlegrounds'],
                ],
            ],
            [
                'category' => 'Custom NPCs',
                'items'    => [
                    ['slug' => 'card-recycler',    'icon' => '🃏',  'title' => 'Card Recycler'],
                    ['slug' => 'monster-hunter',   'icon' => '🏹',  'title' => 'Monster Hunter'],
                    ['slug' => 'multi-refiner',    'icon' => '🔨',  'title' => 'Multi Refiner & Remover'],
                    ['slug' => 'enchanter',        'icon' => '🧙‍♂️', 'title' => 'Enchanter & Socket Enchant'],
                    ['slug' => 'costumes-stylist', 'icon' => '✨',  'title' => 'Costume Quests & Stylist'],
                ],
            ],
        ];
    }

    public static function wikiArticle(string $slug): array
    {
        $updated = 'December 2026';

        $articles = [
            'summary' => [
                'slug'     => 'summary',
                'icon'     => '💡',
                'title'    => 'Summary',
                'category' => 'Overview',
                'updated'  => $updated,
                'subtitle' => 'Welcome to the official ' . SITE_NAME . ' Knowledge Base — explore rates, seasonal events, progression systems, and Custom NPC guides.',
                'blocks'   => [
                    [
                        'type'   => 'season_banner',
                        'badge'  => '🌟 Monthly Season Highlight',
                        'title'  => 'Pokemon Season — Catch Them All!',
                        'desc'   => 'Complete Professor Oak\'s Pokédex, explore Viridian City, level your Battle Pass, and earn season-exclusive costumes until December 14, 2026.',
                        'image'  => 'assets/img/season-banner.jpg',
                        'href'   => 'wiki?doc=pokemon-season',
                    ],
                    [
                        'type'    => 'cards_grid',
                        'heading' => SITE_NAME . ' Info',
                        'cols'    => 3,
                        'cards'   => [
                            [
                                'badge' => 'Rates & Limits',
                                'icon'  => 'ℹ️',
                                'title' => 'Server Information',
                                'desc'  => 'EXP ' . RATES_DETAIL['base_exp'] . ' / Drops ' . RATES_DETAIL['common'] . ' · ' . SITE_EPISODE . ' · Refine rates & card drop table.',
                                'doc'   => 'server-info',
                            ],
                            [
                                'badge' => 'New Adventurers',
                                'icon'  => '🔰',
                                'title' => 'Beginners Guide',
                                'desc'  => 'Start strong in Prontera, grab starter supplies, learn warp shortcuts, and plan your leveling path.',
                                'doc'   => 'beginners-guide',
                            ],
                            [
                                'badge' => 'In-Game QoL',
                                'icon'  => '⌨️',
                                'title' => 'Player Commands',
                                'desc'  => 'Master @mi, @whodrops, @autotrade, @lgp, and shortcut commands available to every account.',
                                'doc'   => 'commands',
                            ],
                        ],
                    ],
                    [
                        'type'    => 'link_pills',
                        'heading' => SITE_NAME . ' Systems & Features',
                        'sub'     => 'Jump directly into any major gameplay system active on ' . SITE_NAME . '.',
                        'items'   => [
                            ['icon' => '🌟', 'label' => 'Pokemon Season',          'doc' => 'pokemon-season'],
                            ['icon' => '🎟️', 'label' => 'Battle Pass (Season 01)', 'doc' => 'battle-pass'],
                            ['icon' => '🐾', 'label' => 'Pet Evolution System',    'doc' => 'pet-evolution'],
                            ['icon' => '🏰', 'label' => 'War of Emperium',         'doc' => 'woe-guilds'],
                            ['icon' => '⚔️', 'label' => 'PvP & Battlegrounds',     'doc' => 'pvp-battlegrounds'],
                            ['icon' => '💎', 'label' => 'Currencies & Cash',       'doc' => 'currencies'],
                            ['icon' => '🛠️', 'label' => 'Troubleshooting & GRF',  'doc' => 'troubleshooting'],
                            ['icon' => '🛡️', 'label' => 'Rules & Fair Play',      'doc' => 'rules'],
                        ],
                    ],
                    [
                        'type'    => 'link_pills',
                        'heading' => SITE_NAME . ' Main City NPCs',
                        'sub'     => 'Essential quality-of-life and crafting NPCs stationed around Prontera.',
                        'items'   => [
                            ['icon' => '🃏',  'label' => 'Card Recycler',            'doc' => 'card-recycler'],
                            ['icon' => '🏹',  'label' => 'Monster Hunter Board',     'doc' => 'monster-hunter'],
                            ['icon' => '🔨',  'label' => 'Multi Refiner & Remover',  'doc' => 'multi-refiner'],
                            ['icon' => '🧙‍♂️', 'label' => 'Enchanter & Sockets',      'doc' => 'enchanter'],
                            ['icon' => '✨',  'label' => 'Costume Quests & Stylist', 'doc' => 'costumes-stylist'],
                        ],
                    ],
                    [
                        'type'    => 'cta',
                        'title'   => '🔍 Want more info or game files?',
                        'desc'    => 'Download the latest full client & patcher, inspect live drops in the Database, or check top guilds & players on Rankings.',
                        'buttons' => [
                            ['label' => 'Downloads & Client', 'href' => 'downloads', 'primary' => true],
                            ['label' => 'Item & Mob Database', 'href' => 'database', 'primary' => false],
                            ['label' => 'Server Rankings', 'href' => 'rankings', 'primary' => false],
                        ],
                    ],
                ],
            ],

            'server-info' => [
                'slug'     => 'server-info',
                'icon'     => 'ℹ️',
                'title'    => 'Server Information',
                'category' => 'General',
                'updated'  => $updated,
                'subtitle' => 'Core emulator configuration, experience multipliers, drop tables, and refinement probabilities on ' . SITE_NAME . '.',
                'blocks'   => [
                    [
                        'type'    => 'table',
                        'heading' => 'Core Rates & Server Specs',
                        'headers' => ['Setting', 'Value', 'Notes'],
                        'rows'    => [
                            ['Episode / Mode', ['pill' => SITE_EPISODE, 'tone' => 'blue'], 'Progressive Renewal & balanced Pre-Renewal / classic dungeon feel'],
                            ['Base & Job EXP', ['code' => RATES_DETAIL['base_exp'] . ' / ' . RATES_DETAIL['job_exp']], 'Boosted further during Weekend Events & Battle Manual'],
                            ['Max Base / Job Level', ['code' => '250 / 50 (or 4th Job Track)'], 'Matches live rAthena server configuration'],
                            ['Common / Heal / Usable Drops', ['code' => RATES_DETAIL['common']], 'Balanced economy without market flooding'],
                            ['Equipment Drops', ['code' => RATES_DETAIL['equip']], 'Includes slotted dungeon & MVP weapons/armors'],
                            ['Normal Card Drops', ['code' => RATES_DETAIL['card']], 'All standard monster cards'],
                            ['MVP / Mini-Boss Cards', ['code' => RATES_DETAIL['mvp_card']], 'Preserves prestige & boss hunting value'],
                            ['Server Timezone', 'UTC+7 (Asia/Bangkok)', 'Daily resets & WoE schedules follow server clock'],
                        ],
                    ],
                    [
                        'type'    => 'table',
                        'heading' => 'Key Upgrade & Utility Materials',
                        'headers' => ['Item', 'Use Case', 'Quick Reference'],
                        'rows'    => [
                            [['item' => 984, 'label' => 'Oridecon'], 'Standard Weapon Refine (Lv.3 & Lv.4)', 'Drop from High Orc, Anolian, Raydric'],
                            [['item' => 985, 'label' => 'Elunium'], 'Standard Armor Refine (+1 to +10)', 'Drop from Clock, Stalactic Golem, Peco Peco'],
                            [['item' => 7620, 'label' => 'Enriched Oridecon'], 'Higher success chance up to +10', 'Craft / Event / Cash Shop'],
                            [['item' => 7619, 'label' => 'Enriched Elunium'], 'Higher success chance for Armor up to +10', 'Craft / Event / Cash Shop'],
                            [['item' => 12208, 'label' => 'Battle Manual'], '+50% Base & Job EXP for 30 minutes', 'Battle Pass / Cash Shop'],
                            [['item' => 12412, 'label' => 'HE Bubble Gum'], '+200% Drop Rate for 15 minutes', 'Battle Pass / Event Reward'],
                        ],
                    ],
                    [
                        'type'    => 'table',
                        'heading' => 'Standard Refine Success Rates',
                        'headers' => ['Target Level', 'Armor', 'Weapon Lv.1', 'Weapon Lv.2', 'Weapon Lv.3', 'Weapon Lv.4'],
                        'rows'    => [
                            ['+1 to +4', ['pill' => '100% Safe', 'tone' => 'green'], '100%', '100%', '100%', '100%'],
                            ['+5', '60%', '100%', '100%', '100%', '60%'],
                            ['+6', '40%', '100%', '100%', '60%', '40%'],
                            ['+7', '40%', '100%', '60%', '50%', '40%'],
                            ['+8', '20%', '60%', '40%', '20%', '20%'],
                            ['+9', '20%', '40%', '20%', '20%', '20%'],
                            ['+10', '10%', '20%', '20%', '20%', '10%'],
                        ],
                    ],
                ],
            ],

            'beginners-guide' => [
                'slug'     => 'beginners-guide',
                'icon'     => '🔰',
                'title'    => 'Beginners Guide',
                'category' => 'General',
                'updated'  => $updated,
                'subtitle' => 'Everything you need during your first hour on ' . SITE_NAME . ' — from novice grounds to party farming.',
                'blocks'   => [
                    [
                        'type'       => 'prose',
                        'heading'    => 'First 5 Minutes in Prontera',
                        'paragraphs' => [
                            'After creating your character, you start right beside the Main City NPC hub in Prontera. Visit the Warper, Job Changer, and Healer/Buffer NPCs to get moving immediately.',
                        ],
                        'bullets'    => [
                            'Talk to the Job Changer once you reach Job Lv. 10 to pick your 1st Job instantly.',
                            'Claim your Starter Box & Daily Login streak before heading to Payon Dungeon or Ant Hell.',
                            'Type @autoloot 100 (or @alootid) in chat so Zeny & drops never clutter the ground.',
                            'Check WhoSell on the website anytime to price-check items and browse active shops.',
                        ],
                    ],
                    [
                        'type'    => 'table',
                        'heading' => 'Recommended Leveling Route',
                        'headers' => ['Level Range', 'Suggested Maps', 'Focus'],
                        'rows'    => [
                            ['Lv. 1 – 20', ['code' => 'pay_fild08 / prt_fild06'], 'Spore, Rocker, Poring Coins & novice gear'],
                            ['Lv. 20 – 45', ['code' => 'pay_dun00 / anthell01'], 'Skeletons, Familiar, early Elunium / Cards'],
                            ['Lv. 45 – 75', ['code' => 'iz_dun02 / gef_fild06 / orcsdun01'], 'Marc, Orc Warriors, Zen Orcs & party XP'],
                            ['Lv. 75 – 99', ['code' => 'gl_prison / ra_san01 / gefenia01'], 'Transcend prep, rare slotted armors, Zeny farm'],
                            ['Lv. 99+', ['code' => 'nameless_n / thor_v01 / bio3'], 'MVP parties, Battle Pass missions & Instances'],
                        ],
                    ],
                ],
            ],

            'commands' => [
                'slug'     => 'commands',
                'icon'     => '⌨️',
                'title'    => 'Commands & Shortcuts',
                'category' => 'General',
                'updated'  => $updated,
                'subtitle' => 'Useful @commands and client utilities available to all adventurers in-game.',
                'blocks'   => [
                    [
                        'type'    => 'table',
                        'heading' => 'Player Commands (@)',
                        'headers' => ['Command', 'Description', 'Example'],
                        'rows'    => [
                            [['code' => '@rates'], 'Displays active Base, Job, and Drop multipliers.', ['code' => '@rates']],
                            [['code' => '@commands'], 'Lists every atcommand permitted for your account group.', ['code' => '@commands']],
                            [['code' => '@mi / @mobinfo'], 'Inspects monster HP, DEF/MDEF, size, element, race, and drop rates.', ['code' => '@mi Baphomet']],
                            [['code' => '@ii / @iteminfo'], 'Shows item weight, NPC sell price, equip jobs, and ID.', ['code' => '@ii 984']],
                            [['code' => '@whodrops'], 'Lists monsters that drop a specific item and drop chances.', ['code' => '@whodrops Elunium']],
                            [['code' => '@autoloot'], 'Automatically picks up dropped items below an optional % threshold.', ['code' => '@autoloot 20']],
                            [['code' => '@autotrade / @at'], 'Leaves your vending shop active online while you close the game.', ['code' => '@autotrade']],
                            [['code' => '@refresh'], 'Resyncs character visual coordinates and effects without relogging.', ['code' => '@refresh']],
                            [['code' => '@lgp'], 'Toggles Lite Graphics Plugin grid overlays (AoE, trap, cell view).', ['code' => '@lgp']],
                        ],
                    ],
                ],
            ],

            'currencies' => [
                'slug'     => 'currencies',
                'icon'     => '💎',
                'title'    => 'Currencies & Cash',
                'category' => 'General',
                'updated'  => $updated,
                'subtitle' => 'Overview of Zeny, Cash Points, Kafra Points, and activity coins used across ' . SITE_NAME . '.',
                'blocks'   => [
                    [
                        'type'    => 'table',
                        'heading' => 'Server Currencies',
                        'headers' => ['Currency / Item', 'How to Obtain', 'Where to Spend'],
                        'rows'    => [
                            ['Zeny', 'Loot drops, vending via WhoSell, NPC sales, Monster Hunter', 'Refining, Enchanter, Card Remover, Player Shops'],
                            ['Cash Points (#CASHPOINTS)', 'Donations, Seasonal Events, Top Rankings', 'Cash Shop costumes, convenience boxes, VIP Tickets'],
                            ['Kafra Points (#KAFRAPOINTS)', 'Daily check-ins & Special NPC quests', 'Kafra Reserve Store & Storage extensions'],
                            [['item' => 7539, 'label' => 'Poring Coin'], 'Hourly Points, Daily Events, Battleground participation', 'Event NPCs, Costume Converter & Lucky Machines'],
                        ],
                    ],
                ],
            ],

            'troubleshooting' => [
                'slug'     => 'troubleshooting',
                'icon'     => '🛠️',
                'title'    => 'Troubleshooting & GRF',
                'category' => 'General',
                'updated'  => $updated,
                'subtitle' => 'Solutions for common client launch issues, patcher locks, custom GRF loading, and display glitches.',
                'blocks'   => [
                    [
                        'type'  => 'faq',
                        'items' => [
                            [
                                'q' => 'Patcher says "Cannot write file" or client crashes at launch',
                                'a' => [
                                    'Close all active game clients in Windows Task Manager (check for background AstraRO processes).',
                                    'Right-click the Patcher and choose "Run as Administrator", or move the game folder out of Program Files (e.g. C:\\Games\\AstraRO).',
                                    'Add your game folder to Windows Defender / Antivirus exclusions so core DLLs are never quarantined.',
                                ],
                            ],
                            [
                                'q' => 'How to configure custom GRF load order in main.ini?',
                                'a' => [
                                    'Open main.ini inside your client folder and verify your [Data] priority stack matches the example below (smaller numbers load first):',
                                ],
                            ],
                        ],
                    ],
                    [
                        'type'  => 'codequote',
                        'title' => 'main.ini — Recommended [Data] Load Order',
                        'lines' => [
                            '[Data]',
                            '0=gepard.grf',
                            '1=mycustom.grf',
                            ';2=portuguese.grf',
                            ';3=greyworld.grf',
                            '6=main.grf',
                            '7=costumes.grf',
                            '8=palettes.grf',
                            '9=data.grf',
                        ],
                    ],
                    [
                        'type'  => 'faq',
                        'items' => [
                            [
                                'q' => 'How to enable cell grid / AoE helper & reduce lag in WoE?',
                                'a' => [
                                    'Type @lgp in-game to toggle cell markers, or toggle FPS / V-Sync inside Setup.exe.',
                                    'If your character freezes visually during heavy skills, type @refresh to immediately sync your position with map-server.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            'rules' => [
                'slug'     => 'rules',
                'icon'     => '🛡️',
                'title'    => 'Rules & Fair Play',
                'category' => 'General',
                'updated'  => $updated,
                'subtitle' => 'Server guidelines enforced across the website and in-game to protect our economy and community.',
                'blocks'   => [
                    [
                        'type'    => 'table',
                        'heading' => 'Community Code of Conduct',
                        'headers' => ['Rule', 'Policy & Enforcement'],
                        'rows'    => [
                            ['Zero Bots / Macros', 'Automated farming, pixel bots, packet injectors, or unattended loops lead to permanent account & IP bans.'],
                            ['No Unauthorized RMT', 'Real-money trading of accounts, Zeny, or gear outside official systems results in permanent account termination.'],
                            ['Exploit Reporting', 'Abusing bugs or dupes instead of reporting them immediately to Staff will trigger item/Zeny rollbacks and bans.'],
                            ['Respectful Community', 'Harassment, hate speech, griefing NPCs, or impersonating Staff/GM members is strictly prohibited.'],
                        ],
                    ],
                ],
            ],

            'pokemon-season' => [
                'slug'     => 'pokemon-season',
                'icon'     => '🌟',
                'title'    => 'Pokemon Season',
                'category' => 'Systems',
                'updated'  => $updated,
                'subtitle' => 'Active until December 14, 2026 — Catch wild Pokémon in Viridian City and complete Professor Oak\'s Pokédex!',
                'blocks'   => [
                    [
                        'type'    => 'figure',
                        'image'   => 'assets/img/season-banner.jpg',
                        'caption' => 'Pokemon Season · Active Event Zone & Exclusive Seasonal Cosmetics',
                    ],
                    [
                        'type'       => 'prose',
                        'heading'    => 'How the Season Works',
                        'paragraphs' => [
                            'During Pokemon Season, players can warp directly to Viridian City to hunt wild event spawns, earn Poké Balls & evolution tokens, and register entries in Professor Oak\'s Pokédex.',
                        ],
                        'bullets'    => [
                            'Collect daily seasonal stamps to accelerate your Battle Pass XP.',
                            'Unlock limited-edition companion pets and themed headgear costumes before December 14, 2026.',
                            'Top Pokédex collectors receive Hall of Fame recognition at season end.',
                        ],
                    ],
                ],
            ],

            'battle-pass' => [
                'slug'     => 'battle-pass',
                'icon'     => '🎟️',
                'title'    => 'Battle Pass',
                'category' => 'Systems',
                'updated'  => $updated,
                'subtitle' => 'Complete monthly missions, level from Lv. 1 to Lv. 50, and claim costumes, XP boosts, and rare boxes — 100% Free.',
                'blocks'   => [
                    [
                        'type'    => 'figure',
                        'image'   => 'assets/img/bp.webp',
                        'caption' => SITE_NAME . ' Battle Pass — Season 01 UI & Reward Track (Lv. 1 – Lv. 50)',
                    ],
                    [
                        'type'    => 'table',
                        'heading' => 'How to Earn Battle Pass XP',
                        'headers' => ['Activity', 'XP Gained', 'Limit / Notes'],
                        'rows'    => [
                            ['Daily Monster Hunting Quests', ['pill' => '+250 XP', 'tone' => 'blue'], 'Repeatable daily via Monster Hunter NPC'],
                            ['MVP Boss Defeats', ['pill' => '+400 XP', 'tone' => 'cyan'], 'Awarded to MVP killer & eligible party'],
                            ['Battlegrounds Participation', ['pill' => '+300 XP', 'tone' => 'green'], 'Bonus +150 XP on victory'],
                            ['Instance Clears', ['pill' => '+350 XP', 'tone' => 'blue'], 'Counts once per instance cooldown'],
                        ],
                    ],
                    [
                        'type'    => 'table',
                        'heading' => 'Featured Milestone Rewards',
                        'headers' => ['Pass Tier', 'Reward Item', 'Quantity'],
                        'rows'    => [
                            ['Lv. 5 / 15 / 30', ['item' => 12208, 'label' => 'Battle Manual'], 'x2 – x5'],
                            ['Lv. 10 / 25 / 40', ['item' => 12412, 'label' => 'HE Bubble Gum'], 'x2 – x3'],
                            ['Lv. 20 / 35', ['item' => 616, 'label' => 'Old Card Album'], 'x1'],
                            ['Lv. 50 Capstone', ['item' => 7539, 'label' => 'Poring Coin Bundle + Season Costume'], 'Special Box'],
                        ],
                    ],
                ],
            ],

            'pet-evolution' => [
                'slug'     => 'pet-evolution',
                'icon'     => '🐾',
                'title'    => 'Pet Evolution System',
                'category' => 'Systems',
                'updated'  => $updated,
                'subtitle' => 'Tame companions, raise intimacy to Loyal, and evolve pets into stronger tier companions with bonus stats.',
                'blocks'   => [
                    [
                        'type'       => 'prose',
                        'heading'    => 'Evolution Mechanics',
                        'paragraphs' => [
                            'Raise any compatible pet to Cordial or Loyal intimacy, collect evolution catalyst items from dungeons, and use the Pet Evolution menu to upgrade its form permanently.',
                        ],
                        'bullets'    => [
                            'Enable automatic pet feeding via the in-game Pet UI so intimacy never drops.',
                            'Evolved pets grant enhanced passive bonuses (ATK/MATK, ASPD, Crit, or Drop perks) while loyal.',
                        ],
                    ],
                ],
            ],

            'woe-guilds' => [
                'slug'     => 'woe-guilds',
                'icon'     => '🏰',
                'title'    => 'Guilds & War of Emperium',
                'category' => 'Systems',
                'updated'  => $updated,
                'subtitle' => 'Conquer castles in Prontera, Payon, Geffen, Aldebaran, Schwartzvalt, and Arunafeltz to claim WoE supremacy.',
                'blocks'   => [
                    [
                        'type'    => 'table',
                        'heading' => 'War of Emperium Realms',
                        'headers' => ['Edition', 'Realms / Castle IDs', 'Highlights'],
                        'rows'    => [
                            ['First Edition (FE)', 'Prontera, Payon, Geffen, Aldebaran (#0–#19)', 'Classic Emperium rush & Guild Dungeon access'],
                            ['Second Edition (SE)', 'Schwartzvalt & Arunafeltz (#24–#33)', 'Barricades, Guardian Stones, tactical siege'],
                        ],
                    ],
                ],
            ],

            'pvp-battlegrounds' => [
                'slug'     => 'pvp-battlegrounds',
                'icon'     => '⚔️',
                'title'    => 'PvP & Battlegrounds',
                'category' => 'Systems',
                'updated'  => $updated,
                'subtitle' => 'Test your build in PvP Arenas and objective-based Battlegrounds to climb seasonal leaderboards.',
                'blocks'   => [
                    [
                        'type'       => 'prose',
                        'heading'    => 'Arena Modes & Fair Matchups',
                        'paragraphs' => [
                            'Jump into classic PvP rooms or queue for team Battlegrounds (Tierra Gorge, Flavius, Conquest) to earn Battle Pass XP and seasonal prestige.',
                        ],
                        'bullets'    => [
                            'Live top contenders appear on the Home Hall of Champions & Rankings ladder.',
                            'Consumable & God-item restrictions apply cleanly per arena room rules.',
                        ],
                    ],
                ],
            ],

            'card-recycler' => [
                'slug'     => 'card-recycler',
                'icon'     => '🃏',
                'title'    => 'Card Recycler',
                'category' => 'Custom NPCs',
                'updated'  => $updated,
                'subtitle' => 'Recycle unwanted normal monster cards into points, Old Card Albums, and random rare rewards — keep every farm meaningful.',
                'blocks'   => [
                    [
                        'type'    => 'figure',
                        'image'   => 'assets/img/card-recycler-trim.webp',
                        'caption' => 'Card Recycler NPC — Located at Prontera Main City Hub',
                    ],
                    [
                        'type'       => 'prose',
                        'heading'    => 'How to Recycle Cards',
                        'paragraphs' => [
                            'Every time unwanted cards drop while leveling or hunting, bring them to the Card Recycler in Prontera instead of NPC-selling them for 10z.',
                        ],
                        'bullets'    => [
                            'Trade batches of normal cards for Recycler Points or instant Mystery Draws.',
                            'Exchange accumulated points for Old Card Albums (#616), Enriched Ores, or Rare Costumes.',
                        ],
                    ],
                ],
            ],

            'monster-hunter' => [
                'slug'     => 'monster-hunter',
                'icon'     => '🏹',
                'title'    => 'Monster Hunter',
                'category' => 'Custom NPCs',
                'updated'  => $updated,
                'subtitle' => 'Take on repeatable monster hunting contracts for bonus EXP, Battle Pass XP, Zeny, and Hunter Coins.',
                'blocks'   => [
                    [
                        'type'       => 'prose',
                        'heading'    => 'Daily & Repeatable Hunting Boards',
                        'paragraphs' => [
                            'Pick up up to 3 active hunting contracts matching your level bracket before entering a dungeon. Party kills count automatically for members on the same screen!',
                        ],
                        'bullets'    => [
                            'Beginner, Mid-Tier, High-Dungeon, and Boss/Mini-Boss contract brackets.',
                            'Turn in completed missions for Zeny, Poring Coins (#7539), and Battle Pass XP.',
                        ],
                    ],
                ],
            ],

            'multi-refiner' => [
                'slug'     => 'multi-refiner',
                'icon'     => '🔨',
                'title'    => 'Multi Refiner & Remover',
                'category' => 'Custom NPCs',
                'updated'  => $updated,
                'subtitle' => 'Batch-refine up to the safe limit (+4) in one click, safely extract slotted cards, and manage upgrade ores.',
                'blocks'   => [
                    [
                        'type'    => 'table',
                        'heading' => 'Card Remover & Refining Services',
                        'headers' => ['Service', 'Materials / Cost', 'Notes'],
                        'rows'    => [
                            ['Safe Batch Refine (+1 to +4)', [['item' => 984, 'label' => 'Oridecon'], ' / ', ['item' => 985, 'label' => 'Elunium']], '0% break chance up to safety limit'],
                            ['Enriched Upgrade (+5 to +10)', [['item' => 7620, 'label' => 'Enriched Oridecon'], ' / ', ['item' => 7619, 'label' => 'Enriched Elunium']], 'Higher upgrade success rate'],
                            ['HD Upgrade (+7 to +10)', [['item' => 6240, 'label' => 'HD Oridecon'], ' / ', ['item' => 6241, 'label' => 'HD Elunium']], 'Downgrades by 1 instead of breaking equipment'],
                            ['Card Remover NPC', ['code' => '200,000z + Star Crumb + Yellow Gemstone'], 'Safely detaches cards without losing refine level'],
                        ],
                    ],
                ],
            ],

            'enchanter' => [
                'slug'     => 'enchanter',
                'icon'     => '🧙‍♂️',
                'title'    => 'Enchanter & Socket Enchant',
                'category' => 'Custom NPCs',
                'updated'  => $updated,
                'subtitle' => 'Add bonus stat runes to eligible equipment and unlock hidden card slots on classic weapons and armors.',
                'blocks'   => [
                    [
                        'type'    => 'table',
                        'heading' => 'Enchant Tiers & Requirements',
                        'headers' => ['Slot / Tier', 'Currency Cost', 'Bonus Pool'],
                        'rows'    => [
                            ['Slot 4 (Basic Stat)', ['code' => '100,000z'], 'STR / AGI / VIT / INT / DEX / LUK +1~3'],
                            ['Slot 3 (Combat Modifier)', ['code' => '250,000z'], 'ATK / MATK %, ASPD, Cast Reduction, Crit'],
                            ['Armor Slot Punch (S-Class)', ['code' => '500,000z + ', 'item' => 985, 'label' => 'Elunium'], 'Converts selected unslotted armor to [1]'],
                        ],
                    ],
                ],
            ],

            'costumes-stylist' => [
                'slug'     => 'costumes-stylist',
                'icon'     => '✨',
                'title'    => 'Costume Quests & Stylist',
                'category' => 'Custom NPCs',
                'updated'  => $updated,
                'subtitle' => 'Convert favorite headgears into costumes, customize palettes/hairstyles, and unlock seasonal auras.',
                'blocks'   => [
                    [
                        'type'       => 'prose',
                        'heading'    => 'Customization NPCs in Prontera',
                        'paragraphs' => [
                            'Express your style without sacrificing combat stats by converting classic headgears into Upper/Middle/Lower Costume overlays.',
                        ],
                        'bullets'    => [
                            'Stylist NPC: Hundreds of hair styles, hair colors, and 4th/3rd job cloth palettes.',
                            'Costume Converter: Turns eligible headgears into account-bound cosmetic costumes.',
                            'Aura & Effect Changer: Preview subtle cosmetic auras right inside the city hub.',
                        ],
                    ],
                ],
            ],
        ];

        return $articles[$slug] ?? $articles['summary'];
    }
}
