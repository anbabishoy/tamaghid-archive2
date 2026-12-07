<?php
// Canti delle feste e dei sacramenti: libri di Refaat Ghobryal (dalla cartella "File chiesa").
// Le pagine sono immagini in /assets/libri_img/<slug>/p001.webp ... (file pesanti: solo online, non su GitHub).

$LIBRI_GRUPPI = [
    'feste' => 'Feste',
    'pasqua' => 'Settimana Santa e Pasqua',
    'sacramenti' => 'Sacramenti',
];

// slug => [gruppo, titolo, numero di pagine]
$LIBRI_CANTI = [
    'nayrouz' => ['feste', "Festa del Nayrouz (Capodanno copto)", 27],
    'kiahk' => ['feste', "Il mese di Kiahk", 48],
    'natale' => ['feste', "Natale", 51],
    'baramon-natale' => ['feste', "Baramon del Santo Natale", 16],
    'circoncisione' => ['feste', "Circoncisione del Signore", 28],
    'baramon-epifania' => ['feste', "Baramon dell'Epifania", 16],
    'epifania' => ['feste', "Epifania (Battesimo del Signore)", 118],
    'nozze-cana' => ['feste', "Nozze di Cana", 28],
    'presentazione' => ['feste', "Presentazione di Gesù al Tempio", 28],
    'ingresso-egitto' => ['feste', "Ingresso del Signore in Egitto", 28],
    'apostoli' => ['feste', "Festa degli Apostoli", 80],
    'trasfigurazione' => ['feste', "Trasfigurazione", 28],
    'canti-annuali' => ['feste', "Canti del rito annuale", 96],
    'sabato-lazzaro' => ['pasqua', "Sabato di Lazzaro", 24],
    'palme' => ['pasqua', "Domenica delle Palme", 73],
    'settimana-santa' => ['pasqua', "Canti della Settimana Santa", 23],
    'giovedi-santo' => ['pasqua', "Giovedì Santo e Laqqan", 99],
    'venerdi-santo' => ['pasqua', "Canti del Venerdì Santo", 34],
    'sabato-santo' => ['pasqua', "Sabato Santo", 218],
    'pasqua' => ['pasqua', "Pasqua", 55],
    'ascensione' => ['pasqua', "Ascensione", 38],
    'pentecoste' => ['pasqua', "Pentecoste", 38],
    'prostrazione' => ['pasqua', "Preghiera della prostrazione (Pentecoste)", 80],
    'matrimonio' => ['sacramenti', "Rituale del santo matrimonio", 60],
    'unzione' => ['sacramenti', "Unzione degli infermi", 68],
];

// Tasbeha (Santa Salmodia annuale, di Antoine Adly, edizione 2026): stesso lettore, pagine orizzontali.
$LIBRI_CANTI['tasbeha'] = ['salmodia', "Tasbeha – La Santa Salmodia annuale", 420];

// Opzioni in più per alcuni libri: proporzioni delle pagine, indice delle parti (dall'indice del PDF), pagina da cui si torna.
$LIBRI_EXTRA = [
    'tasbeha' => [
        'ratio'    => '1000 / 750',
        'hd'       => '/assets/libri_img/tasbeha_hd',   // 1600 px, per il proiettore
        'link'     => '/assets/data/libri/tasbeha_link.json', // collegamenti del PDF (indice, MENÙ): pagina => [sinistra%, alto%, larghezza%, altezza%, pagina di arrivo]
        'indietro' => 'tasbeha.php',
        // [nome, pagina, (sottovoci: [nome, pagina]...)] — nomi copiati dall'indice e dai sottomenu del PDF
        'parti'    => [
            ['Introduzione della Lode – مقدمة تسبحة نصف الليل (تين ثينو)', 3],
            ['Lode per la Resurrezione – مديح القيامة (تين ناف)', 13],
            ['Prima Lode – الهوس الأول', 26],
            ['Spiegazione “Lobsh” della Prima Lode', 35],
            ['Seconda Lode – الهوس الثانى', 39],
            ['Spiegazione Lobsh della Seconda Lode', 45],
            ['Terza Lode – الهوس الثالث', 50],
            ['Canto dei tre santi fanciulli – آربسالين', 62],
            ['لحن تينين', 71],
            ['Introduzione della Commemorazione dei santi – مقدمة المجمع (تين أوويه إنسوك)', 77],
            ['Commemorazione dei santi – مجمع القديسين', 80],
            ['Quarta Lode – الهوس الرابع', 106],
            ['Psali Adam – إبصاليات ادام', 118, [   // sottomenu della diapositiva
                ['Prima Psali della Domenica – إبصالية الأحد (آى ناهتى)', 119],
                ['Seconda Psali della Domenica (ti ho cercato) – إبصالية الأحد الثانية آى كوتى', 126],
                ['Psali Adam del Lunedì – إبصالية الإثنين', 135],
                ['Psali Adam del martedì – إبصالية الثلاثاء', 144],
            ]],
            ['Theotokia Adam – الثيؤطوكيات ادام', 148, [   // sottomenu della diapositiva
                ['Theotokia della domenica – ثيؤطوكية يوم الأحد', 151],
                ['Theotokia del Lunedì – ثيؤطوكية الإثنين', 210],
                ['Theotokia del Martedì – ثيؤطوكية الثلاثاء', 227],
            ]],
            ['Vangelo', 174],
            ['Chiusura delle Theotokie Adam – ختام الثيؤطوكيات الآدام', 243],
            ['Psali Watos – إبصاليات اواطس', 249, [   // sottomenu della diapositiva
                ['Psali Batos del mercoledì – إبصالية الأربعاء', 250],
                ['Psali Batos del giovedì – إبصالية الخميس', 255],
                ['Psali Batos del Venerdì – إبصالية الجمعة', 259],
                ['Psali Batos del Sabato – إبصالية السبت', 263],
            ]],
            ['Theotokia Watos – الثيؤطوكيات الواطس', 270, [   // sottomenu della diapositiva
                ['Theotokia del mercoledì – ثيؤطوكية الأربعاء', 273],
                ['Theotokia del giovedì – ثيؤطوكية الخميس', 289],
                ['Theotokia del venerdì – ثيؤطوكية الجمعة', 311],
                ['Theotokia del sabato – ثيؤطوكية السبت', 323],
            ]],
            ['Chiusura delle Theotokie Batos – ختام الثيؤطوكيات الواطس', 339],
            ['Chiusura', 344],
            ['Psali Feste – إبصاليات المناسبات', 351, [   // sottomenu della diapositiva
                ['Psali Adam per santo Digiuno Quaresimale', 352],
                ['Psali Batos per il santo Digiuno Quaresimale', 359],
                ['Psali Adam per la Resurrezione', 367],
                ['Psali Batos per la Resurrezione', 374],
                ['Psali Adam per il digiuno degli Apostoli', 383],
                ['Psali Watos per il digiuno degli Apostoli', 390],
            ]],
            ['Dossologia Adam – ذكصولوجية باكر آدام', 397],
        ],
    ],
];
