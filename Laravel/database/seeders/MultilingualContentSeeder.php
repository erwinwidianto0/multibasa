<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\GuideCategoryTranslation;
use App\Models\GuideTranslation;
use App\Models\Plan;
use App\Models\PlanTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class MultilingualContentSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! Schema::hasTable('guide_category_translations')
            || ! Schema::hasTable('guide_translations')
            || ! Schema::hasTable('plan_translations')
        ) {
            return;
        }

        $this->seedPlans();
        $this->seedGuideCategories();
        $this->seedGuides();
    }

    private function seedPlans(): void
    {
        $translationsByLocale = [
            'en' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'Ideal for 1 business website, company profile, or personal blog.',
                    'features' => [
                        '1 active WordPress website',
                        'Unlimited target languages',
                        'Zero per-word monthly fees',
                        'Compatible with all WordPress themes & plugins',
                        'Async background bulk queue (Cron / Action Scheduler)',
                        'Auto-Translate on publish/update & Cookieless Analytics',
                        '1 year of official Pro updates & support',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'Built for growing stores, businesses, and up to 5 active websites.',
                    'features' => [
                        '5 active WordPress websites',
                        'Unlimited target languages',
                        'Zero per-word monthly fees',
                        'Works across builders, stores & custom plugins',
                        'Background bulk queues, Auto-Translate on publish/update & Analytics',
                        'Customer Portal .zip releases & Agency White-Label option',
                        '1 year of priority updates & fast support',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'One-time Lifetime license with unlimited client sites and White-Label.',
                    'features' => [
                        'Unlimited client websites',
                        'Lifetime license with one-time payment',
                        'Unlimited target languages on every site',
                        'Full Agency White-Label rebranding',
                        'Priority Pro updates forever',
                        'Async background queues, Auto-Translate & Cookieless Analytics',
                        'VIP agency priority support',
                    ],
                ],
            ],
            'ja' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => '1つの企業サイト、ビジネスサイト、個人ブログに最適です。',
                    'features' => [
                        'WordPressサイト1件で利用可能',
                        'ターゲット言語数無制限',
                        '文字数ごとの月額課金なし',
                        'すべてのWordPressテーマ・プラグインに対応',
                        'Cron/Action Scheduler 非同期バックグラウンド一括キュー',
                        '公開・更新時Auto-TranslateとCookieレスAnalytics',
                        '1年間の公式Proアップデートとサポート',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => '成長中のECストアや最大5サイトを運営するビジネス向け。',
                    'features' => [
                        'WordPressサイト最大5件で利用可能',
                        'ターゲット言語数無制限',
                        '文字数ごとの月額課金なし',
                        'ページビルダー・EC・カスタムプラグイン対応',
                        '非同期バックグラウンド一括翻訳・公開時Auto-Translate・Analytics',
                        'Customer Portal経由のPro ZIP更新と優先管理',
                        '1年間の優先アップデートと迅速サポート',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'サイト数無制限・White-Label対応の買い切りLifetimeライセンス。',
                    'features' => [
                        'クライアントサイト数無制限',
                        '買い切り1回払いのLifetimeライセンス',
                        '全サイトでターゲット言語数無制限',
                        '完全なAgency White-Labelリブランド',
                        '永続的な優先Proアップデート',
                        '非同期バックグラウンドキュー・自動翻訳・CookieレスAnalytics',
                        'VIPエージェンシー優先サポート',
                    ],
                ],
            ],
            'ar' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'مثالية لموقع أعمال واحد أو ملف تعريفي للشركة أو مدونة شخصية.',
                    'features' => [
                        'موقع WordPress نشط واحد',
                        'لغات مستهدفة غير محدودة',
                        'بدون رسوم شهرية لكل كلمة',
                        'متوافق مع جميع قوالب وإضافات WordPress',
                        'طابور ترجمة جماعية بالخلفية (Cron / Action Scheduler)',
                        'ترجمة تلقائية عند النشر والتحديث وتحليلات بدون كوكيز',
                        'سنة واحدة من تحديثات Pro الرسمية والدعم الفني',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'مصممة للمتاجر النامية والشركات حتى 5 مواقع نشطة.',
                    'features' => [
                        '5 مواقع WordPress نشطة',
                        'لغات مستهدفة غير محدودة',
                        'بدون رسوم شهرية لكل كلمة',
                        'يعمل مع بناة الصفحات والمتاجر والإضافات المخصصة',
                        'الترجمة الخلفية الجماعية والترجمة التلقائية عند النشر والتحليلات المحلية',
                        'إدارة الدومينات وإصدارات Pro عبر بوابة العملاء',
                        'سنة واحدة من التحديثات ذات الأولوية والدعم السريع',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'ترخيص Lifetime بدفعة واحدة لمواقع عملاء غير محدودة مع White-Label.',
                    'features' => [
                        'مواقع عملاء غير محدودة',
                        'ترخيص Lifetime بدفعة واحدة فقط',
                        'لغات مستهدفة غير محدودة في كل موقع',
                        'تخصيص العلامة التجارية الكامل White-Label للوكالات',
                        'تحديثات Pro ذات أولوية مدى الحياة',
                        'طوابير الترجمة بالخلفية والترجمة التلقائية والتحليلات بدون كوكيز',
                        'دعم VIP ذو أولوية للوكالات',
                    ],
                ],
            ],
            'es' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'Ideal para 1 sitio web comercial, perfil de empresa o blog personal.',
                    'features' => [
                        '1 sitio web WordPress activo',
                        'Idiomas de destino ilimitados',
                        'Sin tarifas mensuales por palabra',
                        'Compatible con todos los temas y plugins de WordPress',
                        'Cola masiva en segundo plano (Cron / Action Scheduler)',
                        'Auto-Translate al publicar/actualizar y Analytics sin cookies',
                        '1 ano de actualizaciones Pro oficiales y soporte',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'Disenado para tiendas en crecimiento y hasta 5 sitios web activos.',
                    'features' => [
                        '5 sitios web WordPress activos',
                        'Idiomas de destino ilimitados',
                        'Sin tarifas mensuales por palabra',
                        'Funciona con constructores, tiendas y plugins propios',
                        'Colas masivas en segundo plano, Auto-Translate y Analytics locales',
                        'Actualizaciones Pro firmadas desde el Portal de Clientes',
                        '1 ano de actualizaciones prioritarias y soporte rapido',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'Licencia Lifetime de pago unico con sitios de clientes ilimitados y White-Label.',
                    'features' => [
                        'Sitios web de clientes ilimitados',
                        'Licencia Lifetime con pago unico',
                        'Idiomas de destino ilimitados en cada sitio',
                        'White-Label completo para agencias',
                        'Actualizaciones Pro prioritarias de por vida',
                        'Colas asincronas en segundo plano, Auto-Translate y Analytics',
                        'Soporte prioritario VIP para agencias',
                    ],
                ],
            ],
            'zh' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => '适合 1 个商业网站、企业官网或个人博客。',
                    'features' => [
                        '支持 1 个活跃 WordPress 网站',
                        '不限目标语言数量',
                        '零按字数月费',
                        '兼容所有 WordPress 主题与插件',
                        'Cron/Action Scheduler 后台异步批量队列',
                        '发布/更新自动翻译与无 Cookie 本地分析',
                        '1 年官方 Pro 更新与技术支持',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => '专为成长型网店、企业与最多 5 个活跃网站打造。',
                    'features' => [
                        '支持 5 个活跃 WordPress 网站',
                        '不限目标语言数量',
                        '零按字数月费',
                        '兼容页面构建器、网店与自定义插件',
                        '后台异步批量队列、发布自动翻译与本地实时分析',
                        '通过客户门户获取 Pro 安装包更新',
                        '1 年优先更新与快速技术支持',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => '一次性买断 Lifetime 授权，不限客户网站数量并支持 White-Label。',
                    'features' => [
                        '不限客户网站数量',
                        '一次性付费 Lifetime 终身授权',
                        '每个网站均不限目标语言数量',
                        '完整代理商 White-Label 品牌定制',
                        '终身优先获取 Pro 版本更新',
                        '后台异步队列、自动翻译与无 Cookie 本地分析',
                        '代理商 VIP 优先技术支持',
                    ],
                ],
            ],
            'de' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'Ideal fuer 1 Unternehmenswebsite, Firmenprofil oder persoenlichen Blog.',
                    'features' => [
                        '1 aktive WordPress-Website',
                        'Unbegrenzte Zielsprachen',
                        'Keine monatlichen Kosten pro Wort',
                        'Kompatibel mit allen WordPress-Themes und Plugins',
                        'Asynchrone Hintergrund-Warteschlange (Cron / Action Scheduler)',
                        'Auto-Translate bei Veroeffentlichung & lokale Analyse ohne Cookies',
                        '1 Jahr offizielle Pro-Updates und Support',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'Entwickelt fuer wachsende Shops, Unternehmen und bis zu 5 aktive Websites.',
                    'features' => [
                        '5 aktive WordPress-Websites',
                        'Unbegrenzte Zielsprachen',
                        'Keine monatlichen Kosten pro Wort',
                        'Funktioniert mit Page-Buildern, Shops und eigenen Plugins',
                        'Hintergrund-Stapelwarteschlangen, Auto-Translate & Echtzeit-Analyse',
                        'Pro-ZIP-Releases im Kundenportal & Domaenen-Verwaltung',
                        '1 Jahr Prioritaets-Updates und schneller Support',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'Einmalige Lifetime-Lizenz mit unbegrenzten Kundenwebsites und White-Label.',
                    'features' => [
                        'Unbegrenzte Kundenwebsites',
                        'Lifetime-Lizenz mit Einmalzahlung',
                        'Unbegrenzte Zielsprachen auf jeder Website',
                        'Vollstaendiges Agentur White-Label-Rebranding',
                        'Prioritaere Pro-Updates dauerhaft inklusive',
                        'Asynchrone Hintergrund-Warteschlangen, Auto-Translate & Analytics',
                        'VIP-Prioritaetssupport fuer Agenturen',
                    ],
                ],
            ],
            'fr' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'Ideal pour 1 site professionnel, site vitrine ou blog personnel.',
                    'features' => [
                        '1 site WordPress actif',
                        'Langues cibles illimitees',
                        'Aucun frais mensuel au mot',
                        'Compatible avec tous les themes et extensions WordPress',
                        'File d attente asynchrone en arriere-plan (Cron / Action Scheduler)',
                        'Auto-Translate a la publication et Analytics local sans cookies',
                        '1 an de mises a jour Pro officielles et de support',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'Concu pour les boutiques en croissance et jusqu a 5 sites actifs.',
                    'features' => [
                        '5 sites WordPress actifs',
                        'Langues cibles illimitees',
                        'Aucun frais mensuel au mot',
                        'Compatible avec les constructeurs, boutiques et extensions sur mesure',
                        'Files d attente en arriere-plan, Auto-Translate & Analytics temps reel',
                        'Mises a jour Pro signees depuis le Portail Client',
                        '1 an de mises a jour prioritaires et support rapide',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'Licence Lifetime a paiement unique avec sites clients illimites et White-Label.',
                    'features' => [
                        'Sites clients illimites',
                        'Licence Lifetime en un seul paiement',
                        'Langues cibles illimitees sur chaque site',
                        'White-Label complet pour agences',
                        'Mises a jour Pro prioritaires a vie',
                        'Files d attente asynchrones, Auto-Translate & Analytics sans cookies',
                        'Support prioritaire VIP pour agences',
                    ],
                ],
            ],
            'pt' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'Ideal para 1 site comercial, site institucional ou blog pessoal.',
                    'features' => [
                        '1 site WordPress ativo',
                        'Idiomas de destino ilimitados',
                        'Zero taxas mensais por palavra',
                        'Compativel com todos os temas e plugins WordPress',
                        'Fila assincrona em segundo plano (Cron / Action Scheduler)',
                        'Auto-Translate ao publicar/atualizar e Analytics sem cookies',
                        '1 ano de atualizacoes Pro oficiais e suporte',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'Feito para lojas em crescimento, empresas e ate 5 sites ativos.',
                    'features' => [
                        '5 sites WordPress ativos',
                        'Idiomas de destino ilimitados',
                        'Zero taxas mensais por palavra',
                        'Funciona com construtores, lojas e plugins personalizados',
                        'Filas em segundo plano, Auto-Translate e Analytics em tempo real',
                        'Pacotes .zip Pro assinados no Portal do Cliente',
                        '1 ano de atualizacoes prioritarias e suporte rapido',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'Licenca Lifetime de pagamento unico com sites de clientes ilimitados e White-Label.',
                    'features' => [
                        'Sites de clientes ilimitados',
                        'Licenca Lifetime com pagamento unico',
                        'Idiomas de destino ilimitados em cada site',
                        'White-Label completo para agencias',
                        'Atualizacoes Pro prioritarias para sempre',
                        'Filas assincronas em segundo plano, Auto-Translate e Analytics',
                        'Suporte VIP prioritario para agencias',
                    ],
                ],
            ],
            'ko' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => '비즈니스 웹사이트 1개, 기업 소개 사이트 또는 개인 블로그에 적합합니다.',
                    'features' => [
                        'WordPress 웹사이트 1개 활성화',
                        '대상 언어 수 무제한',
                        '단어당 월간 요금 없음',
                        '모든 WordPress 테마 및 플러그인 호환',
                        '백그라운드 비동기 대량 대기열 (Cron / Action Scheduler)',
                        '게시/업데이트 시 자동 번역 및 쿠키 없는 로컬 분석',
                        '1년간 공식 Pro 업데이트 및 지원',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => '성장하는 쇼핑몰, 기업 및 최대 5개 활성 사이트를 위한 플랜입니다.',
                    'features' => [
                        'WordPress 웹사이트 최대 5개 활성화',
                        '대상 언어 수 무제한',
                        '단어당 월간 요금 없음',
                        '페이지 빌더, 쇼핑몰 및 커스텀 플러그인 지원',
                        '백그라운드 대량 큐, 게시 시 자동 번역 및 실시간 분석',
                        '고객 포털을 통한 서명된 Pro ZIP 릴리스',
                        '1년간 우선 업데이트 및 빠른 지원',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => '무제한 클라이언트 사이트와 White-Label이 포함된 일회성 Lifetime 라이선스입니다.',
                    'features' => [
                        '클라이언트 웹사이트 무제한',
                        '일회성 결제의 Lifetime 평생 라이선스',
                        '모든 사이트에서 대상 언어 무제한',
                        '에이전시 전용 완전 White-Label 브랜딩',
                        '평생 우선 Pro 업데이트 제공',
                        '비동기 백그라운드 큐, 자동 번역 및 쿠키 없는 분석',
                        '에이전시 전용 우선 기술 지원 (VIP)',
                    ],
                ],
            ],
            'hi' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => '1 बिज़नेस वेबसाइट, कंपनी प्रोफ़ाइल या पर्सनल ब्लॉग के लिए आदर्श।',
                    'features' => [
                        '1 सक्रिय WordPress वेबसाइट',
                        'असीमित टारगेट भाषाएँ',
                        'प्रति शब्द कोई मासिक शुल्क नहीं',
                        'सभी WordPress थीम और प्लगइन के साथ संगत',
                        'बैकग्राउंड एसिंक्रोनस बल्क क्यू (Cron / Action Scheduler)',
                        'पब्लिश/अपडेट पर ऑटो-ट्रांसलेट और कुकी-रहित स्थानीय एनालिटिक्स',
                        '1 वर्ष के आधिकारिक Pro अपडेट और सहायता',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'बढ़ते ऑनलाइन स्टोर, व्यवसायों और अधिकतम 5 सक्रिय वेबसाइटों के लिए निर्मित।',
                    'features' => [
                        '5 सक्रिय WordPress वेबसाइटें',
                        'असीमित टारगेट भाषाएँ',
                        'प्रति शब्द कोई मासिक शुल्क नहीं',
                        'पेज बिल्डर, WooCommerce स्टोर और कस्टम प्लगइन के साथ काम करता है',
                        'बैकग्राउंड बल्क क्यू, पब्लिश पर ऑटो-ट्रांसलेट और रीयलटाइम एनालिटिक्स',
                        'कस्टमर पोर्टल के माध्यम से आधिकारिक Pro ZIP रिलीज़',
                        '1 वर्ष के प्राथमिकता वाले अपडेट और तेज़ सहायता',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'असीमित क्लाइंट साइटों और White-Label के साथ एक-मुश्त Lifetime लाइसेंस।',
                    'features' => [
                        'असीमित क्लाइंट वेबसाइटें',
                        'एक बार के भुगतान वाला Lifetime लाइसेंस',
                        'प्रत्येक साइट पर असीमित टारगेट भाषाएँ',
                        'एजेंसियों के लिए पूर्ण White-Label रीब्रांडिंग',
                        'हमेशा के लिए प्राथमिकता वाले Pro अपडेट',
                        'एसिंक्रोनस बैकग्राउंड क्यू, ऑटो-ट्रांसलेट और कुकी-रहित एनालिटिक्स',
                        'VIP एजेंसी प्राथमिकता सहायता',
                    ],
                ],
            ],
            'ru' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'Идеально для 1 бизнес-сайта, сайта компании или личного блога.',
                    'features' => [
                        '1 активный сайт WordPress',
                        'Неограниченное количество целевых языков',
                        'Ноль ежемесячной платы за слова',
                        'Совместимость со всеми темами и плагинами WordPress',
                        'Фоновая асинхронная очередь (Cron / Action Scheduler)',
                        'Автоперевод при публикации/обновлении и локальная аналитика без cookie',
                        '1 год официальных обновлений Pro и поддержки',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'Создан для растущих магазинов, компаний и до 5 активных сайтов.',
                    'features' => [
                        'До 5 активных сайтов WordPress',
                        'Неограниченное количество целевых языков',
                        'Ноль ежемесячной платы за слова',
                        'Поддержка конструкторов страниц, WooCommerce и кастомных плагинов',
                        'Фоновые массовые очереди, автоперевод при публикации и Realtime-аналитика',
                        'Официальные ZIP-релизы Pro через клиентский портал',
                        '1 год приоритетных обновлений и быстрой поддержки',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'Единоразовая Lifetime-лицензия с безлимитными сайтами клиентов и White-Label.',
                    'features' => [
                        'Безлимитное количество клиентских сайтов',
                        'Лицензия Lifetime с единоразовой оплатой',
                        'Неограниченные целевые языки на каждом сайте',
                        'Полный брендинг White-Label для агентств',
                        'Приоритетные обновления Pro навсегда',
                        'Асинхронные фоновые очереди, автоперевод и локальная аналитика без cookie',
                        'VIP-поддержка с приоритетом для агентств',
                    ],
                ],
            ],
            'it' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'Ideale per 1 sito aziendale, profilo societario o blog personale.',
                    'features' => [
                        '1 sito WordPress attivo',
                        'Lingue di destinazione illimitate',
                        'Zero costi mensili per parola',
                        'Compatibile con tutti i temi e plugin WordPress',
                        'Coda asincrona in background (Cron / Action Scheduler)',
                        'Auto-Translate su pubblicazione/aggiornamento e Analytics senza cookie',
                        '1 anno di aggiornamenti ufficiali Pro e supporto',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'Progettato per negozi in crescita, aziende e fino a 5 siti attivi.',
                    'features' => [
                        'Fino a 5 siti WordPress attivi',
                        'Lingue di destinazione illimitate',
                        'Zero costi mensili per parola',
                        'Compatibile con page builder, negozi e plugin personalizzati',
                        'Code batch in background, Auto-Translate e Analytics in tempo reale',
                        'Pacchetti .zip Pro ufficiali nel Portale Clienti',
                        '1 anno di aggiornamenti prioritari e supporto rapido',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'Licenza Lifetime una tantum con siti clienti illimitati e White-Label.',
                    'features' => [
                        'Siti web dei clienti illimitati',
                        'Licenza Lifetime con pagamento unico',
                        'Lingue di destinazione illimitate su ogni sito',
                        'Rebranding White-Label completo per agenzie',
                        'Aggiornamenti Pro prioritari per sempre',
                        'Code asincrone in background, Auto-Translate e Analytics senza cookie',
                        'Supporto prioritario VIP per agenzie',
                    ],
                ],
            ],
            'tr' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => '1 işletme web sitesi, şirket profili veya kişisel blog için idealdir.',
                    'features' => [
                        '1 aktif WordPress web sitesi',
                        'Sınırsız hedef dil',
                        'Kelime başına sıfır aylık ücret',
                        'Tüm WordPress temaları ve eklentileri ile uyumlu',
                        'Arka plan eşzamansız toplu kuyruk (Cron / Action Scheduler)',
                        'Yayın/güncellemede Auto-Translate ve çerezsiz yerel Analytics',
                        '1 yıllık resmi Pro güncellemeleri ve destek',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'Büyüyen mağazalar, işletmeler ve en fazla 5 aktif site için geliştirildi.',
                    'features' => [
                        '5 aktif WordPress web sitesi',
                        'Sınırsız hedef dil',
                        'Kelime başına sıfır aylık ücret',
                        'Sayfa oluşturucular, mağazalar ve özel eklentilerle çalışır',
                        'Arka plan toplu kuyruklar, yayında Auto-Translate ve canlı Analytics',
                        'Müşteri Portalı üzerinden resmi Pro ZIP sürümleri',
                        '1 yıllık öncelikli güncellemeler ve hızlı destek',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'Sınırsız müşteri sitesi ve White-Label içeren tek seferlik Lifetime lisansı.',
                    'features' => [
                        'Sınırsız müşteri web sitesi',
                        'Tek seferlik ödeme ile Lifetime lisans',
                        'Her sitede sınırsız hedef dil',
                        'Ajanslar için tam White-Label yeniden markalama',
                        'Ömür boyu öncelikli Pro güncellemeleri',
                        'Eşzamansız arka plan kuyrukları, Auto-Translate ve çerezsiz Analytics',
                        'VIP ajans öncelikli destek',
                    ],
                ],
            ],
            'th' => [
                'personal' => [
                    'name' => 'Personal',
                    'tagline' => 'เหมาะสำหรับเว็บไซต์ธุรกิจ เว็บไซต์องค์กร หรือบล็อกส่วนตัว 1 เว็บไซต์',
                    'features' => [
                        'ใช้งานได้บน WordPress 1 เว็บไซต์',
                        'แปลภาษาปลายทางได้ไม่จำกัดภาษา',
                        'ไม่มีค่ารายเดือนต่อคำ',
                        'รองรับธีมและปลั๊กอิน WordPress ทุกตัว',
                        'คิวแปลชุดใหญ่แบบอะซิงโครนัสเบื้องหลัง (Cron / Action Scheduler)',
                        'Auto-Translate เมื่อเผยแพร่/อัปเดต และ Analytics ท้องถิ่นไร้คุกกี้',
                        'รับอัปเดต Pro อย่างเป็นทางการและการสนับสนุน 1 ปี',
                    ],
                ],
                'business' => [
                    'name' => 'Business',
                    'tagline' => 'สร้างขึ้นสำหรับร้านค้า ธุรกิจที่กำลังเติบโต และสูงสุด 5 เว็บไซต์ที่ใช้งานอยู่',
                    'features' => [
                        'ใช้งานได้บน WordPress สูงสุด 5 เว็บไซต์',
                        'แปลภาษาปลายทางได้ไม่จำกัดภาษา',
                        'ไม่มีค่ารายเดือนต่อคำ',
                        'ใช้งานร่วมกับ Page Builder ร้านค้า และปลั๊กอินเฉพาะทางได้',
                        'คิวแปลชุดใหญ่เบื้องหลัง Auto-Translate และ Realtime Analytics',
                        'ดาวน์โหลดไฟล์ .zip รุ่น Pro อย่างเป็นทางการในพอร์ทัลลูกค้า',
                        'อัปเดตลำดับความสำคัญและการสนับสนุนที่รวดเร็ว 1 ปี',
                    ],
                ],
                'agency' => [
                    'name' => 'Agency',
                    'tagline' => 'ใบอนุญาต Lifetime จ่ายครั้งเดียว พร้อมเว็บไซต์ลูกค้าไม่จำกัดและ White-Label',
                    'features' => [
                        'เว็บไซต์ลูกค้าไม่จำกัดจำนวน',
                        'ใบอนุญาต Lifetime ชำระเงินครั้งเดียว',
                        'ภาษาปลายทางไม่จำกัดในทุกเว็บไซต์',
                        'รีแบรนด์แบบ White-Label เต็มรูปแบบสำหรับเอเจนซี่',
                        'รับอัปเดต Pro ก่อนใครตลอดชีพ',
                        'คิวเบื้องหลังแบบอะซิงโครนัส Auto-Translate และ Analytics ไร้คุกกี้',
                        'การสนับสนุน VIP ลำดับพิเศษสำหรับเอเจนซี่',
                    ],
                ],
            ],
        ];

        $plansBySlug = Plan::query()->get()->keyBy('slug');

        foreach ($translationsByLocale as $locale => $plans) {
            foreach ($plans as $slug => $data) {
                $plan = $plansBySlug->get($slug);
                if (! $plan) {
                    continue;
                }

                PlanTranslation::query()->updateOrCreate(
                    ['plan_id' => $plan->id, 'locale' => $locale],
                    [
                        'name' => $data['name'],
                        'tagline' => $data['tagline'],
                        'features' => $data['features'],
                    ]
                );
            }
        }
    }

    private function seedGuideCategories(): void
    {
        $categoriesByLocale = [
            'en' => [
                'memulai' => [
                    'name' => 'Getting Started',
                    'slug' => 'getting-started',
                    'description' => 'Quick steps to install MultiBasa, add your first language, and activate your license.',
                ],
                'konfigurasi-ai' => [
                    'name' => 'AI Setup & Billing',
                    'slug' => 'ai-providers-byok',
                    'description' => 'How to claim a free AI API key (Gemini, DeepL, OpenAI) and keep translation costs ultra-low.',
                ],
                'seo-url' => [
                    'name' => 'International SEO',
                    'slug' => 'international-seo-urls',
                    'description' => 'Help your translated pages rank on global Google searches with clean URLs, hreflang, and sitemaps.',
                ],
                'woocommerce-elementor' => [
                    'name' => 'WooCommerce & Elementor',
                    'slug' => 'woocommerce-elementor',
                    'description' => 'Translate WooCommerce product catalogs and Elementor pages cleanly without breaking layouts.',
                ],
                'gettext-tema' => [
                    'name' => 'Themes & Plugins',
                    'slug' => 'themes-plugins-gettext',
                    'description' => 'Translate theme buttons, navigation labels, and WooCommerce interface text inside WordPress.',
                ],
            ],
            'ja' => [
                'memulai' => ['name' => 'はじめに', 'slug' => 'getting-started-ja', 'description' => 'MultiBasaのインストール、言語追加、ライセンス有効化の最短手順。'],
                'konfigurasi-ai' => ['name' => 'AI設定とBYOK', 'slug' => 'ai-providers-byok-ja', 'description' => '無料AI APIキーの取得方法と翻訳コストを最小化する設定ガイド。'],
                'seo-url' => ['name' => '多言語SEO', 'slug' => 'international-seo-ja', 'description' => 'クリーンURL、hreflang、XMLサイトマップでGoogle検索に最適化。'],
                'woocommerce-elementor' => ['name' => 'WooCommerceとElementor', 'slug' => 'woocommerce-elementor-ja', 'description' => 'レイアウトを崩さずに商品カタログとElementorページを翻訳。'],
                'gettext-tema' => ['name' => 'テーマとプラグイン', 'slug' => 'themes-plugins-ja', 'description' => 'テーマのボタンやWooCommerce UIテキストをWordPress内で翻訳。'],
            ],
            'ar' => [
                'memulai' => ['name' => 'البدء السريع', 'slug' => 'getting-started-ar', 'description' => 'خطوات سريعة لتثبيت MultiBasa واضافة لغتك الاولى وتفعيل الترخيص.'],
                'konfigurasi-ai' => ['name' => 'اعداد الذكاء الاصطناعي', 'slug' => 'ai-providers-byok-ar', 'description' => 'كيفية الحصول على مفتاح AI API مجاني وتقليل تكاليف الترجمة.'],
                'seo-url' => ['name' => 'تحسين SEO الدولي', 'slug' => 'international-seo-ar', 'description' => 'ساعد صفحاتك المترجمة على التصدر في Google عبر روابط نظيفة وhreflang.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce و Elementor', 'slug' => 'woocommerce-elementor-ar', 'description' => 'ترجم منتجات WooCommerce وصفحات Elementor دون كسر التصميم.'],
                'gettext-tema' => ['name' => 'القوالب والاضافات', 'slug' => 'themes-plugins-ar', 'description' => 'ترجم ازرار القالب ونصوص واجهة WooCommerce داخل WordPress.'],
            ],
            'es' => [
                'memulai' => ['name' => 'Primeros Pasos', 'slug' => 'getting-started-es', 'description' => 'Pasos rapidos para instalar MultiBasa, agregar tu primer idioma y activar tu licencia.'],
                'konfigurasi-ai' => ['name' => 'Configuracion IA y BYOK', 'slug' => 'ai-providers-byok-es', 'description' => 'Como obtener una clave API de IA gratuita y mantener los costos al minimo.'],
                'seo-url' => ['name' => 'SEO Internacional', 'slug' => 'international-seo-es', 'description' => 'Posiciona tus paginas traducidas en Google con URLs limpias, hreflang y sitemaps.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce y Elementor', 'slug' => 'woocommerce-elementor-es', 'description' => 'Traduce catalogos de WooCommerce y paginas de Elementor sin romper el diseno.'],
                'gettext-tema' => ['name' => 'Temas y Plugins', 'slug' => 'themes-plugins-es', 'description' => 'Traduce botones del tema, menus y textos de interfaz dentro de WordPress.'],
            ],
            'zh' => [
                'memulai' => ['name' => '快速入门', 'slug' => 'getting-started-zh', 'description' => '快速安装 MultiBasa、添加第一种目标语言并激活许可证。'],
                'konfigurasi-ai' => ['name' => 'AI 配置与 BYOK', 'slug' => 'ai-providers-byok-zh', 'description' => '获取免费 AI API 密钥并将翻译成本保持在极低水平。'],
                'seo-url' => ['name' => '国际多语言 SEO', 'slug' => 'international-seo-zh', 'description' => '通过规范 URL、hreflang 与站点地图助力多语言页面获得 Google 排名。'],
                'woocommerce-elementor' => ['name' => 'WooCommerce 与 Elementor', 'slug' => 'woocommerce-elementor-zh', 'description' => '无损翻译 WooCommerce 商品目录与 Elementor 页面，不破坏排版。'],
                'gettext-tema' => ['name' => '主题与插件', 'slug' => 'themes-plugins-zh', 'description' => '直接在 WordPress 中翻译主题按钮、导航标签与 WooCommerce 界面文案。'],
            ],
            'de' => [
                'memulai' => ['name' => 'Erste Schritte', 'slug' => 'getting-started-de', 'description' => 'Schnelle Schritte zum Installieren von MultiBasa, Hinzufuegen einer Sprache und Aktivieren der Lizenz.'],
                'konfigurasi-ai' => ['name' => 'KI-Setup & BYOK', 'slug' => 'ai-providers-byok-de', 'description' => 'So erhalten Sie einen kostenlosen KI-API-Schluessel und halten Uebersetzungskosten minimal.'],
                'seo-url' => ['name' => 'Internationales SEO', 'slug' => 'international-seo-de', 'description' => 'Ranken Sie uebersetzte Seiten bei Google mit sauberen URLs, hreflang und Sitemaps.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce & Elementor', 'slug' => 'woocommerce-elementor-de', 'description' => 'Uebersetzen Sie WooCommerce-Produkte und Elementor-Seiten ohne Layout-Fehler.'],
                'gettext-tema' => ['name' => 'Themes & Plugins', 'slug' => 'themes-plugins-de', 'description' => 'Uebersetzen Sie Theme-Schaltflaechen, Menues und WooCommerce-Oberflaechentexte.'],
            ],
            'fr' => [
                'memulai' => ['name' => 'Demarrage Rapide', 'slug' => 'getting-started-fr', 'description' => 'Etapes rapides pour installer MultiBasa, ajouter votre premiere langue et activer la licence.'],
                'konfigurasi-ai' => ['name' => 'Configuration IA & BYOK', 'slug' => 'ai-providers-byok-fr', 'description' => 'Comment obtenir une cle API IA gratuite et garder des couts de traduction tres bas.'],
                'seo-url' => ['name' => 'SEO International', 'slug' => 'international-seo-fr', 'description' => 'Referencez vos pages traduites sur Google avec des URL propres, hreflang et sitemaps.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce & Elementor', 'slug' => 'woocommerce-elementor-fr', 'description' => 'Traduisez vos catalogues WooCommerce et pages Elementor sans casser la mise en page.'],
                'gettext-tema' => ['name' => 'Themes & Extensions', 'slug' => 'themes-plugins-fr', 'description' => 'Traduisez les boutons du theme, menus et textes d interface dans WordPress.'],
            ],
            'pt' => [
                'memulai' => ['name' => 'Primeiros Passos', 'slug' => 'getting-started-pt', 'description' => 'Passos rapidos para instalar o MultiBasa, adicionar seu primeiro idioma e ativar sua licenca.'],
                'konfigurasi-ai' => ['name' => 'Configuracao de IA e BYOK', 'slug' => 'ai-providers-byok-pt', 'description' => 'Como obter uma chave de API de IA gratuita e manter custos minimos de traducao.'],
                'seo-url' => ['name' => 'SEO Internacional', 'slug' => 'international-seo-pt', 'description' => 'Ranqueie suas paginas traduzidas no Google com URLs limpas, hreflang e sitemaps.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce e Elementor', 'slug' => 'woocommerce-elementor-pt', 'description' => 'Traduza catalogos WooCommerce e paginas Elementor sem quebrar o layout.'],
                'gettext-tema' => ['name' => 'Temas e Plugins', 'slug' => 'themes-plugins-pt', 'description' => 'Traduza botoes do tema, menus e textos de interface diretamente no WordPress.'],
            ],
            'ko' => [
                'memulai' => ['name' => '시작하기', 'slug' => 'getting-started-ko', 'description' => 'MultiBasa 설치, 첫 번째 언어 추가 및 라이선스 활성화 빠른 안내.'],
                'konfigurasi-ai' => ['name' => 'AI 설정 및 BYOK', 'slug' => 'ai-providers-byok-ko', 'description' => '무료 AI API 키 발급 및 번역 비용을 최소화하는 설정 방법.'],
                'seo-url' => ['name' => '글로벌 SEO', 'slug' => 'international-seo-ko', 'description' => '깔끔한 URL, hreflang 및 사이트맵으로 Google 글로벌 검색 노출을 높입니다.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce 및 Elementor', 'slug' => 'woocommerce-elementor-ko', 'description' => '레이아웃 깨짐 없이 WooCommerce 상품과 Elementor 페이지를 번역합니다.'],
                'gettext-tema' => ['name' => '테마 및 플러그인', 'slug' => 'themes-plugins-ko', 'description' => 'WordPress 내에서 테마 버튼, 메뉴 및 WooCommerce UI 텍스트를 번역합니다.'],
            ],
            'hi' => [
                'memulai' => ['name' => 'शुरुआत करें', 'slug' => 'getting-started-hi', 'description' => 'MultiBasa इंस्टॉल करने, पहली भाषा जोड़ने और लाइसेंस सक्रिय करने के त्वरित चरण।'],
                'konfigurasi-ai' => ['name' => 'AI सेटअप और BYOK', 'slug' => 'ai-providers-byok-hi', 'description' => 'निःशुल्क AI API कुंजी प्राप्त करने और अनुवाद लागत को न्यूनतम रखने की विधि।'],
                'seo-url' => ['name' => 'अंतरराष्ट्रीय SEO', 'slug' => 'international-seo-hi', 'description' => 'साफ़ URL, hreflang और साइटमैप के साथ अपने अनुवादित पृष्ठों को Google पर रैंक करें।'],
                'woocommerce-elementor' => ['name' => 'WooCommerce और Elementor', 'slug' => 'woocommerce-elementor-hi', 'description' => 'लेआउट तोड़े बिना WooCommerce उत्पाद कैटलॉग और Elementor पेज अनुवाद करें।'],
                'gettext-tema' => ['name' => 'थीम और प्लगइन', 'slug' => 'themes-plugins-hi', 'description' => 'WordPress के अंदर थीम बटन, मेनू और WooCommerce इंटरफ़ेस टेक्स्ट का अनुवाद करें।'],
            ],
            'ru' => [
                'memulai' => ['name' => 'Начало работы', 'slug' => 'getting-started-ru', 'description' => 'Быстрые шаги по установке MultiBasa, добавлению первого языка и активации лицензии.'],
                'konfigurasi-ai' => ['name' => 'Настройка ИИ и BYOK', 'slug' => 'ai-providers-byok-ru', 'description' => 'Как получить бесплатный API-ключ ИИ и удерживать расходы на перевод на минимуме.'],
                'seo-url' => ['name' => 'Международное SEO', 'slug' => 'international-seo-ru', 'description' => 'Продвигайте переведенные страницы в Google с чистыми URL, hreflang и картами сайта.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce и Elementor', 'slug' => 'woocommerce-elementor-ru', 'description' => 'Переводите каталоги WooCommerce и страницы Elementor без поломки верстки.'],
                'gettext-tema' => ['name' => 'Темы и плагины', 'slug' => 'themes-plugins-ru', 'description' => 'Переводите кнопки тем, меню и тексты интерфейса WooCommerce прямо в WordPress.'],
            ],
            'it' => [
                'memulai' => ['name' => 'Primi Passi', 'slug' => 'getting-started-it', 'description' => 'Passaggi rapidi per installare MultiBasa, aggiungere la prima lingua e attivare la licenza.'],
                'konfigurasi-ai' => ['name' => 'Configurazione IA e BYOK', 'slug' => 'ai-providers-byok-it', 'description' => 'Come ottenere una chiave API IA gratuita e mantenere minimi i costi di traduzione.'],
                'seo-url' => ['name' => 'SEO Internazionale', 'slug' => 'international-seo-it', 'description' => 'Posiziona le tue pagine tradotte su Google con URL puliti, hreflang e sitemap.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce e Elementor', 'slug' => 'woocommerce-elementor-it', 'description' => 'Traduci cataloghi WooCommerce e pagine Elementor senza compromettere il layout.'],
                'gettext-tema' => ['name' => 'Temi e Plugin', 'slug' => 'themes-plugins-it', 'description' => 'Traduci pulsanti del tema, menu e testi dell\'interfaccia WooCommerce in WordPress.'],
            ],
            'tr' => [
                'memulai' => ['name' => 'Başlangıç', 'slug' => 'getting-started-tr', 'description' => 'MultiBasa kurulumu, ilk dil ekleme ve lisans etkinleştirme için hızlı adımlar.'],
                'konfigurasi-ai' => ['name' => 'Yapay Zeka ve BYOK', 'slug' => 'ai-providers-byok-tr', 'description' => 'Ücretsiz yapay zeka API anahtarı alma ve çeviri maliyetlerini minimumda tutma rehberi.'],
                'seo-url' => ['name' => 'Uluslararası SEO', 'slug' => 'international-seo-tr', 'description' => 'Temiz URL, hreflang ve site haritaları ile çevrilen sayfalarınızı Google aramada üst sıralara taşıyın.'],
                'woocommerce-elementor' => ['name' => 'WooCommerce ve Elementor', 'slug' => 'woocommerce-elementor-tr', 'description' => 'Düzeni bozmadan WooCommerce ürün kataloglarını ve Elementor sayfalarını çevirin.'],
                'gettext-tema' => ['name' => 'Temalar ve Eklentiler', 'slug' => 'themes-plugins-tr', 'description' => 'WordPress içinden tema düğmelerini, menüleri ve WooCommerce arayüz metinlerini çevirin.'],
            ],
            'th' => [
                'memulai' => ['name' => 'เริ่มต้นใช้งาน', 'slug' => 'getting-started-th', 'description' => 'ขั้นตอนด่วนในการติดตั้ง MultiBasa เพิ่มภาษาแรก และเปิดใช้งานใบอนุญาตของคุณ'],
                'konfigurasi-ai' => ['name' => 'ตั้งค่า AI และ BYOK', 'slug' => 'ai-providers-byok-th', 'description' => 'วิธีขอรับคีย์ AI API ฟรีและควบคุมค่าใช้จ่ายในการแปลให้ประหยัดที่สุด'],
                'seo-url' => ['name' => 'SEO ระดับสากล', 'slug' => 'international-seo-th', 'description' => 'ผลักดันหน้าเว็บที่แปลแล้วให้ติดอันดับ Google ด้วย URL ที่สะอาด hreflang และ Sitemap'],
                'woocommerce-elementor' => ['name' => 'WooCommerce และ Elementor', 'slug' => 'woocommerce-elementor-th', 'description' => 'แปลแคตตาล็อกสินค้า WooCommerce และหน้า Elementor โดยไม่ทำให้เลย์เอาต์เสียหาย'],
                'gettext-tema' => ['name' => 'ธีมและปลั๊กอิน', 'slug' => 'themes-plugins-th', 'description' => 'แปลปุ่มของธีม เมนู และข้อความส่วนติดต่อผู้ใช้ WooCommerce ภายใน WordPress'],
            ],
        ];

        $categoriesBySlug = GuideCategory::query()->get()->keyBy('slug');

        foreach ($categoriesByLocale as $locale => $categories) {
            foreach ($categories as $idSlug => $data) {
                $category = $categoriesBySlug->get($idSlug);
                if (! $category) {
                    continue;
                }

                GuideCategoryTranslation::query()->updateOrCreate(
                    ['guide_category_id' => $category->id, 'locale' => $locale],
                    [
                        'name' => $data['name'],
                        'slug' => $data['slug'],
                        'description' => $data['description'],
                    ]
                );
            }
        }
    }

    private function seedGuides(): void
    {
        $guides = [
            'quickstart-instalasi' => [
                'title' => '3-Step Quickstart: Install MultiBasa & Launch a Multilingual WordPress Site',
                'slug' => 'installation-quickstart',
                'excerpt' => 'Follow this straightforward 3-step guide to install MultiBasa, connect a free AI key, and publish a fast multilingual WordPress website in under 5 minutes.',
                'author_role' => 'Product Guide',
                'image_alt' => 'MultiBasa WordPress quick installation and setup wizard guide',
                'meta_title' => '3-Step Quickstart: Install MultiBasa on WordPress | MultiBasa',
                'meta_description' => 'Install MultiBasa on WordPress in 3 easy steps, complete the 5-minute setup wizard, and translate pages without monthly per-word fees.',
                'focus_keywords' => 'install multibasa wordpress, wordpress multilingual setup guide, translate wordpress site without monthly fees',
                'content_html' => <<<'HTML'
<p>Turning a WordPress website multilingual should not require complex server work or recurring per-word subscriptions. MultiBasa saves every translated page directly inside your own WordPress hosting, keeping your site fast and ensuring your translations remain yours forever.</p>
<p>Before starting, confirm that your site runs WordPress 6.4 or newer, PHP 8.0 or newer, and uses pretty <strong>Permalinks</strong> (anything other than Plain). Then follow these three quick steps.</p>

<h2 id="upload-activate">Step 1: Upload and Activate the Plugin</h2>
<p>Download <code>multibasa.zip</code> from our <a href="/pricing">Pricing &amp; Download page</a> (or download the Pro package from your Customer Portal if you already purchased a license):</p>
<ol>
  <li>Open your WordPress Admin dashboard and go to <strong>Plugins &rarr; Add New Plugin</strong>.</li>
  <li>Click <strong>Upload Plugin</strong> at the top, select the <code>.zip</code> file, and click <strong>Install Now</strong>.</li>
  <li>Click <strong>Activate Plugin</strong>. MultiBasa sets up its local translation storage automatically without changing your existing posts or theme layout.</li>
</ol>

<h2 id="setup-wizard">Step 2: Complete the 5-Minute Setup Wizard</h2>
<h3 id="wizard-sections">Five Quick Setup Sections</h3>
<p>Click <strong>MultiBasa</strong> in your WordPress sidebar to launch the guided setup. Complete five quick items:</p>
<ol>
  <li><strong>Choose Edition:</strong> Continue immediately with MultiBasa Free (unlimited target languages, WooCommerce HPOS, Elementor v3/v4 Atomic, .po/.mo editor &amp; core WordPress translation) or install the separate MultiBasa Pro companion add-on for SEO Meta/UTF-8 Slugs + XML Sitemaps, Bulk Queue &amp; Analytics.</li>
  <li><strong>Select Languages:</strong> Pick your site's original language and choose the target languages you want to offer visitors (such as English, Spanish, Japanese, or Arabic).</li>
  <li><strong>Connect Your AI Key:</strong> Choose Google Gemini, DeepL, or OpenAI, paste your API key, and click Test Connection. Need a free key first? Follow our <a href="/docs/byok-ai-provider-setup">free Google AI Studio API key guide</a>.</li>
  <li><strong>Preview Your Language Switcher:</strong> Choose where visitors switch languages, whether in your top menu, floating in a corner, or inside an Elementor header widget.</li>
  <li><strong>Review Site Content:</strong> MultiBasa scans your pages, blog posts, WooCommerce products, and theme text so you can see everything ready to translate.</li>
</ol>

<h2 id="translate-one-click">Step 3: Translate Your Site in One Click</h2>
<p>Click <strong>Start Translation</strong>. MultiBasa translates your content in small batches in the background so your hosting stays responsive. You can safely close the browser tab while the queue completes.</p>
<h3 id="review-manual-edits">Review Translations &amp; Lock Manual Tweaks</h3>
<p>Once finished, each translated page is immediately accessible under its language folder and can be refined anytime inside the manual editor to keep your custom phrasing locked.</p>
<blockquote>Tip: Once finished, visit your live website, switch to your new language folder (for example <code>/en/</code> or <code>/ja/</code>), and review key pages. Any sentence you polish manually in MultiBasa locks automatically so future AI runs never overwrite your wording.</blockquote>
HTML,
            ],

            'byok-konfigurasi-ai' => [
                'title' => 'How to Get a Free Google AI Studio API Key & Pick the Most Affordable AI Engine',
                'slug' => 'byok-ai-provider-setup',
                'excerpt' => 'New to AI API keys? Claim a free Google Gemini key in 2 minutes, compare real usage costs across Gemini, DeepL, and OpenAI, and see how MultiBasa keeps your key safe.',
                'author_role' => 'Product Guide',
                'image_alt' => 'How to claim a free Google Gemini API key and compare AI providers in MultiBasa',
                'meta_title' => 'Get a Free Google AI Studio API Key for MultiBasa | MultiBasa',
                'meta_description' => 'Step-by-step beginner guide to creating a free Google Gemini API key, comparing Gemini, DeepL, and OpenAI pricing, and keeping keys encrypted in WordPress.',
                'focus_keywords' => 'free google gemini api key wordpress, affordable wordpress ai translation, byok ai translator setup',
                'content_html' => <<<'HTML'
<p>MultiBasa never charges recurring per-word translation rent. Instead, you connect your own account from an official AI provider and pay only real usage fees directly to them. For most blogs and small business sites, official free quotas are more than enough to translate the entire site at zero extra cost.</p>

<h2 id="free-gemini-key">Create a Free API Key in Google AI Studio</h2>
<p>Google AI Studio includes a generous official free tier for modern models like <strong>Gemini 4 Hydrogen</strong> and <strong>Gemini 3.5 Flash Lite</strong>. Here is how to get your key in two minutes:</p>
<ol>
  <li>Visit <strong>aistudio.google.com</strong> and sign in with your Google account.</li>
  <li>Select <strong>Get API key</strong> in the left menu and click <strong>Create API key</strong>.</li>
  <li>Copy the generated key (it starts with <code>AIzaSy...</code>).</li>
  <li>In WordPress Admin, open <strong>MultiBasa &rarr; AI Providers</strong>, pick <strong>Google Gemini</strong>, paste your key, and click <strong>Test Connection &amp; Save</strong>.</li>
</ol>

<h2 id="compare-providers">Quick Comparison of Supported AI Providers</h2>
<h3 id="choose-provider-fit">Pick the Engine That Matches Your Site Budget</h3>
<p>You can switch AI providers at any time inside MultiBasa without losing a single existing translation:</p>
<ul>
  <li><strong>Google Gemini (Recommended for most sites):</strong> Offers a free official quota. On paid usage for very large stores, costs average around $0.07 to $0.10 per 1 million characters.</li>
  <li><strong>DeepL API:</strong> Includes up to 500,000 free characters every month. Especially strong for crisp, natural phrasing across European languages and Japanese.</li>
  <li><strong>OpenAI, Groq &amp; OpenRouter:</strong> Great if you already maintain credits there or want finely tailored marketing copy tone.</li>
  <li><strong>LibreTranslate (Self-Hosted):</strong> 100% free and unlimited for organizations that prefer running translation strictly on private internal servers.</li>
</ul>

<h2 id="api-key-security">How MultiBasa Keeps Your API Key Safe</h2>
<p>The moment you save your key, MultiBasa encrypts it inside your WordPress database using strong AES-256-GCM encryption. Your plain key is never exposed in frontend HTML, never shared with MultiBasa servers, and never visible to site visitors.</p>
<blockquote>Cost-saving tip: Register your brand names in <strong>Glossary</strong> first and install official WordPress language packs under <a href="/docs/gettext-themes-plugins-l10n">Themes &amp; Plugins</a> so your AI quota goes strictly toward your unique business copy.</blockquote>
HTML,
            ],

            'seo-hreflang-sitemaps' => [
                'title' => 'Multilingual WordPress SEO Guide: Help Your Translated Pages Rank on Global Google',
                'slug' => 'international-seo-hreflang-sitemaps',
                'excerpt' => 'Learn why many multilingual websites fail to bring international traffic and how MultiBasa automates clean language URLs, hreflang tags, and XML Sitemaps for Google.',
                'author_role' => 'SEO Guide',
                'image_alt' => 'International WordPress SEO guide covering clean URLs, hreflang tags, and XML sitemaps',
                'meta_title' => 'Multilingual WordPress SEO Guide: URLs, Hreflang & Sitemaps | MultiBasa',
                'meta_description' => 'Rank translated WordPress pages on international Google searches using clean language folders, automatic hreflang tags, and dedicated XML sitemaps.',
                'focus_keywords' => 'multilingual wordpress seo guide, wordpress hreflang setup, multilingual xml sitemap google',
                'content_html' => <<<'HTML'
<p>Translating your pages is only half the win. The real goal is bringing overseas buyers straight from Google Search to your products and articles. Many browser-based translation widgets only swap words using JavaScript after load, which means Google still sees only your original language.</p>

<h2 id="localized-urls">1. Clean, Separate URLs for Every Language</h2>
<h3 id="language-url-structure">Folder Structure &amp; Localized Slugs</h3>
<p>Google recommends giving every language its own permanent URL. MultiBasa organizes your site into clean language folders and automatically translates URL slugs into each target language:</p>
<ul>
  <li>Indonesian: <code>yoursite.com/produk/kopi-gayo/</code></li>
  <li>English: <code>yoursite.com/en/product/gayo-coffee/</code></li>
  <li>Japanese: <code>yoursite.com/ja/製品/ガヨコーヒー/</code></li>
  <li>Arabic: <code>yoursite.com/ar/منتج/قهوة-غايو/</code> (automatically switches layout to right-to-left)</li>
</ul>

<h2 id="hreflang-canonical">2. Automatic Google Language Signals (hreflang) &amp; Canonicals</h2>
<p>To prevent Google from treating translated versions as duplicate content, MultiBasa automatically inserts reciprocal <code>hreflang</code> and self-referencing <code>canonical</code> tags on every indexable page.</p>
<h3 id="seo-plugin-compatibility">Yoast SEO, Rank Math &amp; AIOSEO Compatibility</h3>
<p>There is zero manual code to maintain, and everything works smoothly alongside Yoast SEO, Rank Math, and All in One SEO including localized SEO titles and meta descriptions.</p>

<h2 id="submit-sitemaps">3. Submit Your Multilingual Sitemap to Google Search Console</h2>
<p>Each active language receives its own child XML sitemap inside <code>/wp-sitemap.xml</code> (such as <code>/wp-sitemap-multibasa-en-1.xml</code>).</p>
<h3 id="search-console-steps">Submit Sitemaps in Google Search Console</h3>
<ol>
  <li>Open <strong>Google Search Console</strong> for your website domain.</li>
  <li>Click <strong>Sitemaps</strong> in the left sidebar.</li>
  <li>Enter <code>wp-sitemap.xml</code> and click <strong>Submit</strong>.</li>
</ol>
<blockquote>SEO checklist: After bulk-translating key landing pages or best-selling products, spend two minutes reviewing translated SEO titles and meta descriptions so they match how overseas shoppers search. Running an online store? Continue to our <a href="/docs/woocommerce-hpos-multilingual">WooCommerce multilingual guide</a>.</blockquote>
HTML,
            ],

            'woocommerce-hpos' => [
                'title' => 'How to Run a Multilingual WooCommerce Store Without Duplicating Inventory',
                'slug' => 'woocommerce-hpos-multilingual',
                'excerpt' => 'Translate WooCommerce products, size and color variations, shop archives, carts, and checkout cleanly on modern HPOS stores while keeping a single synced stock count.',
                'author_role' => 'Product Guide',
                'image_alt' => 'Multilingual WooCommerce store setup keeping product inventory synced across languages',
                'meta_title' => 'Multilingual WooCommerce Store Guide Without Duplicate Stock | MultiBasa',
                'meta_description' => 'Translate WooCommerce products, variations, shop grids, cart, and checkout on modern HPOS stores with one unified inventory and zero 404 errors.',
                'focus_keywords' => 'multilingual woocommerce store, translate woocommerce products, woocommerce hpos translation plugin',
                'content_html' => <<<'HTML'
<p>Inventory sync is the biggest headache when taking a WooCommerce store international. Older multilingual plugins duplicate every product into separate database posts for each language, which frequently leads to mismatched stock counts and messy order reports.</p>

<h2 id="single-inventory">One Product Catalog, Multiple Languages, Always Synced</h2>
<p>MultiBasa never clones your products. You continue managing a single product catalog and a single inventory count inside WooCommerce. MultiBasa stores only the translated text for titles, short and long descriptions, product categories, tags, and variation attributes like <em>Color</em> and <em>Size</em>.</p>

<h2 id="smooth-checkout">Shop, Cart, Checkout &amp; My Account Without 404 Errors</h2>
<h3 id="hpos-checkout-support">Modern WooCommerce Checkout (HPOS) Support</h3>
<p>Shoppers abandon carts immediately if checkout pages break or show 404 errors after switching languages. MultiBasa keeps every shopping screen seamless:</p>
<ul>
  <li><strong>Shop Catalog:</strong> Keeps product grids, category filters, and pagination working properly even on localized URLs such as <code>/en/shop/</code> or <code>/id/toko/</code>.</li>
  <li><strong>Cart &amp; Checkout:</strong> Order summaries, shipping labels, and thank-you screens stay cleanly matched to the buyer's chosen language.</li>
  <li><strong>My Account Endpoints:</strong> Orders, Addresses, Account Details, and Lost Password tabs open cleanly with zero 404 errors.</li>
  <li><strong>Modern WooCommerce (HPOS) Ready:</strong> Officially compatible with WooCommerce High-Performance Order Storage with zero warnings.</li>
</ul>

<h2 id="quick-store-steps">Quick Steps to Translate Your WooCommerce Store</h2>
<ol>
  <li>Go to <strong>MultiBasa &rarr; Themes &amp; Plugins</strong> and click <strong>Install Official Language Packs</strong> so built-in phrases like <em>Add to cart</em>, <em>Subtotal</em>, and <em>Place order</em> switch instantly without spending AI tokens.</li>
  <li>Open <strong>MultiBasa &rarr; Bulk Translate</strong>, select <strong>WooCommerce Products</strong> and <strong>Product Categories</strong>, and click <strong>Translate All</strong>.</li>
  <li>Open a product page in an incognito window, switch languages, and test adding an item to your cart to confirm the complete buying journey feels natural.</li>
</ol>
<blockquote>Using Elementor for product or landing pages? Read our <a href="/docs/elementor-zero-style-breakage">Elementor multilingual guide</a> next to see how your styling stays 100% intact.</blockquote>
HTML,
            ],

            'elementor-zero-breakage' => [
                'title' => 'How to Translate Elementor Pages Without Breaking Layouts or Styling',
                'slug' => 'elementor-zero-style-breakage',
                'excerpt' => 'Tired of shifted buttons, broken mobile spacing, or missing styles after translating Elementor pages? Learn why it happens and how MultiBasa keeps every layout spotless.',
                'author_role' => 'Design Guide',
                'image_alt' => 'How MultiBasa translates Elementor v3 and v4 pages without breaking layouts',
                'meta_title' => 'Translate Elementor Pages Without Breaking Layouts | MultiBasa',
                'meta_description' => 'See how MultiBasa translates Elementor Classic v3 and Elementor v4 pages while preserving your colors, spacing, responsive grids, and CSS intact.',
                'focus_keywords' => 'translate elementor without breaking layout, elementor multilingual plugin, elementor language switcher widget',
                'content_html' => <<<'HTML'
<p>If you design landing pages with Elementor, nothing is more frustrating than translating a page only to watch button padding vanish, fonts reset, or mobile columns collapse on the second language. Worse still, plugins that duplicate entire Elementor templates force you to repeat every design tweak across every language.</p>

<h2 id="why-layouts-stay-safe">Why Elementor Designs Stay 100% Intact in MultiBasa</h2>
<p>MultiBasa separates your visible wording from your Elementor layout settings. When you translate a page built with Elementor Classic v3 or the latest Elementor v4, MultiBasa extracts only human-readable text such as headings, paragraphs, button labels, icon lists, and tab titles.</p>
<h3 id="text-only-overlay">Copy Translates Without Touching CSS</h3>
<p>Your colors, typography, spacing, responsive breakpoints, animations, and custom CSS are never modified or duplicated. Whenever you update a design section in Elementor later, that updated layout automatically reflects across every language at once.</p>

<h2 id="elementor-switcher">Add the Language Switcher Directly Inside Elementor Headers</h2>
<h3 id="elementor-style-controls">Customize Switcher Styles Under the Native Style Tab</h3>
<p>You do not need shortcodes or custom CSS to place a language selector inside your Elementor header:</p>
<ol>
  <li>Open your Header template or page inside the <strong>Elementor</strong> editor.</li>
  <li>Search for <strong>MultiBasa</strong> in the Elementor widget panel.</li>
  <li>Drag the <strong>MultiBasa Language Switcher</strong> widget right beside your navigation menu or CTA button.</li>
  <li>Adjust dropdown or inline layout, fonts, colors, and spacing under Elementor's native <strong>Style</strong> tab, then click <strong>Publish</strong>.</li>
</ol>
<blockquote>Design tip: Some languages expand slightly longer than English. After translating key landing pages, preview them on mobile to make sure button labels fit cleanly on one line, and shorten any long phrase right inside MultiBasa's manual editor.</blockquote>
HTML,
            ],

            'gettext-theme-plugin' => [
                'title' => 'How to Translate Theme Buttons, "Add to Cart", and Built-In WordPress Labels',
                'slug' => 'gettext-themes-plugins-l10n',
                'excerpt' => 'Your pages are already translated, yet "Read More", "Leave a Reply", or month names still appear in the original language? Fix them in 1 click inside WordPress.',
                'author_role' => 'Product Guide',
                'image_alt' => 'Translate WordPress theme buttons, navigation text, and plugin labels automatically',
                'meta_title' => 'Translate WordPress Theme Buttons & Plugin Labels | MultiBasa',
                'meta_description' => 'Fix untranslated Read More, Add to Cart, and WordPress theme strings in 1 click without extra tools and keep translations safe across updates.',
                'focus_keywords' => 'translate wordpress theme strings, translate add to cart button woocommerce, wordpress plugin translation guide',
                'content_html' => <<<'HTML'
<p>Have you ever switched a WordPress site to another language and noticed leftover labels like <em>"Read More"</em>, <em>"Search results for"</em>, <em>"Leave a Reply"</em>, or untranslated dates? Those interface phrases live inside your WordPress theme and plugins rather than inside your posts or pages.</p>

<h2 id="official-packs">Step 1: Install Official Language Packs in One Click</h2>
<p>There is no reason to spend AI credits translating standard phrases from WordPress, WooCommerce, Elementor, Astra, or Blocksy. Open <strong>MultiBasa &rarr; Themes &amp; Plugins</strong> and click <strong>Install Official Language Packs</strong>. MultiBasa automatically downloads official community translations from WordPress.org for every active language on your site.</p>

<h2 id="custom-theme-scan">Step 2: Scan &amp; Translate Custom Theme or Plugin Text</h2>
<h3 id="scan-without-pot">Automatic String Scanning Without .pot Files</h3>
<p>For custom agency themes or niche plugins that do not include an official translation pack:</p>
<ol>
  <li>Pick the theme or plugin from the list inside <strong>MultiBasa &rarr; Themes &amp; Plugins</strong>.</li>
  <li>MultiBasa scans all translatable phrases automatically, even if the theme author did not bundle a <code>.pot</code> template file.</li>
  <li>Click <strong>Translate with AI</strong> or edit specific button labels manually, then click <strong>Save</strong>.</li>
</ol>

<h2 id="update-safe">Your Translations Survive Every Theme &amp; Plugin Update</h2>
<p>All theme and plugin translations are saved in MultiBasa's isolated folder (<code>wp-content/languages/multibasa/</code>) using fast WordPress 6.5+ translation files. Whenever you update your theme or WooCommerce, your custom wording stays completely safe.</p>
HTML,
            ],

            'performance-token-shielding' => [
                'title' => 'Keep Your Multilingual WordPress Site Fast on Shared Hosting & High on PageSpeed',
                'slug' => 'performance-token-shielding-cache',
                'excerpt' => 'Worried that adding extra languages will slow down WordPress? See how MultiBasa local storage preserves fast load times and pairs seamlessly with your caching plugin.',
                'author_role' => 'Performance Guide',
                'image_alt' => 'Keep multilingual WordPress websites fast with local storage and page caching',
                'meta_title' => 'Keep Multilingual WordPress Fast on Shared Hosting | MultiBasa',
                'meta_description' => 'Learn why MultiBasa keeps multilingual WordPress sites fast on standard shared hosting with zero text flicker and full LiteSpeed Cache and WP Rocket compatibility.',
                'focus_keywords' => 'fast multilingual wordpress plugin, wordpress multilingual speed optimization, core web vitals multilingual site',
                'content_html' => <<<'HTML'
<p>Speed is one of the first concerns site owners raise before adding extra languages. Slow pages frustrate mobile visitors and hurt Google rankings. Fortunately, running 2, 5, or 10 languages with MultiBasa keeps your site just as snappy as a single-language WordPress install.</p>

<h2 id="local-speed">Why MultiBasa Keeps Page Loads Fast</h2>
<p>Many cloud or widget-based translators load external JavaScript that swaps text in the browser after the page renders. Visitors briefly see the original language flicker before switching, which hurts Core Web Vitals and makes the site feel sluggish.</p>
<h3 id="zero-repeat-ai-calls">Local Storage Without Repeated AI Calls</h3>
<p>MultiBasa calls your AI provider <strong>only once</strong> when you trigger translation inside WP Admin. The finished translation is saved locally inside your WordPress database. Whenever visitors open <code>/en/</code> or <code>/ja/</code>, your server delivers the translated page immediately with zero external AI calls.</p>

<h2 id="protect-shortcodes-brands">Automatic Protection for Shortcodes, Links &amp; Brand Terms</h2>
<p>Before sending sentences to AI, MultiBasa automatically protects buttons, internal links, WordPress shortcodes (like contact forms or galleries), and terms registered in your <strong>Glossary</strong>. Beyond protecting your layout, this also lowers AI costs because only readable human sentences are translated.</p>

<h2 id="caching-tips">Best Practices with WordPress Caching Plugins</h2>
<ul>
  <li><strong>LiteSpeed Cache, WP Rocket, or W3 Total Cache:</strong> Because every language lives on its own folder URL (<code>/en/</code>, <code>/ja/</code>, <code>/ar/</code>), page caching plugins automatically cache each language cleanly with zero cross-language mixups.</li>
  <li><strong>Clear Page Cache After Bulk Runs:</strong> After translating a large batch of pages or products, run <em>Purge All Cache</em> once so visitors immediately see the newest cached pages.</li>
  <li><strong>Use Official Language Packs First:</strong> For built-in WordPress and WooCommerce labels, install <a href="/docs/gettext-themes-plugins-l10n">official 1-click language packs</a> so they load via WordPress 6.5+ fast translation catalogs.</li>
</ul>
HTML,
            ],
        ];

        foreach ($guides as $idSlug => $data) {
            $guide = Guide::query()->where('slug', $idSlug)->first();
            if (! $guide) {
                continue;
            }

            GuideTranslation::query()->updateOrCreate(
                ['guide_id' => $guide->id, 'locale' => 'en'],
                [
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'excerpt' => $data['excerpt'],
                    'content_html' => $data['content_html'],
                    'author_role' => $data['author_role'],
                    'image_alt' => $data['image_alt'],
                    'meta_title' => $data['meta_title'],
                    'meta_description' => $data['meta_description'],
                    'focus_keywords' => $data['focus_keywords'],
                    'og_title' => $data['meta_title'],
                    'og_description' => $data['meta_description'],
                ]
            );
        }
    }
}
